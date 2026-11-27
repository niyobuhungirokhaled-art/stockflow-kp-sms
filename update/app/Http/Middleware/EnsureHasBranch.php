<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasBranch
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        // Only check for authenticated business owners/staff
        if ($user && $user->business_id && !$user->isSuperAdmin()) {
            // Check if business has at least one branch
            if (!$user->business->branches()->exists()) {
                // Prevent redirect loop
                if (!$request->routeIs('tenant.branches.*')) {
                    return redirect()->route('tenant.branches.create')
                        ->with('info', 'Please create at least one branch to get started.');
                }
            }
        }

        return $next($request);
    }
}
