<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\InventoryBalanceReconciliation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountingInventoryReconciliationController extends Controller
{
    private function authorizeOwner(Request $request): void
    {
        abort_unless($request->user()->isBusinessOwner()
            && app(AccountingAccess::class)->canManageJournals($request->user()), 403);
    }

    public function index(Request $request, InventoryBalanceReconciliation $reconciliation)
    {
        $this->authorizeOwner($request);
        $businessId = (int) $request->user()->business_id;
        $request->validate(['branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)]]);
        $branches = Branch::where('business_id', $businessId)->where('status', 'active')->orderBy('name')->get();
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : $branches->first()?->id;
        abort_if($branchId && ! $branches->contains('id', $branchId), 404);
        $plan = $branchId ? DB::transaction(fn () => $reconciliation->plan($businessId, $branchId)) : null;

        return view('tenant.accounting.statements.inventory_reconciliation', compact('branches', 'branchId', 'plan'));
    }

    public function store(Request $request, InventoryBalanceReconciliation $reconciliation)
    {
        $this->authorizeOwner($request);
        $data = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('business_id', $request->user()->business_id)->where('status', 'active')],
            'expected_hash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'reason' => ['required', 'string', 'max:500', 'regex:/\S/u'],
        ]);
        $entry = $reconciliation->apply($request->user(), (int) $data['branch_id'], $data['expected_hash'], $data['reason']);

        return redirect()->route('tenant.accounting.statements.inventory-reconciliation.index', ['branch_id' => $data['branch_id']])
            ->with('success', $entry ? __('inventory_reconciliation.saved', ['number' => $entry->entry_number]) : __('inventory_reconciliation.aligned'));
    }
}
