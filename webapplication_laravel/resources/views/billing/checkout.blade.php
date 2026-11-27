@extends('layouts.business')

@section('title', 'Upgrade Plan')

@push('styles')
<style>
    .stripe-checkout-wrap {
        width: 100%;
    }
    .stripe-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
    }
    .stripe-section {
        padding-bottom: 1.75rem;
        margin-bottom: 1.75rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .stripe-section:last-of-type {
        border-bottom: none;
        padding-bottom: 0;
        margin-bottom: 0;
    }
    .stripe-section-title {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        margin-bottom: 1rem;
    }

    /* Billing cycle options */
    .plan-option-card {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        padding: 1.1rem 0.75rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.15s ease;
        background: #ffffff;
        min-height: 105px;
    }
    .plan-option-card:hover {
        border-color: #cbd5e1;
        background: #f8fafc;
    }
    .btn-check:checked + .plan-option-card {
        border-color: #4f46e5;
        background: #f5f3ff;
        box-shadow: 0 0 0 1px #4f46e5;
    }
    .plan-option-card .plan-label {
        font-size: 0.95rem;
        color: #0f172a;
    }
    .plan-option-card .plan-price {
        font-size: 1.15rem;
        color: #4f46e5;
        margin-top: 0.25rem;
    }

    /* Payment details block */
    .payment-details-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.35rem 1.75rem;
    }
    .detail-label {
        color: #64748b;
        font-weight: 600;
    }
    .detail-value {
        color: #0f172a;
    }
    .lipa-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 700;
        letter-spacing: 0.06em;
        color: #0f172a;
    }
    .btn-copy-clean {
        background: transparent;
        border: 1px solid #cbd5e1;
        color: #475569;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.3rem 0.75rem;
        border-radius: 6px;
        transition: all 0.15s ease;
    }
    .btn-copy-clean:hover {
        background: #ffffff;
        color: #0f172a;
        border-color: #94a3b8;
    }

    /* Step boxes */
    .step-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
    }
    .step-num {
        display: inline-flex;
        width: 24px;
        height: 24px;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #e0e7ff;
        color: #4338ca;
        font-size: 0.75rem;
        font-weight: 800;
    }

    .form-control-clean {
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        padding: 0.75rem 1rem;
        font-size: 0.95rem;
    }
    .form-control-clean:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
    }

    @media (min-width: 768px) {
        .border-start-md {
            border-left: 1px solid #e2e8f0;
            padding-left: 1.5rem;
        }
    }

    /* Dark Mode Overrides */
    html[data-bs-theme="dark"] .stripe-card {
        background: #0f172a !important;
        border-color: #1e293b !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3) !important;
    }
    html[data-bs-theme="dark"] .stripe-section {
        border-bottom-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .stripe-section-title {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .plan-option-card {
        background: #0f172a !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .plan-option-card:hover {
        background: #1e293b !important;
        border-color: #334155 !important;
    }
    html[data-bs-theme="dark"] .plan-option-card .plan-label {
        color: #f1f5f9 !important;
    }
    html[data-bs-theme="dark"] .btn-check:checked + .plan-option-card {
        background: #1e1b4b !important;
        border-color: #6366f1 !important;
        box-shadow: 0 0 0 1px #6366f1 !important;
    }
    html[data-bs-theme="dark"] .payment-details-box,
    html[data-bs-theme="dark"] .step-box {
        background: #1e293b !important;
        border-color: #334155 !important;
    }
    html[data-bs-theme="dark"] .detail-label {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .detail-value,
    html[data-bs-theme="dark"] .lipa-mono {
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .border-start-md {
        border-left-color: #334155 !important;
    }
    html[data-bs-theme="dark"] .step-num {
        background: rgba(99, 102, 241, 0.25) !important;
        color: #c7d2fe !important;
    }
    html[data-bs-theme="dark"] .step-box .text-muted {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .btn-copy-clean {
        border-color: #475569 !important;
        color: #cbd5e1 !important;
    }
    html[data-bs-theme="dark"] .btn-copy-clean:hover {
        background: #334155 !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .form-control-clean {
        background: #0f172a !important;
        border-color: #334155 !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .form-control-clean:focus {
        background: #0f172a !important;
        border-color: #6366f1 !important;
        color: #ffffff !important;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-4 mb-5">
    <div class="stripe-checkout-wrap">
        {{-- Header --}}
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Upgrade to {{ $plan->name }}</h4>
                <p class="text-muted small mb-0">Choose your billing cycle and complete payment to activate your subscription.</p>
            </div>
            <div>
                <a href="{{ route('billing.plans') }}" class="btn btn-outline-secondary btn-sm px-3 rounded-pill">
                    <i class="bi bi-arrow-left me-1"></i> Back to Plans
                </a>
            </div>
        </div>

        <div class="card stripe-card p-4 p-md-5">
            <form id="paymentForm" action="{{ route('billing.upgrade', $plan->id) }}" method="POST">
                @csrf

                {{-- 1. Choose Plan --}}
                <div class="stripe-section">
                    <div class="stripe-section-title">1. Choose Plan</div>
                    <div class="row g-3">
                        @foreach([
                            1 => ['label' => '1 Month', 'discount' => null],
                            3 => ['label' => '3 Months', 'discount' => null],
                            6 => ['label' => '6 Months', 'discount' => null],
                            12 => ['label' => '1 Year', 'discount' => '2 Months Free'],
                            24 => ['label' => '2 Years', 'discount' => '4 Months Free'],
                        ] as $months => $data)
                        <div class="col-6 col-md-4 col-lg">
                            <input type="radio" class="btn-check duration-radio" name="duration_months"
                                id="duration_{{ $months }}" value="{{ $months }}"
                                {{ $months == 1 ? 'checked' : '' }} required>
                            <label class="plan-option-card h-100" for="duration_{{ $months }}">
                                <span class="plan-label fw-bold">{{ $data['label'] }}</span>
                                <span class="plan-price fw-bold duration-price-display" data-months="{{ $months }}"></span>
                                @if($data['discount'])
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 small fw-semibold mt-1">{{ $data['discount'] }}</span>
                                @endif
                            </label>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- 2. Payment Details --}}
                <div class="stripe-section">
                    <div class="stripe-section-title">2. Payment Details</div>
                    <div class="payment-details-box">
                        <div class="row align-items-center g-3">
                            <div class="col-6 col-md-3">
                                <span class="detail-label d-block small mb-1">Lipa Namba (Mixx by Yas)</span>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="lipa-mono fs-4" id="lipaNumberText">154215751</span>
                                    <button type="button" class="btn btn-copy-clean" onclick="copyLipaNumber()" id="copyLipaBtn">
                                        <span id="copyText">Copy</span>
                                    </button>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 border-start-md">
                                <span class="detail-label d-block small mb-1">Account Name</span>
                                <span class="detail-value text-success fs-5 fw-bold">PETSON NATHANAELI</span>
                            </div>
                            <div class="col-6 col-md-3 border-start-md">
                                <span class="detail-label d-block small mb-1">Mawasiliano / Msaada</span>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <a href="tel:+255622080947" class="fw-bold text-decoration-none text-dark-emphasis fs-5">0622080947</a>
                                    <a href="https://wa.me/255622080947" target="_blank" class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none px-2 py-1 rounded-pill small" title="WhatsApp">
                                        <i class="bi bi-whatsapp"></i> WhatsApp
                                    </a>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 border-start-md text-md-end">
                                <span class="detail-label d-block small mb-1">Total Payable</span>
                                <span class="detail-value fs-2 fw-bold text-primary lh-1" id="lipaAmountDisplay">{{ number_format($plan->price) }} TZS</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. How to Pay --}}
                <div class="stripe-section">
                    <div class="stripe-section-title">3. How to Pay</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="step-box p-3 rounded-3 h-100">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="step-num">1</span>
                                    <span class="fw-semibold small">Menyu au App</span>
                                </div>
                                <div class="text-muted small">Kwenye App ya <strong>Mixx by Yas</strong>, menyu ya simu (M-Pesa, Tigo, Airtel, HaloPesa) au App ya Benki, chagua <strong>Lipa kwa Simu</strong>.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="step-box p-3 rounded-3 h-100">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="step-num">2</span>
                                    <span class="fw-semibold small">Weka Namba na Kiasi</span>
                                </div>
                                <div class="text-muted small">Ingiza Lipa Namba <strong>154215751</strong> (Thibitisha jina linasoma <strong>PETSON NATHANAELI</strong>) kisha weka kiasi.</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="step-box p-3 rounded-3 h-100">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="step-num">3</span>
                                    <span class="fw-semibold small">Thibitisha kwa PIN</span>
                                </div>
                                <div class="text-muted small">Weka PIN yako kuthibitisha malipo kisha subiri SMS yenye kumbukumbu ya muamala.</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 4. Confirm Payment --}}
                <div class="stripe-section">
                    <div class="stripe-section-title">4. Confirm Payment</div>
                    <div class="row align-items-end g-3">
                        <div class="col-lg-8">
                            <label class="form-label small fw-semibold text-muted mb-1" for="paymentReference">Transaction Reference / ID</label>
                            <input id="paymentReference" type="text" name="reference" class="form-control form-control-clean" placeholder="e.g. 9JG82KL3P au namba ya muamala kutoka SMS" required>
                            <div class="form-text small">Weka namba ya muamala uliyotumiwa kwa SMS baada ya kukamilisha malipo.</div>
                        </div>
                        <div class="col-lg-4">
                            <button type="submit" class="btn btn-primary w-100 fw-bold py-2 py-lg-3 rounded-3" style="background: #4f46e5; border-color: #4f46e5;">
                                Confirm Payment
                            </button>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-3 mt-3 border-top text-muted small">
                        <div>
                            <i class="bi bi-headset me-1 text-primary"></i> Unahitaji msaada zaidi? Wasiliana nasi: 
                            <a href="tel:+255622080947" class="fw-bold text-dark-emphasis text-decoration-none">0622080947</a>
                            <span class="mx-1">•</span>
                            <a href="https://wa.me/255622080947" target="_blank" class="text-success text-decoration-none fw-semibold">
                                <i class="bi bi-whatsapp me-1"></i>WhatsApp
                            </a>
                        </div>
                        <div>
                            <a href="{{ route('billing.plans') }}" class="text-muted text-decoration-none">Cancel and go back</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function copyLipaNumber() {
        const number = '154215751';
        const updateUI = () => {
            const copyBtn = document.getElementById('copyLipaBtn');
            const copyText = document.getElementById('copyText');
            if (copyText && copyBtn) {
                copyText.innerText = 'Copied!';
                copyBtn.classList.add('text-success', 'border-success');
                setTimeout(() => {
                    copyText.innerText = 'Copy';
                    copyBtn.classList.remove('text-success', 'border-success');
                }, 2000);
            }
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(number).then(updateUI).catch(() => {
                fallbackCopy(number, updateUI);
            });
        } else {
            fallbackCopy(number, updateUI);
        }
    }

    function fallbackCopy(text, onSuccess) {
        const temp = document.createElement('input');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        try {
            document.execCommand('copy');
            onSuccess();
        } catch (e) {
            prompt('Lipa Namba:', text);
        }
        document.body.removeChild(temp);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const unitPrice = {{ (int) $plan->price }};

        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-US').format(amount) + ' TZS';
        }

        function calculatePrice() {
            const checkedRadio = document.querySelector('.duration-radio:checked');
            if (!checkedRadio) return;

            const months = parseInt(checkedRadio.value, 10);
            const subtotal = unitPrice * months;
            const discount = (months >= 12) ? (Math.floor(months / 12) * 2 * unitPrice) : 0;
            const total = subtotal - discount;

            const display = document.getElementById('lipaAmountDisplay');
            if (display) {
                display.innerText = formatCurrency(total);
            }
        }

        // Populate prices inside each duration card
        document.querySelectorAll('.duration-price-display').forEach(span => {
            const m = parseInt(span.dataset.months, 10);
            const sub = unitPrice * m;
            const disc = (m >= 12) ? (Math.floor(m / 12) * 2 * unitPrice) : 0;
            span.innerText = formatCurrency(sub - disc);
        });

        document.querySelectorAll('.duration-radio').forEach(radio => {
            radio.addEventListener('change', calculatePrice);
        });

        calculatePrice();
    });
</script>
@endpush
@endsection
