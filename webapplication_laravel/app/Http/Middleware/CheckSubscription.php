<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        // 1. Skip check for SuperAdmins
        if (!$user || $user->isSuperAdmin()) {
            return $next($request);
        }

        // 2. Skip check if already on the expired page to avoid infinite redirect
        if ($request->routeIs('billing.expired')) {
            return $next($request);
        }

        $business = $user->business;

        // 3. Check if business trial/subscription is expired
        if ($business && $business->isTrialExpired()) {
            return redirect()->route('billing.expired');
        }

        return $next($request);
    }
}
