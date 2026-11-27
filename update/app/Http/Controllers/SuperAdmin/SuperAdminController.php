<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Business;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\PlanPayment;
use App\Models\Sale;
use App\Models\ContactMessage;
use App\Services\StockFlowKP\BusinessService;
use App\Services\StockFlowKP\BranchService;
use App\Services\StockFlowKP\PlanService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\PlanUpgradeApprovedMail;
use App\Mail\PlanUpgradeRejectedMail;
use App\Mail\BusinessUpdateNotificationMail;

class SuperAdminController extends Controller
{
    public function __construct(
        protected BusinessService $businessService,
        protected BranchService $branchService,
        protected PlanService $planService
    ) {}

    public function dashboard()
    {
        $stats = $this->businessService->getStats();

        // Smart alerts for SuperAdmin
        $expiringBusinesses = Business::whereHas('activeSubscription', function ($q) {
            $q->where('status', 'trial')
                ->where('trial_ends_at', '<', now()->addDays(3))
                ->orWhere('status', 'expired');
        })->with('activeSubscription')->get();

        // Usage Data (Last 6 Months)
        $usageData = [
            'months' => [],
            'businesses' => [],
            'sales' => [],
            'revenue' => []
        ];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $monthLabel = $date->format('M');

            $usageData['months'][] = $monthLabel;
            $usageData['businesses'][] = Business::whereYear('created_at', $date->year)->whereMonth('created_at', $date->month)->count();
            $usageData['sales'][] = Sale::whereYear('created_at', $date->year)->whereMonth('created_at', $date->month)->count();
            $usageData['revenue'][] = (float) PlanPayment::where('status', 'approved')
                ->whereYear('approved_at', $date->year)
                ->whereMonth('approved_at', $date->month)
                ->sum('amount');
        }

