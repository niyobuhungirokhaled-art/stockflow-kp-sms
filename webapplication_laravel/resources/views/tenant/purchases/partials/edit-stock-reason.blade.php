@php($editingReason = (int) old('reason_adjustment_id') === $change->id)
<details class="mt-2" @if($editingReason && $errors->any()) open @endif>
    <summary class="text-primary">{{ __('batch_prices.edit_reason') }}</summary>
    <p class="small text-muted mt-2">{{ __('batch_prices.edit_reason_help') }}</p>
    <form method="POST" action="{{ route('tenant.purchases.batch-prices.stock-reason', ['batch' => $batch->id, 'adjustment' => $change->id]) }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="reason_adjustment_id" value="{{ $change->id }}">
        <input type="hidden" name="q" value="{{ $search }}">
        <input type="hidden" name="view" value="{{ $changedOnly ? 'changed' : 'search' }}">
        <input type="hidden" name="branch_id" value="{{ $branchId }}">
        <input type="hidden" name="expected_reason" value="{{ $change->reason }}">
        <label for="edit-reason-type-{{ $change->id }}" class="form-label small">{{ __('batch_prices.reason_type') }}</label>
        <select id="edit-reason-type-{{ $change->id }}" name="stock_reason_type" class="form-select form-select-sm mb-2" required>
            <option value="">{{ __('batch_prices.choose_reason_type') }}</option>
            @foreach(\App\Models\BatchStockAdjustment::REASON_TYPES as $reasonType => $reasonLabel)
                @if((float) $change->new_quantity < (float) $change->old_quantity || !in_array($reasonType, ['lost', 'damaged', 'theft'], true))
                    <option value="{{ $reasonType }}" @selected(($editingReason ? old('stock_reason_type') : $change->reason_type) === $reasonType)>{{ __('batch_prices.reason_types.'.$reasonType) }}</option>
                @endif
            @endforeach
        </select>
        <label for="edit-reason-details-{{ $change->id }}" class="form-label small">{{ __('batch_prices.reason') }}</label>
        <textarea id="edit-reason-details-{{ $change->id }}" name="stock_reason" class="form-control form-control-sm mb-2" maxlength="1000" required>{{ $editingReason ? old('stock_reason') : $change->reason_details }}</textarea>
        <button class="btn btn-primary btn-sm">{{ __('batch_prices.save_reason') }}</button>
    </form>
</details>
