<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\Tenant\Accounting\InitialCashBalanceService;
use Illuminate\Http\Request;

class InitialCashBalanceController extends Controller
{
    public function index(Request $request, InitialCashBalanceService $service)
    {
        $service->authorize($request->user());
        $request->validate(['branch_id' => ['nullable', 'integer']]);
        $branches = Branch::where('business_id', $request->user()->business_id)->where('status', 'active')->orderBy('name')->get();
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : $branches->first()?->id;
        $plan = $branchId ? $service->preview($request->user(), $branchId) : null;
        return view('tenant.accounting.cash_bank.initial_balance', compact('branches', 'branchId', 'plan'));
    }

    public function store(Request $request, InitialCashBalanceService $service)
    {
        $service->initialize($request->user(), $request->all());
        return redirect()->route('tenant.accounting.cash-bank.initial-balance.index', ['branch_id' => $request->input('branch_id')])
            ->with('success', __('initial_cash.saved'));
    }
}