        return view('superadmin.dashboard', array_merge($stats, [
            'expiringBusinesses' => $expiringBusinesses,
            'usageData' => $usageData
        ]));
    }

    public function businesses(Request $request)
    {
        $search = $request->query('search');
        $businesses = $this->businessService->getAll(10, $search);

        return view('superadmin.businesses.index', compact('businesses', 'search'));
    }

    public function businessBranches($businessId)
    {
        $branches = $this->branchService->getByBusiness($businessId);

        return view('superadmin.branches.index', compact('branches'));
    }

    public function plans()
    {
        $plans = $this->planService->getActivePlans();
        return view('superadmin.plans.index', compact('plans'));
    }

    public function createPlan()
    {
        return view('superadmin.plans.create');
    }

    public function storePlan(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'max_dukas' => 'required|integer|min:1',
            'max_staff' => 'required|integer|min:0',
            'is_active' => 'boolean',
            'features' => 'nullable|array',
            'features.*' => 'nullable|string|max:255',
        ]);

        $this->planService->createPlan($data);

        return redirect()->route('superadmin.plans')->with('success', 'Plan created successfully');
    }

    public function editPlan($id)
    {
        $plan = $this->planService->getPlanById($id);
        return view('superadmin.plans.edit', compact('plan'));
    }

    public function updatePlan(Request $request, $id)
    {
        $plan = $this->planService->getPlanById($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'max_dukas' => 'required|integer|min:1',
            'max_staff' => 'required|integer|min:0',
            'is_active' => 'boolean',
            'features' => 'nullable|array',
            'features.*' => 'nullable|string|max:255',
        ]);

        $this->planService->updatePlan($plan, $data);

        return redirect()->route('superadmin.plans')->with('success', 'Plan updated successfully');
    }

    public function createBusiness()
    {
        $plans = $this->planService->getActivePlans();
        return view('superadmin.businesses.create', compact('plans'));
    }

    public function storeBusiness(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:businesses,code',
            'email' => 'required|email|max:255|unique:businesses,email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'plan_id' => 'required|exists:plans,id',
            'status' => 'required|in:active,suspended',
        ]);

        $business = $this->businessService->create($data);
        Subscription::create([
            'business_id' => $business->id,
            'plan_id' => $data['plan_id'],
            'start_date' => now(),
            'trial_ends_at' => now()->addDays(14),
            'status' => 'trial',
        ]);

        return redirect()->route('superadmin.businesses')->with('success', 'Business created with 14-day free trial.');
    }

    public function editBusiness($id)
    {
        $business = $this->businessService->getById($id);
        $plans = $this->planService->getActivePlans();
        return view('superadmin.businesses.edit', compact('business', 'plans'));
    }

    public function updateBusiness(Request $request, $id)
    {
        $business = $this->businessService->getById($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:businesses,code,' . $id,
            'email' => 'required|email|max:255|unique:businesses,email,' . $id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'plan_id' => 'required|exists:plans,id',
            'status' => 'required|in:active,suspended',
        ]);

        $this->businessService->update($business, $data);

        return redirect()->route('superadmin.businesses')->with('success', 'Business updated successfully');
    }

    public function toggleBusinessStatus($id)
    {
        $business = $this->businessService->getById($id);
        $this->businessService->toggleStatus($business);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $business->status,
                'message' => 'Business status updated successfully.'
            ]);
        }

        return back()->with('success', 'Business status toggled successfully');
    }

    public function businessPayments($id)
    {
        $business = Business::with(['payments.receiver', 'plan'])->findOrFail($id);
        $payments = $business->payments()->latest()->get();

        return view('superadmin.businesses.payments', compact('business', 'payments'));
    }

    public function editSubscription($id)
    {
        $business = Business::with('activeSubscription.plan')->findOrFail($id);
        $plans = Plan::all();
        $subscription = $business->activeSubscription;

        return view('superadmin.businesses.subscription', compact('business', 'plans', 'subscription'));
    }

    public function updateSubscription(Request $request, $id)
    {
        $business = Business::findOrFail($id);

        $validated = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'status' => 'required|in:trial,active,expired,cancelled',
            'trial_ends_at' => 'nullable|date',
            'end_date' => 'nullable|date',
            'start_date' => 'nullable|date',
        ]);

        // Update or create subscription
        if ($business->activeSubscription) {
            $business->activeSubscription->update($validated);
        } else {
            $data = $validated;
            if (!isset($data['start_date']) || empty($data['start_date'])) {
                $data['start_date'] = now();
            }
            $business->activeSubscription()->create($data);
        }

        // Sync business plan_id for consistency
        $business->update(['plan_id' => $validated['plan_id']]);

        return redirect()->route('superadmin.businesses')->with('success', 'Subscription updated successfully.');
    }

    public function deleteBusiness($id)
    {
        $business = $this->businessService->getById($id);
        $this->businessService->delete($business);

        return redirect()->route('superadmin.businesses')->with('success', 'Business deleted successfully');
    }

    public function settings()
    {
        return view('superadmin.settings');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = auth()->user();

        if (!\Illuminate\Support\Facades\Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password does not match.']);
        }

        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($request->password),
        ]);

        return back()->with('success', 'Password updated successfully.');
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'profile_image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = auth()->user();

        if ($request->hasFile('profile_image')) {
            $image = $request->file('profile_image');
            $name = time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('/uploads/profiles');

            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $image->move($destinationPath, $name);

            // Delete old image if exists
            if ($user->profile_image && file_exists(public_path($user->profile_image))) {
                @unlink(public_path($user->profile_image));
            }

            $user->update([
                'profile_image' => '/uploads/profiles/' . $name,
            ]);
        }

        return back()->with('success', 'Profile image updated successfully.');
    }

    public function planPayments()
    {
        $payments = PlanPayment::with(['business', 'plan'])->latest()->paginate(20);
        $businesses = Business::orderBy('name')->get();
        $plans = Plan::where('is_active', true)->orderBy('price')->get();

        $stats = [
            'pending_count' => PlanPayment::where('status', 'pending')->count(),
            'approved_today' => PlanPayment::where('status', 'approved')->whereDate('approved_at', now())->count(),
            'total_amount_today' => PlanPayment::where('status', 'approved')->whereDate('approved_at', now())->sum('amount'),
            'rejection_rate' => PlanPayment::count() > 0 ? (PlanPayment::where('status', 'rejected')->count() / PlanPayment::count()) * 100 : 0,
        ];

        return view('superadmin.payments.index', compact('payments', 'stats', 'businesses', 'plans'));
    }

    public function storeManualPayment(Request $request)
    {
        $data = $request->validate([
            'business_id' => 'required|exists:businesses,id',
            'plan_id' => 'required|exists:plans,id',
            'duration_months' => 'required|integer|min:1',
            'amount' => 'required|numeric|min:0',
            'reference' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $payment = PlanPayment::create(array_merge($data, [
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]));

        // Immediately upgrade the business plan
        $business = Business::findOrFail($data['business_id']);
        $business->update(['plan_id' => $data['plan_id']]);

        $business->activeSubscription()->updateOrCreate(
            ['status' => 'active'],
            [
                'plan_id' => $data['plan_id'],
                'start_date' => now(),
                'end_date' => now()->addMonths($data['duration_months']),
                'status' => 'active'
            ]
        );

        return back()->with('success', 'Manual payment recorded and business plan upgraded.');
    }

    public function updatePlanPayment(Request $request, PlanPayment $payment)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Only pending payments can be updated.');
        }

        $data = $request->validate([
            'amount' => 'required|numeric|min:0',
            'duration_months' => 'required|integer|min:1',
            'reference' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $payment->update($data);

        return back()->with('success', 'Payment record updated successfully.');
    }

    public function approvePlanPayment(PlanPayment $payment)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Payment is already processed.');
        }

        $payment->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        // Upgrade the business plan and subscription
        $business = $payment->business;
        $business->update(['plan_id' => $payment->plan_id]);

        $business->activeSubscription()->updateOrCreate(
            ['status' => 'active'],
            [
                'plan_id' => $payment->plan_id,
                'start_date' => now(),
                'end_date' => now()->addMonths($payment->duration_months),
                'status' => 'active'
            ]
        );


        $meta = $payment->meta;
        if ($meta) {
            if (!empty($meta['inactivate_branches'])) {
                \App\Models\Branch::whereIn('id', $meta['inactivate_branches'])
                    ->where('business_id', $business->id)
                    ->update(['status' => 'inactive']);
            }
            if (!empty($meta['inactivate_staff'])) {
                \App\Models\User::whereIn('id', $meta['inactivate_staff'])
                    ->where('business_id', $business->id)
                    ->update(['status' => 'inactive']);
            }
        }

        // Send Email to Business Owner
        try {
            Mail::to($business->email)->send(new PlanUpgradeApprovedMail($payment));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("🔴 Plan approval email failed: " . $e->getMessage());
        }

        return back()->with('success', 'Payment approved and subscription upgraded.');
    }

    public function rejectPlanPayment(Request $request, PlanPayment $payment)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'Payment is already processed.');
        }

        $payment->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'notes' => $request->input('notes'),
        ]);

        // Send Email to Business Owner
        try {
            Mail::to($payment->business->email)->send(new PlanUpgradeRejectedMail($payment));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("🔴 Plan rejection email failed: " . $e->getMessage());
        }

        return back()->with('success', 'Payment rejected.');
    }

    public function contactMessages()
    {
        $messages = ContactMessage::latest()->paginate(20);
        return view('superadmin.contacts.index', compact('messages'));
    }

    public function markContactAsRead(ContactMessage $contact)
    {
        $contact->update(['status' => 'read']);
        return back()->with('success', 'Message marked as read.');
    }

    public function deleteContactMessage(ContactMessage $contact)
    {
        $contact->delete();
        return back()->with('success', 'Message deleted successfully.');
    }

    public function sendUpdateNotification($id)
    {
        $business = Business::findOrFail($id);

        try {
            Mail::to($business->email)->send(new BusinessUpdateNotificationMail($business));
            return back()->with('success', "Update notification sent to {$business->name}");
        } catch (\Exception $e) {
            return back()->with('error', "Failed to send notification: " . $e->getMessage());
        }
    }

    public function broadcastUpdateNotification(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        $businesses = Business::where('status', 'active')->get();
        $count = 0;

        foreach ($businesses as $business) {
            try {
                Mail::to($business->email)->send(new BusinessUpdateNotificationMail(
                    $business,
                    $request->title,
                    $request->message
                ));
                $count++;
            } catch (\Exception $e) {
                // Log or track failure
            }
        }

        return back()->with('success', "Broadcast completed! Sent to {$count} active businesses.");
    }
}
