<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\MshastraSmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PhoneVerificationController extends Controller
{
    public function notice(Request $request)
    {
        if (! $request->user()->phone_verification_required || $request->user()->phone_verified_at) {
            return redirect()->route('dashboard');
        }
        return response()->view('auth.verify-phone')->header('Cache-Control', 'no-store, private');
    }

    public function send(Request $request)
    {
        $user = $request->user();
        if (! $user->phone_verification_required || $user->phone_verified_at) {
            return redirect()->route('dashboard');
        }
        $phone = MshastraSmsService::formatPhoneNumber($user->phone);
        if (! $phone) {
            throw ValidationException::withMessages(['code' => 'Invalid phone number. Please contact support.']);
        }
        $key = 'registration-phone:'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($key, 5) || ! Cache::add($key.':cooldown', true, 60)) {
            throw ValidationException::withMessages(['code' => 'Please wait before requesting another code.']);
        }
        RateLimiter::hit($key, 3600);
        $code = (string) random_int(100000, 999999);
        DB::table('registration_phone_codes')->updateOrInsert(['user_id' => $user->id], [
            'phone_hash' => hash('sha256', $phone), 'code_hash' => Hash::make($code),
            'attempts' => 0, 'expires_at' => now()->addMinutes(10),
        ]);
        try {
            $sent = MshastraSmsService::sendSms($phone, "Your StockFlow verification code is {$code}. It expires in 10 minutes.");
        } catch (\Throwable $e) {
            report($e);
            $sent = false;
        }
        if ($sent === false) {
            DB::table('registration_phone_codes')->where('user_id', $user->id)->delete();
            return back()->withErrors(['code' => 'Could not send the SMS. Please try again later.']);
        }
        return back()->with('status', 'Verification code sent.');
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = $request->user();
        $verified = DB::transaction(function () use ($user, $data) {
            $user = $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $record = DB::table('registration_phone_codes')->where('user_id', $user->id)->lockForUpdate()->first();
            $phone = MshastraSmsService::formatPhoneNumber($user->phone);
            if (! $user->phone_verification_required || $user->phone_verified_at || ! $record || ! $phone
                || ! hash_equals($record->phone_hash, hash('sha256', $phone))
                || now()->gte($record->expires_at) || $record->attempts >= 5) {
                return false;
            }
            if (! Hash::check($data['code'], $record->code_hash)) {
                DB::table('registration_phone_codes')->where('user_id', $user->id)->increment('attempts');
                return false;
            }
            $user->phone_verified_at = now();
            $user->save();
            DB::table('registration_phone_codes')->where('user_id', $user->id)->delete();
            return true;
        });
        if (! $verified) {
            return back()->withErrors(['code' => 'Invalid or expired code. Request a new code and try again.']);
        }
        return redirect()->route('dashboard')->with('success', 'Your phone number has been verified.');
    }
}
