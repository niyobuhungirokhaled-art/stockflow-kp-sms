@extends('layouts.business')

@section('title', __('messages.record_payment') . ' - ' . $sale->sale_no)

@section('content')
<style>
    :root {
        --payment-primary: #1264f4;
        --payment-success: #08a66c;
        --payment-warning: #fd7e14;
        --payment-danger: #ef3340;
        --payment-text-dark: #101828;
        --payment-text-muted: #667085;
        --payment-border-color: #e6ebf2;
    }

    .payment-container {
        width: 100%;
        max-width: 100%;
        margin: 0;
        padding-bottom: 84px;
    }

    .balance-due-box {
        background-color: #fcf2f2;
        border: 1px solid #fecaca;
    }

    html[data-bs-theme="dark"] {
        --payment-text-dark: #f8fafc;
        --payment-text-muted: #94a3b8;
        --payment-border-color: #2e3d60;
    }

    html[data-bs-theme="dark"] .payment-card,
    html[data-bs-theme="dark"] .payment-card-header {
        background-color: #1e293b !important;
        border-color: #2e3d60 !important;
    }

    html[data-bs-theme="dark"] .text-dark {
        color: #f8fafc !important;
    }

    html[data-bs-theme="dark"] .bg-light,
    html[data-bs-theme="dark"] .input-group-text {
        background-color: #151c2f !important;
        border-color: #2e3d60 !important;
    }

    html[data-bs-theme="dark"] .balance-due-box {
        background-color: rgba(239, 51, 64, 0.16) !important;
        border-color: rgba(239, 51, 64, 0.35) !important;
    }

    html[data-bs-theme="dark"] .balance-due-box .text-danger {
        color: #fda4af !important;
    }

    .payment-card {
        background: #ffffff;
        border: 1px solid var(--payment-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        margin-bottom: 24px;
        overflow: hidden;
    }

    .payment-card-header {
        padding: 20px 24px;
        background: #ffffff;
        border-bottom: 1px solid var(--payment-border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .payment-card-body {
        padding: 24px;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 14px;
        font-size: 0.9rem;
    }

    .detail-label {
        color: var(--payment-text-muted);
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .detail-value {
        color: var(--payment-text-dark);
        font-weight: 600;
    }

    .financial-line {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        font-size: 0.9rem;
    }
</style>

<div class="payment-container">
    <!-- Breadcrumbs & Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small text-muted">
                    <li class="breadcrumb-item"><a href="{{ route('tenant.sales.index') }}" class="text-decoration-none">Sales</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('tenant.sales.show', $sale->id) }}" class="text-decoration-none">Invoice {{ $sale->sale_no }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Record Payment</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('tenant.sales.show', $sale->id) }}" class="btn btn-outline-secondary btn-sm rounded-circle d-flex align-items-center justify-content-center border-secondary-subtle" style="width: 32px; height: 32px; background: #fff;">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h3 class="fw-extrabold text-dark mb-0" style="letter-spacing: -0.5px;">Record Payment</h3>
            </div>
        </div>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 11px;">
            <i class="bi bi-calendar3"></i> {{ $sale->sale_date->format('d M Y') }}
        </span>
    </div>

    <div class="row">
        <!-- Left Side: Sale Info & Financial Summary -->
        <div class="col-lg-5">
            <!-- Sale Information -->
            <div class="payment-card">
                <div class="payment-card-header">
                    <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">
                        <i class="bi bi-info-circle text-primary"></i> Sale Info
                    </h5>
                </div>
                <div class="payment-card-body">
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-receipt"></i> Invoice Number</span>
                        <span class="detail-value text-primary">{{ $sale->sale_no }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-person"></i> Customer</span>
                        <span class="detail-value">{{ $sale->customer->name ?? __('messages.walk_in_customer') }}</span>
                    </div>
                    <div class="detail-row mb-0">
                        <span class="detail-label"><i class="bi bi-buildings"></i> Branch</span>
                        <span class="detail-value">{{ $sale->branch->name }}</span>
                    </div>
                </div>
            </div>

            <!-- Financial Summary -->
            <div class="payment-card">
                <div class="payment-card-header">
                    <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">
                        <i class="bi bi-pie-chart text-primary"></i> Financial Summary
                    </h5>
                </div>
                <div class="payment-card-body">
                    <div class="financial-line">
                        <span class="text-muted">Grand Total</span>
                        <span class="fw-bold text-dark">{{ number_format($sale->total, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                    </div>
                    <div class="financial-line">
                        <span class="text-muted">Paid Amount</span>
                        <span class="text-success fw-bold">{{ number_format($sale->paid_amount, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                    </div>
                    
                    <hr class="my-3" style="border-style: dashed;">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 rounded-3 balance-due-box">
                        <span class="fw-bold text-danger">Balance Due</span>
                        <span id="balance-due-display" class="fw-extrabold text-danger fs-5" data-initial-due="{{ $sale->due_amount }}">{{ number_format($sale->due_amount, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Record Payment Form -->
        <div class="col-lg-7">
            <div class="payment-card">
                <div class="payment-card-header">
                    <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">
                        <i class="bi bi-wallet2 text-primary"></i> Payment Details
                    </h5>
                </div>
                <div class="payment-card-body">
                    <form action="{{ route('tenant.sales.payments.store', $sale->id) }}" method="POST">
                        @csrf
                        <div class="row g-4">
                            <div class="col-md-12">
                                <label class="form-label fw-bold text-dark small">Payment Amount</label>
                                <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                                    <span class="input-group-text bg-light border-end-0 text-primary fw-extrabold" style="font-size: 16px;">{{ business_setting('currency', 'TZS') }}</span>
                                    <input type="text" id="amount" name="amount" class="form-control border-start-0 fw-extrabold text-primary text-end"
                                        style="font-size: 20px;"
                                        inputmode="decimal"
                                        value="{{ number_format($sale->due_amount, 2, '.', '') }}"
                                        required autofocus>
                                </div>
                                <div class="form-text text-muted d-flex justify-content-between align-items-center mt-2 small">
                                    <span><i class="bi bi-info-circle me-1"></i> Amount cannot exceed balance due</span>
                                    <span id="amount-formatted-preview" class="fw-bold text-primary"></span>
                                </div>
                                <div id="amount-warning" class="alert alert-danger border-0 small mt-2 d-none py-2 px-3 rounded-3">
                                    <i class="bi bi-exclamation-triangle me-2"></i> Amount cannot exceed remaining balance
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small">Payment Date</label>
                                <input type="date" name="paid_at" class="form-control rounded-3" value="{{ now()->toDateString() }}" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small">Payment Method</label>
                                <select name="method" class="form-select rounded-3" required>
                                    <option value="cash" @selected(old('method') === 'cash')>{{ __('messages.cash') }}</option>
                                    <option value="bank" @selected(old('method') === 'bank')>{{ __('messages.bank') }}</option>
                                    <option value="mobile_money" @selected(old('method') === 'mobile_money')>{{ __('messages.mobile_money') }}</option>
                                    <option value="cheque" @selected(old('method') === 'cheque')>{{ __('messages.cheque') }}</option>
                                </select>
                            </div>

                            @if($isEnterprise ?? false)
                            <div class="col-md-12">
                                <label for="deposit_account_id" class="form-label fw-semibold text-dark small">
                                    Deposit To Account @if(($receivingAccounts ?? collect())->isNotEmpty())<span class="text-danger">*</span>@endif
                                </label>
                                @if(($receivingAccounts ?? collect())->isNotEmpty())
                                    <select id="deposit_account_id" name="deposit_account_id" class="form-select rounded-3 @error('deposit_account_id') is-invalid @enderror" required>
                                        <option value="">Select account where money will be deposited...</option>
                                        @foreach($receivingAccounts as $account)
                                            <option value="{{ $account->id }}" @selected((string) old('deposit_account_id') === (string) $account->id)>
                                                {{ $account->code ? $account->code . ' — ' : '' }}{{ $account->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('deposit_account_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text text-muted small mt-1">
                                        <i class="bi bi-bank me-1"></i> Enterprise accounting: choose the cash, bank, or mobile money account receiving this deposit.
                                    </div>
                                @else
                                    <div class="alert alert-warning border-0 small py-2 px-3 rounded-3 mb-0">
                                        <i class="bi bi-info-circle me-1"></i> No branch receiving accounts configured yet; default accounting mapping will be used.
                                    </div>
                                @endif
                            </div>
                            @endif

                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-dark small">Reference (Optional)</label>
                                <input type="text" name="reference" class="form-control rounded-3" placeholder="Enter bank reference or mobile transaction ID">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-dark small">Note (Optional)</label>
                                <textarea name="note" class="form-control rounded-3" rows="3" placeholder="Write any internal note regarding this payment..."></textarea>
                            </div>
                        </div>

                        <div class="mt-5 d-flex gap-3">
                            <button type="submit" class="btn btn-primary px-4 py-2.5 fw-bold rounded-3 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle"></i> Save Payment
                            </button>
                            <a href="{{ route('tenant.sales.show', $sale->id) }}" class="btn btn-outline-secondary px-4 py-2.5 fw-semibold rounded-3 border-secondary-subtle text-dark">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const amountInput = document.getElementById('amount');
        const balanceDisplay = document.getElementById('balance-due-display');
        const previewDisplay = document.getElementById('amount-formatted-preview');
        const initialDue = parseFloat(balanceDisplay.dataset.initialDue);
        const currency = "{{ business_setting('currency', 'TZS') }}";

        const formatter = new Intl.NumberFormat('en-TZ', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        function updateDisplay(value) {
            const cleanValue = value.replace(/,/g, '');
            const numValue = parseFloat(cleanValue) || 0;
            const warningAlert = document.getElementById('amount-warning');

            if (numValue > initialDue) {
                if (warningAlert) warningAlert.classList.remove('d-none');
                amountInput.classList.add('is-invalid', 'text-danger');
                amountInput.classList.remove('text-primary');
            } else {
                if (warningAlert) warningAlert.classList.add('d-none');
                amountInput.classList.remove('is-invalid', 'text-danger');
                amountInput.classList.add('text-primary');
            }

            if (numValue > 0) {
                previewDisplay.textContent = formatter.format(numValue) + ' ' + currency;
            } else {
                previewDisplay.textContent = '';
            }

            const remaining = Math.max(0, initialDue - numValue);
            balanceDisplay.textContent = formatter.format(remaining) + ' ' + currency;

            if (remaining <= 0) {
                balanceDisplay.classList.remove('text-danger');
                balanceDisplay.classList.add('text-success');
            } else {
                balanceDisplay.classList.remove('text-success');
                balanceDisplay.classList.add('text-danger');
            }
        }

        amountInput.addEventListener('input', function(e) {
            let value = this.value.replace(/[^\d.]/g, '');
            const parts = value.split('.');
            if (parts.length > 2) value = parts[0] + '.' + parts.slice(1).join('');

            if (value) {
                const cursorPosition = this.selectionStart;
                const oldLength = this.value.length;

                const [integerPart, decimalPart] = value.split('.');
                let formattedValue = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                if (decimalPart !== undefined) formattedValue += "." + decimalPart;

                this.value = formattedValue;
                const newLength = this.value.length;
                this.setSelectionRange(cursorPosition + (newLength - oldLength), cursorPosition + (newLength - oldLength));
            } else {
                this.value = '';
            }

            updateDisplay(this.value);
        });

        const form = amountInput.closest('form');
        form.addEventListener('submit', function() {
            amountInput.value = amountInput.value.replace(/,/g, '');
        });

        updateDisplay(amountInput.value);
    });
</script>
@endpush
@endsection