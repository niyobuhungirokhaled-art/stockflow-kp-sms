@extends('layouts.landing')

@section('title', __('auth.reset_password_title') ?? 'Reset Password — StockFlowKP')

@section('styles')
<style>
    @import url('https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css');

    .login-section {
        width: 100%;
        min-height: calc(100vh - 140px);
        background: radial-gradient(circle at 10% 20%, rgba(21, 87, 246, 0.04), transparent 45%),
                    radial-gradient(circle at 90% 80%, rgba(255, 122, 0, 0.03), transparent 45%),
                    #f8fafc;
        padding: 80px 15px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .login-container-inner {
        width: 100%;
        max-width: 1040px;
        margin: 0 auto;
    }

    .login-card {
        display: grid;
        grid-template-columns: 440px 1fr;
        background: #fff;
        border-radius: 28px;
        overflow: hidden;
        box-shadow: 0 20px 48px -10px rgba(7, 19, 63, 0.05),
                    0 0 1px 1px rgba(7, 19, 63, 0.02);
        border: 1px solid rgba(226, 232, 240, 0.8);
        min-height: 560px;
    }

    /* Left Side Branding Image */
    .login-side {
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

    .login-side-content,
    .login-side-footer {
        position: relative;
        z-index: 2;
    }

    .side-badge {
        width: 54px;
        height: 54px;
        border-radius: 18px;
        background: rgba(255, 255, 255, 0.12);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        margin-bottom: 20px;
    }

    .login-side h2 {
        font-size: 1.85rem;
        font-weight: 800;
        line-height: 1.3;
        margin-bottom: 12px;
        color: #fff;
        letter-spacing: -0.02em;
    }

    .login-side p {
        color: rgba(255, 255, 255, 0.75);
        font-size: 0.95rem;
        line-height: 1.7;
        margin-bottom: 0;
    }

    .feature-list {
        display: grid;
        gap: 12px;
        margin-top: 24px;
    }

    .feature-item {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 500;
        font-size: 0.9rem;
        color: rgba(255, 255, 255, 0.9);
    }

    .feature-item i {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.12);
        font-size: 0.85rem;
    }

    .side-mini-card {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 16px;
        padding: 16px;
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
    }

    .side-mini-card small {
        display: block;
        color: rgba(255, 255, 255, 0.65);
        margin-bottom: 4px;
        font-size: 0.78rem;
    }

    .side-mini-card strong {
        font-size: 0.92rem;
        font-weight: 700;
        color: #fff;
    }

    /* Right Side Form */
    .login-main {
        padding: 50px 48px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .auth-title {
        font-size: 2rem;
        font-weight: 800;
        letter-spacing: -0.03em;
        color: #07133f;
        margin-bottom: 6px;
    }

    .auth-subtitle {
        color: #667085;
        font-size: 0.95rem;
        margin-bottom: 30px;
    }

    .form-label-custom {
        font-weight: 700;
        font-size: 0.78rem;
        color: #07133f;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        display: block;
    }

    .input-field-group {
        display: flex;
        align-items: center;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background-color: #f8fafc;
        transition: all 0.2s ease;
        overflow: hidden;
    }

    .input-field-group:focus-within {
        border-color: #1557f6;
        background-color: #fff;
        box-shadow: 0 0 0 4px rgba(21, 87, 246, 0.08);
    }

    .input-icon {
        padding: 12px 14px;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        border-right: none;
        flex-shrink: 0;
    }

    .input-field-group:focus-within .input-icon {
        color: #1557f6;
    }

    .input-field-group .form-control {
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        padding: 12px 16px 12px 2px;
        font-size: 0.95rem;
        color: #07133f;
        width: 100%;
        min-height: auto;
    }

    .input-field-group .form-control::placeholder {
        color: #94a3b8;
    }

    .btn-black-custom {
        background: linear-gradient(135deg, #07133f, #030a21);
        color: white;
        min-height: 54px;
        padding: 14px 28px;
        border-radius: 14px;
        font-weight: 700;
        transition: all 0.25s ease;
        border: none;
        box-shadow: 0 10px 25px rgba(7, 19, 63, 0.12);
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-black-custom:hover {
        background: linear-gradient(135deg, #1557f6, #0e3dcc);
        color: white;
        transform: translateY(-1px);
        box-shadow: 0 12px 28px rgba(21, 87, 246, 0.18);
    }

    /* Responsive */
    @media (max-width: 991px) {
        .login-card {
            grid-template-columns: 1fr;
            max-width: 540px;
            margin: 0 auto;
        }

        .login-side {
            display: none;
        }

        .login-main {
            padding: 40px 30px;
        }
    }

    @media (max-width: 576px) {
        .login-section {
            padding: 40px 10px;
        }
        .login-main {
            padding: 30px 20px;
        }
        .auth-title {
            font-size: 1.7rem;
        }
    }
</style>
@endsection

@section('content')
<main class="login-section">
    <div class="login-container-inner">
        <div class="login-card">
            
            <!-- Left side visual -->
            <div class="login-side">
                <div class="login-side-content">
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

                <div class="login-side-footer">
                    <div class="side-mini-card">
                        <small>Designed for</small>
                        <strong>Modern shops, stores and growing businesses</strong>
                    </div>
                </div>
            </div>

            <!-- Right side form -->
            <div class="login-main">
                <div class="text-center text-lg-start mb-4">
                    <h1 class="auth-title">{{ __('auth.reset_password_title') ?? 'Reset Password' }}</h1>
                    <p class="auth-subtitle mb-0">{{ __('auth.reset_password_subtitle') ?? 'Please enter a strong new password below to secure your account.' }}</p>
                </div>

                <form action="{{ route('password.update') }}" method="POST">
                    @csrf
                    
                    <!-- Password Reset Token -->
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="mb-4">
                        <label class="form-label-custom">{{ __('auth.email_label') ?? 'Email Address' }}</label>
                        <div class="input-field-group">
                            <span class="input-icon">
                                <i class="ri-mail-line"></i>
                            </span>
                            <input type="email" name="email" class="form-control" placeholder="name@company.com" value="{{ $email ?? old('email') }}" required autofocus>
                        </div>
                        @error('email')
                        <div class="text-danger small mt-2 d-flex align-items-center gap-1">
                            <i class="ri-error-warning-line"></i> {{ $message }}
                        </div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label-custom">{{ __('auth.password_label') ?? 'New Password' }}</label>
                        <div class="input-field-group">
                            <span class="input-icon">
                                <i class="ri-lock-2-line"></i>
                            </span>
                            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                        </div>
                        @error('password')
                        <div class="text-danger small mt-2 d-flex align-items-center gap-1">
                            <i class="ri-error-warning-line"></i> {{ $message }}
                        </div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label-custom">{{ __('auth.password_confirmation_label') ?? 'Confirm New Password' }}</label>
                        <div class="input-field-group">
                            <span class="input-icon">
                                <i class="ri-lock-check-line"></i>
                            </span>
                            <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••" required>
                        </div>
                    </div>

                    <button type="submit" class="btn-black-custom mb-3">
                        {{ __('auth.reset_password_button') ?? 'Reset Password' }} <i class="ri-checkbox-circle-line"></i>
                    </button>
                </form>
            </div>

        </div>
    </div>
</main>
@endsection
