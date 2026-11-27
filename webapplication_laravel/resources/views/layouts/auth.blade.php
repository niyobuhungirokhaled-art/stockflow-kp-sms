<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name', 'StockFlowKP') }}</title>

    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" />
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    @include('layouts.partials.pwa-head')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('assets/css/core/libs.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/hope-ui.min.css?v=2.0.0') }}" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --brand-primary: #4f46e5;
            --brand-primary-light: #eef2ff;
            --brand-dark: #0f172a;
            --brand-dark-soft: #1e293b;
            --brand-gray: #64748b;
            --brand-border: #e2e8f0;
            --bg-light: #f8fafc;
            --bg-white: #ffffff;
            --success-soft: #ecfdf5;
            --shadow-soft: 0 20px 50px rgba(15, 23, 42, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background:
                radial-gradient(circle at top left, rgba(79, 70, 229, 0.08), transparent 30%),
                radial-gradient(circle at bottom right, rgba(99, 102, 241, 0.08), transparent 28%),
                var(--bg-light);
            color: var(--brand-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            letter-spacing: -0.01em;
        }

        .navbar {
            backdrop-filter: blur(20px) saturate(180%);
            background: rgba(255, 255, 255, 0.82);
            border-bottom: 1px solid rgba(15, 23, 42, 0.06);
            padding: 16px 0;
            transition: all 0.3s ease;
        }

        .navbar .container {
            position: relative;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.8rem;
            letter-spacing: -0.04em;
            color: var(--brand-dark) !important;
        }

        .navbar-brand .text-primary {
            color: #2563eb !important;
        }

        .lang-btn {
            border: 1px solid var(--brand-border);
            background: rgba(255, 255, 255, 0.9);
            color: var(--brand-dark);
            border-radius: 12px;
            padding: 8px 14px;
            font-weight: 600;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
        }

        .lang-btn:hover {
            background: #fff;
            color: var(--brand-dark);
            border-color: #cbd5e1;
        }

        .auth-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 120px 20px 70px;
        }

        .auth-card {
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: 30px;
            padding: 0;
            width: 100%;
            max-width: 1120px;
            min-height: 680px;
            overflow: hidden;
            box-shadow: var(--shadow-soft);
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            backdrop-filter: blur(18px);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .auth-split {
            display: grid;
            grid-template-columns: 420px 1fr;
            min-height: 680px;
        }

        .auth-side {
            background: linear-gradient(180deg, rgba(7, 19, 63, 0.86) 0%, rgba(15, 23, 42, 0.93) 100%), 
                        url('{{ asset('assets/images/african_pos_checkout.png') }}') no-repeat center center;
            background-size: cover;
            color: #fff;
            padding: 42px 34px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .auth-side::before {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: rgba(99, 102, 241, 0.16);
            top: -60px;
            right: -80px;
            filter: blur(10px);
        }

        .auth-side::after {
            content: "";
            position: absolute;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            bottom: -70px;
            left: -70px;
        }

        .auth-side-content,
        .auth-side-footer {
            position: relative;
            z-index: 2;
        }

        .side-badge {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 22px;
        }

        .auth-side h2 {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1.25;
            margin-bottom: 14px;
            color: #fff;
        }

        .auth-side p {
            color: rgba(255, 255, 255, 0.72);
            font-size: 0.98rem;
            line-height: 1.75;
            margin-bottom: 0;
        }

        .feature-list {
            display: grid;
            gap: 14px;
            margin-top: 28px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.92);
        }

        .feature-item i {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.12);
            font-size: 0.95rem;
        }

        .side-mini-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 18px;
            padding: 18px 18px;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .side-mini-card small {
            display: block;
            color: rgba(255, 255, 255, 0.65);
            margin-bottom: 6px;
            font-size: 0.8rem;
        }

        .side-mini-card strong {
            font-size: 1rem;
            font-weight: 700;
            color: #fff;
        }

        .auth-main {
            padding: 42px 44px;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.96) 0%, #ffffff 100%);
            overflow: auto;
        }

        .auth-title {
            font-size: 2.15rem;
            font-weight: 800;
            letter-spacing: -0.04em;
            color: #020617;
            margin-bottom: 0.5rem;
        }

        .auth-subtitle {
            color: var(--brand-gray);
            font-size: 1rem;
            margin-bottom: 28px;
        }

        .form-label {
            font-weight: 700;
            font-size: 0.78rem;
            color: var(--brand-dark);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .form-control,
        .form-select {
            border: 1px solid var(--brand-border);
            border-radius: 16px;
            min-height: 54px;
            padding: 12px 16px;
            font-size: 0.96rem;
            transition: all 0.2s ease;
            box-shadow: none;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--brand-primary);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.10);
        }

        .input-group-text {
            background-color: #fff;
            border: 1px solid var(--brand-border);
            border-right: none;
            border-radius: 16px 0 0 16px;
            color: #64748b;
            padding-left: 16px;
            padding-right: 14px;
        }

        .input-group .form-control,
        .input-group .form-select {
            border-left: none;
            border-radius: 0 16px 16px 0;
        }

        .input-group:focus-within .input-group-text {
            border-color: var(--brand-primary);
            color: var(--brand-primary);
        }

        .btn-black {
            background: linear-gradient(135deg, #111827, #0f172a);
            color: white;
            min-height: 56px;
            padding: 14px 28px;
            border-radius: 16px;
            font-weight: 700;
            transition: 0.3s ease;
            border: none;
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.15);
        }

        .btn-black:hover {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            color: white;
            transform: translateY(-1px);
        }

        .auth-note {
            font-size: 0.92rem;
            color: var(--brand-gray);
        }

        .footer {
            padding: 26px 0 34px;
            border-top: 1px solid rgba(226, 232, 240, 0.7);
            background: transparent;
            text-align: center;
        }

        .footer p {
            color: #94a3b8;
        }

        @media (max-width: 991px) {
            .auth-card {
                max-width: 760px;
                min-height: auto;
            }

            .auth-split {
                grid-template-columns: 1fr;
            }

            .auth-side {
                display: none;
            }

            .auth-main {
                padding: 32px 24px;
            }

            .auth-title {
                font-size: 1.8rem;
            }
        }

        @media (max-width: 576px) {
            .navbar {
                padding: 12px 0;
            }

            .navbar-brand {
                font-size: 1.4rem;
            }

            .auth-container {
                padding: 95px 14px 40px;
            }

            .auth-card {
                border-radius: 22px;
            }

            .auth-main {
                padding: 24px 18px;
            }

            .auth-title {
                font-size: 1.55rem;
            }

            .lang-btn {
                padding: 7px 10px;
                font-size: 0.85rem;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container d-flex align-items-center justify-content-between">
            <div></div>

            <a class="navbar-brand m-0" href="/">
                {{ __('welcome.brand_name') }}<span class="text-primary">{{ __('welcome.brand_suffix') }}</span>
            </a>

            <div class="dropdown">
                <button class="btn btn-sm lang-btn dropdown-toggle d-flex align-items-center gap-2" type="button" id="langDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="ri-global-line"></i>
                    <span>{{ strtoupper(app()->getLocale()) }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="langDropdown" style="border-radius: 14px;">
                    <li><a class="dropdown-item {{ app()->getLocale() == 'en' ? 'active' : '' }}" href="{{ route('lang.switch', 'en') }}">🇬🇧 English</a></li>
                    <li><a class="dropdown-item {{ app()->getLocale() == 'sw' ? 'active' : '' }}" href="{{ route('lang.switch', 'sw') }}">🇹🇿 Kiswahili</a></li>
                    <li><a class="dropdown-item {{ app()->getLocale() == 'fr' ? 'active' : '' }}" href="{{ route('lang.switch', 'fr') }}">🇫🇷 Français</a></li>
                    <li><a class="dropdown-item {{ app()->getLocale() == 'rn' ? 'active' : '' }}" href="{{ route('lang.switch', 'rn') }}">🇧🇮 Kirundi</a></li>
                    <li><a class="dropdown-item {{ app()->getLocale() == 'ar' ? 'active' : '' }}" href="{{ route('lang.switch', 'ar') }}">🇸🇦 Arabic</a></li>
                    <li><a class="dropdown-item {{ app()->getLocale() == 'pt' ? 'active' : '' }}" href="{{ route('lang.switch', 'pt') }}">🇵🇹 Portuguese</a></li>
                    <li><a class="dropdown-item {{ app()->getLocale() == 'ha' ? 'active' : '' }}" href="{{ route('lang.switch', 'ha') }}">🇳🇬 Hausa</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-split">
                <div class="auth-side">
                    <div class="auth-side-content">
                        <div class="side-badge">
                            <i class="ri-store-2-line"></i>
                        </div>

                        <h2>Grow your business with clarity and control</h2>
                        <p>
                            StockFlowKP helps you manage products, branches, users, and sales with a clean and modern experience built for growing businesses.
                        </p>

                        <div class="feature-list">
                            <div class="feature-item">
                                <i class="ri-check-line"></i>
                                <span>Simple setup process</span>
                            </div>
                            <div class="feature-item">
                                <i class="ri-check-line"></i>
                                <span>Smart multi-branch tools</span>
                            </div>
                            <div class="feature-item">
                                <i class="ri-check-line"></i>
                                <span>Secure and reliable access</span>
                            </div>
                        </div>
                    </div>

                    <div class="auth-side-footer">
                        <div class="side-mini-card">
                            <small>Designed for</small>
                            <strong>Modern shops, stores and growing businesses</strong>
                        </div>
                    </div>
                </div>

                <div class="auth-main">
                    @yield('content')
                </div>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p class="small mb-0">{{ __('welcome.footer_copyright') }}</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @include('layouts.partials.pwa-scripts')
</body>

</html>
