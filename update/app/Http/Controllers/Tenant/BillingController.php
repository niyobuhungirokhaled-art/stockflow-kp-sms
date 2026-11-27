<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanPayment;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function plans()
    {
        $plans = Plan::with('features')->where('is_active', true)->get();
        return view('billing.plans', compact('plans'));
    }

    public function upgrade(Request $request, $planId)
    {
        $business = auth()->user()->business;
        $plan = Plan::findOrFail($planId);

        // Check if this is a downgrade or if limits will be exceeded
        $activeBranches = $business->branches()->where('status', 'active')->count();
        $activeStaff = User::forBusiness($business->id)->staff()->where('status', 'active')->count();

        $needsAdjustment = false;
        if ($plan->max_dukas > 0 && $activeBranches > $plan->max_dukas) {
            $needsAdjustment = true;
        }
        if ($plan->max_staff > 0 && $activeStaff > $plan->max_staff) {
            $needsAdjustment = true;
        }

        if ($needsAdjustment && !$request->has('confirmed_adjustment')) {
            return redirect()->route('billing.adjust-limits', [
                'plan_id' => $plan->id,
                'months' => $request->input('duration_months', 1),
                'reference' => $request->input('reference'),
            ]);
        }

        $months = (int) $request->input('duration_months', 1);
        $reference = $request->input('reference');

        $subtotal = $plan->price * $months;
        $discount = ($months >= 12) ? ($subtotal * 0.05) : 0;
        $amount = $subtotal - $discount;

        $imagePath = null;
        if ($request->hasFile('receipt_image')) {
            $imagePath = $request->file('receipt_image')->store('receipts', 'public');
        }

        // Create Payment
        $payment = PlanPayment::create([
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'duration_months' => $months,
            'amount' => $amount,
            'reference' => $reference,
            'receipt_image' => $imagePath,
            'status' => 'pending',
        ]);

        // If adjustment was made, we might need to store what to inactivate
        // But the user said "allow to select", which implies they should inactivate them NOW or the system does it on approval.
        // Usually, it's better to inactivate them on approval.
        if ($request->has('inactivate_branches')) {
            $payment->update(['meta' => [
                'inactivate_branches' => $request->input('inactivate_branches'),
                'inactivate_staff' => $request->input('inactivate_staff'),
            ]]);
        }

        return redirect()->route('tenant.dashboard')->with('success', "Payment submitted successfully. Your plan will be updated once approved.");
    }

    public function showAdjustment(Request $request)
    {
        $business = auth()->user()->business;
        $plan = Plan::findOrFail($request->plan_id);

        $branches = $business->branches()->where('status', 'active')->get();
        $staff = User::forBusiness($business->id)->staff()->where('status', 'active')->get();

        // Time remaining
        $subscription = $business->activeSubscription;
        $daysRemaining = 0;
        if ($subscription && $subscription->end_date) {
            $daysRemaining = now()->diffInDays($subscription->end_date, false);
        }

        return view('billing.adjust_limits', compact('business', 'plan', 'branches', 'staff', 'daysRemaining', 'request'));
    }
}
