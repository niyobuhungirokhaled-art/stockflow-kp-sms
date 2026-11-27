@extends('layouts.landing')

@section('title', __('password_otp.title'))

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
<style>
    .recovery-section { --brand-border: #e2e8f0; --bg-white: #fff; --brand-primary: #1557f6; --brand-primary-light: #eef2ff; --brand-dark: #0f172a; --shadow-soft: 0 20px 50px rgba(15, 23, 42, .08); min-height: calc(100vh - 140px); padding: 100px 16px 64px; background: #f8fafc; }
    .recovery-card { width: 100%; max-width: 480px; padding: clamp(24px, 5vw, 40px); border: 1px solid var(--brand-border); border-radius: 24px; background: var(--bg-white); box-shadow: var(--shadow-soft); }
    .recovery-icon { display: inline-flex; align-items: center; justify-content: center; width: 52px; height: 52px; border-radius: 16px; background: var(--brand-primary-light); color: var(--brand-primary); font-size: 26px; }
    .recovery-card h1 { font-size: 1.65rem; font-weight: 750; letter-spacing: -.04em; }
    .recovery-card .form-control { padding: 12px 14px; border-radius: 12px; }
    .recovery-card .form-label { font-weight: 600; font-size: .9rem; }
    .recovery-card .btn-primary { background: var(--brand-dark); border-color: var(--brand-dark); border-radius: 12px; padding: 12px; font-weight: 600; }
    .recovery-code { font-size: 1.6rem; letter-spacing: .35em; text-align: center; }
    .recovery-steps { display: flex; gap: 8px; margin-bottom: 24px; }
    .recovery-steps span { height: 4px; flex: 1; border-radius: 8px; background: var(--brand-border); }
    .recovery-steps .complete { background: var(--brand-primary); }
</style>
@endsection

@section('content')
<main class="recovery-section d-flex justify-content-center align-items-center">
    <section class="recovery-card" aria-labelledby="recovery-title">
        <div class="recovery-steps" aria-hidden="true">
            <span class="complete"></span><span class="{{ $step !== 'request' ? 'complete' : '' }}"></span><span class="{{ $step === 'reset' ? 'complete' : '' }}"></span>
        </div>
        <div class="recovery-icon mb-3"><i class="{{ $step === 'request' ? 'ri-smartphone-line' : ($step === 'verify' ? 'ri-shield-check-line' : 'ri-lock-password-line') }}" aria-hidden="true"></i></div>
        <h1 id="recovery-title">{{ __('password_otp.'.($step === 'request' ? 'title' : $step.'_title')) }}</h1>
        <p class="text-secondary mb-4">{{ __('password_otp.'.($step === 'request' ? 'subtitle' : $step.'_subtitle'), ['phone' => $maskedPhone ?? '']) }}</p>

        @if(session('status'))
            <div class="alert alert-success small" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger small" role="alert">
                @foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach
            </div>
        @endif

        <form id="phone-recovery-form" method="POST" action="{{ route($step === 'request' ? 'password.otp.send' : ($step === 'verify' ? 'password.otp.check' : 'password.otp.update')) }}">
            @csrf
            @if($step === 'request')
                <div class="mb-3">
                    <label for="recovery-phone" class="form-label">{{ __('password_otp.phone') }}</label>
                    <input id="recovery-phone" type="tel" name="phone" class="form-control" value="{{ old('phone', session('password_recovery.phone')) }}" autocomplete="tel" maxlength="30" aria-describedby="phone-hint" required autofocus>
                    <div id="phone-hint" class="form-text">{{ __('password_otp.phone_hint') }}</div>
                </div>
                <div class="mb-4">
                    <label for="recovery-email" class="form-label">{{ __('password_otp.email') }}</label>
                    <input id="recovery-email" type="email" name="email" class="form-control" value="{{ old('email') }}" autocomplete="email" maxlength="255" aria-describedby="email-hint">
                    <div id="email-hint" class="form-text">{{ __('password_otp.email_hint') }}</div>
                </div>
            @elseif($step === 'verify')
                <div class="mb-4">
                    <label for="recovery-otp" class="form-label">{{ __('password_otp.code') }}</label>
                    <input id="recovery-otp" type="text" name="otp" class="form-control recovery-code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required autofocus>
                </div>
            @else
                @if($accounts->count() > 1)
                    <div class="mb-3">
                        <label for="recovery-account" class="form-label">{{ __('password_otp.account') }}</label>
                        <select id="recovery-account" name="account_id" class="form-select" required aria-describedby="account-hint">
                            <option value="">{{ __('password_otp.select_account') }}</option>
                            @foreach($accounts as $account)
                                <option value="{{ $account->id }}" @selected((string) old('account_id') === (string) $account->id)>{{ $account->email }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                        <div id="account-hint" class="form-text">{{ __('password_otp.account_hint') }}</div>
                    </div>
                @else
                    <input type="hidden" name="account_id" value="{{ $accounts->first()->id }}">
                @endif
                <div class="mb-3">
                    <label for="recovery-password" class="form-label">{{ __('password_otp.password') }}</label>
                    <input id="recovery-password" type="password" name="password" class="form-control" autocomplete="new-password" minlength="8" maxlength="128" aria-describedby="password-hint" required autofocus>
                    <div id="password-hint" class="form-text">{{ __('password_otp.password_hint') }}</div>
                </div>
                <div class="mb-4">
                    <label for="recovery-confirm" class="form-label">{{ __('password_otp.confirm') }}</label>
                    <input id="recovery-confirm" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" minlength="8" maxlength="128" required>
                </div>
            @endif
            <button type="submit" class="btn btn-primary w-100">{{ __('password_otp.'.($step === 'request' ? 'send' : ($step === 'verify' ? 'verify' : 'save'))) }}</button>
        </form>

        @if($step === 'verify')
            <div class="mt-4 text-center">
                <a href="{{ route('password.request') }}" class="small">{{ __('password_otp.retry') }}</a>
                <p class="form-text mb-0">{{ __('password_otp.retry_hint') }}</p>
            </div>
        @endif
        <div class="text-center mt-4"><a href="{{ route('login') }}" class="text-secondary small text-decoration-none"><i class="ri-arrow-left-line" aria-hidden="true"></i> {{ __('password_otp.back') }}</a></div>
    </section>
</main>
@endsection

@section('scripts')
<script>
document.getElementById('phone-recovery-form').addEventListener('submit', function(event) {
    const button = this.querySelector('button[type="submit"]');
    if (button.disabled) { event.preventDefault(); return; }
    button.disabled = true;
    button.textContent = @json(__('password_otp.sending'));
});
window.addEventListener('pageshow', () => {
    const button = document.querySelector('#phone-recovery-form button[type="submit"]');
    button.disabled = false;
    button.textContent = @json(__('password_otp.'.($step === 'request' ? 'send' : ($step === 'verify' ? 'verify' : 'save'))));
});
</script>
@endsection
