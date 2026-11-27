<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && array_key_exists('last_seen_at', $user->getAttributes())) {
            $lastSeenAt = $user->last_seen_at ? \Illuminate\Support\Carbon::parse($user->last_seen_at) : null;
            if (! $lastSeenAt || $lastSeenAt->lt(now()->subMinute())) {
                $now = now();
                $user->newQuery()->whereKey($user->id)->update(['last_seen_at' => $now]);
                $user->last_seen_at = $now;
            }
        }

        return $next($request);
    }
}
