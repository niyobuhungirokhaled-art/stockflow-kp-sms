@php($enterprisePayment = $isEnterprise ?? app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(auth()->user()))
<select name="method" id="{{ $paymentMethodId }}" class="form-select form-select-lg @error('method') is-invalid @enderror" required>
    <option value="" disabled @selected(!old('method'))>{{ __('service_request_show.select_payment_method') }}</option>
    <option value="cash" @selected(old('method') === 'cash')>{{ __('messages.sale_edit_refund_cash') }}</option>
    <option value="bank_transfer" @selected(old('method') === 'bank_transfer')>{{ __('messages.sale_edit_refund_bank_transfer') }}</option>
    <option value="mobile_money" @selected(old('method') === 'mobile_money')>{{ __('messages.sale_edit_refund_mobile_money') }}</option>
    @unless($enterprisePayment)
        <option value="card" @selected(old('method') === 'card')>Card</option>
        <option value="cheque" @selected(old('method') === 'cheque')>Cheque</option>
    @endunless
</select>
@error('method')<div class="invalid-feedback">{{ $message }}</div>@enderror
@if($enterprisePayment)
    <div class="form-text">{{ __('service_request_show.enterprise_payment_help') }}</div>
@endif
