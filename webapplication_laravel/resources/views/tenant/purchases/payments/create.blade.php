@extends('layouts.business')

@section('title', __('messages.record_payment') . ' - ' . $purchase->purchase_no)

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
        max-width: 1200px;
        margin: 0 auto;
        padding-bottom: 30px;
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

    .payment-history-table th {
        color: var(--payment-text-muted);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .payment-history-table td {
        font-size: 0.88rem;
        vertical-align: middle;
    }

    .payment-progress {
        background: #e2e8f0;
        border-radius: 999px;
        height: 8px;
        overflow: hidden;
    }

    .payment-progress-fill {
        background: linear-gradient(90deg, var(--payment-success), #22c55e);
        border-radius: 999px;
        height: 100%;
    }

    .current-balance-box { background:#fff1f2; color:#be123c; }
    .payment-preview { background:#f0f7ff; border:1px solid #dbeafe; padding:14px 16px; border-radius:10px; }
    html[data-bs-theme="dark"] .payment-container {
        --payment-text-dark:#e2e8f0;
        --payment-text-muted:#9eb1cc;
        --payment-border-color:#25334d;
    }
    html[data-bs-theme="dark"] .payment-container .payment-card,
    html[data-bs-theme="dark"] .payment-container .payment-card-header { background:#0c162b; }
    html[data-bs-theme="dark"] .payment-container .text-dark { color:#e2e8f0 !important; }
    html[data-bs-theme="dark"] .payment-container .text-muted { color:#9eb1cc !important; }
    html[data-bs-theme="dark"] .payment-container .text-primary { color:#83b3ff !important; }
    html[data-bs-theme="dark"] .payment-container .text-success { color:#6ee7b7 !important; }
    html[data-bs-theme="dark"] .payment-container .text-danger { color:#fda4af !important; }
    html[data-bs-theme="dark"] .payment-container .current-balance-box { background:#301725; color:#fda4af; }
    html[data-bs-theme="dark"] .payment-container .payment-preview { background:#111f38; border-color:#2a4166; }
    html[data-bs-theme="dark"] .payment-container .form-control,
    html[data-bs-theme="dark"] .payment-container .form-select,
    html[data-bs-theme="dark"] .payment-container .input-group-text,
    html[data-bs-theme="dark"] .payment-container .btn-outline-secondary,
    html[data-bs-theme="dark"] .payment-container .bg-light { background:#111c32 !important; color:#e2e8f0 !important; border-color:#30415c !important; }
    html[data-bs-theme="dark"] .payment-container .payment-progress { background:#263650; }
    html[data-bs-theme="dark"] .payment-container .payment-history-table { --bs-table-bg:transparent; --bs-table-color:#e2e8f0; --bs-table-border-color:#25334d; }
</style>

<div class="payment-container">
    @if($errors->any())
        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
    <!-- Breadcrumbs & Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small text-muted">
                    <li class="breadcrumb-item"><a href="{{ route('tenant.purchases.index') }}" class="text-decoration-none">Purchases</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('tenant.purchases.show', $purchase->id) }}" class="text-decoration-none">Purchase {{ $purchase->purchase_no }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Record Payment</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('tenant.purchases.show', $purchase->id) }}" class="btn btn-outline-secondary btn-sm rounded-circle d-flex align-items-center justify-content-center border-secondary-subtle" style="width: 32px; height: 32px; background: #fff;">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h3 class="fw-extrabold text-dark mb-0" style="letter-spacing: -0.5px;">Record Purchase Payment</h3>
            </div>
        </div>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 11px;">
            <i class="bi bi-calendar3"></i> {{ $purchase->purchase_date->format('d M Y') }}
        </span>
    </div>

    <div class="row">
        <!-- Left Side: Purchase Info & Financial Summary -->
        <div class="col-lg-5">
            <!-- Purchase Information -->
            <div class="payment-card">
                <div class="payment-card-header">
                    <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">
                        <i class="bi bi-info-circle text-primary"></i> Purchase Info
                    </h5>
                </div>
                <div class="payment-card-body">
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-receipt"></i> Purchase Number</span>
                        <span class="detail-value text-primary">{{ $purchase->purchase_no }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-truck"></i> Supplier</span>
                        <span class="detail-value">{{ $purchase->supplier->name ?? 'N/A' }}</span>
                    </div>
                    <div class="detail-row mb-0">
                        <span class="detail-label"><i class="bi bi-buildings"></i> Branch</span>
                        <span class="detail-value">{{ $purchase->branch->name }}</span>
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
                    @php
                        $paidPercentage = $purchase->total > 0 ? min(100, round(($purchase->paid_amount / $purchase->total) * 100, 1)) : 0;
                    @endphp
                    <div class="financial-line">
                        <span class="text-muted">Grand Total</span>
                        <span class="fw-bold text-dark">{{ number_format($purchase->total, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                    </div>
                    <div class="financial-line">
                        <span class="text-muted">Paid Amount</span>
                        <span class="text-success fw-bold">{{ number_format($purchase->paid_amount, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small fw-semibold">Payment Progress</span>
                            <span class="text-success fw-bold small">{{ number_format($paidPercentage, 1) }}%</span>
                        </div>
                        <div class="payment-progress">
                            <div class="payment-progress-fill" style="width: {{ $paidPercentage }}%;"></div>
                        </div>
                    </div>
                    
                    <hr class="my-3" style="border-style: dashed;">

                    <div class="d-flex justify-content-between align-items-center gap-3 p-3 rounded-3 current-balance-box">
                        <span class="fw-bold">{{ __('messages.purchase_current_balance') }}</span>
                        <span id="balance-due-display" class="fw-extrabold fs-5" data-initial-due="{{ $purchase->due_amount }}">{{ number_format($purchase->due_amount, 2) }} {{ business_setting('currency', 'TZS') }}</span>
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
                    <form action="{{ route('tenant.purchases.payments.store', $purchase->id) }}" method="POST">
                        @csrf
                        <div class="row g-4">
                            <div class="col-md-12">
                                <label class="form-label fw-bold text-dark small">Payment Amount</label>
                                <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                                    <span class="input-group-text bg-light border-end-0 text-primary fw-extrabold" style="font-size: 16px;">{{ business_setting('currency', 'TZS') }}</span>
                                    <input type="text" id="amount" name="amount" class="form-control border-start-0 fw-extrabold text-primary text-end"
                                        style="font-size: 20px;"
                                        inputmode="decimal"
                                        value="{{ old('amount', number_format($purchase->due_amount, 2, '.', '')) }}"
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

                            <div class="col-12">
                                <div class="payment-preview" aria-live="polite">
                                    <div class="d-flex justify-content-between align-items-center gap-3">
                                        <span class="small fw-semibold">{{ __('messages.purchase_after_payment') }}</span>
                                        <strong id="remaining-after-payment"></strong>
                                    </div>
                                    <div class="small text-muted mt-1">{{ __('messages.purchase_payment_preview_hint') }}</div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small">Payment Date</label>
                                <input type="date" name="paid_at" class="form-control rounded-3" value="{{ old('paid_at', now()->toDateString()) }}" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small">Payment Method</label>
                                <select name="method" class="form-select rounded-3" required>
                                    <option value="cash" @selected(old('method', 'cash') === 'cash')>{{ __('messages.cash') }}</option>
                                    <option value="bank" @selected(old('method', 'cash') === 'bank')>{{ __('messages.bank') }}</option>
                                    <option value="mobile_money" @selected(old('method', 'cash') === 'mobile_money')>{{ __('messages.mobile_money') }}</option>
                                    <option value="cheque" @selected(old('method', 'cash') === 'cheque')>{{ __('messages.cheque') }}</option>
                                </select>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-dark small">Reference (Optional)</label>
                                <input type="text" name="reference" value="{{ old('reference') }}" class="form-control rounded-3" placeholder="Enter bank reference or mobile transaction ID">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-dark small">Note (Optional)</label>
                                <textarea name="note" class="form-control rounded-3" rows="3" placeholder="Write any internal note regarding this payment...">{{ old('note') }}</textarea>
                            </div>
                        </div>

                        <div class="mt-5 d-flex gap-3">
                            <button type="submit" id="save-payment" class="btn btn-primary px-4 py-2.5 fw-bold rounded-3 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle"></i> Save Payment
                            </button>
                            <a href="{{ route('tenant.purchases.show', $purchase->id) }}" class="btn btn-outline-secondary px-4 py-2.5 fw-semibold rounded-3 border-secondary-subtle text-dark">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="payment-card">
        <div class="payment-card-header">
            <div>
                <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">
                    <i class="bi bi-clock-history text-primary"></i> Supplier Payment Transactions
                </h5>
                <small class="text-muted">Payment history for this supplier purchase invoice.</small>
            </div>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-1">
                {{ $purchase->payments->count() }} records
            </span>
        </div>
        <div class="payment-card-body p-0">
            <div class="table-responsive">
                <table class="table payment-history-table align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4 py-3">Paid Date</th>
                            <th class="py-3">Amount</th>
                            <th class="py-3">Paid %</th>
                            <th class="py-3">Method</th>
                            <th class="py-3">Reference</th>
                            <th class="py-3">Entered By</th>
                            <th class="pe-4 py-3">Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $runningPaid = 0;
                            $paymentProgressRows = $purchase->payments
                                ->sortBy('paid_at')
                                ->values()
                                ->map(function ($payment) use (&$runningPaid, $purchase) {
                                    $runningPaid += (float) $payment->amount;
                                    $payment->paid_percentage_after = $purchase->total > 0
                                        ? min(100, round(($runningPaid / $purchase->total) * 100, 1))
                                        : 0;

                                    return $payment;
                                })
                                ->sortByDesc('paid_at');
                        @endphp
                        @forelse($paymentProgressRows as $payment)
                            <tr>
                                <td class="ps-4 fw-semibold text-dark">{{ $payment->paid_at->format('d M Y H:i') }}</td>
                                <td class="fw-bold text-success">{{ business_setting('currency', 'TZS') }} {{ number_format($payment->amount, 2) }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="payment-progress flex-grow-1" style="min-width: 80px;">
                                            <div class="payment-progress-fill" style="width: {{ $payment->paid_percentage_after }}%;"></div>
                                        </div>
                                        <span class="fw-bold text-success small">{{ number_format($payment->paid_percentage_after, 1) }}%</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1 text-uppercase fw-semibold" style="font-size: 11px;">
                                        {{ str_replace('_', ' ', $payment->method) }}
                                    </span>
                                </td>
                                <td>{{ $payment->reference ?? '-' }}</td>
                                <td>{{ $payment->receiver->name ?? 'System' }}</td>
                                <td class="pe-4 text-muted">{{ $payment->note ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted small">
                                    No supplier payments have been recorded for this purchase yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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
        const remainingDisplay = document.getElementById('remaining-after-payment');
        const saveButton = document.getElementById('save-payment');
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

            const validAmount = Number.isFinite(numValue) && numValue > 0 && numValue <= initialDue;
            saveButton.disabled = !validAmount;
            amountInput.setCustomValidity(validAmount ? '' : (numValue > initialDue
                ? @json(__('messages.purchase_payment_exceeds_due'))
                : @json(__('messages.purchase_payment_positive'))));
            remainingDisplay.textContent = validAmount
                ? formatter.format(Math.max(0, initialDue - numValue)) + ' ' + currency
                : '—';
            remainingDisplay.classList.toggle('text-success', validAmount && numValue === initialDue);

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
