<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Business, Plan, PlanPayment, User};
use Illuminate\Http\Request;

class SuperAdminDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()?->isActive(), 403, 'Account is inactive.');
            return $next($request);
        });
    }

    public function dashboard()
    {
        return response()->json(['data' => [
            'total_businesses' => Business::count(),
            'active_businesses' => Business::where('status', 'active')->count(),
            'suspended_businesses' => Business::where('status', 'suspended')->count(),
            'total_users' => User::count(),
            'active_plans' => Plan::where('is_active', true)->count(),
            'pending_payments' => PlanPayment::where('status', 'pending')->count(),
            'approved_revenue' => (float) PlanPayment::where('status', 'approved')->sum('amount'),
        ]]);
    }

    public function businesses(Request $request)
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim($validated['search'] ?? '');
        return response()->json(Business::query()
            ->select(['id', 'name', 'email', 'phone', 'status', 'plan_id', 'created_at'])
            ->with('plan:id,name')->withCount(['branches', 'users'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            }))
            ->latest('id')->paginate(20));
    }

    public function plans()
    {
        return response()->json(Plan::query()
            ->select(['id', 'name', 'price', 'max_dukas', 'max_staff', 'is_active'])
            ->withCount('businesses')->orderBy('price')->orderBy('id')->paginate(20));
    }

    public function payments()
    {
        return response()->json(PlanPayment::query()
            ->select(['id', 'business_id', 'plan_id', 'amount', 'reference', 'status', 'created_at'])
            ->with(['business:id,name', 'plan:id,name'])
            ->latest('id')->paginate(20));
    }

    public function branches(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:100']);
        return response()->json(\Illuminate\Support\Facades\DB::table('branches')
            ->select('id', 'name')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->search.'%'))
            ->orderBy('name')->orderBy('id')->paginate(20));
    }
}
