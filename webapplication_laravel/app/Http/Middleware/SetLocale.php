<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $availableLocales = ['en', 'fr', 'sw', 'rn', 'ar', 'pt', 'ha'];

        $chosen = Session::get('user_selected_locale');
        if ($chosen && in_array($chosen, $availableLocales, true)) {
            App::setLocale($chosen);
            Session::put('applocale', $chosen);
        } else {
            App::setLocale('en');
            Session::put('applocale', 'en');
        }

        \Carbon\Carbon::setLocale(App::getLocale());

        return $next($request);
    }
}
