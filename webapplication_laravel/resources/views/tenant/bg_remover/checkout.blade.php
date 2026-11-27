@extends('layouts.business')

@section('title', 'Lipia AI Background Remover — ' . $plan->name)

@push('styles')
<style>
    .bg-checkout-wrap {
        max-width: 960px;
        margin: 0 auto;
    }
    .bg-checkout-card {
        border-radius: 22px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 18px 50px rgba(15, 23, 42, 0.08);
    }
    html[data-bs-theme="dark"] .bg-checkout-card {
        background: #0f172a;
        border-color: #1e293b;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">
    <div class="bg-checkout-wrap">
        <div class="card bg-checkout-card border-0 overflow-hidden">
            <div class="card-header bg-primary text-white p-4 border-0">
                <div class="small text-uppercase fw-bold opacity-75">StockFlowKP AI Background Remover</div>
                <h4 class="fw-bold mb-1 text-white">Kifurushi ulichochagua: {{ $plan->name }}</h4>
                <p class="mb-0 text-white-50">
                    TZS {{ number_format($plan->price_tzs) }} kwa siku {{ $plan->duration_days }}, hadi picha {{ number_format($plan->image_limit) }}.
                </p>
            </div>

            <div class="card-body p-4 p-lg-5">
                @if($errors->any())
                    <div class="alert alert-danger rounded-3">
                        <ul class="mb-0">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('tenant.bg-remover.pay', $plan->slug) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!-- Billing Duration Selector -->
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2">1. Chagua Muda wa Kifurushi</label>
                        <div class="row g-3">
                            @foreach([1 => 'Mwezi 1 (Siku 30)', 3 => 'Miezi 3 (Siku 90)', 6 => 'Miezi 6 (Siku 180)', 12 => 'Mwaka 1 (Siku 360)'] as $months => $label)
                                <div class="col-6 col-md-3">
                                    <input type="radio" class="btn-check bg-duration-radio" name="duration_months"
                                           id="bg_duration_{{ $months }}" value="{{ $months }}"
                                           @checked((int) old('duration_months', 1) === $months)>
                                    <label class="btn btn-outline-primary w-100 py-3 rounded-4 fw-bold" for="bg_duration_{{ $months }}">
                                        {{ $label }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Payment Accounts & Support Instructions -->
                    <div class="p-4 rounded-4 bg-light border mb-4">
                        <h6 class="fw-bold mb-2"><i class="bi bi-wallet2 text-primary me-2"></i>2. Maelekezo ya Kulipia</h6>
                        <p class="small text-muted mb-3">
                            Tafadhali tuma malipo kupitia akaunti zetu hapa chini au wasiliana na timu ya StockFlowKP kabla ya kutuma fedha, kisha weka <strong>Transaction Reference</strong> yako.
                        </p>

                        @if($paymentAccounts->isNotEmpty())
                            <div class="row g-2 mb-3">
                                @foreach($paymentAccounts as $acc)
                                    <div class="col-md-6">
                                        <div class="p-3 rounded-3 bg-white border">
                                            <div class="small text-muted">{{ $acc->account_name }}</div>
                                            <div class="fw-bold fs-5 text-dark">{{ $acc->account_number }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="row g-2">
                            @foreach([
                                ['number' => '0622080947', 'intl' => '255622080947'],
                                ['number' => '0676853492', 'intl' => '255676853492'],
                            ] as $contact)
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 bg-white border d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="small text-muted">Msaada wa Malipo</div>
                                            <div class="fw-bold">{{ $contact['number'] }}</div>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <a href="https://wa.me/{{ $contact['intl'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-success rounded-pill px-3">
                                                <i class="bi bi-whatsapp me-1"></i> WhatsApp
                                            </a>
                                            <a href="tel:+{{ $contact['intl'] }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                                <i class="bi bi-telephone"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Transaction Details -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold" for="payment_channel">Njia ya Malipo</label>
                            <select name="payment_channel" id="payment_channel" class="form-select form-select-lg rounded-3" required>
                                <option value="mobile_money" @selected(old('payment_channel') === 'mobile_money')>Mobile Money (M-Pesa / Airtel / Mixx)</option>
                                <option value="bank" @selected(old('payment_channel') === 'bank')>Benki / SimBanking</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold" for="payer_phone">Namba Iliyotumika Kulipia</label>
                            <input type="text" name="payer_phone" id="payer_phone" value="{{ old('payer_phone', $business->phone) }}"
                                   class="form-control form-control-lg rounded-3" placeholder="Mfano: 07XXXXXXXX">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold" for="reference">Transaction Reference (Kumbukumbu) *</label>
                            <input type="text" name="reference" id="reference" value="{{ old('reference') }}"
                                   class="form-control form-control-lg rounded-3" placeholder="Mfano: MP261017..." required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold" for="receipt_image">Pakia Picha ya Risiti / Screenshot (Hiari)</label>
                            <input type="file" name="receipt_image" id="receipt_image" class="form-control rounded-3" accept=".jpg,.jpeg,.png,.webp,.pdf">
                        </div>
                    </div>

                    <!-- Summary Box -->
                    <div class="p-4 rounded-4 bg-light border mb-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Bei kwa Mwezi</span>
                            <span class="fw-bold">TZS {{ number_format($plan->price_tzs) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Jumla ya Picha Utakazopata</span>
                            <span class="fw-bold text-success" id="summary-images">{{ number_format($plan->image_limit) }} picha</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold fs-5">Jumla ya Kulipia</span>
                            <span class="fw-bold fs-3 text-primary" id="summary-total">TZS {{ number_format($plan->price_tzs) }}</span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-3">
                        <a href="{{ route('tenant.bg-remover.plans') }}" class="btn btn-outline-secondary rounded-pill px-4 py-2 fw-bold">
                            Ghairi
                        </a>
                        <button type="submit" class="btn btn-primary rounded-pill px-5 py-2 fw-bold">
                            <i class="bi bi-send-check me-1"></i> Wasilisha Malipo Yahakikiwe
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const basePrice = {{ (float) $plan->price_tzs }};
    const baseImages = {{ (int) $plan->image_limit }};
    const radios = document.querySelectorAll('.bg-duration-radio');
    const totalEl = document.getElementById('summary-total');
    const imagesEl = document.getElementById('summary-images');

    function updateSummary() {
        const checked = document.querySelector('.bg-duration-radio:checked');
        const months = checked ? parseInt(checked.value, 10) : 1;
        const total = basePrice * months;
        const images = baseImages * months;

        totalEl.textContent = 'TZS ' + new Intl.NumberFormat().format(total);
        imagesEl.textContent = new Intl.NumberFormat().format(images) + ' picha';
    }

    radios.forEach(r => r.addEventListener('change', updateSummary));
    updateSummary();
});
</script>
@endpush

