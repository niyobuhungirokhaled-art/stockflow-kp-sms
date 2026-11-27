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

        if (Session::has('applocale') && in_array(Session::get('applocale'), $availableLocales)) {
            App::setLocale(Session::get('applocale'));
        } else {
            $browserLang = substr($request->server('HTTP_ACCEPT_LANGUAGE'), 0, 2);

            if (in_array($browserLang, $availableLocales)) {
                App::setLocale($browserLang);
                Session::put('applocale', $browserLang);
            } else {
                App::setLocale(config('app.locale'));
            }
        }

        return $next($request);
    }
}
