@extends('layouts.business')
@section('title', 'Bulk Product Image Upload')
@section('content')
<div class="container-fluid py-3" id="bulk-image-app"
     data-base-url="{{ route('tenant.inventory.bulk-images.index', [], false) }}"
     data-upload-url="{{ route('tenant.inventory.bulk-images.store', [], false) }}">
    <div class="d-flex justify-content-between align-items-start gap-3 mb-4 flex-wrap">
        <div><h3 class="fw-bold mb-1">Bulk Product Image Upload</h3><p class="text-muted mb-0">Upload once, review matches, then save images to the selected branch.</p></div>
        <a class="btn btn-outline-secondary" href="{{ route('tenant.inventory.index', ['branch_id' => $selectedBranch]) }}">Back to Inventory</a>
    </div>
    <div class="alert alert-danger d-none" id="bulk-error" role="alert"></div>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body p-4">
        <form id="bulk-upload" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label" for="bulk-branch">Branch</label>
                    <select name="branch_id" id="bulk-branch" class="form-select" required>
                        @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((int) $selectedBranch === (int) $branch->id)>{{ $branch->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label" for="bulk-match">Match filenames by</label>
                    <select name="match_by" id="bulk-match" class="form-select"><option value="auto">Auto: SKU or Product ID</option><option value="sku">SKU only</option><option value="id">Product ID only</option></select>
                </div>
                <div class="col-md-5"><label class="form-label" for="bulk-file">Product images ZIP</label><input class="form-control" id="bulk-file" name="file" type="file" accept=".zip,application/zip" required></div>
            </div>
            <p class="small text-muted mt-3 mb-2">Examples: <code>3DA-KNQINS.jpg</code> or <code>101.jpg</code>. For multiple images use <code>101_1.jpg</code> (main), <code>101_2.jpg</code>, <code>101_3.jpg</code> (gallery). Exact SKU matches take priority over gallery suffixes.</p>
            <p class="small text-muted mb-3">JPG, PNG and WebP. Up to 10,000 files, 200 MB ZIP, 512 MB unpacked, 8 MB / 12 megapixels per image. Images are optimized to WebP, up to 1600 px. Only products assigned directly to the selected branch are matched.</p>
            <button class="btn btn-primary" id="bulk-upload-button" type="submit"><i class="bi bi-cloud-arrow-up me-1"></i> Upload &amp; Preview</button>
            <span class="ms-2 small text-muted" id="bulk-upload-progress" aria-live="polite"></span>
        </form>
    </div></div>
    @if($recentImports->isNotEmpty())
    <div class="mb-4"><label for="bulk-recent" class="form-label">Recent uploads — resume preview or view report</label>
        <select class="form-select" id="bulk-recent"><option value="">Select an upload</option>
            @foreach($recentImports as $recent)<option value="{{ $recent->token }}">{{ $recent->created_at->format('d M Y H:i') }} — {{ $recent->status }}</option>@endforeach
        </select>
    </div>
    @endif
    <section id="bulk-results" class="d-none" aria-live="polite">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h5 class="mb-0" id="bulk-status"></h5><a class="btn btn-sm btn-outline-secondary" id="bulk-report">Download CSV Report</a></div>
        <div class="row g-3 mb-3">
            @foreach(['found' => 'Images found', 'matched' => 'Matched', 'unmatched' => 'Unmatched', 'invalid' => 'Invalid / duplicates', 'overwrites' => 'Existing images', 'success' => 'Saved', 'failed' => 'Failed', 'skipped' => 'Skipped'] as $key => $label)
            <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">{{ $label }}</div><div class="fs-4 fw-bold" id="bulk-count-{{ $key }}">0</div></div></div></div>
            @endforeach
        </div>
        <div class="alert alert-info" id="bulk-context"></div>
        <div class="card mb-3 d-none" id="bulk-confirm-card"><div class="card-body">
            <div class="form-check mb-3"><input class="form-check-input" id="bulk-overwrite" type="checkbox"><label class="form-check-label" for="bulk-overwrite">Replace existing images shown in this preview. Unchecked: keep existing images.</label></div>
            <button type="button" class="btn btn-success" id="bulk-confirm">Confirm &amp; Save Matched Images</button>
            <p class="text-muted small mb-0 mt-2">Unmatched, invalid and duplicate files are skipped. Images changed after preview are kept. Preview expires after 24 hours.</p>
        </div></div>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Image</th><th>Filename</th><th>Matched product</th><th>Image slot</th><th>Status</th><th>Notes</th></tr></thead><tbody id="bulk-rows"></tbody></table></div></div>
        <div class="d-flex align-items-center justify-content-end gap-3 mt-3"><button class="btn btn-sm btn-outline-secondary" id="bulk-prev" type="button">Previous</button><span id="bulk-page"></span><button class="btn btn-sm btn-outline-secondary" id="bulk-next" type="button">Next</button></div>
    </section>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('bulk-image-app');
    const byId = id => document.getElementById('bulk-' + id);
    const base = app.dataset.baseUrl.replace(/\/$/, '');
    const csrf = document.querySelector('#bulk-upload input[name="_token"]').value;
    let token = null, page = 1, lastPage = 1, timer = null, latest = null;
    const error = message => { byId('error').textContent = message; byId('error').classList.remove('d-none'); };
    const clearError = () => byId('error').classList.add('d-none');
    const url = suffix => base + '/' + encodeURIComponent(token) + suffix;
    const number = value => Number(value || 0).toLocaleString();
    async function json(response) {
        let body;
        try { body = await response.json(); } catch (_) { throw new Error('The server could not process this upload. Check the ZIP size and try again.'); }
        if (!response.ok) throw new Error(body.errors ? Object.values(body.errors).flat().join(' ') : body.message || 'Request failed.');
        return body;
    }
    function confirmAvailability() {
        const count = latest ? Number(latest.counts.matched || 0) - (byId('overwrite').checked ? 0 : latest.overwrites) : 0;
        byId('confirm').disabled = count <= 0;
        byId('confirm').textContent = 'Confirm & Save ' + number(Math.max(0, count)) + ' Images';
    }
    function render(data) {
        latest = data;
        byId('results').classList.remove('d-none');
        byId('status').textContent = ({scanning: 'Scanning ZIP…', ready: 'Preview ready', saving: 'Saving images…', completed: 'Import completed', failed: 'Import stopped'})[data.status] || data.status;
        const counts = {...data.counts, found: data.total, overwrites: data.overwrites};
        // Retain the matched total as images move through the save process.
        counts.matched = Number(counts.matched || 0) + Number(counts.success || 0) + Number(counts.failed || 0) + Number(counts.skipped || 0);
        ['found','matched','unmatched','invalid','overwrites','success','failed','skipped'].forEach(key => byId('count-' + key).textContent = number(counts[key]));
        const branch = document.querySelector('#bulk-branch option[value="' + Number(data.branch_id) + '"]');
        let message = 'Branch: ' + (branch ? branch.textContent : data.branch_id) + '. ';
        message += data.status === 'ready' ? 'Review matches below before confirming. No product images have been changed.' : data.status === 'scanning' ? 'Preparing your preview. You can return to this upload from Recent uploads.' : data.status === 'saving' ? 'Images are being saved. This page updates automatically.' : 'Download the CSV report for all file results.';
        if (data.expired && data.status === 'ready') message = 'This preview has expired. Upload the ZIP again.';
        byId('context').textContent = message;
        byId('confirm-card').classList.toggle('d-none', data.status !== 'ready' || data.expired);
        byId('report').href = url('/report');
        byId('upload-button').disabled = ['scanning', 'saving'].includes(data.status);
        confirmAvailability();
        if (data.error) error(data.error);
        const rows = byId('rows'); rows.replaceChildren();
        data.items.data.forEach(item => {
            const tr = document.createElement('tr');
            const imageCell = document.createElement('td');
            if (item.preview_url) {
                const img = document.createElement('img'); img.src = item.preview_url; img.alt = item.filename; img.loading = 'lazy'; img.width = 52; img.height = 52; img.style.objectFit = 'contain'; img.addEventListener('error', () => { imageCell.textContent = 'Preview unavailable'; }, {once: true}); imageCell.append(img);
            } else imageCell.textContent = '—';
            tr.append(imageCell);
            [item.filename, item.product ? item.product + ' (#' + item.product_id + ')' : '—', item.position === 1 ? 'Main image' : 'Gallery ' + item.position, item.status, [item.replaces_existing ? 'Existing image' : '', item.reason || ''].filter(Boolean).join(' · ')].forEach(value => {
                const td = document.createElement('td'); td.textContent = value; tr.append(td);
            });
            rows.append(tr);
        });
        lastPage = data.items.last_page;
        byId('page').textContent = 'Page ' + data.items.current_page + ' of ' + lastPage;
        byId('prev').disabled = page <= 1;
        byId('next').disabled = page >= lastPage;
    }
    async function refresh() {
        const currentToken = token, currentPage = page;
        clearTimeout(timer);
        try {
            const data = await fetch(url('?page=' + page), {headers: {'Accept': 'application/json'}}).then(json);
            if (currentToken !== token || currentPage !== page) return;
            render(data);
            if (['scanning', 'saving'].includes(data.status)) timer = setTimeout(refresh, 2000);
        } catch (err) { error(err.message); byId('upload-button').disabled = false; }
    }
    function selectImport(value) {
        clearTimeout(timer); clearError(); token = value; page = 1;
        byId('overwrite').checked = false;
        const locationUrl = new URL(window.location.href); locationUrl.searchParams.set('import', token); history.replaceState(null, '', locationUrl);
        refresh();
    }
    byId('upload').addEventListener('submit', event => {
        event.preventDefault(); clearError(); clearTimeout(timer);
        const file = byId('file').files[0];
        if (!file || file.size > 200 * 1024 * 1024) return error('Select a ZIP file up to 200 MB.');
        token = null; latest = null; byId('confirm-card').classList.add('d-none');
        byId('upload-button').disabled = true;
        const xhr = new XMLHttpRequest();
        xhr.open('POST', app.dataset.uploadUrl); xhr.setRequestHeader('Accept', 'application/json'); xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
        xhr.upload.onprogress = e => { if (e.lengthComputable) byId('upload-progress').textContent = 'Uploading ' + Math.round(e.loaded / e.total * 100) + '%'; };
        xhr.onload = () => {
            byId('upload-progress').textContent = ''; byId('upload-button').disabled = false;
            try {
                const body = JSON.parse(xhr.responseText);
                if (xhr.status < 200 || xhr.status >= 300) throw new Error(body.errors ? Object.values(body.errors).flat().join(' ') : body.message || 'Upload failed.');
                selectImport(body.token);
            } catch (err) { error(err.message || 'Upload failed. Check server upload limits.'); }
        };
        xhr.onerror = () => { byId('upload-button').disabled = false; error('Upload failed. Check your connection and retry.'); };
        xhr.send(new FormData(byId('upload')));
    });
    byId('confirm').addEventListener('click', async () => {
        clearError(); byId('confirm').disabled = true;
        try {
            await fetch(url('/confirm'), {method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf}, body: JSON.stringify({overwrite: byId('overwrite').checked})}).then(json);
            await refresh();
        } catch (err) { error(err.message); confirmAvailability(); }
    });
    byId('overwrite').addEventListener('change', confirmAvailability);
    byId('prev').addEventListener('click', () => { if (page > 1) { page--; refresh(); } });
    byId('next').addEventListener('click', () => { if (page < lastPage) { page++; refresh(); } });
    byId('recent')?.addEventListener('change', event => { if (event.target.value) selectImport(event.target.value); });
    const initial = new URLSearchParams(location.search).get('import');
    if (initial && /^[a-f0-9-]{36}$/i.test(initial)) selectImport(initial);
});
</script>
@endpush
