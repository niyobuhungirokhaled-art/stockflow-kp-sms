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

        if (in_array($lang, $availableLocales)) {
            Session::put('applocale', $lang);
        }

        return redirect()->back();
    }
}
