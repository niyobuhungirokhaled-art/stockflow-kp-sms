@if($expenseAccounting)
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <label for="expenseAccount" class="form-label fw-bold">{{ __('accounting.expense_account') }} <span class="text-danger">*</span></label>
            <select id="expenseAccount" name="accounting_account_id" class="form-select @error('accounting_account_id') is-invalid @enderror" required>
                @foreach($expenseAccounts as $account)
                    <option value="{{ $account->id }}" @selected(old('accounting_account_id', $expense->accounting_account_id ?? $mapped['operating_expenses']?->id) == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                @endforeach
            </select>
            @error('accounting_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label for="expensePaymentAccount" class="form-label fw-bold">{{ __('accounting.expense_payment_account') }} <span class="text-danger">*</span></label>
            <select id="expensePaymentAccount" name="payment_account_id" class="form-select @error('payment_account_id') is-invalid @enderror" required>
                <option value="" disabled @selected(!old('payment_account_id', $expense->payment_account_id ?? null))>{{ __('accounting.select_account') }}</option>
                @foreach($paymentAccounts as $account)
                    <option value="{{ $account->id }}" data-branches="{{ implode(',', $account->allowed_branch_ids) }}" @selected(old('payment_account_id', $expense->payment_account_id ?? $mapped['payment_cash']?->id) == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
                @endforeach
            </select>
            <div id="noPaymentAccountAlert" class="alert alert-warning py-2 px-3 mt-2 small d-none" role="alert">
                <i class="fas fa-exclamation-triangle me-1"></i>
                <span>{{ __('accounting.sharing_no_accounts') }}</span>
                @if(Route::has('tenant.accounting.cash-bank.index'))
                    <a href="{{ route('tenant.accounting.cash-bank.index') }}" class="alert-link ms-1 fw-bold">{{ __('accounting.sharing_configure_accounts') }}</a>
                @endif
            </div>
            @error('payment_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
@endif

@if($expenseAccounting)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const branch = document.querySelector('[name="branch_id"]');
    const account = document.getElementById('expensePaymentAccount');
    const alertBox = document.getElementById('noPaymentAccountAlert');
    if (!account) return;
    function filterAccounts() {
        const branchVal = String((branch ? branch.value : '') || '').trim();
        let hasValid = false;
        for (const option of account.options) {
            if (!option.value) continue;
            const raw = option.dataset.branches || '';
            const branches = raw ? raw.split(',').map(s => s.trim()).filter(Boolean) : [];
            const matches = !branchVal || branches.length === 0 || branches.includes(branchVal);
            option.hidden = !matches;
            option.disabled = !matches;
            if (matches) hasValid = true;
        }
        if (alertBox) {
            alertBox.classList.toggle('d-none', hasValid);
        }
        if (!account.selectedOptions[0] || account.selectedOptions[0].disabled || account.selectedOptions[0].hidden) {
            const firstValid = Array.from(account.options).find(option => option.value && !option.disabled && !option.hidden);
            account.value = firstValid ? firstValid.value : '';
        }
    }
    if (branch) {
        branch.addEventListener('change', filterAccounts);
    }
    filterAccounts();
});
</script>
@endpush
@endif
