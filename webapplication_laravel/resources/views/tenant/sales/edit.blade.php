@extends('layouts.business')
@section('title', __('messages.sale_edit_title').' · '.$sale->sale_no)
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 mb-1">{{ __('messages.sale_edit_title') }} · {{ $sale->sale_no }}</h1><p class="text-body-secondary mb-0">{{ $sale->sale_date->format('d/m/Y') }} · {{ $sale->branch?->name }}</p></div>
        <a href="{{ route('tenant.sales.show', $sale) }}" class="btn btn-outline-secondary">{{ __('messages.sale_edit_back') }}</a>
    </div>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <p class="text-body-secondary">{{ __('messages.sale_edit_hint') }}</p>
    <form method="POST" action="{{ route('tenant.sales.update', $sale) }}">
        @csrf @method('PUT')
        <input type="hidden" name="version" value="{{ $version }}">
        <div class="row g-4">
            <div class="col-12 col-xl-8">
                <div class="card shadow-sm mb-4"><div class="card-body">
                    <label for="sale-date" class="form-label">{{ __('messages.sale_date') }}</label>
                    <input required type="date" id="sale-date" name="sale_date" value="{{ old('sale_date', $sale->sale_date->format('Y-m-d')) }}" class="form-control mb-3">
                    <label for="customer-id" class="form-label">{{ __('messages.sale_edit_customer') }}</label>
                    <select id="customer-id" name="customer_id" class="form-select"><option value="">{{ __('messages.sale_edit_walk_in') }}</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id', $sale->customer_id) == $customer->id)>{{ $customer->name }}</option>@endforeach</select>
                    <label for="sale-note" class="form-label mt-3">{{ __('messages.sale_edit_note') }}</label>
                    <textarea id="sale-note" name="note" rows="3" maxlength="5000" class="form-control">{{ old('note', $sale->note) }}</textarea>
                </div></div>
                <div class="card shadow-sm"><div class="card-body">
                    <h2 class="h5">{{ __('messages.sale_edit_items') }}</h2>
                    <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>{{ __('messages.sale_edit_item') }}</th><th class="text-end">{{ __('messages.sale_edit_quantity') }}</th><th class="text-end">{{ __('messages.sale_edit_subtotal') }}</th></tr></thead><tbody>
                        @foreach($sale->items as $item)<tr><td>{{ $item->product?->name ?? $item->service?->name ?? '—' }}</td><td class="text-end">{{ number_format($item->quantity, 3) }}</td><td class="text-end">{{ number_format($item->subtotal, 2) }}</td></tr>@endforeach
                    </tbody></table></div>
                </div></div>
            </div>
            <div class="col-12 col-xl-4"><div class="card shadow-sm"><div class="card-body">
                <h2 class="h5 mb-3">{{ __('messages.sale_edit_totals') }} ({{ business_setting('currency', 'TZS') }})</h2>
                <div class="d-flex justify-content-between mb-3"><span>{{ __('messages.sale_edit_subtotal') }}</span><strong>{{ number_format($sale->subtotal, 2) }}</strong></div>
                @foreach(['discount' => 'sale_edit_discount', 'tax' => 'sale_edit_tax', 'additional_charges' => 'sale_edit_charges', 'round_off' => 'sale_edit_rounding'] as $field => $label)
                    <div class="mb-3"><label for="edit-{{ $field }}" class="form-label">{{ __('messages.'.$label) }}</label><input required type="number" step="0.01" @if($field !== 'round_off') min="0" @endif @if($field === 'discount') max="{{ $sale->subtotal }}" @endif id="edit-{{ $field }}" name="{{ $field }}" value="{{ old($field, $sale->$field ?? 0) }}" class="form-control sale-total-input"></div>
                @endforeach
                <div id="sale-totals-preview" data-subtotal="{{ $sale->subtotal }}" data-paid="{{ $sale->paid_amount }}" class="border-top pt-3" aria-live="polite">
                    <div class="d-flex justify-content-between mb-2"><span>{{ __('messages.sale_edit_total') }}</span><strong id="edit-total">{{ number_format($sale->total, 2) }}</strong></div>
                    <div class="d-flex justify-content-between mb-2"><span>{{ __('messages.sale_edit_paid') }}</span><strong>{{ number_format($sale->paid_amount, 2) }}</strong></div>
                    <div class="d-flex justify-content-between mb-3"><span>{{ __('messages.sale_edit_due') }}</span><strong id="edit-due">{{ number_format($sale->due_amount, 2) }}</strong></div>
                </div>
                <div id="edit-refund-panel" class="alert alert-warning" @if(!$errors->has('record_refund')) hidden @endif>
                    <p class="mb-2">{{ __('messages.sale_edit_refund_difference') }}: <strong id="edit-refund-amount">0.00</strong></p>
                    <div class="form-check mb-2"><input type="checkbox" name="record_refund" value="1" id="record-refund" class="form-check-input" @checked(old('record_refund'))><label for="record-refund" class="form-check-label">{{ __('messages.sale_edit_confirm_refund') }}</label></div>
                    <label for="refund-method" class="form-label">{{ __('messages.sale_edit_refund_method') }}</label>
                    <select id="refund-method" name="refund_method" class="form-select"><option value="">—</option>@foreach(['cash', 'bank_transfer', 'mobile_money'] as $method)<option value="{{ $method }}" @selected(old('refund_method') === $method)>{{ __('messages.sale_edit_refund_'.$method) }}</option>@endforeach</select>
                </div>
                <button type="submit" class="btn btn-primary w-100">{{ __('messages.sale_edit_save') }}</button>
            </div></div></div>
        </div>
    </form>
</div>
<script>
(() => {
    const preview = document.getElementById('sale-totals-preview');
    const cents = value => Math.round(Number(value || 0) * 100);
    const format = value => (value / 100).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const update = () => {
        const amount = field => cents(document.getElementById('edit-' + field).value);
        const total = cents(preview.dataset.subtotal) - amount('discount') + amount('tax') + amount('additional_charges') + amount('round_off');
        document.getElementById('edit-total').textContent = format(total);
        const refund = Math.max(0, cents(preview.dataset.paid) - total);
        document.getElementById('edit-due').textContent = format(Math.max(0, total - cents(preview.dataset.paid)));
        document.getElementById('edit-refund-panel').hidden = refund === 0;
        document.getElementById('edit-refund-amount').textContent = format(refund);
        document.getElementById('record-refund').required = refund > 0;
        document.getElementById('refund-method').required = refund > 0;
    };
    document.querySelectorAll('.sale-total-input').forEach(input => input.addEventListener('input', update));
    update();
})();
</script>
@endsection
