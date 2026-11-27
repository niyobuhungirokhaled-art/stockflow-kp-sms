<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AccountingLoan;
use App\Services\Tenant\Accounting\LoanService;
use App\Models\AccountingAccount;
use App\Models\Branch;
use App\Models\CashBankAccount;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\LiabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountingLiabilityController extends Controller
{
    public function index(Request $request, LiabilityService $liabilities, AccountingAccess $access)
    {
        return view('tenant.accounting.liabilities.index', $liabilities->position($request->user(), $request->all()) + [
            'canManage' => $access->canManageLiabilities($request->user()),
        ]);
    }

    public function create(Request $request, LiabilityService $liabilities)
    {
        return view('tenant.accounting.liabilities.create', $liabilities->formData($request->user()));
    }

    public function store(Request $request, LiabilityService $liabilities)
    {
        $entry = $liabilities->record($request->user(), $request->all());

        return redirect()->route('tenant.accounting.liabilities.index')
            ->with('success', __('accounting.loan_recorded', ['number' => $entry->entry_number]));
    }
    public function show(Request $request, AccountingLoan $loan, LoanService $loans, AccountingAccess $access)
    {
        $loans->authorize($request->user(), $loan);
        $data = $request->validate(['as_of_date' => ['nullable', 'date_format:Y-m-d']]);
        $asOfDate = $data['as_of_date'] ?? now()->toDateString();
        $paymentAccounts = AccountingAccount::where('business_id', $request->user()->business_id)
            ->where('type', 'asset')->where('is_group', false)->where('is_active', true)->where('normal_balance', 'debit')->orderBy('code')->get();
        $paymentDate = now()->toDateString();
        $canManage = $access->canManageLiabilities($request->user());
        $balances = $canManage ? DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', fn ($join) => $join
                ->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id'))
            ->where('l.business_id', $request->user()->business_id)->where('e.status', 'posted')
            ->whereDate('e.entry_date', '<=', $paymentDate)->whereIn('l.account_id', $paymentAccounts->pluck('id'))
            ->when(! $request->user()->isBusinessOwner(), fn ($query) => $query
                ->whereIn('e.branch_id', $request->user()->assignedBranchIds()))
            ->groupBy('l.account_id')->selectRaw('l.account_id, SUM(l.debit - l.credit) AS balance')
            ->pluck('balance', 'account_id') : collect();
        $branches = Branch::where('business_id', $request->user()->business_id)->pluck('name', 'id');
        $registrations = Schema::hasTable('cash_bank_accounts')
            ? CashBankAccount::where('business_id', $request->user()->business_id)->get()->keyBy('account_id')
            : collect();
        foreach ($paymentAccounts as $account) {
            $account->setAttribute('book_balance', round((float) $balances->get($account->id, 0), 2));
            $registration = $registrations->get($account->id);
            $account->setAttribute('owner_label', $registration?->sharing_configured
                ? ($registration->owner_branch_id
                    ? ($branches->get($registration->owner_branch_id) ?? __('accounting.loan_account_owner_unknown'))
                    : __('accounting.sharing_company'))
                : __('accounting.loan_account_owner_unknown'));
        }
        $loan->loadMissing('payments.paymentAccount', 'payments.journalEntry.branch');
        $currentBalance = $loans->statement($loan, $paymentDate);

        return view('tenant.accounting.liabilities.show', $loans->statement($loan, $asOfDate) + [
            'loan' => $loan, 'asOfDate' => $asOfDate, 'paymentAccounts' => $paymentAccounts,
            'showPaymentBranch' => $branches->count() > 1,
            'loanBranchName' => $branches->get($loan->branch_id),
            'paymentDate' => $paymentDate,
            'currentBalance' => $currentBalance,
            'paymentBalanceScope' => __('accounting.'.($request->user()->isBusinessOwner()
                ? 'loan_balance_all_branches' : 'loan_balance_assigned_branches')),
            'canManage' => $canManage,
        ]);
    }

    public function edit(Request $request, AccountingLoan $loan, LoanService $loans, LiabilityService $liabilities)
    {
        $loans->authorize($request->user(), $loan, true);
        abort_unless($loan->fundingEntry->status === 'posted' && ! $loan->payments()->exists(), 422);

        return view('tenant.accounting.liabilities.create', $liabilities->formData($request->user()) + ['loan' => $loan]);
    }

    public function update(Request $request, AccountingLoan $loan, LoanService $loans)
    {
        $replacement = $loans->amend($request->user(), $loan, $request->all());

        return redirect()->route('tenant.accounting.liabilities.show', $replacement)
            ->with('success', __('accounting.loan_amended'));
    }

    public function destroy(Request $request, AccountingLoan $loan, LoanService $loans)
    {
        $loans->cancel($request->user(), $loan, $request->all());

        return redirect()->route('tenant.accounting.liabilities.index')
            ->with('success', __('accounting.loan_cancelled'));
    }

    public function pay(Request $request, AccountingLoan $loan, LoanService $loans)
    {
        $payment = $loans->pay($request->user(), $loan, $request->all());

        return redirect()->back()
            ->with('success', __('accounting.loan_payment_saved', ['number' => $payment->journalEntry->entry_number]));
    }

}
