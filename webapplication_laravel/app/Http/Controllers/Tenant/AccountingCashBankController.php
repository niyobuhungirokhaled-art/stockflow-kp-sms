<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CashBankAccount;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\CashBankService;
use App\Services\Tenant\Accounting\BranchFundingService;
use Illuminate\Http\Request;

class AccountingCashBankController extends Controller
{
    public function mapping(Request $request, CashBankService $cashBank, BranchFundingService $funding)
    {
        abort_unless($request->user()->isBusinessOwner(), 403);
        $branches = $cashBank->branches($request->user())->where('status', 'active')->values();
        $accounts = $funding->paymentAccounts((int) $request->user()->business_id)
            ->whereIn('payment_channel', ['bank', 'mobile'])->values();
        $cashAccounts = CashBankAccount::where('business_id', $request->user()->business_id)
            ->where('type', 'cash')->where('sharing_configured', true)->where('is_active', true)
            ->whereHas('account', fn ($q) => $q->where('is_active', true)->where('is_group', false))
            ->with('allowedBranches')->get()->filter(fn ($account) => $account->allowedBranches->contains('id', $account->owner_branch_id))
            ->keyBy('owner_branch_id');

        return view('tenant.accounting.cash_bank.mapping', compact('accounts', 'branches', 'cashAccounts'));
    }

    public function saveMapping(Request $request, CashBankService $cashBank)
    {
        $cashBank->saveSimpleMapping($request->user(), $request->all());

        return redirect()->route('tenant.accounting.cash-bank.mapping')->with('success', __('accounting.simple_mapping_saved'));
    }

    public function index(Request $request, CashBankService $cashBank, AccountingAccess $access)
    {
        return view('tenant.accounting.cash_bank.index', $cashBank->position($request->user(), $request->all()) + [
            'canManage' => $access->canManageCashBank($request->user()),
            'canViewLedger' => $access->canViewLedger($request->user()),
            'canViewJournals' => $access->canViewJournals($request->user()),
            'canTransfer' => $access->canTransferCashBank($request->user()),
            'canReconcile' => $access->canReconcileCashBank($request->user()),
            'isOwner' => $request->user()->isBusinessOwner(),
        ]);
    }

    public function create(Request $request, CashBankService $cashBank)
    {
        return view('tenant.accounting.cash_bank.form', [
            'record' => new CashBankAccount(['is_active' => true, 'type' => 'bank', 'account_id' => $request->integer('account_id') ?: null]),
            'accounts' => $cashBank->eligibleAccounts($request->user()->business_id),
            'branches' => $cashBank->branches($request->user()),
            'isOwner' => $request->user()->isBusinessOwner(),
        ]);
    }

    public function createBranchCash(Request $request, CashBankService $cashBank)
    {
        $data = $request->validate(['branch_id' => ['required', 'integer']]);
        $cashBank->createBranchCash($request->user(), (int) $data['branch_id']);

        return redirect()->route($request->routeIs('tenant.accounting.cash-bank.mapping.cash')
            ? 'tenant.accounting.cash-bank.mapping' : 'tenant.accounting.cash-bank.index')->with('success', __('accounting.sharing_branch_cash_saved'));
    }

    public function store(Request $request, CashBankService $cashBank)
    {
        $cashBank->save($request->user(), $request->all());

        return redirect()->route('tenant.accounting.cash-bank.index')->with('success', __('accounting.cash_bank_saved'));
    }

    public function edit(Request $request, CashBankAccount $cashBankAccount, CashBankService $cashBank)
    {
        abort_unless((int) $cashBankAccount->business_id === (int) $request->user()->business_id, 404);
        if (! $request->user()->isBusinessOwner()) {
            abort_unless($cashBankAccount->branch_id && in_array((int) $cashBankAccount->branch_id, $request->user()->assignedBranchIds(), true), 403);
        }
        $accounts = $cashBank->eligibleAccounts($request->user()->business_id);
        if (! $accounts->contains('id', $cashBankAccount->account_id) && $cashBankAccount->account) {
            $accounts->push($cashBankAccount->account);
        }

        return view('tenant.accounting.cash_bank.form', [
            'record' => $cashBankAccount, 'accounts' => $accounts,
            'branches' => $cashBank->branches($request->user()), 'isOwner' => $request->user()->isBusinessOwner(),
        ]);
    }

    public function update(Request $request, CashBankAccount $cashBankAccount, CashBankService $cashBank)
    {
        $cashBank->save($request->user(), $request->all(), $cashBankAccount);

        return redirect()->route('tenant.accounting.cash-bank.index')->with('success', __('accounting.cash_bank_saved'));
    }

    public function transfer(Request $request, CashBankService $cashBank)
    {
        $entry = $cashBank->transfer($request->user(), $request->all());

        return redirect()
            ->route('tenant.accounting.cash-bank.index')
            ->with('success', __('accounting.cash_bank_transfer_saved', ['number' => $entry->entry_number]));
    }

    public function reconcile(Request $request, CashBankService $cashBank)
    {
        $entry = $cashBank->reconcile($request->user(), $request->all());

        return redirect()
            ->route('tenant.accounting.cash-bank.index')
            ->with('success', $entry
                ? __('accounting.cash_bank_reconcile_saved', ['number' => $entry->entry_number])
                : __('accounting.cash_bank_reconcile_already_balanced'));
    }
}
