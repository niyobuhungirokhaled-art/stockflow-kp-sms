<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\BgRemovalJob;
use App\Models\BgRemovalPayment;
use App\Models\BgRemovalPlan;
use App\Models\BgRemovalSubscription;
use App\Models\Business;
use App\Services\BgRemover\BgRemovalSubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

class BgRemoverAdminController extends Controller
{
    public function index(Request $request, BgRemovalSubscriptionService $subscriptionService)
    {
        $subscriptionService->ensureTablesAndDefaultPlansExist();

        $plans = BgRemovalPlan::withCount([
            'subscriptions as active_subscriptions_count' => fn ($q) => $q->where('status', 'active')->where('ends_at', '>', now()),
        ])->orderBy('sort_order')->orderBy('price_tzs')->get();

        $paymentStatus = $request->query('payment_status');
        $paymentsQuery = BgRemovalPayment::with(['business:id,name,code,phone', 'plan:id,name,image_limit', 'user:id,name', 'reviewer:id,name'])
            ->latest('id');

        if ($paymentStatus) {
            $paymentsQuery->where('status', $paymentStatus);
        }
        $payments = $paymentsQuery->paginate(15, ['*'], 'payments_page');

        $subscriptions = BgRemovalSubscription::with(['business:id,name,code', 'plan:id,name'])
            ->latest('id')
            ->paginate(15, ['*'], 'subscriptions_page');

        $recentJobs = BgRemovalJob::with(['business:id,name', 'user:id,name'])
            ->latest('id')
            ->limit(15)
            ->get();

        $businesses = Business::orderBy('name')->get(['id', 'name', 'code']);

        $stats = [
            'pending_payments' => BgRemovalPayment::where('status', 'pending')->count(),
            'active_subscriptions' => BgRemovalSubscription::where('status', 'active')->where('ends_at', '>', now())->count(),
            'total_revenue_tzs' => (float) BgRemovalPayment::where('status', 'paid')->sum('amount_tzs'),
            'images_completed' => BgRemovalJob::whereIn('status', ['completed', 'expired'])->where('quota_state', 'consumed')->count(),
            'images_failed' => BgRemovalJob::where('status', 'failed')->count(),
        ];

        return view('superadmin.bg_remover.index', compact(
            'plans',
            'payments',
            'subscriptions',
            'recentJobs',
            'businesses',
            'stats',
            'paymentStatus'
        ));
    }

    public function storePlan(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_tzs' => ['required', 'numeric', 'min:0'],
            'image_limit' => ['required', 'integer', 'min:1', 'max:1000000'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($data['name']);
        if (BgRemovalPlan::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }

        BgRemovalPlan::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'price_tzs' => $data['price_tzs'],
            'image_limit' => $data['image_limit'],
            'duration_days' => $data['duration_days'],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Kifurushi kipya cha AI Background Remover kimeundwa.');
    }

    public function updatePlan(Request $request, BgRemovalPlan $plan)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_tzs' => ['required', 'numeric', 'min:0'],
            'image_limit' => ['required', 'integer', 'min:1', 'max:1000000'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $plan->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price_tzs' => $data['price_tzs'],
            'image_limit' => $data['image_limit'],
            'duration_days' => $data['duration_days'],
            'sort_order' => $data['sort_order'] ?? $plan->sort_order,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Kifurushi cha {$plan->name} kimesasishwa.");
    }

    public function storeManualPayment(
        Request $request,
        BgRemovalSubscriptionService $subscriptionService
    ) {
        $request->merge([
            'reference' => strtoupper(trim((string) $request->input('reference'))),
        ]);

        $data = $request->validate([
            'business_id' => ['required', 'exists:businesses,id'],
            'plan_id' => ['required', 'exists:bg_removal_plans,id'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:12'],
            'amount_tzs' => ['required', 'numeric', 'min:0'],
            'reference' => ['required', 'string', 'max:120', 'unique:bg_removal_payments,reference'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $business = Business::findOrFail($data['business_id']);
        $plan = BgRemovalPlan::findOrFail($data['plan_id']);

        $subscriptionService->createAdminDirectPayment(
            $business,
            $plan,
            $request->user(),
            (int) $data['duration_months'],
            (float) $data['amount_tzs'],
            $data['reference'],
            $data['admin_notes'] ?? null
        );

        return back()->with('success', "Malipo yamerekodiwa na kifurushi cha {$plan->name} kimewashwa kwa {$business->name}.");
    }

    public function approvePayment(
        Request $request,
        BgRemovalPayment $payment,
        BgRemovalSubscriptionService $subscriptionService
    ) {
        try {
            $subscriptionService->approvePayment(
                $payment,
                $request->user(),
                $request->input('admin_notes')
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Malipo yamethibitishwa na subscription imewashwa.');
    }

    public function rejectPayment(
        Request $request,
        BgRemovalPayment $payment,
        BgRemovalSubscriptionService $subscriptionService
    ) {
        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $subscriptionService->rejectPayment(
                $payment,
                $request->user(),
                $request->input('admin_notes')
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Malipo yamekataliwa (rejected).');
    }

    public function refundPayment(
        Request $request,
        BgRemovalPayment $payment,
        BgRemovalSubscriptionService $subscriptionService
    ) {
        $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $subscriptionService->refundPayment(
                $payment,
                $request->user(),
                $request->input('admin_notes')
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Malipo yamerudishwa (refunded) na subscription imesitishwa.');
    }

    public function receipt(BgRemovalPayment $payment)
    {
        abort_unless($payment->receipt_path && Storage::disk('local')->exists($payment->receipt_path), 404);

        $absPath = Storage::disk('local')->path($payment->receipt_path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($absPath) ?: 'application/octet-stream';

        return response()->file($absPath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function adjustSubscription(
        Request $request,
        BgRemovalSubscription $subscription,
        BgRemovalSubscriptionService $subscriptionService
    ) {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended', 'expired', 'cancelled'])],
            'image_limit' => ['required', 'integer', 'min:0', 'max:1000000'],
            'ends_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $subscriptionService->adjustSubscription(
            $subscription,
            $request->user(),
            $data['status'],
            (int) $data['image_limit'],
            $data['ends_at'] ?? null,
            $data['notes'] ?? null
        );

        return back()->with('success', 'Subscription imesasishwa kikamilifu.');
    }
}

