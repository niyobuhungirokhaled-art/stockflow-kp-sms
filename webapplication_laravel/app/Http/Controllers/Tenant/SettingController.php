<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Business;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        $business = auth()->user()->business;
        $settings = $business->settings()->firstOrCreate([]);
        $invoiceSettings = $business->invoiceSetting()->firstOrCreate([]);
        $loungeImages = $business->loungeImages;

        return view('tenant.settings.index', compact('business', 'settings', 'invoiceSettings', 'loungeImages'));
    }

    public function update(Request $request)
    {
        $business = auth()->user()->business;
        $settings = $business->settings;
        $invoiceSettings = $business->invoiceSetting()->firstOrCreate([]);

        // Check for PHP max upload size errors silently ignored by Laravel's hasFile()
        if ($request->has('banner') || isset($_FILES['banner'])) {
            $file = $request->file('banner');
            if ($file && !$file->isValid()) {
                return redirect()->back()->withErrors(['banner' => 'Picha ya banner ni kubwa sana kuliko uwezo wa server (Max: 2MB). Tafadhali punguza ukubwa au badili format.'])->withInput();
            }
        }
        
        if ($request->has('logo') || isset($_FILES['logo'])) {
            $file = $request->file('logo');
            if ($file && !$file->isValid()) {
                return redirect()->back()->withErrors(['logo' => 'Picha ya logo ni kubwa sana kuliko uwezo wa server (Max: 2MB).'])->withInput();
            }
        }

        if ($request->has('digital_signature') || isset($_FILES['digital_signature'])) {
            $file = $request->file('digital_signature');
            if ($file && !$file->isValid()) {
                return redirect()->back()->withErrors(['digital_signature' => 'Sahihi ya kidijitali ni kubwa sana kuliko uwezo wa server (Max: 2MB).'])->withInput();
            }
        }

        if ($request->has('stamp') || isset($_FILES['stamp'])) {
            $file = $request->file('stamp');
            if ($file && !$file->isValid()) {
                return redirect()->back()->withErrors(['stamp' => 'Picha ya muhuri ni kubwa sana kuliko uwezo wa server (Max: 2MB).'])->withInput();
            }
        }

        // Pre-process checkboxes to handle 'on' or absent values
        $request->merge([
            'allow_negative_stock' => $request->has('allow_negative_stock'),
            'low_stock_notification' => $request->has('low_stock_notification'),
            'show_signature' => $request->has('show_signature'),
            'show_stamp' => $request->has('show_stamp'),
            'hk_auto_daily_task' => $request->has('hk_auto_daily_task'),
            'hk_auto_dirty_checkout' => $request->has('hk_auto_dirty_checkout'),
            'hk_stayover_enabled' => $request->has('hk_stayover_enabled'),
            'hk_inspection_required' => $request->has('hk_inspection_required'),
            'hotel_minibar_enabled' => $request->has('hotel_minibar_enabled'),
            'hotel_laundry_enabled' => $request->has('hotel_laundry_enabled'),
            'hotel_charge_to_room_enabled' => $request->has('hotel_charge_to_room_enabled'),
            'hotel_external_outlets_enabled' => $request->has('hotel_external_outlets_enabled'),
            'hotel_room_service_enabled' => $request->has('hotel_room_service_enabled'),
            'ctr_require_active_checkin' => $request->has('ctr_require_active_checkin'),
            'ctr_require_open_folio' => $request->has('ctr_require_open_folio'),
            'ctr_auto_post_folio' => $request->has('ctr_auto_post_folio'),
            'ctr_allow_direct_payment' => $request->has('ctr_allow_direct_payment'),
            'ctr_require_confirmation' => $request->has('ctr_require_confirmation'),
            'minibar_auto_charge_consumption' => $request->has('minibar_auto_charge_consumption'),
            'minibar_allow_food' => $request->has('minibar_allow_food'),
            'minibar_allow_beverage' => $request->has('minibar_allow_beverage'),
            'minibar_allow_other' => $request->has('minibar_allow_other'),
            'minibar_use_pos_price' => $request->has('minibar_use_pos_price'),
            'minibar_allow_price_override' => $request->has('minibar_allow_price_override'),
            'minibar_require_staff_confirmation' => $request->has('minibar_require_staff_confirmation'),
            'profit_share_enabled' => $request->has('profit_share_enabled'),
        ]);

        $validated = $request->validate([
            'type' => 'nullable|string|in:pos,service,both',
            'currency' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:50',
            'receipt_footer' => 'nullable|string|max:500',
            'lipa_namba' => 'nullable|string|max:100',
            'lipa_name' => 'nullable|string|max:255',
            'lipa_operator' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_name' => 'nullable|string|max:255',
            'payment_instructions' => 'nullable|string|max:1000',
            'allow_negative_stock' => 'boolean',
            'low_stock_notification' => 'boolean',
            'profit_share_enabled' => 'boolean',
            'profit_share_percentage' => 'nullable|numeric|min:0|max:100',
            'phone' => 'nullable|string|max:20',
            'vat_number' => 'nullable|string|max:50',
            'vrn' => 'nullable|string|max:50',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'banner' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'invoice_prefix' => 'nullable|string|max:20',
            'invoice_terms' => 'nullable|string|max:1000',
            'show_signature' => 'boolean',
            'show_stamp' => 'boolean',
            'digital_signature' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'stamp' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'hk_start_time' => 'nullable|string',
            'hk_end_time' => 'nullable|string',
            'hk_default_duration' => 'nullable|integer|min:5|max:480',
            'hk_checkout_cleaning_duration' => 'nullable|integer|min:5|max:480',
            'hk_stayover_start_time' => 'nullable|string',
            'hk_stayover_end_time' => 'nullable|string',
            'hk_auto_daily_task' => 'boolean',
            'hk_auto_dirty_checkout' => 'boolean',
            'hk_stayover_enabled' => 'boolean',
            'hk_inspection_required' => 'boolean',
            'hotel_minibar_enabled' => 'boolean',
            'hotel_laundry_enabled' => 'boolean',
            'hotel_charge_to_room_enabled' => 'boolean',
            'hotel_external_outlets_enabled' => 'boolean',
            'hotel_room_service_enabled' => 'boolean',
            'ctr_require_active_checkin' => 'boolean',
            'ctr_require_open_folio' => 'boolean',
            'ctr_auto_post_folio' => 'boolean',
            'ctr_allow_direct_payment' => 'boolean',
            'ctr_require_confirmation' => 'boolean',
            'minibar_auto_charge_consumption' => 'boolean',
            'minibar_allow_food' => 'boolean',
            'minibar_allow_beverage' => 'boolean',
            'minibar_allow_other' => 'boolean',
            'minibar_use_pos_price' => 'boolean',
            'minibar_allow_price_override' => 'boolean',
            'minibar_require_staff_confirmation' => 'boolean',
            'minibar_default_restock_method' => 'nullable|string',
        ]);

        $settingData = [
            'currency' => $validated['currency'] ?? null,
            'timezone' => $validated['timezone'] ?? null,
            'receipt_footer' => $validated['receipt_footer'] ?? null,
            'lipa_namba' => $validated['lipa_namba'] ?? null,
            'lipa_name' => $validated['lipa_name'] ?? null,
            'lipa_operator' => $validated['lipa_operator'] ?? null,
            'bank_account_number' => $validated['bank_account_number'] ?? null,
            'bank_name' => $validated['bank_name'] ?? null,
            'bank_account_name' => $validated['bank_account_name'] ?? null,
            'payment_instructions' => $validated['payment_instructions'] ?? null,
            'allow_negative_stock' => $validated['allow_negative_stock'] ?? false,
            'low_stock_notification' => $validated['low_stock_notification'] ?? false,
            'profit_share_enabled' => $validated['profit_share_enabled'] ?? false,
            'profit_share_percentage' => $validated['profit_share_percentage'] ?? 0,
        ];

        if ($request->has('hotel_laundry_enabled') || $request->has('enable_laundry_setting')) {
            $settingData['hotel_laundry_enabled'] = $validated['hotel_laundry_enabled'] ?? false;
        }

        if ($request->has('hotel_consumption_setting') || $request->has('hotel_charge_to_room_enabled')) {
            $settingData = array_merge($settingData, [
                'hotel_charge_to_room_enabled' => $validated['hotel_charge_to_room_enabled'] ?? false,
                'hotel_external_outlets_enabled' => $validated['hotel_external_outlets_enabled'] ?? false,
                'hotel_room_service_enabled' => $validated['hotel_room_service_enabled'] ?? false,
                'ctr_require_active_checkin' => $validated['ctr_require_active_checkin'] ?? false,
                'ctr_require_open_folio' => $validated['ctr_require_open_folio'] ?? false,
                'ctr_auto_post_folio' => $validated['ctr_auto_post_folio'] ?? false,
                'ctr_allow_direct_payment' => $validated['ctr_allow_direct_payment'] ?? false,
                'ctr_require_confirmation' => $validated['ctr_require_confirmation'] ?? false,
            ]);
        }

        if ($request->has('hotel_minibar_enabled') || $request->has('enable_minibar_setting')) {
            $settingData = array_merge($settingData, [
                'hotel_minibar_enabled' => $validated['hotel_minibar_enabled'] ?? false,
                'minibar_auto_charge_consumption' => $validated['minibar_auto_charge_consumption'] ?? false,
                'minibar_allow_food' => $validated['minibar_allow_food'] ?? false,
                'minibar_allow_beverage' => $validated['minibar_allow_beverage'] ?? false,
                'minibar_allow_other' => $validated['minibar_allow_other'] ?? false,
                'minibar_use_pos_price' => $validated['minibar_use_pos_price'] ?? false,
                'minibar_allow_price_override' => $validated['minibar_allow_price_override'] ?? false,
                'minibar_require_staff_confirmation' => $validated['minibar_require_staff_confirmation'] ?? false,
                'minibar_default_restock_method' => $validated['minibar_default_restock_method'] ?? ($settings->minibar_default_restock_method ?? 'par_level'),
            ]);
        }

        if ($request->has('hk_start_time') || $request->has('enable_housekeeping_setting')) {
            $settingData = array_merge($settingData, [
                'hk_start_time' => $validated['hk_start_time'] ?? ($settings->hk_start_time ?? '08:00'),
                'hk_end_time' => $validated['hk_end_time'] ?? ($settings->hk_end_time ?? '16:00'),
                'hk_default_duration' => $validated['hk_default_duration'] ?? ($settings->hk_default_duration ?? 30),
                'hk_checkout_cleaning_duration' => $validated['hk_checkout_cleaning_duration'] ?? ($settings->hk_checkout_cleaning_duration ?? 60),
                'hk_stayover_start_time' => $validated['hk_stayover_start_time'] ?? ($settings->hk_stayover_start_time ?? '09:00'),
                'hk_stayover_end_time' => $validated['hk_stayover_end_time'] ?? ($settings->hk_stayover_end_time ?? '14:00'),
                'hk_auto_daily_task' => $validated['hk_auto_daily_task'] ?? false,
                'hk_auto_dirty_checkout' => $validated['hk_auto_dirty_checkout'] ?? false,
                'hk_stayover_enabled' => $validated['hk_stayover_enabled'] ?? false,
                'hk_inspection_required' => $validated['hk_inspection_required'] ?? false,
            ]);
        }

        $settings->update($settingData);

        if ($request->has('enable_housekeeping_setting') || $request->has('hk_start_time')) {
            $business->update(['enable_housekeeping' => $request->boolean('enable_housekeeping_setting')]);
        }

        if ($request->has('enable_laundry_setting') || $request->has('hotel_laundry_enabled')) {
            $business->update(['enable_laundry' => $request->boolean('hotel_laundry_enabled') || $request->boolean('enable_laundry_setting')]);
        }

        $businessData = [];
        if (!empty($validated['type'])) {
            $businessData['type'] = $validated['type'];
            $branchType = $validated['type'] === 'pos' ? 'product' : $validated['type'];
            $business->branches()->update(['type' => $branchType]);
        }
        if (isset($validated['phone'])) {
            $businessData['phone'] = $validated['phone'];
        }
        if ($request->has('vat_number')) {
            $businessData['vat_number'] = $validated['vat_number'];
        }
        if ($request->has('vrn')) {
            $businessData['vrn'] = $validated['vrn'];
        }

        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            if ($business->logo) {
                Storage::disk('public')->delete($business->logo);
            }
            $businessData['logo'] = $request->file('logo')->store('businesses/logos', 'public');
        }

        if ($request->hasFile('banner') && $request->file('banner')->isValid()) {
            if ($business->banner) {
                Storage::disk('public')->delete($business->banner);
            }
            $businessData['banner'] = $request->file('banner')->store('businesses/banners', 'public');
        }

        if (!empty($businessData)) {
            $business->update($businessData);
        }

        // Update Invoice settings
        $invoiceData = [
            'invoice_prefix' => $validated['invoice_prefix'] ?? 'INV',
            'invoice_terms' => $validated['invoice_terms'] ?? null,
            'show_signature' => $validated['show_signature'] ?? false,
            'show_stamp' => $validated['show_stamp'] ?? false,
        ];

        if ($request->hasFile('digital_signature') && $request->file('digital_signature')->isValid()) {
            if ($invoiceSettings->digital_signature) {
                Storage::disk('public')->delete($invoiceSettings->digital_signature);
            }
            $invoiceData['digital_signature'] = $request->file('digital_signature')->store('businesses/signatures', 'public');
        }

        if ($request->hasFile('stamp') && $request->file('stamp')->isValid()) {
            if ($invoiceSettings->stamp) {
                Storage::disk('public')->delete($invoiceSettings->stamp);
            }
            $invoiceData['stamp'] = $request->file('stamp')->store('businesses/stamps', 'public');
        }

        $invoiceSettings->update($invoiceData);

        return redirect()->back()->with('success', 'Settings updated successfully.');
    }

    public function storeLoungeImage(Request $request)
    {
        $business = auth()->user()->business;

        $validated = $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $path = $request->file('image')->store('lounge/photos', 'public');

            $business->loungeImages()->create([
                'title' => $validated['title'] ?? null,
                'description' => $validated['description'] ?? null,
                'image_path' => $path,
                'is_active' => true,
            ]);

            return redirect()->back()->with('success', 'Picha ya Front Lounge imehifadhiwa kikamilifu.')->with('lounge_active', true);
        }

        return redirect()->back()->withErrors(['image' => 'Picha haikuweza kupakiwa. Tafadhali jaribu tena.'])->with('lounge_active', true);
    }

    public function destroyLoungeImage(\App\Models\LoungeImage $loungeImage)
    {
        $business = auth()->user()->business;

        if ($loungeImage->business_id !== $business->id) {
            abort(403, 'Unauthorized action.');
        }

        if ($loungeImage->image_path) {
            Storage::disk('public')->delete($loungeImage->image_path);
        }

        $loungeImage->delete();

        return redirect()->back()->with('success', 'Picha ya Front Lounge imefutwa.')->with('lounge_active', true);
    }
}
