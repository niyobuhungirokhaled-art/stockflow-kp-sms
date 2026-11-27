<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Accounting\OpeningBalanceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountingOpeningBalanceController extends Controller
{
    public function index(
        Request $request,
        OpeningBalanceService $openingBalances,
        ChartOfAccountsService $chart,
        AccountingAccess $access
    ) {
        $businessId = (int) $request->user()->business_id;
        $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'scope' => ['nullable', Rule::in(['company'])],
        ]);
        $companyScope = $request->input('scope') === 'company';
        abort_if($companyScope && ! $request->user()->isBusinessOwner(), 403);
        $branches = Branch::where('business_id', $businessId)
            ->where('status', 'active')
            ->when(! $request->user()->isBusinessOwner(), fn ($query) => $query
                ->whereIn('id', $request->user()->assignedBranchIds()))
            ->orderBy('name')->orderBy('id')->get();
        $branchId = $request->filled('branch_id') ? (int) $request->get('branch_id') : null;
        if ($branchId) {
            abort_unless($branches->contains('id', $branchId), 403);
        } elseif (! $companyScope) {
            $branchId = $branches->isNotEmpty() ? (int) $branches->first()->id : null;
        }

        if ($request->boolean('initialize_accounts') && $access->canManage($request->user())) {
            $chart->initialize($businessId);
        }

        $setup = $openingBalances->getSetupData($businessId, $branchId);

        return view('tenant.accounting.opening_balances.index', $setup + [
            'branches' => $branches,
            'selectedBranchId' => $branchId,
            'canManage' => $access->canManageOpeningBalances($request->user()),
        ]);
    }

    public function store(Request $request, OpeningBalanceService $openingBalances)
    {
        $entry = $openingBalances->saveOpeningBalances($request->user(), $request->all(), inventoryFromPage: true);

        $branchId = $request->filled('branch_id') ? (int) $request->get('branch_id') : null;

        return redirect()
            ->route('tenant.accounting.opening-balances.index', $branchId ? ['branch_id' => $branchId] : ['scope' => 'company'])
            ->with(
                'success',
                $entry
                    ? __('accounting.opening_balances_saved', ['number' => $entry->entry_number])
                    : __('accounting.opening_balances_cleared')
            );
    }
}
