@extends('layouts.landing')

@section('title', 'Pricing Plans — StockFlowKP')

@section('styles')
    <style>
        :root {
            --primary: #1557f6;
            --primary-dark: #0e3dcc;
            --navy: #07133f;
            --muted: #667085;
            --line: #e4e9f2;
            --soft-blue: #eef5ff;
            --orange: #ff7a00;
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: "Inter", sans-serif;
            color: var(--navy);
            background: #f8fafc;
            -webkit-font-smoothing: antialiased;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container-fluid-custom {
            width: min(100% - 96px, 1280px);
            margin-inline: auto;
            padding-inline: 15px;
        }

        .site-nav {
            min-height: 90px;
            background: rgba(255, 255, 255, .96);
            border-bottom: 1px solid rgba(7, 19, 63, .06);
            backdrop-filter: blur(14px);
            z-index: 1000;
            flex-shrink: 0;
        }

        .brand { text-decoration: none; color: var(--navy); }
        .brand-mark { width: 42px; height: 42px; flex: 0 0 42px; }
        .brand-name { font-size: 1.35rem; font-weight: 800; letter-spacing: -.04em; }
        .brand-name span { color: var(--orange); }

        .site-nav .nav-link {
            color: var(--navy);
            font-weight: 500;
            padding: .75rem 1rem !important;
            position: relative;
        }
        .site-nav .nav-link:hover { color: var(--primary); }
        
        .site-nav .nav-link.active {
            color: var(--primary);
        }
        .site-nav .nav-link.active::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 1rem;
            right: 1rem;
            height: 2px;
            background-color: var(--primary);
        }

        .language-btn {
            border: 1px solid var(--line);
            color: var(--navy);
            font-weight: 600;
            background: #fff;
            border-radius: 14px;
            padding: .7rem 1rem;
        }

        .btn-brand-outline {
            border: 1px solid var(--primary);
            color: var(--primary);
            background: #fff;
            border-radius: 13px;
            font-weight: 600;
            padding: .88rem 1.4rem;
            transition: .25s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-brand-outline:hover {
            background: var(--soft-blue);
            transform: translateY(-2px);
        }

        .btn-brand {
            color: #fff;
            border: 0;
            border-radius: 13px;
            font-weight: 600;
            padding: .88rem 1.4rem;
            background: linear-gradient(135deg, #2349e8, #0876f9);
            box-shadow: 0 10px 24px rgba(21, 87, 246, .22);
            transition: .25s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-brand:hover {
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(21, 87, 246, .3);
        }

        /* Pricing Page Header Section */
        .pricing-section {
            padding: 60px 0 80px;
            position: relative;
            background: 
                radial-gradient(circle at 10% 20%, rgba(21, 87, 246, 0.03), transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(21, 87, 246, 0.04), transparent 40%);
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .pricing-container-inner {
            max-width: 1120px;
            margin-inline: auto;
            width: 100%;
            position: relative;
            z-index: 2;
        }

        /* Decorative Grid Overlay on Left & Right */
        .pricing-section::before {
            content: "";
            position: absolute;
            top: 15%;
            left: 4%;
            width: 80px;
            height: 100px;
            background-image: radial-gradient(var(--line) 1.5px, transparent 1.5px);
            background-size: 14px 14px;
            opacity: 0.7;
            pointer-events: none;
            z-index: 1;
        }
        .pricing-section::after {
            content: "";
            position: absolute;
            top: 22%;
            right: 2%;
            width: 180px;
            height: 180px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 200 150'%3E%3Cpath d='M10 130 C 50 110, 100 80, 180 30' fill='none' stroke='%23e4e9f2' stroke-width='3' stroke-linecap='round'/%3E%3Cpath d='M165 30 L 180 30 L 180 45' fill='none' stroke='%23e4e9f2' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3Crect x='30' y='110' width='14' height='20' rx='3' fill='%23eef2f6'/%3E%3Crect x='60' y='95' width='14' height='35' rx='3' fill='%23eef2f6'/%3E%3Crect x='90' y='75' width='14' height='55' rx='3' fill='%23eef2f6'/%3E%3Crect x='120' y='55' width='14' height='75' rx='3' fill='%23eef2f6'/%3E%3Crect x='150' y='35' width='14' height='95' rx='3' fill='%23eef2f6'/%3E%3C/svg%3E") no-repeat center/contain;
            opacity: 0.8;
            pointer-events: none;
            z-index: 1;
        }

        .pricing-title {
            color: var(--navy);
            font-size: clamp(2rem, 4vw, 3.2rem);
            font-weight: 800;
            letter-spacing: -.03em;
            margin-bottom: 12px;
        }
        .pricing-subtitle {
            color: var(--muted);
            font-size: 1.15rem;
            font-weight: 500;
            max-width: 600px;
            margin: 0 auto 35px;
        }

        /* Custom Toggle Switch */
        .toggle-container {
            display: inline-flex;
            align-items: center;
            gap: 15px;
            background: #fff;
            padding: 8px 18px;
            border-radius: 99px;
            border: 1px solid var(--line);
            box-shadow: 0 4px 15px rgba(7, 19, 63, 0.03);
            margin-bottom: 50px;
        }
        .toggle-label {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--navy);
            cursor: pointer;
            user-select: none;
        }
        .toggle-label.active {
            color: var(--primary);
        }
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 26px;
        }
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .slider {
            position: absolute;
            cursor: pointer;
            inset: 0;
            background-color: var(--line);
            transition: .3s;
            border-radius: 34px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        }
        input:checked + .slider {
            background-color: var(--primary);
        }
        input:checked + .slider:before {
            transform: translateX(24px);
        }
        
        .discount-badge {
            background: #ff5b00;
            color: #fff;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 99px;
            white-space: nowrap;
        }

        /* Pricing Card Design */
        .pricing-card {
            background: #fff;
            border-radius: 24px;
            border: 1px solid var(--line);
            box-shadow: 0 10px 30px rgba(7, 19, 63, 0.03);
            padding: 40px 32px 35px;
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
        }
        .pricing-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(7, 19, 63, 0.06);
        }

        /* Featured Business Card */
        .pricing-card.featured {
            border: 2px solid var(--primary);
            box-shadow: 0 15px 35px rgba(21, 87, 246, 0.08);
            transform: scale(1.03);
        }
        .pricing-card.featured:hover {
            transform: scale(1.03) translateY(-8px);
            box-shadow: 0 22px 45px rgba(21, 87, 246, 0.12);
        }

        .popular-badge {
            position: absolute;
            top: 0;
            left: 50%;
            transform: translate(-50%, -50%);
            background: var(--primary);
            color: #fff;
            padding: 6px 20px;
            border-radius: 8px;
            font-size: 0.72rem;
            font-weight: 750;
            letter-spacing: 0.04em;
            z-index: 10;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 5px;
            box-shadow: 0 4px 10px rgba(21, 87, 246, 0.15);
        }

        .card-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--soft-blue);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.7rem;
            margin-bottom: 24px;
        }
        .card-plan-name {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--navy);
            margin-bottom: 4px;
        }
        .card-plan-desc {
            color: var(--muted);
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 24px;
        }

        .card-price-container {
            display: flex;
            align-items: baseline;
            gap: 4px;
            margin-bottom: 28px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--line);
        }
        .card-price {
            font-size: 2.3rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--navy);
            line-height: 1;
        }
        .card-price-period {
            color: var(--muted);
            font-size: 0.95rem;
            font-weight: 500;
        }

        .features-list {
            list-style: none;
            padding: 0;
            margin: 0 0 35px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .features-list li {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #465272;
            font-size: 0.95rem;
            font-weight: 500;
        }
        .features-list li svg {
            color: #10b981;
            flex-shrink: 0;
        }

        .btn-card {
            width: 100%;
            padding: 13px;
            border-radius: 14px;
            font-weight: 600;
            font-size: 0.98rem;
            transition: all 0.25s ease;
            text-align: center;
            text-decoration: none;
            display: block;
        }
        .btn-card-outline {
            border: 2px solid var(--line);
            color: var(--primary);
            background: transparent;
        }
        .btn-card-outline:hover {
            border-color: var(--primary);
            background: var(--soft-blue);
        }
        .btn-card-solid {
            background: linear-gradient(135deg, #2349e8, #0876f9);
            color: #fff;
            border: 0;
            box-shadow: 0 8px 20px rgba(21, 87, 246, 0.18);
        }
        .btn-card-solid:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(21, 87, 246, 0.25);
        }
        .btn-card-dark {
            background: var(--navy);
            color: #fff;
            border: 0;
        }
        .btn-card-dark:hover {
            background: #0f2466;
            transform: translateY(-2px);
        }

        /* Trust Badges Footer Row */
        .trial-note {
            color: var(--muted);
            font-size: 0.95rem;
            font-weight: 500;
            margin-top: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .trust-footer {
            border-top: 1px solid var(--line);
            background: #fff;
            padding: 30px 0;
            flex-shrink: 0;
        }
        .trust-badge-col {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .trust-badge-icon {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: var(--soft-blue);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }
        .trust-badge-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--navy);
            margin: 0;
        }
        .trust-badge-desc {
            font-size: 0.85rem;
            color: var(--muted);
            margin: 0;
        }
        
        .divider {
            width: 1px;
            height: 35px;
            background: var(--line);
        }

        /* Desktop specific styles for viewport fitting */
        @media (min-width: 992px) and (min-height: 600px) {
            .site-nav {
                height: 80px;
                min-height: 80px;
            }

            .pricing-section {
                padding: 80px 0;
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
            }

            .pricing-container-inner {
                width: 100%;
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                transform-origin: center center;
            }

            .pricing-title {
                margin-bottom: 4px;
                font-size: 2.2rem;
            }

            .pricing-subtitle {
                margin-bottom: 20px;
                font-size: 1rem;
            }

            .toggle-container {
                margin-bottom: 25px;
                padding: 6px 14px;
            }

            .pricing-card {
                padding: 24px 22px;
            }

            .pricing-card.featured {
                transform: scale(1.02);
            }
            .pricing-card.featured:hover {
                transform: scale(1.02) translateY(-4px);
            }

            .popular-badge {
                top: 0;
            }

            .card-icon {
                width: 46px;
                height: 46px;
                font-size: 1.3rem;
                margin-bottom: 12px;
            }

            .card-plan-name {
                font-size: 1.1rem;
            }

            .card-plan-desc {
                font-size: 0.82rem;
                margin-bottom: 12px;
            }

            .card-price-container {
                margin-bottom: 16px;
                padding-bottom: 12px;
            }

            .card-price {
                font-size: 1.8rem;
            }

            .features-list {
                margin-bottom: 16px;
                gap: 8px;
            }

            .features-list li {
                font-size: 0.82rem;
            }

            .btn-card {
                padding: 9px;
                font-size: 0.88rem;
                border-radius: 10px;
            }

            .trial-note {
                margin-top: 15px;
                font-size: 0.82rem;
            }

            .trust-footer {
                height: 90px;
                padding: 15px 0;
                display: flex;
                align-items: center;
            }

            .trust-badge-icon {
                width: 38px;
                height: 38px;
                font-size: 1.1rem;
            }

            .trust-badge-title {
                font-size: 0.82rem;
            }

            .trust-badge-desc {
                font-size: 0.72rem;
            }

            .divider {
                height: 25px;
            }

        }

        @media (max-width: 991.98px) {
            .site-nav { min-height: 74px; }
            .navbar-collapse { margin-top: 14px; padding: 18px; background: #fff; border: 1px solid var(--line); border-radius: 16px; box-shadow: 0 18px 40px rgba(15,23,42,.1); }
            .pricing-card.featured {
                transform: none !important;
            }
            .pricing-card.featured:hover {
                transform: translateY(-8px) !important;
            }
            .popular-badge {
                top: 0;
            }
            .trust-divider {
                display: none;
            }
            .trust-badge-col {
                justify-content: center;
            }
        }
        @media (max-width: 1200px) {
            .container-fluid-custom {
                width: min(100% - 64px, 100%);
            }
        }
        @media (max-width: 575.98px) {
            .container-fluid-custom { width: min(100% - 32px, 100%); padding-inline: 10px; }
            .brand-name { font-size: 1.08rem; }
            .brand-mark { width: 34px; height: 34px; flex-basis: 34px; }
            .pricing-title { font-size: 1.85rem; }
            .pricing-subtitle { font-size: 0.98rem; }
            .pricing-card { padding: 32px 24px 28px; }
        }

        .module-toggle-container {
            display: inline-flex;
            background: #fff;
            padding: 6px;
            border-radius: 99px;
            border: 1px solid var(--line);
            margin: 0 auto 40px auto;
            box-shadow: 0 4px 15px rgba(7, 19, 63, 0.03);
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
            color: var(--muted);
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-toggle.active {
            background: linear-gradient(135deg, var(--primary), #0876f9);
            color: #fff;
            box-shadow: 0 8px 16px rgba(21, 87, 246, 0.2);
        }
        .btn-toggle:not(.active):hover {
            color: var(--navy);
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
    </style>
@endsection

@section('content')
    <main class="pricing-section">
        <div class="pricing-container-inner text-center container-fluid-custom">
            <h1 class="pricing-title">Simple Pricing That Grows With Your Business</h1>
            <p class="pricing-subtitle">Choose the right plan for your business. Upgrade or cancel anytime.</p>

            <!-- Switch Toggle -->
            <div class="toggle-container">
                <span class="toggle-label active" id="label-monthly" onclick="setBilling(false)">Monthly</span>
                <label class="switch">
                    <input type="checkbox" id="billing-toggle" onchange="toggleBilling()">
                    <span class="slider"></span>
                </label>
                <span class="toggle-label" id="label-yearly" onclick="setBilling(true)">Yearly</span>
                <span class="discount-badge">2 Months Free!</span>
            </div>

            @php
                $posPlans = $plans->filter(fn($p) => is_null($p->max_rooms) || $p->max_rooms <= 0);
                $hotelPlans = $plans->filter(fn($p) => !is_null($p->max_rooms) && $p->max_rooms > 0);
            @endphp

            <!-- Module Toggle (POS vs Hotel) -->
            <div class="d-flex justify-content-center">
                <div class="module-toggle-container">
                    <button type="button" class="btn-toggle active" id="btn-pos-only" onclick="setModule('pos-only')">
                        <i class="bi bi-shop"></i> POS Only Tiers
                    </button>
                    <button type="button" class="btn-toggle" id="btn-hotel-addon" onclick="setModule('hotel-addon')">
                        <i class="bi bi-door-open-fill"></i> Hotel & Lounge Bundles
                    </button>
                </div>
            </div>

            <!-- Pricing Grid (POS Only) -->
            <div class="row g-4 justify-content-center text-start w-100 module-section" id="section-pos-only">
                @foreach($posPlans as $plan)
                    @php
                        $isStarter = strcasecmp($plan->name, 'starter') === 0;
                        $isProfessional = strcasecmp($plan->name, 'professional') === 0;
                        $isEnterprise = strcasecmp($plan->name, 'enterprise') === 0;
                    @endphp

                    <div class="col-lg-4 col-md-6">
                        <div class="pricing-card {{ $isProfessional ? 'featured' : '' }}">
                            @if($isProfessional)
                                <div class="popular-badge"><i class="bi bi-star-fill"></i> MOST POPULAR</div>
                            @endif

                            <div class="card-icon">
                                @if($isStarter)
                                    <i class="bi bi-shop"></i>
                                @elseif($isProfessional)
                                    <i class="bi bi-graph-up-arrow"></i>
                                @elseif($isEnterprise)
                                    <i class="bi bi-building"></i>
                                @else
                                    <i class="bi bi-box-seam"></i>
                                @endif
                            </div>

                            <h3 class="card-plan-name">{{ strtoupper($plan->name) }}</h3>
                            <p class="card-plan-desc">
                                @if($isStarter)
                                    For small shops getting started
                                @elseif($isProfessional)
                                    For growing businesses
                                @elseif($isEnterprise)
                                    For large organizations
                                @else
                                    {{ $plan->description }}
                                @endif
                            </p>
                            
                            <div class="card-price-container">
                                @if($isEnterprise)
                                    <span class="card-price">Custom Pricing</span>
                                @else
                                    <span class="card-price" id="price-{{ $plan->id }}" data-raw-price="{{ (int)$plan->price }}">TZS {{ number_format($plan->price) }}</span>
                                    <span class="card-price-period">/ month</span>
                                @endif
                            </div>

                            <ul class="features-list">
                                @if($plan->max_dukas !== null)
                                    <li>
                                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                        {{ $plan->max_dukas <= 0 ? 'Unlimited Branches' : ($plan->max_dukas . ' Branch' . ($plan->max_dukas > 1 ? 'es' : '')) }}
                                    </li>
                                @endif

                                @if($plan->max_staff !== null)
                                    <li>
                                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                        {{ $plan->max_staff <= 0 ? 'Unlimited Users' : ($plan->max_staff . ' User' . ($plan->max_staff > 1 ? 's' : '')) }}
                                    </li>
                                @endif

                                @if($isStarter)
                                    <!-- Starter specific UI features list visual filler to match screenshot -->
                                    <li>
                                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                        500 Products
                                    </li>
                                @elseif($isProfessional)
                                    <!-- Business specific UI features list visual filler to match screenshot -->
                                    <li>
                                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                        Unlimited Products
                                    </li>
                                @endif

                                @foreach($plan->features as $feature)
                                    <li>
                                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                        {{ $feature->name }}
                                    </li>
                                @endforeach
                            </ul>

                            @if($isEnterprise)
                                <a href="{{ route('contact') }}" class="btn-card btn-card-dark">Contact Sales</a>
                            @else
                                <a href="{{ route('register', ['plan_id' => $plan->id, 'billing' => 'monthly']) }}" 
                                   class="btn-card {{ $isProfessional ? 'btn-card-solid' : 'btn-card-outline' }}" 
                                   id="btn-{{ $plan->id }}">
                                    @if($isStarter)
                                        Start Free Trial
                                    @elseif($isProfessional)
                                        Choose Business
                                    @else
                                        Get Started
                                    @endif
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Pricing Grid (Hotel & Lounge) -->
            <div class="row g-4 justify-content-center text-start w-100 module-section d-none-fade" id="section-hotel-addon" style="opacity: 0; transform: translateY(10px);">
                @foreach($hotelPlans as $plan)
                    @php
                        $isLite = strcasecmp($plan->name, 'guest house lite') === 0;
                        $isStandard = strcasecmp($plan->name, 'hotel standard') === 0;
                        $isPro = strcasecmp($plan->name, 'hotel pro') === 0;
                    @endphp

                    <div class="col-lg-4 col-md-6">
                        <div class="pricing-card {{ $isStandard ? 'featured' : '' }}">
                            @if($isStandard)
                                <div class="popular-badge"><i class="bi bi-star-fill"></i> MOST POPULAR</div>
                            @endif

                            <div class="card-icon">
                                @if($isLite)
                                    <i class="bi bi-house-door"></i>
                                @elseif($isStandard)
                                    <i class="bi bi-calendar-range"></i>
                                @elseif($isPro)
                                    <i class="bi bi-building-gear"></i>
                                @else
                                    <i class="bi bi-box-seam"></i>
                                @endif
                            </div>

                            <h3 class="card-plan-name">{{ strtoupper($plan->name) }}</h3>
                            <p class="card-plan-desc">
                                {{ $plan->description }}
                            </p>
                            
                            <div class="card-price-container">
                                <span class="card-price" id="price-{{ $plan->id }}" data-raw-price="{{ (int)$plan->price }}">TZS {{ number_format($plan->price) }}</span>
                                <span class="card-price-period">/ month</span>
                            </div>

                            <ul class="features-list">
                                @if($plan->max_dukas !== null)
                                    <li>
                                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                        {{ $plan->max_dukas <= 0 ? 'Unlimited Branches' : ($plan->max_dukas . ' Branch' . ($plan->max_dukas > 1 ? 'es' : '')) }}
                                    </li>
                                @endif

                                @if($plan->max_staff !== null)
                                    <li>
                                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                        {{ $plan->max_staff <= 0 ? 'Unlimited Users' : ($plan->max_staff . ' User' . ($plan->max_staff > 1 ? 's' : '')) }}
                                    </li>
                                @endif

                                @if($plan->max_rooms !== null && $plan->max_rooms > 0)
                                    <li>
                                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                        Up to {{ $plan->max_rooms }} Rooms
                                    </li>
                                @endif

                                @foreach($plan->features as $feature)
                                    <li>
                                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                        {{ $feature->name }}
                                    </li>
                                @endforeach
                            </ul>

                            <a href="{{ route('register', ['plan_id' => $plan->id, 'billing' => 'monthly']) }}" 
                               class="btn-card {{ $isStandard ? 'btn-card-solid' : 'btn-card-outline' }}" 
                               id="btn-{{ $plan->id }}">
                                @if($isLite)
                                    Start Free Trial
                                @elseif($isStandard)
                                    Choose Standard
                                @else
                                    Choose Pro
                                @endif
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            </div>

            <!-- Free Trial Info -->
            <div class="trial-note">
                <i class="bi bi-shield-check text-primary fs-5"></i>
                <span>All plans include a 14-day free trial. No credit card required.</span>
            </div>
        </div>
    </main>

    <!-- Trust Badges Footer -->
    <footer class="trust-footer">
        <div class="container-fluid-custom">
            <div class="row align-items-center justify-content-center text-center text-lg-start g-4">
                
                <div class="col-lg-3 d-flex justify-content-center">
                    <div class="trust-badge-col">
                        <div class="trust-badge-icon"><i class="bi bi-lock"></i></div>
                        <div>
                            <h4 class="trust-badge-title">Secure Payments</h4>
                            <p class="trust-badge-desc">Your data is protected</p>
                        </div>
                    </div>
                </div>

                <div class="col-auto d-none d-lg-block"><div class="divider"></div></div>

                <div class="col-lg-3 d-flex justify-content-center">
                    <div class="trust-badge-col">
                        <div class="trust-badge-icon"><i class="bi bi-arrow-repeat"></i></div>
                        <div>
                            <h4 class="trust-badge-title">Cancel Anytime</h4>
                            <p class="trust-badge-desc">No lock-ins, ever</p>
                        </div>
                    </div>
                </div>

                <div class="col-auto d-none d-lg-block"><div class="divider"></div></div>

                <div class="col-lg-3 d-flex justify-content-center">
                    <div class="trust-badge-col">
                        <div class="trust-badge-icon"><i class="bi bi-headset"></i></div>
                        <div>
                            <h4 class="trust-badge-title">24/7 Support</h4>
                            <p class="trust-badge-desc">We're here to help</p>
                        </div>
                    </div>
                </div>

        </div>
    </footer>
@endsection

@section('scripts')
    <script>
        const registerUrl = "{{ route('register') }}";

        function toggleBilling() {
            const isYearly = document.getElementById('billing-toggle').checked;
            setBilling(isYearly);
        }

        function setBilling(isYearly) {
            const toggleCheckbox = document.getElementById('billing-toggle');
            const labelMonthly = document.getElementById('label-monthly');
            const labelYearly = document.getElementById('label-yearly');

            toggleCheckbox.checked = isYearly;

            if (isYearly) {
                labelMonthly.classList.remove('active');
                labelYearly.classList.add('active');
            } else {
                labelMonthly.classList.add('active');
                labelYearly.classList.remove('active');
            }

            // Select all pricing elements with data-raw-price
            document.querySelectorAll('[data-raw-price]').forEach(element => {
                const rawPrice = parseInt(element.getAttribute('data-raw-price'));
                const planId = element.id.replace('price-', '');
                const btn = document.getElementById('btn-' + planId);
                const period = element.nextElementSibling;

                // Calculate discounted price (2 months free for yearly, i.e., pay for 10 months)
                const finalPrice = isYearly ? Math.round((rawPrice * 10) / 12) : rawPrice;

                // Format with commas
                element.textContent = "TZS " + new Intl.NumberFormat().format(finalPrice);

                // Update pricing period text
                if (period && period.classList.contains('card-price-period')) {
                    period.textContent = isYearly ? "/ month, billed annually" : "/ month";
                }

                // Update the registration buttons
                if (btn) {
                    btn.href = `${registerUrl}?plan_id=${planId}&billing=${isYearly ? 'yearly' : 'monthly'}`;
                }
            });
        }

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
        if (new URLSearchParams(window.location.search).get('module') === 'hotel-addon') {
            setModule('hotel-addon');
        }
    </script>
@endsection
