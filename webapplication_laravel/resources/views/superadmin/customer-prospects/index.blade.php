@extends('layouts.superadmin')

@section('title', 'Customer Visits')

@section('content')
<div class="container-fluid py-4">
    <div class="row g-3 mb-4">
        <div class="col-md-2">
            <div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted">Shops Visited</small><h4 class="mb-0">{{ number_format($summary['total']) }}</h4></div></div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted">Visits This Month</small><h4 class="mb-0 text-primary">{{ number_format($summary['visits_this_month']) }}</h4></div></div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted">Overdue Follow-ups</small><h4 class="mb-0 text-danger">{{ number_format($summary['overdue_follow_ups']) }}</h4></div></div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted">Converted</small><h4 class="mb-0 text-success">{{ number_format($summary['converted']) }}</h4></div></div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted">Conversion Rate</small><h4 class="mb-0">{{ $summary['conversion_rate'] }}%</h4></div></div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm h-100"><div class="card-body"><small class="text-muted">Feedback</small><div class="fw-bold"><span class="text-success">{{ $summary['positive'] }}</span> / <span class="text-muted">{{ $summary['neutral'] }}</span> / <span class="text-danger">{{ $summary['negative'] }}</span></div></div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header text-white d-flex flex-wrap gap-3 justify-content-between align-items-center" style="background-color: #008080;">
            <div>
                <h4 class="mb-0 text-white">Customer Visits</h4>
                <p class="text-white-50 small mb-0">Track shop prospects, follow-ups, visit feedback, and conversion progress.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('superadmin.customer-visits.index') }}" class="btn btn-sm btn-outline-light">
                    <i class="fas fa-route me-1"></i> All Visits
                </a>
                <a href="{{ route('superadmin.customer-prospects.create') }}" class="btn btn-sm btn-light">
                    <i class="fas fa-plus me-1"></i> Add Shop
                </a>
            </div>
        </div>
        <div class="card-body">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            @if(session('sms_warning'))
                <div class="alert alert-warning" role="alert">{{ session('sms_warning') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert"><ul class="mb-0">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul></div>
            @endif

            <form method="GET" class="row g-3 align-items-end mb-4">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Search</label>
                    <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Shop, customer, owner, phone">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Area</label>
                    <input type="text" name="area" class="form-control" value="{{ request('area') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Business Type</label>
                    <select name="business_type" class="form-select">
                        <option value="">All</option>
                        @foreach($filterOptions['businessTypes'] as $businessType)
                        <option value="{{ $businessType }}" @selected(request('business_type') === $businessType)>{{ ucfirst($businessType) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        @foreach($filterOptions['statuses'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Interest</label>
                    <select name="interest_level" class="form-select">
                        <option value="">All</option>
                        @foreach($filterOptions['interestLevels'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('interest_level') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button class="btn text-white" style="background-color: #008080;"><i class="fas fa-filter"></i></button>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Visit From</label>
                    <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Visit To</label>
                    <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Follow-up Due</label>
                    <input type="date" name="follow_up_due" class="form-control" value="{{ request('follow_up_due') !== 'overdue' ? request('follow_up_due') : '' }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <a href="{{ route('superadmin.customer-prospects.index') }}" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-rotate-left me-1"></i> Reset
                    </a>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('superadmin.customer-prospects.index', array_merge(request()->except('page'), ['follow_up_due' => 'overdue'])) }}" class="btn btn-outline-danger w-100">
                        <i class="fas fa-clock me-1"></i> Overdue
                    </a>
                </div>
            </form>

            <form id="prospect-sms-form" action="{{ route('superadmin.customer-prospects.send-sms') }}" method="POST" class="border rounded p-3 mb-4 bg-light">
                @csrf
                <input type="hidden" name="submission_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                <input type="hidden" name="select_all" id="prospect-select-all" value="0">
                @foreach(request()->only(['search', 'area', 'business_type', 'status', 'interest_level', 'from', 'to', 'follow_up_due']) as $filter => $value)
                    <input type="hidden" name="{{ $filter }}" value="{{ $value }}">
                @endforeach
                <h5 class="mb-2"><i class="fas fa-comment-sms me-2" aria-hidden="true"></i>Tuma SMS kwa wateja watarajiwa</h5>
                <p class="small text-muted">Chagua wateja kwenye jedwali au chagua wote wanaolingana na vichujio vyako, hata kwenye kurasa nyingine. Namba zisizo halali zitarukwa; namba inayojirudia itapokea SMS moja tu.</p>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="prospect-select-filtered" @disabled($prospects->total() === 0)>Chagua wote ({{ $prospects->total() }})</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="prospect-clear-selection">Ondoa uchaguzi</button>
                    <span id="prospect-selection-count" class="small fw-semibold" role="status" aria-live="polite">Hakuna waliochaguliwa.</span>
                </div>
                <label for="prospect-sms-message" class="form-label fw-semibold">Ujumbe</label>
                <textarea id="prospect-sms-message" name="message" class="form-control" rows="8" maxlength="1600" required aria-describedby="prospect-sms-help">{{ old('message', \App\Services\SmsMessageTemplates::introduction()) }}</textarea>
                <div id="prospect-sms-help" class="form-text"><span id="prospect-message-count">0</span> / 1,600 herufi. Ujumbe mrefu hutumia SMS kadhaa kwa kila mpokeaji. Mawasiliano: 0622080947 / 0746118221.</div>
                <button type="submit" id="prospect-send-sms" class="btn btn-primary mt-3" disabled><i class="fas fa-paper-plane me-2" aria-hidden="true"></i>Tuma SMS kwa waliochaguliwa</button>
            </form>

            <div class="table-responsive rounded border shadow-none">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><input type="checkbox" class="form-check-input" id="prospect-select-page" aria-label="Chagua wote kwenye ukurasa huu" title="Chagua wote kwenye ukurasa huu"></th>
                            <th class="ps-4">Shop</th>
                            <th>Owner / Contact</th>
                            <th>Area</th>
                            <th>Business Type</th>
                            <th class="text-center">Visits</th>
                            <th>Last Visit</th>
                            <th>Status</th>
                            <th>Next Follow-up</th>
                            <th width="180" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($prospects as $prospect)
                        @php
                            $latestVisit = $prospect->latestVisit;
                            $overdue = $latestVisit?->follow_up_date && $latestVisit->follow_up_date->lt(now()->startOfDay()) && !in_array($latestVisit->outcome, ['converted', 'not_interested'], true);
                        @endphp
                        <tr>
                            <td><input type="checkbox" form="prospect-sms-form" name="prospect_ids[]" value="{{ $prospect->id }}" class="form-check-input prospect-sms-recipient" aria-label="Chagua {{ $prospect->shop_name }}" @checked(in_array((string) $prospect->id, array_map('strval', (array) old('prospect_ids', [])), true)) @disabled(!\App\Services\MshastraSmsService::formatPhoneNumber($prospect->owner_phone))></td>
                            <td class="ps-4">
                                <h6 class="mb-0 fw-bold">{{ $prospect->shop_name }}</h6>
                                <small class="text-muted">{{ $prospect->customer_name }}</small>
                            </td>
                            <td>
                                <div>{{ $prospect->owner_name ?: 'N/A' }}</div>
                                <small class="text-muted">{{ $prospect->owner_phone ?: $prospect->owner_email ?: 'No contact' }}</small>
                            </td>
                            <td><span class="text-muted small">{{ Str::limit($prospect->area_address, 45) ?: 'N/A' }}</span></td>
                            <td>{{ $prospect->business_type ?: 'N/A' }}</td>
                            <td class="text-center fw-bold">{{ $prospect->visits_count }}</td>
                            <td>
                                @if($latestVisit)
                                <div>{{ $latestVisit->visit_date->format('M d, Y') }}</div>
                                <small class="text-muted">{{ Str::limit($latestVisit->feedback, 40) }}</small>
                                @else
                                <span class="text-muted small">No visits yet</span>
                                @endif
                            </td>
                            <td><span class="badge rounded-pill bg-{{ $prospect->status === 'converted' ? 'success' : ($prospect->status === 'not_interested' ? 'secondary' : 'primary') }}">{{ ucwords(str_replace('_', ' ', $prospect->status)) }}</span></td>
                            <td>
                                @if($latestVisit?->follow_up_date)
                                <span class="badge rounded-pill bg-{{ $overdue ? 'danger' : 'warning' }}">{{ $latestVisit->follow_up_date->format('M d, Y') }}</span>
                                @else
                                <span class="text-muted small">N/A</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="{{ route('superadmin.customer-prospects.show', $prospect) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="fas fa-eye"></i></a>
                                    <a href="{{ route('superadmin.customer-prospects.edit', $prospect) }}" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fas fa-edit"></i></a>
                                    <form action="{{ route('superadmin.customer-prospects.destroy', $prospect) }}" method="POST" onsubmit="return confirm('Delete this shop profile and all visits?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="10" class="text-center py-5 text-muted">No customer prospects found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $prospects->links() }}</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('prospect-sms-form');
    const all = document.getElementById('prospect-select-all');
    const page = document.getElementById('prospect-select-page');
    const recipients = [...document.querySelectorAll('.prospect-sms-recipient:not(:disabled)')];
    const send = document.getElementById('prospect-send-sms');
    const message = document.getElementById('prospect-sms-message');
    const total = @json($prospects->total());
    const update = () => {
        const count = recipients.filter(input => input.checked).length;
        const selected = all.value === '1' ? total : count;
        document.getElementById('prospect-selection-count').textContent = all.value === '1'
            ? `Rekodi zote ${total} zinazolingana na vichujio zimechaguliwa.` : `Rekodi ${count} zimechaguliwa kwenye ukurasa huu.`;
        page.checked = recipients.length > 0 && count === recipients.length;
        page.indeterminate = count > 0 && count < recipients.length;
        send.disabled = selected === 0;
    };
    page.addEventListener('change', () => {
        all.value = '0';
        recipients.forEach(input => input.checked = page.checked);
        update();
    });
    recipients.forEach(input => input.addEventListener('change', () => { all.value = '0'; update(); }));
    document.getElementById('prospect-select-filtered').addEventListener('click', () => {
        all.value = '1'; recipients.forEach(input => input.checked = true); update();
    });
    document.getElementById('prospect-clear-selection').addEventListener('click', () => {
        all.value = '0'; recipients.forEach(input => input.checked = false); update();
    });
    const countCharacters = () => document.getElementById('prospect-message-count').textContent = message.value.length;
    message.addEventListener('input', countCharacters);
    form.addEventListener('submit', event => {
        if (all.value !== '1' && !recipients.some(input => input.checked)) { event.preventDefault(); return; }
        send.disabled = true;
        send.textContent = 'Inatuma SMS…';
    });
    update(); countCharacters();
})();
</script>
@endpush
