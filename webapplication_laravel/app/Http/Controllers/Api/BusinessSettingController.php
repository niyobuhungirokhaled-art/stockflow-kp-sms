<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Business;
use App\Models\Setting;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\PlanPayment;
use App\Models\PaymentAccount;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\PlanPaymentSubmitted;

class BusinessSettingController extends Controller
{
    public function getPaymentAccounts()
    {
        $accounts = PaymentAccount::where('is_active', true)->get();
        return response()->json([
            'status' => 'success',
            'data' => $accounts,
        ]);
    }

    public function getSettings()
    {
        $business = auth()->user()->business;
        $settings = $business->settings()->firstOrCreate([]);

        $data = $settings->toArray();
        $data['business_name'] = $business->name;
        $data['business_phone'] = $business->phone;
        $data['business_email'] = $business->email;
        $data['business_address'] = $business->address;
        $data['business_vat_number'] = $business->vat_number;
        $data['business_vrn'] = $business->vrn;
        $data['business_category_id'] = $business->business_category_id;
        $data['business_type'] = $business->type;
        $data['available_categories'] = \App\Models\BusinessCategory::all();

        $response = [
            'status' => 'success',
            'data' => $data,
        ];
        Log::info("Settings response: " . json_encode($response));
        return response()->json($response);
    }

    public function updateSettings(Request $request)
    {
        $business = auth()->user()->business;
        $settings = $business->settings()->firstOrCreate([]);

        $validated = $request->validate([
            'currency' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:50',
            'receipt_footer' => 'nullable|string|max:500',
            'allow_negative_stock' => 'boolean',
            'low_stock_notification' => 'boolean',
            'business_name' => 'nullable|string|max:255',
            'business_phone' => 'nullable|string|max:20',
            'business_email' => 'nullable|email|max:255',
            'business_address' => 'nullable|string|max:500',
            'business_vat_number' => 'nullable|string|max:50',
            'business_vrn' => 'nullable|string|max:50',
            'business_category_id' => 'nullable|integer|exists:business_categories,id',
            'business_type' => 'nullable|string|in:pos,service,both',
            'lipa_namba' => 'nullable|string|max:100',
            'lipa_name' => 'nullable|string|max:255',
            'lipa_operator' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string|max:100',
            'bank_account_name' => 'nullable|string|max:255',
            'payment_instructions' => 'nullable|string|max:1000',
        ]);

        $settings->update($request->only([
            'currency', 'timezone', 'receipt_footer', 
            'allow_negative_stock', 'low_stock_notification',
            'lipa_namba', 'lipa_name', 'lipa_operator', 'bank_name',
            'bank_account_number', 'bank_account_name', 'payment_instructions',
        ]));

        if (auth()->user()->role === 'business_owner') {
            $businessUpdate = [];
            if ($request->has('business_name')) $businessUpdate['name'] = $validated['business_name'];
            if ($request->has('business_phone')) $businessUpdate['phone'] = $validated['business_phone'];
            if ($request->has('business_email')) $businessUpdate['email'] = $validated['business_email'];
            if ($request->has('business_address')) $businessUpdate['address'] = $validated['business_address'];
            if ($request->has('business_vat_number')) $businessUpdate['vat_number'] = $validated['business_vat_number'];
            if ($request->has('business_vrn')) $businessUpdate['vrn'] = $validated['business_vrn'];
            if ($request->has('business_category_id')) $businessUpdate['business_category_id'] = $validated['business_category_id'];
            if ($request->has('business_type')) $businessUpdate['type'] = $validated['business_type'];

            if (!empty($businessUpdate)) {
                $business->update($businessUpdate);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Settings updated successfully',
            'data' => $settings,
        ]);
    }

