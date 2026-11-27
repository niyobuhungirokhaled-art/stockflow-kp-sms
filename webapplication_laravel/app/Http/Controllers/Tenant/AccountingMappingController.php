<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\AccountingMappingService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Accounting\OpeningBalanceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountingMappingController extends Controller
{
    public function index(
        Request $request,
        AccountingMappingService $mappings,
        ChartOfAccountsService $chart,
        OpeningBalanceService $openingBalances,
        AccountingAccess $access
    ) {
        $businessId = (int) $request->user()->business_id;
        if ($access->canManageMappings($request->user())) {
            $chart->initialize($businessId);
        }

        $postingAccounts = $chart->accounts($businessId)
            ->where('is_group', false)
            ->where('is_active', true)
            ->values();

        $request->validate(['branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)]]);
        $branches = Branch::where('business_id', $businessId)->orderBy('name')->get();
        $branchId = $request->integer('branch_id') ?: null;
        if (! $request->user()->isBusinessOwner()) {
            $branchId ??= (int) $request->user()->branch_id;
        } elseif ($branches->count() === 1) {
            $branchId ??= (int) $branches->first()->id;
        }
        $resolved = $mappings->resolveMappedAccounts($businessId, $branchId);
        $balances = $openingBalances->accountBalances($businessId, $branchId);

        return view('tenant.accounting.mappings.index', [
            'branches' => $branches,
            'branchId' => $branchId,
            'definitions' => AccountingMappingService::MAPPING_DEFINITIONS,
            'postingAccounts' => $postingAccounts,
            'resolved' => $resolved,
            'balances' => $balances,
            'canManage' => $access->canManageMappings($request->user()),
        ]);
    }

    public function update(
        Request $request,
        AccountingMappingService $mappings,
        OpeningBalanceService $openingBalances
    ) {
        $mappings->saveMappings($request->user(), $request->all());

        return redirect()
            ->route('tenant.accounting.mappings.index', array_filter(['branch_id' => $request->integer('branch_id') ?: (! $request->user()->isBusinessOwner() ? $request->user()->branch_id : null)]))
            ->with('success', __('accounting.mappings_saved'));
    }
}
