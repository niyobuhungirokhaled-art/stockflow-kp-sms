<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'StockFlowKP — Modern Retail Management')</title>

    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" />
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    @include('layouts.partials.pwa-head')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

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
        html { scroll-behavior: smooth; overflow-x: hidden; }
        body {
            margin: 0;
            font-family: "Inter", sans-serif;
            color: var(--navy);
            background: #fff;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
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

        .btn-install-app {
            border: 1px solid rgba(21, 87, 246, .2);
            color: var(--primary);
            background: var(--soft-blue);
            border-radius: 13px;
            font-weight: 700;
            padding: .74rem .95rem;
            transition: .25s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .45rem;
        }
        .btn-install-app:hover {
            color: #fff;
            background: var(--primary);
            transform: translateY(-2px);
        }

        @media (max-width: 1200px) {
            .container-fluid-custom {
                width: min(100% - 64px, 100%);
            }
        }
        @media (max-width: 991.98px) {
            .site-nav { min-height: 74px; padding-block: 10px; }
            .site-nav .container-fluid-custom { flex-wrap: wrap; }
            .site-nav .navbar-toggler {
                padding: .35rem .55rem;
                border-radius: 10px;
                color: var(--navy);
                background: var(--soft-blue);
                line-height: 1;
            }
            .site-nav .navbar-toggler:focus {
                box-shadow: 0 0 0 3px rgba(21, 87, 246, .18);
            }
            .navbar-collapse {
                flex-basis: 100%;
                width: 100%;
                margin-top: 12px;
                padding: 16px;
                background: #fff;
                border: 1px solid var(--line);
                border-radius: 16px;
                box-shadow: 0 18px 40px rgba(15,23,42,.1);
            }
            .site-nav .nav-link.active::after {
                display: none;
            }
            .site-nav .nav-link.active {
                background: var(--soft-blue);
                border-radius: 10px;
            }
        }
        @media (max-width: 575.98px) {
            .container-fluid-custom { width: min(100% - 32px, 100%); padding-inline: 10px; }
            .brand-name { font-size: 1.08rem; }
            .brand-mark { width: 34px; height: 34px; flex-basis: 34px; }
        }

        /* Global Footer */
        .site-footer {
            background: #07133f;
            color: rgba(255, 255, 255, 0.7);
            padding: 80px 0 40px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 0.92rem;
            position: relative;
            z-index: 10;
        }
        .footer-brand {
            margin-bottom: 25px;
        }
        .footer-brand .brand-name {
            color: #fff;
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -.04em;
        }
        .footer-brand .brand-name span {
            color: var(--orange);
        }
        .footer-desc {
            line-height: 1.6;
            margin-bottom: 25px;
            max-width: 320px;
            color: rgba(255, 255, 255, 0.55);
        }
        .footer-socials {
            display: flex;
            gap: 12px;
        }
        .social-link {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            transition: all 0.25s ease;
            text-decoration: none;
        }
        .social-link:hover {
            background: var(--primary);
            color: #fff;
            transform: translateY(-2px);
        }
        .footer-heading {
            color: #fff;
            font-size: 0.95rem;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 25px;
        }
        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .footer-link-item a {
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .footer-link-item a:hover {
            color: #fff;
            padding-left: 4px;
        }
        .footer-bottom {
            margin-top: 60px;
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.45);
        }
        .footer-bottom a {
            color: rgba(255, 255, 255, 0.45);
            text-decoration: none;
            transition: color 0.2s ease;
        }
        .footer-bottom a:hover {
            color: #fff;
        }
        @media (max-width: 767.98px) {
            .site-footer {
                padding: 48px 0 28px;
            }
            .footer-bottom {
                margin-top: 32px;
                padding-top: 20px;
                text-align: center;
            }
            .footer-heading {
                margin-bottom: 14px;
            }
        }
    </style>
    @yield('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg site-nav">
        <div class="container-fluid-custom d-flex flex-wrap align-items-center justify-content-between">
            <a class="brand d-flex align-items-center gap-2" href="{{ url('/') }}">
                <img src="{{ asset('favicon.png') }}" class="brand-mark" alt="Logo" style="width: 38px; height: 38px; object-fit: contain;">
                <span class="brand-name">STOCKFLOW <span>KP</span></span>
            </a>

            <button class="navbar-toggler ms-auto border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list fs-2"></i>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav mx-auto align-items-lg-center">
                    <li class="nav-item"><a class="nav-link {{ Request::is('/') ? 'active' : '' }}" href="{{ url('/') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link {{ Request::routeIs('features') ? 'active' : '' }}" href="{{ route('features') }}">Features</a></li>
                    <li class="nav-item"><a class="nav-link {{ Request::routeIs('pricing') ? 'active' : '' }}" href="{{ route('pricing') }}">Pricing</a></li>
                    <li class="nav-item"><a class="nav-link {{ Request::routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About</a></li>
                    <li class="nav-item"><a class="nav-link {{ Request::routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Contact</a></li>
                </ul>

                <div class="d-grid gap-2 d-lg-flex align-items-lg-center gap-lg-3 mt-3 mt-lg-0">
                    <div class="dropdown d-grid">
                        <button class="language-btn dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-globe2 me-2"></i>EN</button>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                            <li><a class="dropdown-item" href="#">English</a></li>
                            <li><a class="dropdown-item" href="#">Kiswahili</a></li>
                        </ul>
                    </div>
                    <button type="button" class="btn-install-app d-none" data-pwa-install hidden>
                        <i class="bi bi-download"></i>
                        <span>Install App</span>
                    </button>
                    <a class="btn-brand-outline" href="{{ Route::has('login') ? route('login') : '#' }}">Login</a>
                    <a class="btn btn-brand d-block" href="{{ route('pricing') }}">Start Free Trial</a>
                </div>
            </div>
        </div>
    </nav>

    @yield('content')

    @php
        $sysContact = \App\Models\ContactInfo::getSystemContactInfo();
        $sysSocials = $sysContact?->social_links ?? [];
    @endphp

    <footer class="site-footer">
        <div class="container-fluid-custom">
            <div class="row g-5">
                <div class="col-lg-4 col-md-6">
                    <div class="footer-brand d-flex align-items-center gap-2">
                        <img src="{{ asset('favicon.png') }}" class="brand-mark" alt="Logo" style="width: 38px; height: 38px; object-fit: contain;">
                        <span class="brand-name">{{ $sysContact->company_name ?? 'STOCKFLOW KP' }}</span>
                    </div>
                    <p class="footer-desc">
                        The ultimate cloud operating system for retail shops, POS terminals, hotel management, and multi-branch inventory in East Africa.
                    </p>

                    @if($sysContact?->working_hours ?? "Null")
                        <div class="small text-muted mb-3"><i class="bi bi-clock me-1 text-primary"></i> {{ $sysContact?->working_hours ?? 'N/A' }}</div>
                    @endif

                    <div class="footer-socials d-flex flex-wrap gap-2">
                        @if(!empty($sysSocials['whatsapp']))
                            <a href="{{ $sysSocials['whatsapp'] }}" target="_blank" class="social-link" title="WhatsApp"><i class="bi bi-whatsapp text-success"></i></a>
                        @endif
                        @if(!empty($sysSocials['facebook']))
                            <a href="{{ $sysSocials['facebook'] }}" target="_blank" class="social-link" title="Facebook"><i class="bi bi-facebook"></i></a>
                        @endif
                        @if(!empty($sysSocials['instagram']))
                            <a href="{{ $sysSocials['instagram'] }}" target="_blank" class="social-link" title="Instagram"><i class="bi bi-instagram"></i></a>
                        @endif
                        @if(!empty($sysSocials['x']))
                            <a href="{{ $sysSocials['x'] }}" target="_blank" class="social-link" title="X / Twitter"><i class="bi bi-twitter-x"></i></a>
                        @endif
                        @if(!empty($sysSocials['linkedin']))
                            <a href="{{ $sysSocials['linkedin'] }}" target="_blank" class="social-link" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
                        @endif
                        @if(!empty($sysSocials['youtube']))
                            <a href="{{ $sysSocials['youtube'] }}" target="_blank" class="social-link" title="YouTube"><i class="bi bi-youtube text-danger"></i></a>
                        @endif
                        @if(!empty($sysSocials['tiktok']))
                            <a href="{{ $sysSocials['tiktok'] }}" target="_blank" class="social-link" title="TikTok"><i class="bi bi-tiktok"></i></a>
                        @endif
                        @if(!empty($sysSocials['telegram']))
                            <a href="{{ $sysSocials['telegram'] }}" target="_blank" class="social-link" title="Telegram"><i class="bi bi-telegram text-primary"></i></a>
                        @endif
                    </div>
                </div>

                <div class="col-lg-2 col-md-6 col-6">
                    <h4 class="footer-heading">Product</h4>
                    <ul class="footer-links">
                        <li class="footer-link-item"><a href="{{ route('features') }}">Features</a></li>
                        <li class="footer-link-item"><a href="{{ route('pricing') }}">Pricing</a></li>
                        <li class="footer-link-item"><a href="{{ route('pricing') }}">Free Trial</a></li>
                        <li class="footer-link-item"><a href="{{ route('login') }}">Merchant Login</a></li>
                    </ul>
                </div>

                <div class="col-lg-2 col-md-6 col-6">
                    <h4 class="footer-heading">Company</h4>
                    <ul class="footer-links">
                        <li class="footer-link-item"><a href="{{ route('about') }}">About Us</a></li>
                        <li class="footer-link-item"><a href="{{ route('contact') }}">Contact Support</a></li>
                        <li class="footer-link-item"><a href="{{ route('privacy') }}">Privacy Policy</a></li>
                    </ul>
                </div>

                <div class="col-lg-4 col-md-6">
                    <h4 class="footer-heading">Contact Support</h4>
                    <ul class="footer-links">
                        @if($sysContact && $sysContact->primary_phone)
                            <li class="footer-link-item"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $sysContact->primary_phone) }}" class="d-flex align-items-center gap-2"><i class="bi bi-telephone text-primary"></i> {{ $sysContact->primary_phone }} (Primary)</a></li>
                        @endif
                        @if($sysContact && $sysContact->secondary_phone)
                            <li class="footer-link-item"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $sysContact->secondary_phone) }}" class="d-flex align-items-center gap-2"><i class="bi bi-telephone text-secondary"></i> {{ $sysContact->secondary_phone }} (Sec)</a></li>
                        @endif
                        @if($sysContact && $sysContact->third_phone)
                            <li class="footer-link-item"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $sysContact->third_phone) }}" class="d-flex align-items-center gap-2"><i class="bi bi-telephone text-info"></i> {{ $sysContact->third_phone }} (Hotline)</a></li>
                        @endif


                        @if($sysContact && $sysContact->address)
                            <li class="footer-link-item"><span class="d-flex align-items-center gap-2 text-muted"><i class="bi bi-geo-alt text-primary"></i> {{ $sysContact->address }}</span></li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <span>© {{ date('Y') }} StockFlowKP. All rights reserved.</span>
                <div class="d-flex gap-4">
                    <a href="{{ route('privacy') }}">Privacy Policy</a>
                    <a href="#">Terms of Use</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('layouts.partials.pwa-scripts')
    @yield('scripts')
</body>
</html>
