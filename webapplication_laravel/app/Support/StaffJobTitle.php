<?php

namespace App\Support;

use Illuminate\Http\Request;

class StaffJobTitle
{
    public static function prepare(Request $request): void
    {
        if ($request->exists('job_title') && is_string($request->input('job_title'))) {
            $request->merge(['job_title' => trim($request->input('job_title')) ?: null]);
        }

        if (is_string($request->input('job_title')) && $request->filled('job_title')) {
            // Custom titles are display names; operational role keys stay stable.
            $request->merge(['role' => 'manager']);
        } elseif ($request->filled('role') && $request->input('role') !== 'manager' && ! $request->exists('job_title')) {
            $request->merge(['job_title' => null]);
        }
    }
}
