<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AccountingAccount;
use App\Models\Branch;
use App\Models\CashBankAccount;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Accounting\OpeningBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AccountingAccountController extends Controller
{
    public function index(Request $request, ChartOfAccountsService $chart, AccountingAccess $access)
    {
        $openingBalances = app(OpeningBalanceService::class);
        $user = $request->user();
        $isOwner = $user->isBusinessOwner();
        $branches = Branch::where('business_id', $user->business_id)->where('status', 'active')
            ->when(! $isOwner, fn ($q) => $q->whereIn('id', $user->assignedBranchIds()))
            ->orderBy('name')->get();
        $request->validate(['branch_id' => ['nullable', 'integer', 'min:1']]);
        $selectedBranchId = $request->has('branch_id')
            ? ($request->integer('branch_id') ?: null)
            : (int) $request->session()->get('branch_id');
        if (! $request->has('branch_id') && ! $branches->contains('id', $selectedBranchId)) {
            $selectedBranchId = null;
        }
        if (! $isOwner && ! $selectedBranchId) {
            $selectedBranchId = $branches->first()?->id;
            abort_unless($selectedBranchId, 403);
        }
        $chartScope = $request->input('chart_scope');
        if ($chartScope !== null) {
            abort_unless(is_string($chartScope), 422);
            if (in_array($chartScope, ['all', 'shared'], true)) {
                abort_unless($isOwner, 403);
                $selectedBranchId = null;
            } elseif (preg_match('/^branch:([1-9][0-9]*)$/', $chartScope, $matches)) {
                $selectedBranchId = (int) $matches[1];
            } else {
                abort(422);
            }
        }
        $chartScope ??= $selectedBranchId ? 'branch:'.$selectedBranchId : 'all';
        $selectedBranch = $selectedBranchId ? $branches->firstWhere('id', $selectedBranchId) : null;
        abort_if($selectedBranchId && ! $selectedBranch, 403);
        if ($selectedBranch) {
            $request->session()->put(['branch_id' => $selectedBranch->id, 'branch_name' => $selectedBranch->name]);
            $request->session()->forget('dashboard_consolidated');
        }

        $accounts = $chart->accounts($user->business_id);
        $chartIsEmpty = $accounts->isEmpty();
        $sharedAccounts = collect();
        if ($isOwner && Schema::hasTable('cash_bank_account_branches')) {
            $sharedAccounts = CashBankAccount::where('business_id', $user->business_id)
                ->where('sharing_configured', true)
                ->with(['allowedBranches' => fn ($q) => $q->where('branches.business_id', $user->business_id)])
                ->get()->filter(fn ($record) => $record->allowedBranches->count() > 1)->keyBy('account_id');
        }
        $sharedOnly = $chartScope === 'shared';
        if ($sharedOnly) {
            $byId = $accounts->keyBy('id');
            $visible = [];
            foreach ($sharedAccounts->keys() as $id) {
                while ($account = $byId->get($id)) {
                    if (isset($visible[$account->id])) break;
                    $visible[$account->id] = true;
                    $id = $account->parent_id;
                    if (! $id) break;
                }
            }
            $accounts = $accounts->filter(fn ($account) => isset($visible[$account->id]))->values();
        }
        $balances = $openingBalances->accountBalances((int) $user->business_id, $selectedBranchId ?: null, ! $sharedOnly);
        if ($sharedOnly) {
            // Sum only the shared ledgers and their ancestors; do not display totals from unrelated accounts.
            $rollup = [];
            $byId = $accounts->keyBy('id');
            foreach ($sharedAccounts->keys() as $id) {
                $leaf = $byId->get($id);
                if (! $leaf) continue;
                $amount = $balances[$id] ?? 0.0;
                $visited = [];
                while ($node = $byId->get($id)) {
                    if (isset($visited[$id])) break;
                    $visited[$id] = true;
                    $rollup[$id] = ($rollup[$id] ?? 0.0) + ($node->normal_balance === $leaf->normal_balance ? $amount : -$amount);
                    $id = $node->parent_id;
                    if (! $id) break;
                }
            }
            $balances = $rollup;
        }

        return view('tenant.accounting.accounts.index', [
            'accounts' => $accounts,
            'children' => $accounts->groupBy(fn ($account) => $account->parent_id ?? 'root'),
            'balances' => $balances,
            'canManage' => $access->canManage($request->user()),
            'branches' => $branches,
            'selectedBranchId' => $selectedBranchId,
            'selectedBranch' => $selectedBranch,
            'isOwner' => $isOwner,
            'sharedAccounts' => $sharedAccounts,
            'sharedOnly' => $sharedOnly,
            'chartScope' => $chartScope,
            'chartIsEmpty' => $chartIsEmpty,
            'expenseCategories' => app(\App\Services\Tenant\Accounting\ExpenseCategoryService::class)->all((int) $user->business_id),
            'canCreateExpense' => $user->isBusinessOwner() || $user->hasPermission('manage_expenses') || $user->hasPermission('create_expenses'),
        ]);
    }

    public function expenseCategories(Request $request, \App\Services\Tenant\Accounting\ExpenseCategoryService $categories)
    {
        $categories->save($request->user(), $request->all());

        return redirect()->route('tenant.accounting.accounts.index')->with('success', __('expense_categories.saved'));
    }

    public function initialize(Request $request, ChartOfAccountsService $chart)
    {
        $chart->initialize($request->user()->business_id);

        return redirect()->route('tenant.accounting.accounts.index')->with('success', __('accounting.initialized'));
    }

    public function create(Request $request, ChartOfAccountsService $chart)
    {
        $request->validate(['parent_id' => ['nullable', 'integer', 'min:1']]);
        $parents = $chart->accounts($request->user()->business_id);
        $account = new AccountingAccount(['is_active' => true, 'is_group' => false]);
        if ($request->filled('parent_id')) {
            $parent = $parents->firstWhere('id', $request->integer('parent_id'));
            abort_unless($parent, 404);
            $account->parent_id = $parent->id;
            $suffix = 1;
            do {
                $code = $parent->code.'.'.str_pad((string) $suffix++, 2, '0', STR_PAD_LEFT);
            } while ($parents->contains('code', $code));
            if (strlen($code) <= 20) {
                $account->code = $code;
            }
        }

        return view('tenant.accounting.accounts.form', [
            'account' => $account,
            'canDelete' => false,
            'parents' => $parents,
            'openingBalance' => 0.0,
            'openingBalanceDate' => now()->startOfYear()->toDateString(),
        ]);
    }

    public function store(Request $request, ChartOfAccountsService $chart)
    {
        $account = $chart->save($request->user()->business_id, $request->all());

        if (
            $request->filled('opening_balance')
            && (float) $request->input('opening_balance') > 0
            && Schema::hasTable('accounting_journal_entries')
            && Schema::hasTable('accounting_periods')
        ) {
            app(OpeningBalanceService::class)->saveSingleAccountOpeningBalance(
                $request->user(),
                $account,
                (float) $request->input('opening_balance'),
                $request->input('opening_balance_date')
            );
        }

        return redirect()->route('tenant.accounting.accounts.index')->with('success', __('accounting.saved'));
    }

    public function edit(Request $request, AccountingAccount $account, ChartOfAccountsService $chart)
    {
        abort_unless((int) $account->business_id === (int) $request->user()->business_id, 404);
        $accounts = $chart->accounts($request->user()->business_id);
        $excluded = [$account->id];
        do {
            $count = count($excluded);
            $excluded = array_unique([...$excluded, ...$accounts->whereIn('parent_id', $excluded)->pluck('id')->all()]);
        } while ($count !== count($excluded));

        $obInfo = [
            'amount' => 0.0,
            'entry_date' => now()->startOfYear()->toDateString(),
        ];
        if (
            Schema::hasTable('accounting_journal_entries')
            && ! $account->is_group
        ) {
            $obInfo = app(OpeningBalanceService::class)
                ->getSingleAccountOpeningBalance((int) $request->user()->business_id, $account->id);
        }

        return view('tenant.accounting.accounts.form', [
            'account' => $account,
            'canDelete' => ! $account->is_system && ! $accounts->contains(fn ($child) => (int) $child->parent_id === (int) $account->id),
            'parents' => $accounts->whereNotIn('id', $excluded),
            'openingBalance' => $obInfo['amount'],
            'openingBalanceDate' => $obInfo['entry_date'],
        ]);
    }

    public function update(Request $request, AccountingAccount $account, ChartOfAccountsService $chart)
    {
        abort_unless((int) $account->business_id === (int) $request->user()->business_id, 404);
        $updated = $chart->save($request->user()->business_id, $request->all(), $account->id);

        if (
            $request->has('opening_balance')
            && Schema::hasTable('accounting_journal_entries')
            && Schema::hasTable('accounting_periods')
        ) {
            app(OpeningBalanceService::class)->saveSingleAccountOpeningBalance(
                $request->user(),
                $updated,
                $request->filled('opening_balance') ? (float) $request->input('opening_balance') : 0.0,
                $request->input('opening_balance_date')
            );
        }

        return redirect()->route('tenant.accounting.accounts.index')->with('success', __('accounting.saved'));
    }

    public function destroy(Request $request, AccountingAccount $account, ChartOfAccountsService $chart)
    {
        abort_unless((int) $account->business_id === (int) $request->user()->business_id, 404);
        $chart->delete($request->user()->business_id, $account->id);

        return redirect()->route('tenant.accounting.accounts.index')->with('success', __('accounting.deleted'));
    }
}
