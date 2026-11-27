<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\MshastraSmsService;
use App\Services\PhonePasswordResetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PhonePasswordResetController extends Controller
{
    public function __construct(private PhonePasswordResetService $recovery) {}

    public function requestForm()
    {
        return response()->view('auth.phone-password', ['step' => 'request'])->header('Cache-Control', 'no-store, private');
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);
        $phone = MshastraSmsService::formatPhoneNumber($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('password_otp.invalid_phone')]);
        }
        $key = 'password-otp:'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['phone' => __('password_otp.too_many')]);
        }
        if (! Cache::add($key.':cooldown', true, 60)) {
            throw ValidationException::withMessages(['phone' => __('password_otp.wait')]);
        }
        RateLimiter::hit($key, 3600);

        $state = ['id' => Str::random(64), 'secret' => Str::random(64), 'phone' => $phone];
        $this->recovery->send($phone, $data['email'] ?? null, $state['id'], $state['secret']);
        $request->session()->put('password_recovery', $state);

        // The same screen and message apply whether or not an account exists.
        return redirect()->route('password.otp.verify')->with('status', __('password_otp.sent'));
    }

    public function verifyForm(Request $request)
    {
        $state = $request->session()->get('password_recovery');
        if (! $state) {
            return redirect()->route('password.request');
        }
        if ($this->recovery->challenge($state, true)) {
            return redirect()->route('password.otp.reset');
        }

        return response()->view('auth.phone-password', [
            'step' => 'verify', 'maskedPhone' => '+'.substr($state['phone'], 0, 3).' ••• ••• '.substr($state['phone'], -3),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['otp' => ['required', 'digits:6']]);
        if (! $this->recovery->verify($request->session()->get('password_recovery'), $data['otp'])) {
            return back()->withErrors(['otp' => __('password_otp.invalid_code')]);
        }
        $request->session()->regenerate();

        return redirect()->route('password.otp.reset');
    }

    public function resetForm(Request $request)
    {
        $state = $request->session()->get('password_recovery');
        $challenge = $this->recovery->challenge($state, true);
        if (! $challenge) {
            return redirect()->route('password.request')->withErrors(['phone' => __('password_otp.expired')]);
        }
        $accounts = $this->recovery->accounts($challenge, $state['phone']);
        if ($accounts->isEmpty()) {
            return redirect()->route('password.request')->withErrors(['phone' => __('password_otp.expired')]);
        }

        return response()->view('auth.phone-password', ['step' => 'reset', 'accounts' => $accounts])->header('Cache-Control', 'no-store, private');
    }

    public function reset(Request $request)
    {
        $state = $request->session()->get('password_recovery');
        $challenge = $this->recovery->challenge($state, true);
        if (! $challenge) {
            return redirect()->route('password.request')->withErrors(['phone' => __('password_otp.expired')]);
        }
        $candidates = $this->recovery->candidates($challenge);
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
            'account_id' => [count($candidates) > 1 ? 'required' : 'nullable', 'integer', Rule::in(array_column($candidates, 'id'))],
        ]);
        if (! $this->recovery->reset($state, $data['password'], isset($data['account_id']) ? (int) $data['account_id'] : null)) {
            return redirect()->route('password.request')->withErrors(['phone' => __('password_otp.expired')]);
        }
        $request->session()->forget('password_recovery');
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('password_otp.success'));
    }
}
