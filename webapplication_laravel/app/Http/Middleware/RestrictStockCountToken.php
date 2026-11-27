<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class RestrictStockCountToken
{
    public function handle(Request $request, Closure $next)
    {
        // Existing business endpoints may not inspect Sanctum abilities.
        // A counting token must never grant access to those endpoints.
        if ($bearer = $request->bearerToken()) {
            $token = PersonalAccessToken::findToken($bearer);
            if ($token && in_array('stock-count', $token->abilities ?? [], true)
                && ! $request->is('api/stock-count/*') && ! $request->is('api/counting/projects', 'api/counting/projects/*')) {
                return response()->json(['message' => 'This token is restricted to StockFlow Count.'], 403);
            }
        }
        return $next($request);
    }
}
