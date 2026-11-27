<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Business;
use App\Models\Setting;

class SettingController extends Controller
{
    public function index()
    {
        $business = auth()->user()->business;
        $settings = $business->settings()->firstOrCreate([]);

        return view('tenant.settings.index', compact('business', 'settings'));
    }

    public function update(Request $request)
    {
        $business = auth()->user()->business;
        $settings = $business->settings;

        // Pre-process checkboxes to handle 'on' or absent values
        $request->merge([
            'allow_negative_stock' => $request->has('allow_negative_stock'),
            'low_stock_notification' => $request->has('low_stock_notification'),
        ]);

        $validated = $request->validate([
            'currency' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:50',
            'receipt_footer' => 'nullable|string|max:500',
            'allow_negative_stock' => 'boolean',
            'low_stock_notification' => 'boolean',
        ]);

        $settings->update($validated);

        return redirect()->back()->with('success', 'Settings updated successfully.');
    }
}
