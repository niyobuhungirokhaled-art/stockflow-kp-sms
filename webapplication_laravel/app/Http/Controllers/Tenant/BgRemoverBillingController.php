<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\BgRemovalPayment;
use App\Models\BgRemovalPlan;
use App\Models\BgRemovalUsageLog;
use App\Models\PaymentAccount;
use App\Services\BgRemover\BgRemovalSubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class BgRemoverBillingController extends Controller
{
    public function plans(Request $request, BgRemovalSubscriptionService $subscriptionService)
    {
        $subscriptionService->ensureTablesAndDefaultPlansExist();

        $business = $request->user()->business;
        $plans = BgRemovalPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price_tzs')
            ->get();

        $activeSubscription = $business->activeBgRemovalSubscription()->with('plan')->first();
        $subscriptionsHistory = $business->bgRemovalSubscriptions()
            ->with('plan')
            ->latest('id')
            ->limit(10)
            ->get();

        $payments = BgRemovalPayment::with(['plan', 'user:id,name'])
            ->where('business_id', $business->id)
            ->latest('id')
            ->paginate(10);

        $usageLogs = BgRemovalUsageLog::with(['user:id,name', 'job:id,uuid,original_filename'])
            ->where('business_id', $business->id)
            ->latest('id')
            ->limit(20)
            ->get();

        return view('tenant.bg_remover.plans', compact(
            'business',
            'plans',
            'activeSubscription',
            'subscriptionsHistory',
            'payments',
            'usageLogs'
        ));
    }

    public function checkout(Request $request, BgRemovalPlan $plan)
    {
        abort_unless($plan->is_active, 404);

        $business = $request->user()->business;
        $activeSubscription = $business->activeBgRemovalSubscription()->with('plan')->first();
        $paymentAccounts = PaymentAccount::where('is_active', true)->get();

        return view('tenant.bg_remover.checkout', compact(
            'business',
            'plan',
            'activeSubscription',
            'paymentAccounts'
        ));
    }

    public function pay(
        Request $request,
        BgRemovalPlan $plan,
        BgRemovalSubscriptionService $subscriptionService
    ) {
        abort_unless($plan->is_active, 404);

        $request->merge([
            'reference' => strtoupper(trim((string) $request->input('reference'))),
        ]);

        $data = $request->validate([
            'duration_months' => ['required', 'integer', 'min:1', 'max:12'],
            'payment_channel' => ['required', Rule::in(['mobile_money', 'bank'])],
            'payer_phone' => ['nullable', 'string', 'max:32'],
            'reference' => ['required', 'string', 'max:120', 'unique:bg_removal_payments,reference'],
            'receipt_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'reference.required' => 'Tafadhali weka Transaction Reference ya malipo yako.',
            'reference.unique' => 'Transaction Reference hii tayari imetumika kwenye mfumo.',
        ]);

        try {
            $subscriptionService->submitManualPayment(
                $request->user()->business,
                $request->user(),
                $plan,
                (int) $data['duration_months'],
                $data['reference'],
                $data['payment_channel'],
                $data['payer_phone'] ?? null,
                $request->file('receipt_image')
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('tenant.bg-remover.plans')
            ->with('success', 'Malipo yako yamepokelewa! Kifurushi chako cha AI Background Remover kitawashwa mara tu SuperAdmin atakapothibitisha muamala wako.');
    }
}

