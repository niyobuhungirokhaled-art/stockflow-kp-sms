@if($expenseAccounting)
<div class="card card-body bg-light mb-4" id="prepaid-option">
    <div class="form-check">
        <input type="checkbox" class="form-check-input" name="is_prepaid" id="is-prepaid" value="1" @checked(old('is_prepaid'))>
        <label class="form-check-label fw-bold" for="is-prepaid">{{ __('prepaid.title') }}</label>
    </div>
    @error('is_prepaid')<div class="text-danger small">{{ $message }}</div>@enderror
    <div id="prepaid-fields" hidden>
        <p class="small text-muted mt-2">{{ __('prepaid.hint') }}</p>
        <div class="row g-3 mb-3">
            <div class="col-md-6"><label for="service-starts" class="form-label">{{ __('prepaid.starts') }}</label><input type="date" id="service-starts" name="service_starts_on" value="{{ old('service_starts_on') }}" class="form-control" disabled>@error('service_starts_on')<div class="text-danger small">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label for="service-ends" class="form-label">{{ __('prepaid.ends') }}</label><input type="date" id="service-ends" name="service_ends_on" value="{{ old('service_ends_on') }}" class="form-control" disabled>@error('service_ends_on')<div class="text-danger small">{{ $message }}</div>@enderror</div>
        </div>
        <button type="button" id="prepaid-preview" class="btn btn-outline-primary">{{ __('prepaid.preview') }}</button>
        <p class="small text-muted mt-2 mb-0">{{ __('prepaid.report_hint') }}</p>
        <div id="prepaid-preview-error" class="text-danger mt-2" role="alert"></div>
        <div id="prepaid-preview-result" class="table-responsive mt-3" hidden>
            <table class="table table-sm"><thead><tr><th>{{ __('prepaid.period') }}</th><th>{{ __('prepaid.recognition_date') }}</th><th class="text-end">{{ __('prepaid.amount') }}</th></tr></thead><tbody></tbody></table>
        </div>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const checkbox = document.getElementById('is-prepaid');
    const type = document.getElementById('expense-type');
    const option = document.getElementById('prepaid-option');
    const fields = document.getElementById('prepaid-fields');
    const result = document.getElementById('prepaid-preview-result');
    const error = document.getElementById('prepaid-preview-error');
    const button = document.getElementById('prepaid-preview');
    const amount = document.querySelector('[name="amount"]');
    const paymentDate = document.querySelector('[name="expense_date"]');
    let revision = 0;
    function invalidate() { revision++; result.hidden = true; error.textContent = ''; }
    function update() {
        const stock = type.value === 'stock';
        option.hidden = stock;
        checkbox.disabled = stock;
        const active = !stock && checkbox.checked;
        fields.hidden = !active;
        fields.querySelectorAll('input').forEach(input => { input.disabled = !active; input.required = active; });
        invalidate();
    }
    checkbox.addEventListener('change', update);
    type.addEventListener('change', update);
    [amount, paymentDate, ...fields.querySelectorAll('input')].forEach(input => input.addEventListener('input', invalidate));
    button.addEventListener('click', async () => {
        const inputs = [amount, paymentDate, ...fields.querySelectorAll('input')];
        if (inputs.some(input => !input.reportValidity())) return;
        invalidate();
        const requestRevision = revision;
        button.disabled = true;
        const params = new URLSearchParams();
        inputs.forEach(input => params.set(input.name, input.value));
        try {
            const response = await fetch(@json(route('tenant.expenses.prepaid-preview')) + '?' + params, {headers: {'Accept': 'application/json'}});
            const data = await response.json();
            if (requestRevision !== revision) return;
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(' ') || data.message);
            const body = result.querySelector('tbody');
            body.replaceChildren();
            data.forEach(row => {
                const tr = document.createElement('tr');
                [row.starts_on + ' — ' + row.ends_on, row.recognition_date, Number(row.amount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})].forEach((value, index) => {
                    const td = document.createElement('td'); td.textContent = value;
                    if (index === 2) td.className = 'text-end';
                    tr.append(td);
                });
                body.append(tr);
            });
            result.hidden = false;
        } catch (failure) {
            if (requestRevision === revision) error.textContent = failure.message || @json(__('prepaid.preview_error'));
        } finally { button.disabled = false; }
    });
    update();
});
</script>
@endpush
@endif
