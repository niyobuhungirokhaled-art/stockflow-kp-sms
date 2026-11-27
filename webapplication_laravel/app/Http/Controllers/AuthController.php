<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{

    public function showLogin()
    {
        return view('auth.login');
    }


    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $intended = session()->get('url.intended');
            if ($intended && (
                str_contains($intended, 'unread-count') ||
                str_contains($intended, 'chat-center') ||
                str_contains($intended, '/api/') ||
                str_contains($intended, 'json') ||
                str_contains($intended, 'toggle') ||
                str_contains($intended, 'update-layout') ||
                str_contains($intended, 'quick-category') ||
                str_contains($intended, 'quick-unit') ||
                str_contains($intended, 'check-availability')
            )) {
                session()->forget('url.intended');
            }

            return redirect()->intended(\App\Support\DashboardDestination::url(auth()->user()));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }


    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
