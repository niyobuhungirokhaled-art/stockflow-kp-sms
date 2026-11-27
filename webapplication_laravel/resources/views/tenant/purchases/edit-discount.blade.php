@extends('layouts.business')
@section('title', 'Edit Purchase — ' . $purchase->purchase_no)
@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
        <div>
            <h1 class="h4 mb-1">Edit Purchase — {{ $purchase->purchase_no }}</h1>
            <p class="text-muted small mb-0">Update supplier details below. Product items, quantities, and prices cannot be changed on an active purchase.</p>
        </div>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('tenant.purchases.show', $purchase) }}">
            <i class="bi bi-arrow-left me-1"></i>Back to Purchase
        </a>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="card mb-3">
        <div class="card-header bg-transparent fw-semibold">Supplier Information</div>
        <div class="card-body">
            <form method="POST" action="{{ route('tenant.purchases.update', $purchase) }}">
                @csrf @method('PUT')
                <input type="hidden" name="action" value="update_supplier">
                <div class="mb-3">
                    <label for="purchase-supplier" class="form-label">{{ __('messages.supplier') }}</label>
                    <select id="purchase-supplier" name="supplier_id" class="form-select select2-purchase-supplier">
                        <option value="">Walk-in / No Supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(old('supplier_id', $purchase->supplier_id) == $supplier->id)>
                                {{ $supplier->name }}{{ $supplier->phone ? ' · ' . $supplier->phone : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Save Supplier</button>
            </form>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-transparent fw-semibold d-flex justify-content-between align-items-center">
            <span>Products (Locked)</span>
            <span class="badge bg-secondary-subtle text-secondary">Read-only</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Product</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Buy Price</th>
                        <th class="text-end pe-3">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchase->items as $item)
                    <tr>
                        <td class="ps-3">{{ $item->product?->name ?? 'Product #' . $item->product_id }}</td>
                        <td class="text-end">{{ format_quantity($item->quantity) }}</td>
                        <td class="text-end">{{ number_format($item->buy_price, 2) }}</td>
                        <td class="text-end pe-3">{{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if(!empty($canEditDiscount))
    <div class="card"><div class="card-header bg-transparent fw-semibold">{{ __('accounting.purchase_edit_discount') }}</div><div class="card-body">
        <p class="text-muted small">{{ __('accounting.purchase_discount_hint') }}</p>
        <dl class="row">
            <dt class="col-6">{{ __('messages.subtotal') }}</dt><dd class="col-6 text-end">{{ number_format($purchase->subtotal, 2) }}</dd>
            <dt class="col-6">{{ __('messages.total') }}</dt><dd class="col-6 text-end">{{ number_format($purchase->total, 2) }}</dd>
            <dt class="col-6">{{ __('messages.paid') }}</dt><dd class="col-6 text-end">{{ number_format($purchase->paid_amount, 2) }}</dd>
        </dl>
        <form method="POST" action="{{ route('tenant.purchases.update', $purchase) }}">
            @csrf @method('PUT')
            <input type="hidden" name="expected_discount" value="{{ old('expected_discount', $purchase->discount) }}">
            <input type="hidden" name="expected_total" value="{{ old('expected_total', $purchase->total) }}">
            <div class="mb-3">
                <label for="purchase-discount" class="form-label">{{ __('messages.discount') }} ({{ business_setting('currency', 'TZS') }})</label>
                <input type="number" id="purchase-discount" name="discount" min="0" max="{{ $purchase->subtotal }}" step="0.01" value="{{ old('discount', $purchase->discount) }}" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="discount-date" class="form-label">{{ __('accounting.entry_date') }}</label>
                <input type="date" id="discount-date" name="entry_date" min="{{ $purchase->purchase_date->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ old('entry_date', now()->toDateString()) }}" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="discount-reason" class="form-label">{{ __('accounting.reason') }}</label>
                <textarea id="discount-reason" name="reason" maxlength="1000" class="form-control" required>{{ old('reason') }}</textarea>
            </div>
            <button class="btn btn-primary" type="submit">{{ __('accounting.purchase_save_discount') }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('tenant.purchases.show', $purchase) }}">{{ __('accounting.cancel') }}</a>
        </form>
    </div></div>
    @if($discountChanges->isNotEmpty())
    <div class="card mt-3"><div class="card-body">
        <h2 class="h6">{{ __('accounting.purchase_discount_history') }}</h2>
        @foreach($discountChanges as $change)
        <div class="border-bottom py-2">
            <strong>{{ $change->entry_date }} · {{ number_format($change->old_discount, 2) }} → {{ number_format($change->new_discount, 2) }}</strong>
            <div class="text-muted">{{ $change->reason }}</div>
        </div>
        @endforeach
    </div></div>
    @endif
    @endif
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && $.fn.select2) {
        $('#purchase-supplier').select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'Walk-in / No Supplier',
            allowClear: true
        });
    }
});
</script>
@endpush
