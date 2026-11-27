<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SanitizeSocketIdHeader
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $socketId = $request->header('X-Socket-ID');

        if ($socketId !== null) {
            if ($socketId === 'undefined' || $socketId === 'null' || !preg_match('/^\d+\.\d+$/', $socketId)) {
                $request->headers->remove('X-Socket-ID');
            }
        }

        if ($request->has('socket_id')) {
            $inputSocketId = $request->input('socket_id');
            if ($inputSocketId === 'undefined' || $inputSocketId === 'null' || !preg_match('/^\d+\.\d+$/', (string) $inputSocketId)) {
                $request->request->remove('socket_id');
                $request->query->remove('socket_id');
            }
        }

        return $next($request);
    }
}
