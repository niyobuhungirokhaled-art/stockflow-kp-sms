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

        $response = [
            'status' => 'success',
            'data' => $settings,
        ];
        Log::info("Settings response: " . json_encode($response));
        return response()->json($response);
    }

    public function updateSettings(Request $request)
    {
        $business = auth()->user()->business;
        $settings = $business->settings;

        $validated = $request->validate([
            'currency' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:50',
            'receipt_footer' => 'nullable|string|max:500',
            'allow_negative_stock' => 'boolean',
            'low_stock_notification' => 'boolean',
        ]);

        $settings->update($validated);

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
}
