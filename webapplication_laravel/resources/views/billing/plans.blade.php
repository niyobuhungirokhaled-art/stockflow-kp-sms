@extends('layouts.business')

@section('title', 'Pricing Plans')

@section('content')
<style>
    .billing-plans-page {
        max-width: 1440px;
        margin: 0 auto;
        padding: 12px 0 40px;
    }

    .pricing-header {
        padding: 24px 16px 18px;
    }

    .pricing-header h2 {
        color: #172554;
        font-size: clamp(1.75rem, 3vw, 2.35rem) !important;
        letter-spacing: -0.04em !important;
    }

    .pricing-header p {
        max-width: 540px;
        margin: 0 auto;
        line-height: 1.6;
    }

    .subscription-summary {
        max-width: 900px;
        margin: 0 auto 32px;
        overflow: hidden;
        border: 1px solid #dbeafe;
        border-radius: 18px;
        background: linear-gradient(115deg, #ffffff 0%, #f8faff 58%, #eef2ff 100%);
        box-shadow: 0 8px 28px rgba(30, 64, 175, 0.07);
    }

    .subscription-summary-accent {
        width: 5px;
        align-self: stretch;
        background: linear-gradient(180deg, #4f46e5, #06b6d4);
        flex-shrink: 0;
    }

    .subscription-summary-label {
        color: #64748b;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.09em;
        text-transform: uppercase;
    }

    .subscription-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border-radius: 999px;
        background: #dcfce7;
        color: #15803d;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: capitalize;
    }

    .plans-section-heading {
        margin: 0 0 18px;
        color: #334155;
        font-size: 1rem;
        font-weight: 750;
    }
    
    .pricing-card {
        height: 100%;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        background: #ffffff;
        box-shadow: 0 8px 26px rgba(15, 23, 42, 0.055);
        position: relative;
        z-index: 2;
        overflow: hidden;
    }
    
    .pricing-card:hover {
        transform: translateY(-5px);
        border-color: #c7d2fe;
        box-shadow: 0 16px 34px rgba(15, 23, 42, 0.11);
    }
    
    .pricing-card.popular {
        border: 2px solid #6366f1;
        box-shadow: 0 12px 32px rgba(79, 70, 229, 0.12);
    }
    
    .pricing-card.popular:hover {
        transform: translateY(-5px);
    }
    
    .popular-badge {
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: white;
        padding: 7px 18px;
        border-radius: 0 0 12px 12px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
    }
    
    .current-plan-badge {
        background: #10b981;
        color: white;
        padding: 6px 16px;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 800;
        position: absolute;
        top: 20px;
        right: 20px;
        box-shadow: 0 4px 10px rgba(16, 185, 129, 0.2);
    }

    .plan-price {
        font-size: clamp(2.35rem, 3vw, 2.8rem);
        font-weight: 900;
        color: #0f172a;
        line-height: 1;
        letter-spacing: -1px;
    }
    
    .feature-list {
        list-style: none;
        padding: 0;
        margin: 0;
        text-align: left;
    }
    
    .feature-list li {
        padding: 11px 0;
        border-bottom: 1px dashed #e2e8f0;
        color: #475569;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        font-weight: 500;
    }
    
    .feature-list li:last-child {
        border-bottom: none;
    }
    
    .feature-icon {
        color: #4f46e5;
        margin-right: 14px;
        font-size: 1rem;
        background: #eef2ff;
        width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        flex-shrink: 0;
    }
    
    .btn-plan {
        border-radius: 14px;
        padding: 14px;
        font-weight: 700;
        font-size: 1rem;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
    }
    
    .btn-plan-outline {
        background: #f8fafc;
        border: 2px solid #e2e8f0;
        color: #475569;
    }
    
    .btn-plan-outline:hover {
        border-color: #0f172a;
        color: #0f172a;
        background: white;
    }
    
    .btn-plan-primary {
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: white;
        border: none;
        box-shadow: 0 8px 20px rgba(79, 70, 229, 0.25);
    }
    
    .btn-plan-primary:hover {
        background: linear-gradient(135deg, #4338ca, #4f46e5);
        color: white;
        box-shadow: 0 12px 25px rgba(79, 70, 229, 0.35);
        transform: translateY(-2px);
    }

    .module-toggle-container {
        display: inline-flex;
        background: #f1f5f9;
        padding: 6px;
        border-radius: 99px;
        border: 1px solid #e2e8f0;
        margin: 0 auto 30px auto;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05);
        gap: 5px;
    }
    .btn-toggle {
        border: none;
        outline: none;
        background: transparent;
        padding: 12px 28px;
        border-radius: 99px;
        font-size: 0.95rem;
        font-weight: 700;
        color: #64748b;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .btn-toggle.active {
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: #fff;
        box-shadow: 0 8px 16px rgba(79, 70, 229, 0.2);
    }
    .btn-toggle:not(.active):hover {
        color: #0f172a;
        background: rgba(15, 23, 42, 0.04);
    }
    .module-section {
        opacity: 1;
        transition: opacity 0.3s ease-in-out, transform 0.3s ease-in-out;
        transform: translateY(0);
    }
    .module-section.d-none-fade {
        opacity: 0;
        transform: translateY(10px);
        display: none !important;
    }

    /* Dark Mode Overrides */
    html[data-bs-theme="dark"] .pricing-header h2 {
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .subscription-summary {
        background: linear-gradient(115deg, #0f172a 0%, #111c34 100%);
        border-color: #263449;
    }
    html[data-bs-theme="dark"] .subscription-summary .text-dark,
    html[data-bs-theme="dark"] .plans-section-heading {
        color: #f1f5f9 !important;
    }
    html[data-bs-theme="dark"] .subscription-status {
        background: rgba(34, 197, 94, 0.16);
        color: #86efac;
    }
    html[data-bs-theme="dark"] .pricing-card {
        background: #0f172a !important;
        box-shadow: 0 10px 30px rgba(0,0,0,0.4) !important;
        border: 1px solid #1e293b;
    }
    html[data-bs-theme="dark"] .pricing-card.popular {
        border: 2px solid #6366f1 !important;
    }
    html[data-bs-theme="dark"] .plan-price {
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .pricing-card h4 {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .feature-list li {
        color: #cbd5e1 !important;
        border-bottom-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .feature-list li strong {
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .feature-icon {
        background: rgba(99, 102, 241, 0.3) !important;
        color: #818cf8 !important;
        font-weight: bold;
    }
    html[data-bs-theme="dark"] .module-toggle-container {
        background: #1e293b !important;
        border-color: #334155 !important;
    }
    html[data-bs-theme="dark"] .btn-toggle:not(.active) {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .btn-toggle:not(.active):hover {
        color: #ffffff !important;
        background: rgba(255, 255, 255, 0.08) !important;
    }
    html[data-bs-theme="dark"] .btn-plan-outline {
        background: #1e293b !important;
        border-color: #334155 !important;
        color: #e2e8f0 !important;
    }
    html[data-bs-theme="dark"] .btn-plan-outline:hover {
        border-color: #6366f1 !important;
        color: #ffffff !important;
        background: #4f46e5 !important;
    }
    html[data-bs-theme="dark"] .btn-plan.disabled {
        background: #0f172a !important;
        border-color: #059669 !important;
        color: #10b981 !important;
    }

    @media (max-width: 767.98px) {
        .billing-plans-page {
            padding: 4px 0 28px;
        }
        .pricing-header {
            padding: 18px 8px 14px;
        }
        .subscription-summary {
            margin-bottom: 24px;
            border-radius: 14px;
        }
        .module-toggle-container {
            width: 100%;
            border-radius: 16px;
            margin-bottom: 24px;
        }
        .btn-toggle {
            flex: 1;
            justify-content: center;
            padding: 10px 12px;
            font-size: 0.8rem;
        }
        .pricing-card.popular {
            margin-top: 8px;
        }
    }
</style>

<div class="container-fluid billing-plans-page">
    <div class="pricing-header text-center">
        <h2 class="fw-bold mb-2">Choose the right plan for your business</h2>
        <p class="text-muted fs-6">Compare plans, review your current subscription, and choose what works best for your business.</p>
    </div>

    @if(auth()->user()->isBusinessOwner())
    <div class="container px-3 px-lg-4">
        <div class="subscription-summary">
            <div class="d-flex align-items-stretch">
                <div class="subscription-summary-accent"></div>
                <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 px-3 px-md-4 py-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center rounded-3 text-primary bg-primary bg-opacity-10 flex-shrink-0" style="width: 46px; height: 46px;">
                            <i class="ri-vip-crown-line fs-4"></i>
                        </div>
                        <div>
                            <div class="subscription-summary-label mb-1">Your current plan</div>
                            <div class="fs-5 fw-bold text-dark">{{ $subscriptionPlan?->name ?? 'No active plan' }}</div>
                        </div>
                    </div>
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-2 gap-sm-4">
                        <span class="subscription-status">
                            <i class="ri-checkbox-circle-fill"></i>
                            {{ $subscription?->status ?? 'No subscription' }}
                        </span>
                        <div class="text-sm-end">
                            <div class="subscription-summary-label mb-1">
                                {{ $subscription?->status === 'trial' ? 'Trial ends' : 'Renews / expires' }}
                            </div>
                            <div class="fw-bold text-dark">
                                {{ $subscriptionExpiresAt?->format('d M Y') ?? 'No expiry date set' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @php
        $posPlans = $plans->filter(fn($p) => is_null($p->max_rooms) || $p->max_rooms <= 0);
        $hotelPlans = $plans->filter(fn($p) => !is_null($p->max_rooms) && $p->max_rooms > 0);
    @endphp

    <div class="container-fluid px-3 px-lg-4">
        <div class="plans-section-heading d-flex align-items-center gap-2">
            <i class="ri-layout-grid-line text-primary"></i>
            Available plans
        </div>
        @if($showHotelBundles)
        <!-- Module Toggle (POS vs Hotel) -->
        <div class="d-flex justify-content-center">
            <div class="module-toggle-container">
                <button type="button" class="btn-toggle active" id="btn-pos-only" onclick="setModule('pos-only')">
                    <i class="ri-store-2-line"></i> POS Only Tiers
                </button>
                <button type="button" class="btn-toggle" id="btn-hotel-addon" onclick="setModule('hotel-addon')">
                    <i class="ri-hotel-bed-line"></i> Hotel & Lounge Bundles
                </button>
            </div>
        </div>
        @endif

        <!-- POS Only Grid -->
        <div class="row g-4 justify-content-center module-section" id="section-pos-only">
            @foreach($posPlans as $plan)
            @php 
                $isPopular = strtolower($plan->name) === 'professional'; 
                $isCurrent = auth()->user()->business->plan_id == $plan->id;
            @endphp
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card h-100 {{ $isPopular ? 'popular' : '' }}">
                    @if($isPopular)
                        <div class="popular-badge"><i class="ri-fire-fill me-1"></i> Most Popular</div>
                    @endif
                    
                    @if($isCurrent)
                        <div class="current-plan-badge"><i class="ri-check-double-line me-1"></i> Active</div>
                    @endif

                    <div class="card-body p-4 p-xl-5 d-flex flex-column">
                        <div class="text-center mb-4 {{ $isPopular ? 'mt-4' : '' }}">
                            <h4 class="fw-bold mb-2 text-uppercase" style="letter-spacing: 1px; color: #64748b; font-size: 0.9rem;">{{ $plan->name }}</h4>
                            <p class="text-muted small mb-4" style="min-height: 40px;">{{ $plan->description ?? 'Essential tools for your business' }}</p>
                            
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <span class="fs-5 text-muted fw-bold me-1 align-self-start mt-2">TSH</span>
                                <span class="plan-price">{{ $plan->price > 0 ? number_format($plan->price) : '0' }}</span>
                            </div>
                            <span class="text-muted small fw-semibold">per month</span>
                        </div>

                         <ul class="feature-list flex-grow-1 mb-5">
                            <li><i class="ri-store-2-line feature-icon"></i> Max Branches: <strong class="ms-1 text-dark">{{ $plan->max_dukas > 0 ? $plan->max_dukas : 'Unlimited' }}</strong></li>
                            <li><i class="ri-user-settings-line feature-icon"></i> Max Staff: <strong class="ms-1 text-dark">{{ $plan->max_staff > 0 ? $plan->max_staff : 'Unlimited' }}</strong></li>
                            @if($plan->max_rooms > 0)
                            <li><i class="ri-hotel-bed-line feature-icon"></i> Max Rooms: <strong class="ms-1 text-dark">{{ $plan->max_rooms }}</strong></li>
                            @endif
                            @foreach($plan->features as $feature)
                            <li><i class="ri-check-line feature-icon"></i> {{ $feature->name }}</li>
                            @endforeach
                        </ul>

                        <div class="mt-auto">
                            @if($isCurrent)
                                <button class="btn btn-plan w-100 disabled" style="background: #f8fafc; border: 2px solid #10b981; color: #10b981;">
                                    <i class="ri-checkbox-circle-fill me-2"></i> Current Plan
                                </button>
                            @else
                                <a href="{{ route('billing.checkout', $plan->id) }}" class="btn btn-plan w-100 select-plan-btn {{ $isPopular ? 'btn-plan-primary' : 'btn-plan-outline' }}">
                                    Upgrade to {{ $plan->name }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($showHotelBundles)
        <!-- Hotel Grid -->
        <div class="row g-4 justify-content-center module-section d-none-fade" id="section-hotel-addon" style="opacity: 0; transform: translateY(10px);">
            @foreach($hotelPlans as $plan)
            @php 
                $isPopular = strtolower($plan->name) === 'hotel standard'; 
                $isCurrent = auth()->user()->business->plan_id == $plan->id;
            @endphp
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card h-100 {{ $isPopular ? 'popular' : '' }}">
                    @if($isPopular)
                        <div class="popular-badge"><i class="ri-fire-fill me-1"></i> Most Popular</div>
                    @endif
                    
                    @if($isCurrent)
                        <div class="current-plan-badge"><i class="ri-check-double-line me-1"></i> Active</div>
                    @endif

                    <div class="card-body p-4 p-xl-5 d-flex flex-column">
                        <div class="text-center mb-4 {{ $isPopular ? 'mt-4' : '' }}">
                            <h4 class="fw-bold mb-2 text-uppercase" style="letter-spacing: 1px; color: #64748b; font-size: 0.9rem;">{{ $plan->name }}</h4>
                            <p class="text-muted small mb-4" style="min-height: 40px;">{{ $plan->description ?? 'Essential tools for your business' }}</p>
                            
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <span class="fs-5 text-muted fw-bold me-1 align-self-start mt-2">TSH</span>
                                <span class="plan-price">{{ $plan->price > 0 ? number_format($plan->price) : '0' }}</span>
                            </div>
                            <span class="text-muted small fw-semibold">per month</span>
                        </div>

                         <ul class="feature-list flex-grow-1 mb-5">
                            <li><i class="ri-store-2-line feature-icon"></i> Max Branches: <strong class="ms-1 text-dark">{{ $plan->max_dukas > 0 ? $plan->max_dukas : 'Unlimited' }}</strong></li>
                            <li><i class="ri-user-settings-line feature-icon"></i> Max Staff: <strong class="ms-1 text-dark">{{ $plan->max_staff > 0 ? $plan->max_staff : 'Unlimited' }}</strong></li>
                            @if($plan->max_rooms > 0)
                            <li><i class="ri-hotel-bed-line feature-icon"></i> Max Rooms: <strong class="ms-1 text-dark">{{ $plan->max_rooms }}</strong></li>
                            @endif
                            @foreach($plan->features as $feature)
                            <li><i class="ri-check-line feature-icon"></i> {{ $feature->name }}</li>
                            @endforeach
                        </ul>

                        <div class="mt-auto">
                            @if($isCurrent)
                                <button class="btn btn-plan w-100 disabled" style="background: #f8fafc; border: 2px solid #10b981; color: #10b981;">
                                    <i class="ri-checkbox-circle-fill me-2"></i> Current Plan
                                </button>
                            @else
                                <a href="{{ route('billing.checkout', $plan->id) }}" class="btn btn-plan w-100 select-plan-btn {{ $isPopular ? 'btn-plan-primary' : 'btn-plan-outline' }}">
                                    Upgrade to {{ $plan->name }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>

@push('scripts')
@if($showHotelBundles)
<script>
    function setModule(moduleName) {
        const btnPos = document.getElementById('btn-pos-only');
        const btnHotel = document.getElementById('btn-hotel-addon');
        const secPos = document.getElementById('section-pos-only');
        const secHotel = document.getElementById('section-hotel-addon');

        if (moduleName === 'pos-only') {
            btnPos.classList.add('active');
            btnHotel.classList.remove('active');
            
            secHotel.style.opacity = '0';
            secHotel.style.transform = 'translateY(10px)';
            setTimeout(() => {
                secHotel.classList.add('d-none-fade');
                secPos.classList.remove('d-none-fade');
                setTimeout(() => {
                    secPos.style.opacity = '1';
                    secPos.style.transform = 'translateY(0)';
                }, 50);
            }, 300);
        } else {
            btnHotel.classList.add('active');
            btnPos.classList.remove('active');
            
            secPos.style.opacity = '0';
            secPos.style.transform = 'translateY(10px)';
            setTimeout(() => {
                secPos.classList.add('d-none-fade');
                secHotel.classList.remove('d-none-fade');
                setTimeout(() => {
                    secHotel.style.opacity = '1';
                    secHotel.style.transform = 'translateY(0)';
                }, 50);
            }, 300);
        }
    }
</script>
@endif
@endpush
@endsection