    public function getSubscription()
    {
        $business = auth()->user()->business;
        Log::info("Fetching subscription for business: {$business->id}");

        $subscription = $business->activeSubscription()->with('plan')->first();

        $daysRemaining = 0;
        if ($subscription && ($subscription->end_date || $subscription->trial_ends_at)) {
            $endDate = $subscription->status === 'trial' ? $subscription->trial_ends_at : $subscription->end_date;
            $daysRemaining = now()->diffInDays($endDate, false);
        }

        $pendingPayment = PlanPayment::where('business_id', $business->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        $response = [
            'status' => 'success',
            'data' => [
                'subscription' => $subscription,
                'days_remaining' => $daysRemaining,
                'is_active' => $subscription ? $subscription->isActive() : false,
                'is_trial' => $subscription ? $subscription->isTrial() : false,
                'pending_payment' => $pendingPayment,
            ],
        ];
        Log::info("Subscription response: " . json_encode($response));
        return response()->json($response);
    }

    public function getPlans()
    {
        Log::info("Fetching available plans for user: " . auth()->id());
        $plans = Plan::with('features')->where('is_active', true)->get();

        $response = [
            'status' => 'success',
            'data' => $plans,
        ];
        Log::info("Plans response: " . json_encode($response));
        return response()->json($response);
    }

    public function upgradeSubscription(Request $request)
    {
        $business = auth()->user()->business;
        Log::info("Upgrade request received for business: {$business->id}, Plan ID: " . $request->input('plan_id'));

        $planId = $request->input('plan_id');
        $plan = Plan::findOrFail($planId);

        $months = (int) $request->input('duration_months', 1);
        $reference = $request->input('reference');

        $subtotal = $plan->price * $months;
        $discount = ($months >= 12) ? ($subtotal * 0.05) : 0;
        $amount = $subtotal - $discount;

        // Check if there's already a pending payment
        $existingPending = PlanPayment::where('business_id', $business->id)
            ->where('status', 'pending')
            ->exists();

        if ($existingPending) {
            return response()->json([
                'status' => 'error',
                'message' => 'You already have a pending upgrade request. Please wait for verification.',
            ], 422);
        }

        $imagePath = null;
        if ($request->hasFile('receipt_image')) {
            $imagePath = $request->file('receipt_image')->store('receipts', 'public');
        }

        $payment = PlanPayment::create([
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'duration_months' => $months,
            'amount' => $amount,
            'reference' => $reference,
            'receipt_image' => $imagePath,
            'status' => 'pending',
            'meta' => [
                'inactivate_branches' => $request->input('inactivate_branches'),
                'inactivate_staff' => $request->input('inactivate_staff'),
            ]
        ]);

        // Send Email to Super Admin
        try {
            Mail::to('petsonvedastuskisenya1997@gmail.com')->send(new PlanPaymentSubmitted($payment));
            Log::info("📧 Plan payment email sent to Super Admin for business: {$business->id}");
        } catch (\Exception $e) {
            Log::error("🔴 Plan payment email failed: " . $e->getMessage());
        }

        $response = [
            'status' => 'success',
            'message' => 'Upgrade request submitted successfully',
            'data' => $payment,
        ];
        Log::info("Upgrade response: " . json_encode($response));
        return response()->json($response);
    }

    public function getInvoiceSettings()
    {
        $business = auth()->user()->business;
        $invoiceSettings = $business->invoiceSetting()->firstOrCreate([]);

        $data = $invoiceSettings->toArray();
        $data['digital_signature_url'] = $invoiceSettings->digital_signature ? asset('storage/' . $invoiceSettings->digital_signature) : null;
        $data['stamp_url'] = $invoiceSettings->stamp ? asset('storage/' . $invoiceSettings->stamp) : null;

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function updateInvoiceSettings(Request $request)
    {
        $business = auth()->user()->business;
        $invoiceSettings = $business->invoiceSetting()->firstOrCreate([]);

        $validated = $request->validate([
            'invoice_prefix' => 'nullable|string|max:20',
            'invoice_terms' => 'nullable|string|max:1000',
            'show_signature' => 'nullable|string',
            'show_stamp' => 'nullable|string',
            'digital_signature' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'stamp' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:2048',
            'invoice_layout' => 'nullable|string|max:50',
            'invoice_color' => 'nullable|string|max:20',
        ]);

        $showSignature = false;
        if ($request->has('show_signature')) {
            $showSignature = filter_var($request->input('show_signature'), FILTER_VALIDATE_BOOLEAN);
        }

        $showStamp = false;
        if ($request->has('show_stamp')) {
            $showStamp = filter_var($request->input('show_stamp'), FILTER_VALIDATE_BOOLEAN);
        }

        $invoiceData = [
            'invoice_prefix' => $request->input('invoice_prefix') ?? $invoiceSettings->invoice_prefix ?? 'INV',
            'invoice_terms' => $request->input('invoice_terms'),
            'show_signature' => $showSignature,
            'show_stamp' => $showStamp,
        ];
        
        if ($request->has('invoice_layout')) {
            $invoiceData['invoice_layout'] = $request->input('invoice_layout');
        }
        
        if ($request->has('invoice_color')) {
            $invoiceData['invoice_color'] = $request->input('invoice_color');
        }

        if ($request->hasFile('digital_signature') && $request->file('digital_signature')->isValid()) {
            if ($invoiceSettings->digital_signature) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($invoiceSettings->digital_signature);
            }
            $invoiceData['digital_signature'] = $request->file('digital_signature')->store('businesses/signatures', 'public');
        } elseif ($request->input('delete_signature') === 'true' || $request->input('delete_signature') === true) {
            if ($invoiceSettings->digital_signature) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($invoiceSettings->digital_signature);
            }
            $invoiceData['digital_signature'] = null;
        }

        if ($request->hasFile('stamp') && $request->file('stamp')->isValid()) {
            if ($invoiceSettings->stamp) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($invoiceSettings->stamp);
            }
            $invoiceData['stamp'] = $request->file('stamp')->store('businesses/stamps', 'public');
        } elseif ($request->input('delete_stamp') === 'true' || $request->input('delete_stamp') === true) {
            if ($invoiceSettings->stamp) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($invoiceSettings->stamp);
            }
            $invoiceData['stamp'] = null;
        }

        $invoiceSettings->update($invoiceData);

        $data = $invoiceSettings->toArray();
        $data['digital_signature_url'] = $invoiceSettings->digital_signature ? asset('storage/' . $invoiceSettings->digital_signature) : null;
        $data['stamp_url'] = $invoiceSettings->stamp ? asset('storage/' . $invoiceSettings->stamp) : null;

        return response()->json([
            'status' => 'success',
            'message' => 'Invoice settings updated successfully',
            'data' => $data,
        ]);
    }

    public function getLoungeImages(Request $request)
    {
        $businessId = $request->query('business_id');
        $branchId = $request->query('branch_id');
        $bToken = $request->query('b');

        if ($bToken) {
            try {
                $decoded = base64_decode($bToken);
                if (is_numeric($decoded)) {
                    $branchId = $decoded;
                }
            } catch (\Exception $e) {}
        }

        if ($branchId) {
            $branch = \App\Models\Branch::find($branchId);
            if ($branch) {
                $businessId = $branch->business_id;
            }
        }
        
        if (!$businessId && auth('sanctum')->check()) {
            $businessId = auth('sanctum')->user()->business_id;
        }

        if (!$businessId) {
            $business = Business::first();
            $businessId = $business?->id;
        }

        if (!$businessId) {
            return response()->json([
                'status' => 'success',
                'data' => [],
            ]);
        }

        $images = \App\Models\LoungeImage::where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $images,
        ]);
    }

    public function uploadLoungeImage(Request $request)
    {
        $business = auth()->user()->business;

        $validated = $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $path = $request->file('image')->store('lounge/photos', 'public');

        $loungeImage = $business->loungeImages()->create([
            'title' => $validated['title'] ?? null,
            'description' => $validated['description'] ?? null,
            'image_path' => $path,
            'is_active' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Front lounge photo uploaded successfully',
            'data' => $loungeImage,
        ]);
    }

    public function deleteLoungeImage(\App\Models\LoungeImage $loungeImage)
    {
        $business = auth()->user()->business;

        if ($loungeImage->business_id !== $business->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized action',
            ], 403);
        }

        if ($loungeImage->image_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($loungeImage->image_path);
        }

        $loungeImage->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Front lounge photo deleted successfully',
        ]);
    }
}
