@extends('layouts.landing')

@section('title', 'StockFlowKP — Modern Retail Management')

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
            background: #fff;
            -webkit-font-smoothing: antialiased;
        }

        .container-fluid-custom {
            width: min(100% - 48px, 1440px);
            margin-inline: auto;
        }

        .site-nav {
            min-height: 90px;
            background: rgba(255, 255, 255, .94);
            border-bottom: 1px solid rgba(7, 19, 63, .08);
            backdrop-filter: blur(14px);
            z-index: 1000;
        }

        .brand { text-decoration: none; color: var(--navy); }
        .brand-mark { width: 42px; height: 42px; flex: 0 0 42px; }
        .brand-name { font-size: 1.35rem; font-weight: 800; letter-spacing: -.04em; }
        .brand-name span { color: var(--orange); }

        .site-nav .nav-link {
            color: var(--navy);
            font-weight: 500;
            padding: .75rem 1rem !important;
        }
        .site-nav .nav-link:hover { color: var(--primary); }

        .language-btn {
            border: 1px solid var(--line);
            color: var(--navy);
            font-weight: 600;
            background: #fff;
            border-radius: 14px;
            padding: .7rem 1rem;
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
        }
        .btn-brand:hover {
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(21, 87, 246, .3);
        }

        .hero {
            min-height: 690px;
            padding: 92px 0 70px;
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 20% 88%, rgba(21,87,246,.12), transparent 34%),
                radial-gradient(circle at 54% 18%, rgba(82,155,255,.13), transparent 31%),
                linear-gradient(115deg, #fff 0%, #f8fbff 50%, #eef5ff 100%);
        }
        .hero::after {
            content: "";
            position: absolute;
            width: 650px;
            height: 650px;
            left: -240px;
            bottom: -480px;
            border: 80px solid rgba(21,87,246,.045);
            border-radius: 50%;
        }

        .hero-copy { position: relative; z-index: 2; }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            padding: .62rem 1rem;
            border: 1px solid #dce8ff;
            border-radius: 999px;
            background: rgba(255,255,255,.88);
            color: var(--primary);
            font-size: .9rem;
            font-weight: 600;
            box-shadow: 0 8px 24px rgba(20,53,120,.07);
        }

        .hero-title {
            max-width: 720px;
            margin: 30px 0 18px;
            font-size: clamp(2.8rem, 5vw, 5rem);
            line-height: 1.03;
            letter-spacing: -.065em;
            font-weight: 800;
        }
        .hero-title .accent {
            color: transparent;
            background: linear-gradient(120deg, #2445e9, #0781ff);
            background-clip: text;
            -webkit-background-clip: text;
        }
        .hero-subtitle {
            max-width: 610px;
            color: var(--muted);
            font-size: 1.15rem;
            line-height: 1.72;
        }

        .benefit {
            display: flex;
            align-items: center;
            gap: .65rem;
            color: #465272;
            font-weight: 500;
        }
        .benefit i {
            display: grid;
            place-items: center;
            width: 21px;
            height: 21px;
            color: #fff;
            background: var(--primary);
            border-radius: 50%;
            font-size: .72rem;
        }

        .btn-hero { min-width: 205px; padding: 1rem 1.5rem; }
        .btn-demo {
            min-width: 190px;
            padding: .95rem 1.45rem;
            color: var(--primary);
            background: rgba(255,255,255,.8);
            border: 1px solid #c9d4e8;
            border-radius: 13px;
            font-weight: 600;
            transition: .25s ease;
        }
        .btn-demo:hover { color: var(--primary-dark); border-color: var(--primary); background: #fff; }
        .trust-note { color: #596580; font-size: .93rem; font-weight: 500; }
        .trust-note i { color: var(--primary); font-size: 1.25rem; }
        .trust-divider { width: 1px; height: 24px; background: #d6deeb; }

        .product-stage {
            min-height: 540px;
            position: relative;
            z-index: 2;
        }
        .store-backdrop {
            position: absolute;
            inset: -92px -200px -70px 34%;
            background:
                linear-gradient(90deg, rgba(244,249,255,.95), rgba(244,249,255,.1) 35%),
                repeating-linear-gradient(0deg, rgba(132,86,42,.18) 0 18px, rgba(255,255,255,.5) 18px 39px),
                linear-gradient(130deg, #dcc5a5, #8d6038);
            filter: blur(2px);
            opacity: .5;
        }

        .laptop {
            width: min(670px, 92%);
            aspect-ratio: 1.42;
            position: absolute;
            left: 2%;
            top: 38px;
            padding: 13px;
            border-radius: 25px 25px 14px 14px;
            background: linear-gradient(145deg, #0d111b, #343b47);
            box-shadow: 0 36px 65px rgba(14,25,55,.28);
            transform: perspective(1200px) rotateY(-2deg);
        }
        .laptop::after {
            content: "";
            position: absolute;
            left: -5%; right: -5%; bottom: -18px;
            height: 22px;
            border-radius: 2px 2px 15px 15px;
            background: linear-gradient(#dfe3e9, #aeb5c0);
            box-shadow: 0 10px 20px rgba(0,0,0,.15);
        }

        .dashboard-screen {
            height: 100%;
            display: grid;
            grid-template-columns: 24% 76%;
            overflow: hidden;
            border-radius: 14px 14px 8px 8px;
            background: #f7f9fd;
            color: #0c1739;
            font-size: 10px;
        }
        .screen-side { padding: 20px 12px; background: #fff; border-right: 1px solid #e9edf5; }
        .mini-brand { display: flex; align-items: center; gap: 6px; font-weight: 800; margin-bottom: 20px; }
        .mini-logo { width: 18px; height: 18px; border-radius: 6px; background: linear-gradient(135deg, var(--orange) 0 45%, var(--primary) 46%); }
        .screen-nav { display: flex; align-items: center; gap: 8px; margin: 5px 0; padding: 8px; border-radius: 6px; color: #59627a; }
        .screen-nav.active { color: #fff; background: var(--primary); }
        .screen-main { padding: 18px; }
        .screen-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
        .screen-head-title { font-size: 15px; }
        .branch-pill { padding: 6px 9px; background: #fff; border: 1px solid #dfe5ee; border-radius: 6px; }
        .revenue-card {
            padding: 17px;
            color: #fff;
            border-radius: 11px;
            background: linear-gradient(135deg, #071d75, #075af0);
            box-shadow: 0 12px 20px rgba(17,72,207,.2);
        }
        .revenue-card strong { display: block; margin: 5px 0; font-size: 20px; }
        .growth { color: #57e9a3; }
        .metric-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 9px; margin: 11px 0; }
        .mini-card { padding: 11px; background: #fff; border: 1px solid #edf0f5; border-radius: 9px; }
        .mini-card i { color: var(--primary); font-size: 15px; }
        .mini-card span { display: block; margin: 7px 0 4px; color: #6f7890; }
        .mini-card strong { font-size: 14px; }
        .orders { padding: 11px; background: #fff; border: 1px solid #edf0f5; border-radius: 9px; }
        .order { display: grid; grid-template-columns: 1fr 1fr auto; gap: 6px; padding: 8px 0; border-bottom: 1px solid #edf0f5; }
        .order:last-child { border-bottom: 0; }
        .status { padding: 3px 6px; color: #059669; background: #e8fbf2; border-radius: 99px; }

        .phone {
            position: absolute;
            width: 205px;
            height: 430px;
            right: 1%;
            bottom: -4px;
            padding: 9px;
            border: 4px solid #111722;
            border-radius: 35px;
            background: #111722;
            box-shadow: 0 28px 50px rgba(14,25,55,.3);
        }
        .phone-screen { height: 100%; padding: 15px 11px; overflow: hidden; border-radius: 24px; background: #f8faff; font-size: 7.5px; }
        .phone-notch { position: absolute; width: 70px; height: 18px; left: 50%; top: 8px; transform: translateX(-50%); border-radius: 0 0 12px 12px; background: #111722; }
        .phone-head { display: flex; justify-content: space-between; margin: 17px 0 14px; font-weight: 800; }
        .phone .revenue-card strong { font-size: 15px; }
        .phone .metric-row { grid-template-columns: repeat(3, 1fr); gap: 5px; }
        .phone .mini-card { padding: 7px 5px; text-align: center; }
        .phone .mini-card i { font-size: 12px; }
        .phone .mini-card strong { font-size: 10px; }

        .growth-float {
            position: absolute;
            left: 40%;
            bottom: -10px;
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px 24px;
            border: 1px solid #e7ebf2;
            border-radius: 16px;
            background: rgba(255,255,255,.95);
            box-shadow: 0 18px 38px rgba(20,53,120,.16);
        }
        .growth-float i { color: var(--primary); font-size: 2rem; }
        .growth-float strong { display: block; color: var(--primary); font-size: 1.65rem; line-height: 1; }
        .growth-float span { color: var(--muted); font-size: .9rem; }

        .clients { padding: 36px 0 42px; background: #fff; border-top: 1px solid #eef1f5; }
        .clients-title { color: #68738d; font-size: .95rem; }
        .client-name { color: #69738d; font-weight: 700; font-size: 1.05rem; white-space: nowrap; }

        /* Removed viewport constraints to allow vertical scrolling */

        @media (max-width: 1199.98px) {
            .hero { padding-top: 70px; }
            .product-stage { min-height: 480px; }
            .phone { width: 175px; height: 370px; }
            .growth-float { left: 34%; }
        }
        @media (max-width: 991.98px) {
            .site-nav { min-height: 74px; }
            .navbar-collapse { margin-top: 14px; padding: 18px; background: #fff; border: 1px solid var(--line); border-radius: 16px; box-shadow: 0 18px 40px rgba(15,23,42,.1); }
            .hero { padding: 65px 0 45px; }
            .hero-copy { text-align: center; }
            .hero-title, .hero-subtitle { margin-inline: auto; }
            .benefits, .hero-actions, .trust-row { justify-content: center; }
            .product-stage { min-height: 520px; margin-top: 35px; }
            .laptop { left: 4%; }
            .phone { right: 5%; }
        }
        @media (max-width: 767.98px) {
            .hero { padding: 48px 0 40px; min-height: auto; }
            .hero-badge { font-size: .82rem; padding: .5rem .85rem; }
            .hero-title { margin: 20px 0 14px; }
            .product-stage { min-height: 410px; margin-top: 24px; }
            .laptop { width: 92%; left: 2%; top: 20px; }
            .phone { width: 145px; height: 305px; right: 2%; bottom: 0; }
            .growth-float { left: 10%; bottom: 6px; padding: 12px 16px; }
        }
        @media (max-width: 575.98px) {
            .container-fluid-custom { width: min(100% - 24px, 1440px); padding-inline: 6px; }
            .brand-name { font-size: 1.08rem; }
            .brand-mark { width: 34px; height: 34px; flex-basis: 34px; }
            .hero { padding: 34px 0 32px; }
            .hero-title { font-size: clamp(1.95rem, 8.5vw, 2.5rem); letter-spacing: -.045em; line-height: 1.08; }
            .hero-subtitle { font-size: .96rem; line-height: 1.6; }
            .benefit { font-size: .86rem; }
            .hero-actions { flex-direction: column; gap: .75rem !important; }
            .btn-hero, .btn-demo { width: 100%; min-width: 0; padding: .88rem 1.15rem; }
            .trust-divider { display: none; }
            .trust-row { flex-wrap: wrap; gap: 10px 18px !important; }
            .trust-note { font-size: .84rem; }
            .product-stage { min-height: 295px; margin-top: 12px; }
            .laptop { width: 92%; left: 0; top: 14px; padding: 8px; border-radius: 16px 16px 10px 10px; }
            .laptop::after { height: 14px; bottom: -11px; }
            .dashboard-screen { font-size: 5.8px; border-radius: 10px 10px 6px 6px; }
            .screen-side { padding: 8px 4px; }
            .mini-brand { margin-bottom: 10px; font-size: 6px; }
            .screen-main { padding: 8px; }
            .screen-head { margin-bottom: 8px; }
            .screen-head-title { font-size: 9px; }
            .screen-nav { padding: 3.5px; gap: 3px; margin: 2px 0; }
            .revenue-card { padding: 7px; border-radius: 7px; }
            .revenue-card strong { font-size: 11px; margin: 2px 0; }
            .metric-row { gap: 5px; margin: 6px 0; }
            .mini-card { padding: 5px; border-radius: 6px; }
            .mini-card i { font-size: 10px; }
            .mini-card span { margin: 3px 0 2px; }
            .mini-card strong { font-size: 8px; }
            .orders { padding: 6px; border-radius: 6px; }
            .order { padding: 4px 0; }
            .phone { width: 104px; height: 218px; right: 0; bottom: 0; border-radius: 20px; padding: 5px; border-width: 2px; }
            .phone-screen { padding: 7px 5px; border-radius: 15px; font-size: 4.8px; }
            .phone-notch { width: 38px; height: 9px; top: 4px; }
            .phone-head { margin: 9px 0 6px; }
            .phone .revenue-card strong { font-size: 8px; }
            .phone .mini-card { padding: 4px 2px; }
            .phone .mini-card i { font-size: 7px; }
            .phone .mini-card strong { font-size: 6px; }
            .growth-float { left: 2%; bottom: 4px; padding: 8px 12px; gap: 7px; border-radius: 12px; }
            .growth-float i { font-size: 1.15rem; }
            .growth-float strong { font-size: .95rem; }
            .growth-float span { font-size: .65rem; }
            .clients { padding: 28px 0 32px; }
            .client-name { font-size: .83rem; }
        }
    </style>
@endsection

@section('content')
    <main>
        <section class="hero">
            <div class="container-fluid-custom">
                <div class="row align-items-center g-5">
                    <div class="col-lg-6 hero-copy">
                        <div class="hero-badge"><i class="bi bi-star"></i>New: Multi-Branch Support</div>
                        <h1 class="hero-title">The Operating System for Modern <span class="accent">Retail.</span></h1>
                        <p class="hero-subtitle">Manage sales, inventory, purchases, expenses and multiple branches from one powerful platform.</p>

                        <div class="row g-2 g-sm-3 my-4 benefits text-start">
                            <div class="col-12 col-sm-6"><div class="benefit"><i class="bi bi-check-lg"></i>Real-time Inventory</div></div>
                            <div class="col-12 col-sm-6"><div class="benefit"><i class="bi bi-check-lg"></i>Powerful Analytics</div></div>
                            <div class="col-12 col-sm-6"><div class="benefit"><i class="bi bi-check-lg"></i>Multi-Branch Management</div></div>
                            <div class="col-12 col-sm-6"><div class="benefit"><i class="bi bi-check-lg"></i>Secure &amp; Reliable</div></div>
                        </div>

                        @php
                            $sysContact = \App\Models\ContactInfo::getSystemContactInfo();
                        @endphp
                        <div class="d-flex gap-3 mt-4 hero-actions">
                            <a class="btn btn-brand btn-hero" href="{{ route('pricing') }}">Get Started Free <i class="bi bi-arrow-right ms-2"></i></a>
                            <a class="btn btn-demo" href="{{ $sysContact && $sysContact->demo_link ? $sysContact->demo_link : route('pricing') }}" @if($sysContact && $sysContact->demo_link) target="_blank" @endif>Watch Demo <i class="bi bi-play-circle ms-2"></i></a>
                        </div>

                        <div class="d-flex align-items-center gap-4 mt-4 pt-2 trust-row">
                            <div class="trust-note d-flex align-items-center gap-2"><i class="bi bi-shield-check"></i>Verified &amp; Secure</div>
                            <span class="trust-divider"></span>
                            <div class="trust-note d-flex align-items-center gap-2"><i class="bi bi-people"></i>1,000+ Businesses Trust Us</div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="product-stage">
                            <div class="store-backdrop"></div>
                            <div class="laptop">
                                <div class="dashboard-screen">
                                    <aside class="screen-side">
                                        <div class="mini-brand"><img src="{{ asset('favicon.png') }}" style="width:18px;height:18px;margin-right:6px;object-fit:contain" alt="Logo">STOCKFLOW <span style="color:#ff7a00">KP</span></div>
                                        <div class="screen-nav active"><i class="bi bi-grid"></i>Dashboard</div>
                                        <div class="screen-nav"><i class="bi bi-cart"></i>Sales</div>
                                        <div class="screen-nav"><i class="bi bi-box"></i>Stock</div>
                                        <div class="screen-nav"><i class="bi bi-bag"></i>Products</div>
                                        <div class="screen-nav"><i class="bi bi-receipt"></i>Purchases</div>
                                        <div class="screen-nav"><i class="bi bi-wallet2"></i>Expenses</div>
                                        <div class="screen-nav"><i class="bi bi-bar-chart"></i>Reports</div>
                                        <div class="screen-nav"><i class="bi bi-people"></i>Customers</div>
                                        <div class="screen-nav"><i class="bi bi-gear"></i>Settings</div>
                                    </aside>
                                    <section class="screen-main">
                                        <div class="screen-head"><strong class="screen-head-title">Dashboard</strong><span class="branch-pill"><i class="bi bi-building me-1"></i>Main Branch</span></div>
                                        <div class="revenue-card"><small>Total Revenue</small><strong>TZS 18,500,000</strong><span class="growth">↑ 12.4%</span> <small>vs last month</small></div>
                                        <div class="metric-row">
                                            <div class="mini-card"><i class="bi bi-box-seam"></i><span>Total Stock Items</span><strong>840</strong></div>
                                            <div class="mini-card"><i class="bi bi-bag-check"></i><span>Pending Orders</span><strong>7</strong></div>
                                            <div class="mini-card"><i class="bi bi-exclamation-triangle"></i><span>Low Stock Items</span><strong>12</strong></div>
                                        </div>
                                        <div class="orders"><div class="d-flex justify-content-between mb-1"><strong>Recent Orders</strong><span style="color:#1557f6">View all</span></div><div class="order"><span>ORD-1052</span><span>TZS 250,000</span><span class="status">Completed</span></div><div class="order"><span>ORD-1051</span><span>TZS 125,000</span><span class="status" style="color:#b45309;background:#fff5de">Processing</span></div><div class="order"><span>ORD-1050</span><span>TZS 320,000</span><span class="status">Completed</span></div></div>
                                    </section>
                                </div>
                            </div>

                            <div class="phone">
                                <span class="phone-notch"></span>
                                <div class="phone-screen">
                                    <div class="phone-head"><span>STOCKFLOW <b style="color:#ff7a00">KP</b></span><i class="bi bi-bell"></i></div>
                                    <div class="d-flex justify-content-between mb-2"><strong>Hello, John 👋</strong><span>Main Branch</span></div>
                                    <div class="revenue-card"><small>Total Revenue</small><strong>TZS 18,500,000</strong><span class="growth">↑ 12.4%</span></div>
                                    <div class="metric-row"><div class="mini-card"><i class="bi bi-box"></i><span>Stock Items</span><strong>840</strong></div><div class="mini-card"><i class="bi bi-bag"></i><span>Orders</span><strong>7</strong></div><div class="mini-card"><i class="bi bi-exclamation-triangle"></i><span>Low Stock</span><strong>12</strong></div></div>
                                    <div class="metric-row"><div class="mini-card"><i class="bi bi-graph-up"></i><span>Sales Today</span><strong>TZS 2.45M</strong></div><div class="mini-card"><i class="bi bi-building"></i><span>Branches</span><strong>4</strong></div><div class="mini-card"><i class="bi bi-people"></i><span>Suppliers</span><strong>23</strong></div></div>
                                </div>
                            </div>

                            <div class="growth-float"><i class="bi bi-graph-up-arrow"></i><div><strong>+30%</strong><span>Sales Growth</span></div></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="clients">
            <div class="container-fluid-custom text-center">
                <p class="clients-title mb-4">Trusted by businesses of all sizes</p>
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-4 align-items-center">
                    <div class="col client-name"><i class="bi bi-cart3 me-2"></i>SAYARI DUKA</div>
                    <div class="col client-name"><i class="bi bi-bag me-2"></i>FreshMart</div>
                    <div class="col client-name"><i class="bi bi-search me-2"></i>QuickShop</div>
                    <div class="col client-name"><i class="bi bi-cart4 me-2"></i>BORA Market</div>
                    <div class="col client-name"><i class="bi bi-grid-fill me-2"></i>SmartRetail</div>
                    <div class="col client-name"><i class="bi bi-bag me-2"></i>Daily Needs</div>
                </div>
            </div>
        </section>
    </main>

@endsection