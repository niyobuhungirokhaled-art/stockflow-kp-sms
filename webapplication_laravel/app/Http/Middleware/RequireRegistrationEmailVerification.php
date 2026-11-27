<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireRegistrationEmailVerification
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->phone_verification_required && ! $user->phone_verified_at
            && ! $request->routeIs('phone-verification.*', 'logout')) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Please verify your phone number before continuing.'], 403);
            }
            return redirect()->route('phone-verification.notice');
        }
        if (!$user || !$user->email_verification_required || $user->hasVerifiedEmail()
            || $request->routeIs('verification.*', 'logout')) {
            return $next($request);
        }
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => 'Please verify your email address before continuing.'], 403);
        }
        return redirect()->route('verification.notice');
    }
}
