<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class LanguageController extends Controller
{
    public function switch($lang)
    {
        $availableLocales = ['en', 'fr', 'sw', 'rn', 'ar', 'pt', 'ha'];

        if (in_array($lang, $availableLocales, true)) {
            Session::put('user_selected_locale', $lang);
            Session::put('applocale', $lang);
            App::setLocale($lang);
        }

        return redirect()->back();
    }
}
