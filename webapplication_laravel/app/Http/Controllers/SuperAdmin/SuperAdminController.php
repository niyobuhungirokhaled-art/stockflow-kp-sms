<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Business;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Category;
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
        $data = $request->validate([
            'subscription_group' => 'nullable|in:all,live,expired,testing',
            'plan_id' => 'nullable|integer|exists:plans,id',
        ]);
        $selectedPlan = !empty($data['plan_id']) ? Plan::findOrFail($data['plan_id']) : null;
        $subscriptionGroup = $data['subscription_group'] ?? 'live';
        $search = $request->query('search');
        $businesses = $this->businessService->getAll(10, $search, $selectedPlan?->id, $subscriptionGroup)
            ->withQueryString();

        return view('superadmin.businesses.index', compact('businesses', 'search', 'selectedPlan', 'subscriptionGroup'));
    }

    public function businessBranches($businessId)
    {
        $business = Business::with(['owner', 'activeSubscription.plan'])->findOrFail($businessId);
        $branches = Branch::withoutGlobalScopes()
            ->where('business_id', $businessId)
            ->withCount(['products', 'sales', 'users'])
            ->with(['users' => function ($q) {
                $q->limit(5);
            }])
            ->get();

        return view('superadmin.branches.index', compact('business', 'branches'));
    }

    public function businessProducts(Request $request, $businessId)
    {
        $business = Business::with(['owner', 'activeSubscription.plan'])->findOrFail($businessId);
        $branches = Branch::withoutGlobalScopes()->where('business_id', $businessId)->get();

        $selectedBranchId = $request->query('branch_id');
        $selectedBranch = $selectedBranchId ? $branches->firstWhere('id', (int) $selectedBranchId) : null;
        $search = $request->query('search');
        $categoryId = $request->query('category_id');
        $stockStatus = $request->query('stock_status');
        $sortBy = $request->query('sort_by', 'revenue_desc');

        // Stock subquery for available stock
        $stockSub = DB::table('product_stocks')
            ->select('product_id', DB::raw('SUM(quantity) as available_stock'))
            ->where('business_id', $businessId);
        if ($selectedBranchId) {
            $stockSub->where('branch_id', $selectedBranchId);
        }
        $stockSub->groupBy('product_id');

        // Sales subquery for sold units and total revenue
        $salesSub = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->select(
                'sale_items.product_id',
                DB::raw('SUM(sale_items.quantity) as total_sold_qty'),
                DB::raw('SUM(sale_items.subtotal) as total_sold_revenue'),
                DB::raw('COUNT(DISTINCT sale_items.sale_id) as sales_orders_count'),
                DB::raw('MAX(sales.created_at) as last_sold_at')
            )
            ->where('sales.business_id', $businessId)
            ->where(function ($q) {
                $q->whereNull('sales.sale_status')
                  ->orWhere('sales.sale_status', '!=', 'cancelled');
            });
        if ($selectedBranchId) {
            $salesSub->where('sales.branch_id', $selectedBranchId);
        }
        $salesSub->groupBy('sale_items.product_id');

        // Base products query (unfiltered by stock_status for accurate pill counts)
        $baseQuery = Product::with(['category', 'unit', 'branch'])
            ->leftJoinSub($stockSub, 'ps', 'products.id', '=', 'ps.product_id')
            ->leftJoinSub($salesSub, 'si', 'products.id', '=', 'si.product_id')
            ->select(
                'products.*',
                DB::raw('COALESCE(ps.available_stock, 0) as available_stock'),
                DB::raw('COALESCE(si.total_sold_qty, 0) as total_sold_qty'),
                DB::raw('COALESCE(si.total_sold_revenue, 0) as total_sold_revenue'),
                DB::raw('COALESCE(si.sales_orders_count, 0) as sales_orders_count'),
                'si.last_sold_at'
            )
            ->where('products.business_id', $businessId);

        if ($selectedBranchId) {
            $baseQuery->where(function ($q) use ($selectedBranchId) {
                $q->where('products.branch_id', $selectedBranchId)
                  ->orWhereExists(function ($sub) use ($selectedBranchId) {
                      $sub->select(DB::raw(1))
                          ->from('product_stocks')
                          ->whereColumn('product_stocks.product_id', 'products.id')
                          ->where('product_stocks.branch_id', $selectedBranchId);
                  });
            });
        }

        if ($categoryId) {
            $baseQuery->where('products.category_id', $categoryId);
        }

        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                  ->orWhere('products.sku', 'like', "%{$search}%")
                  ->orWhere('products.barcode', 'like', "%{$search}%");
            });
        }

        $allMatching = (clone $baseQuery)->get();
        $totalProductsCount = $allMatching->count();
        $totalStockUnits = $allMatching->sum('available_stock');
        $totalSoldUnits = $allMatching->sum('total_sold_qty');
        $totalSoldRevenue = $allMatching->sum('total_sold_revenue');

        $inStockCount = $allMatching->filter(fn ($p) => (float)$p->available_stock > (float)($p->stock_alert_level ?? 5))->count();
        $lowStockCount = $allMatching->filter(fn ($p) => (float)$p->available_stock > 0 && (float)$p->available_stock <= (float)($p->stock_alert_level ?? 5))->count();
        $outOfStockCount = $allMatching->filter(fn ($p) => (float)$p->available_stock <= 0)->count();
        $soldCount = $allMatching->filter(fn ($p) => (float)$p->total_sold_qty > 0)->count();

        // Apply stock status filter if provided
        $productsQuery = clone $baseQuery;
        if ($stockStatus === 'in_stock') {
            $productsQuery->whereRaw('COALESCE(ps.available_stock, 0) > COALESCE(products.stock_alert_level, 5)');
        } elseif ($stockStatus === 'low_stock') {
            $productsQuery->whereRaw('COALESCE(ps.available_stock, 0) > 0 AND COALESCE(ps.available_stock, 0) <= COALESCE(products.stock_alert_level, 5)');
        } elseif ($stockStatus === 'out_of_stock') {
            $productsQuery->whereRaw('COALESCE(ps.available_stock, 0) <= 0');
        } elseif ($stockStatus === 'sold') {
            $productsQuery->whereRaw('COALESCE(si.total_sold_qty, 0) > 0');
        }

        match ($sortBy) {
            'revenue_desc' => $productsQuery->orderByDesc('total_sold_revenue')->orderByDesc('total_sold_qty'),
            'qty_desc' => $productsQuery->orderByDesc('total_sold_qty'),
            'stock_desc' => $productsQuery->orderByDesc('available_stock'),
            'stock_low' => $productsQuery->orderBy('available_stock', 'asc'),
            'name_asc' => $productsQuery->orderBy('products.name', 'asc'),
            default => $productsQuery->orderByDesc('products.created_at'),
        };

        $products = $productsQuery->paginate(15)->withQueryString();
        $categories = Category::where('business_id', $businessId)->get();

        // Recent sales list for quick audit
        $recentSalesQuery = Sale::with(['branch', 'customer'])
            ->where('business_id', $businessId)
            ->latest('sale_date');
        if ($selectedBranchId) {
            $recentSalesQuery->where('branch_id', $selectedBranchId);
        }
        $recentSales = $recentSalesQuery->limit(10)->get();

        return view('superadmin.businesses.products', compact(
            'business',
            'branches',
            'selectedBranch',
            'selectedBranchId',
            'products',
            'categories',
            'search',
            'categoryId',
            'stockStatus',
            'sortBy',
            'totalProductsCount',
            'totalStockUnits',
            'totalSoldUnits',
            'totalSoldRevenue',
            'inStockCount',
            'lowStockCount',
            'outOfStockCount',
            'soldCount',
            'recentSales'
        ));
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
            'max_rooms' => 'required|integer|min:0',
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
            'max_rooms' => 'required|integer|min:0',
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
        $business->load('owner');
        $pendingEmailVerificationCount = $business->users()->where('email_verification_required', true)->whereNull('email_verified_at')->count();
        $pendingPhoneVerificationCount = $business->users()->where('phone_verification_required', true)->whereNull('phone_verified_at')->count();
        $plans = $this->planService->getActivePlans();
        return view('superadmin.businesses.edit', compact('business', 'plans', 'pendingEmailVerificationCount', 'pendingPhoneVerificationCount'));
    }

    public function bypassEmailVerification($id)
    {
        $business = $this->businessService->getById($id);
        $count = $business->users()->where('email_verification_required', true)
            ->whereNull('email_verified_at')->update(['email_verification_required' => false]);

        return redirect()->route('superadmin.businesses.edit', $business->id)
            ->with('success', "Email verification bypassed for {$count} user(s).");
    }

    public function bypassPhoneVerification($id)
    {
        $business = $this->businessService->getById($id);
        $count = $business->users()->where('phone_verification_required', true)
            ->whereNull('phone_verified_at')->update(['phone_verification_required' => false]);

        return redirect()->route('superadmin.businesses.edit', $business->id)
            ->with('success', "Phone verification bypassed for {$count} user(s).");
    }

    public function updateBusinessOwnerPassword(Request $request, $id)
    {
        $data = $request->validate([
            'owner_password' => 'required|string|min:8|confirmed',
        ]);

        $business = $this->businessService->getById($id);
        $owner = $business->owner()->firstOrFail();
        $owner->password = \Illuminate\Support\Facades\Hash::make($data['owner_password']);
        $owner->save();

        return redirect()->route('superadmin.businesses.edit', $business->id)
            ->with('success', 'Business owner password updated successfully.');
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

    public function updateTestingAccount(Request $request, $id)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        $data = $request->validate(['is_testing_account' => ['required', 'boolean']]);
        $business = Business::findOrFail($id);
        $business->update(['is_testing_account' => (bool) $data['is_testing_account']]);

        return back()->with('success', $business->is_testing_account
            ? $business->name.' marked as a testing account.'
            : $business->name.' returned to regular subscription groups.');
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

    public function bulkDeleteBusiness(Request $request)
    {
        $request->validate([
            'business_ids' => 'required|array',
            'business_ids.*' => 'exists:businesses,id',
        ]);

        $count = 0;
        foreach ($request->business_ids as $id) {
            $business = $this->businessService->getById($id);
            if ($business) {
                $this->businessService->delete($business);
                $count++;
            }
        }

        return redirect()->route('superadmin.businesses')->with('success', "{$count} selected businesses deleted successfully.");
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

    public function bulkDeletePlanPayments(Request $request)
    {
        $request->validate([
            'payment_ids' => 'required|array',
            'payment_ids.*' => 'exists:plan_payments,id',
        ]);

        $count = PlanPayment::whereIn('id', $request->payment_ids)->delete();

        return back()->with('success', "{$count} selected plan payments deleted successfully.");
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
    public function contactInfo()
    {
        $contactInfo = \App\Models\ContactInfo::getSystemContactInfo() 
            ?? \App\Models\ContactInfo::create(['business_id' => null, 'is_active' => true]);

        return view('superadmin.contact_info.edit', compact('contactInfo'));
    }

    public function updateContactInfo(Request $request)
    {
        $validated = $request->validate([
            'company_name'     => 'nullable|string|max:255',
            'primary_phone'    => 'required|string|max:100',
            'secondary_phone'  => 'nullable|string|max:100',
            'third_phone'      => 'nullable|string|max:100',
            'primary_email'    => 'required|email|max:255',
            'secondary_email'  => 'nullable|email|max:255',
            'support_email'    => 'nullable|email|max:255',
            'website'          => 'nullable|string|max:500',
            'demo_link'        => 'nullable|string|max:500',
            'address'          => 'nullable|string|max:1000',
            'working_hours'    => 'nullable|string|max:255',
            'facebook'         => 'nullable|string|max:255',
            'instagram'        => 'nullable|string|max:255',
            'linkedin'         => 'nullable|string|max:255',
            'youtube'          => 'nullable|string|max:255',
            'tiktok'           => 'nullable|string|max:255',
            'x'                => 'nullable|string|max:255',
            'whatsapp'         => 'nullable|string|max:255',
            'telegram'         => 'nullable|string|max:255',
        ]);

        $contactInfo = \App\Models\ContactInfo::firstOrCreate(
            ['business_id' => null],
            ['is_active' => true]
        );

        $socialLinks = [
            'facebook'  => $validated['facebook'] ?? null,
            'instagram' => $validated['instagram'] ?? null,
            'linkedin'  => $validated['linkedin'] ?? null,
            'youtube'   => $validated['youtube'] ?? null,
            'tiktok'    => $validated['tiktok'] ?? null,
            'x'         => $validated['x'] ?? null,
            'whatsapp'  => $validated['whatsapp'] ?? null,
            'telegram'  => $validated['telegram'] ?? null,
        ];

        $contactInfo->update([
            'company_name'    => $validated['company_name'],
            'primary_phone'   => $validated['primary_phone'],
            'secondary_phone' => $validated['secondary_phone'],
            'third_phone'     => $validated['third_phone'],
            'primary_email'   => $validated['primary_email'],
            'secondary_email' => $validated['secondary_email'],
            'support_email'   => $validated['support_email'],
            'website'         => $validated['website'],
            'demo_link'       => $validated['demo_link'],
            'address'         => $validated['address'],
            'working_hours'   => $validated['working_hours'],
            'social_links'    => array_filter($socialLinks),
            'updated_by'      => auth()->id(),
        ]);

        return redirect()->back()->with('success', 'System Contact & Support Information updated successfully.');
    }
}
