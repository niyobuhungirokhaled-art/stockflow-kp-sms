<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Branch;
use App\Services\StockFlowKP\StockExpenseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\Tenant\Accounting\ExpenseAccountingService;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses') && !collect(['view_expenses', 'create_expenses', 'edit_expenses', 'delete_expenses'])->contains(fn ($permission) => $user->hasPermission($permission))) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $query = Expense::where('business_id', $business->id)
            ->with(['branch', 'creator', 'accountingAccount', 'paymentAccount', 'product.unit', 'prepaidAllocations']);

        // Determine branch filter based on role and active selection/switched branch
        if (!$user->isBusinessOwner()) {
            $selectedBranch = $user->branch_id;
            $query->where('branch_id', $selectedBranch);
        } else {
            if ($request->has('branch_id')) {
                $selectedBranch = $request->branch_id;
                if ($selectedBranch) {
                    $query->where('branch_id', $selectedBranch);
                }
            } else {
                $selectedBranch = session('branch_id', $user->branch_id ?? ($business->branches->where('is_main', true)->first()->id ?? ($business->branches->first()->id ?? null)));
                if ($selectedBranch) {
                    $query->where('branch_id', $selectedBranch);
                }
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('expense_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('expense_date', '<=', $request->date_to);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $isEnterpriseFinance = app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user);
        if ($isEnterpriseFinance) {
            $query->with('payments.paymentAccount');
        }
        $reminders = null;
        if ($isEnterpriseFinance) {
            $outstanding = (clone $query)->where('pay_later', true)->whereNull('reversed_at')->whereColumn('paid_amount', '<', 'amount');
            $reminders = [
                'balance' => (clone $outstanding)->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as total_outstanding')->value('total_outstanding'),
                'overdue' => (clone $outstanding)->whereDate('due_date', '<', today())->count(),
                'due_soon' => (clone $outstanding)->whereBetween('due_date', [today()->toDateString(), today()->addDays(7)->toDateString()])->count(),
            ];
            if (in_array($request->input('payment_status'), ['outstanding', 'due_soon'])) {
                $query->where('pay_later', true)->whereNull('reversed_at')->whereColumn('paid_amount', '<', 'amount');
                if ($request->input('payment_status') === 'due_soon') {
                    $query->whereBetween('due_date', [today()->toDateString(), today()->addDays(7)->toDateString()]);
                }
            } elseif ($request->input('payment_status') === 'overdue') {
                $query->where('pay_later', true)->whereNull('reversed_at')->whereColumn('paid_amount', '<', 'amount')->whereDate('due_date', '<', today());
            } elseif (in_array($request->input('payment_status'), ['pending', 'partially_paid'])) {
                $query->where('pay_later', true)->whereNull('reversed_at')->whereColumn('paid_amount', '<', 'amount');
                $query->where('paid_amount', $request->input('payment_status') === 'pending' ? '=' : '>', 0);
            } elseif ($request->input('payment_status') === 'paid') {
                $query->whereNull('reversed_at')->where(fn ($q) => $q->where('pay_later', false)->orWhereColumn('paid_amount', '>=', 'amount'));
            }
        }

        if ($request->input('view') === 'account_summary') {
            $accountSummary = (clone $query)->whereNull('reversed_at')
                ->selectRaw("payment_account_id, CASE WHEN expense_type = 'stock' THEN 'stock' WHEN pay_later = 1 THEN 'payable' ELSE 'payment' END as source_type, COUNT(*) as expense_count, SUM(amount) as total_amount")
                ->groupBy('payment_account_id')
                ->groupByRaw("CASE WHEN expense_type = 'stock' THEN 'stock' WHEN pay_later = 1 THEN 'payable' ELSE 'payment' END")
                ->orderByDesc('total_amount')
                ->withOnly('paymentAccount')
                ->get();

            return view('tenant.expenses.account-summary', compact('accountSummary'));
        }

        $expenses = $query->latest('expense_date')->paginate(15);
        $branches = $business->branches;

        // Get unique categories for filter
        $categories = Expense::where('business_id', $business->id)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category');

        $accountingAccess = app(\App\Services\Tenant\Accounting\AccountingAccess::class);
        $isEnterpriseFinance = $accountingAccess->availableTo($user);
        $canReverseExpenseJournal = $accountingAccess->canReverseJournals($user);
        $canViewJournals = $accountingAccess->canViewJournals($user);
        $deferredPaymentAccounts = $isEnterpriseFinance ? app(\App\Services\Tenant\Accounting\BranchFundingService::class)->availablePurchaseAccounts($user) : collect();

        return view('tenant.expenses.index', compact(
            'deferredPaymentAccounts',
            'reminders',
            'expenses',
            'branches',
            'categories',
            'selectedBranch',
            'isEnterpriseFinance',
            'canReverseExpenseJournal',
            'canViewJournals'
        ));
    }

    public function prepaidPreview(Request $request)
    {
        $actor = $request->user();
        abort_unless(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($actor), 403);
        abort_unless($actor->isBusinessOwner() || $actor->hasPermission('manage_expenses') || $actor->hasPermission('create_expenses'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99', 'decimal:0,2'],
            'expense_date' => ['required', 'date_format:Y-m-d'],
            'service_starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:expense_date'],
            'service_ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:service_starts_on'],
        ]);
        if (\Carbon\CarbonImmutable::parse($data['service_starts_on'])->diffInMonths(\Carbon\CarbonImmutable::parse($data['service_ends_on'])) >= 120) {
            throw \Illuminate\Validation\ValidationException::withMessages(['service_ends_on' => __('prepaid.period_limit')]);
        }
        return response()->json(app(\App\Services\Tenant\Accounting\PrepaidExpenseService::class)
            ->schedule($data['amount'], $data['service_starts_on'], $data['service_ends_on']));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses') && !$user->hasPermission('create_expenses')) {
            abort(403, 'Unauthorized access.');
        }
        $branches = $user->isBusinessOwner()
            ? ($user->business?->branches()->where('status', 'active')->orderBy('name')->get() ?? collect())
            : Branch::withoutGlobalScope('manager_branches')
                ->where('business_id', $user->business_id)
                ->whereIn('id', $user->assignedBranchIds())
                ->where('status', 'active')
                ->orderBy('name')
                ->get();
        return view('tenant.expenses.create', compact('branches') + ['products' => app(StockExpenseService::class)->products($user)] + app(ExpenseAccountingService::class)->formData($user) + app(\App\Services\Tenant\Accounting\ExpenseCategoryService::class)->formData($user));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses') && !$user->hasPermission('create_expenses')) {
            abort(403, 'Unauthorized access.');
        }

        // Active selected branch from form or session fallback
        $activeBranchId = $request->input('branch_id') ?: session('branch_id', $user->branch_id ?? ($user->business->branches->where('is_main', true)->first()->id ?? ($user->business->branches->first()->id ?? null)));
        $request->merge(['branch_id' => $activeBranchId]);

        if ($request->input('category') === '__custom__') {
            $request->validate(['custom_category' => ['required', 'string', 'max:100']]);
            $request->merge(['category' => trim($request->input('custom_category'))]);
            if ($request->input('category') === '') {
                throw \Illuminate\Validation\ValidationException::withMessages(['custom_category' => __('validation.required', ['attribute' => __('messages.category')])]);
            }
        }
        $fromStock = $request->input('expense_type', 'payment') === 'stock';
        $validated = $request->validate([
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('business_id', $user->business_id)],
            'pay_later' => app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user) ? ['sometimes', 'boolean'] : ['prohibited'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'payee' => ['nullable', 'string', 'max:255'],
            'is_prepaid' => ['sometimes', 'boolean'],
            'service_starts_on' => ['nullable', 'date_format:Y-m-d'],
            'service_ends_on' => ['nullable', 'date_format:Y-m-d'],
            'title' => 'required|string|max:255',
            'expense_type' => ['sometimes', Rule::in(['payment', 'stock'])],
            'product_id' => $fromStock ? ['required', 'integer', Rule::exists('products', 'id')->where('business_id', $user->business_id)] : ['prohibited'],
            'quantity' => $fromStock ? ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:999999999.999'] : ['prohibited'],
            'amount' => $fromStock ? ['exclude'] : ['required', 'numeric', 'min:0.01'],
            'expense_date' => 'required|date',
            'category' => 'nullable|string|max:100',
            'note' => 'nullable|string',
        ] + app(ExpenseAccountingService::class)->rules($user, $request->integer('branch_id') ?: null, $fromStock, $request->boolean('pay_later')));

        $validated['business_id'] = $user->business_id;
        $validated['created_by'] = auth()->id();

        app(StockExpenseService::class)->save($user, $validated);

        return redirect()->route('tenant.expenses.index')->with('success', 'Expense recorded successfully.');
    }

    public function edit(Expense $expense)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses') && !$user->hasPermission('edit_expenses')) {
            abort(403, 'Unauthorized access.');
        }
        $this->authorizeBusiness($expense);
        app(\App\Services\Tenant\Accounting\DeferredExpenseService::class)->guardModification($expense);
        if ($expense->is_prepaid) {
            throw \Illuminate\Validation\ValidationException::withMessages(['expense' => __('prepaid.immutable')]);
        }
        abort_if($expense->reversed_at !== null, 422, 'Reversed expense cannot be edited.');
        $branches = $user->isBusinessOwner()
            ? ($user->business?->branches()->where('status', 'active')->orderBy('name')->get() ?? collect())
            : Branch::withoutGlobalScope('manager_branches')
                ->where('business_id', $user->business_id)
                ->whereIn('id', $user->assignedBranchIds())
                ->where('status', 'active')
                ->orderBy('name')
                ->get();
        return view('tenant.expenses.edit', compact('expense', 'branches') + ['products' => app(StockExpenseService::class)->products($user)] + app(ExpenseAccountingService::class)->formData($user) + app(\App\Services\Tenant\Accounting\ExpenseCategoryService::class)->formData($user));
    }

    public function update(Request $request, Expense $expense)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses') && !$user->hasPermission('edit_expenses')) {
            abort(403, 'Unauthorized access.');
        }
        $this->authorizeBusiness($expense);

        if ($request->input('category') === '__custom__') {
            $request->validate(['custom_category' => ['required', 'string', 'max:100']]);
            $request->merge(['category' => trim($request->input('custom_category'))]);
            if ($request->input('category') === '') {
                throw \Illuminate\Validation\ValidationException::withMessages(['custom_category' => __('validation.required', ['attribute' => __('messages.category')])]);
            }
        }
        $fromStock = $request->input('expense_type', 'payment') === 'stock';
        $validated = $request->validate([
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('business_id', $user->business_id)],
            'pay_later' => app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user) ? ['sometimes', 'boolean'] : ['prohibited'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'payee' => ['nullable', 'string', 'max:255'],
            'is_prepaid' => ['sometimes', 'boolean'],
            'service_starts_on' => ['nullable', 'date_format:Y-m-d'],
            'service_ends_on' => ['nullable', 'date_format:Y-m-d'],
            'title' => 'required|string|max:255',
            'expense_type' => ['sometimes', Rule::in(['payment', 'stock'])],
            'product_id' => $fromStock ? ['required', 'integer', Rule::exists('products', 'id')->where('business_id', $user->business_id)] : ['prohibited'],
            'quantity' => $fromStock ? ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:999999999.999'] : ['prohibited'],
            'amount' => $fromStock ? ['exclude'] : ['required', 'numeric', 'min:0.01'],
            'expense_date' => 'required|date',
            'category' => 'nullable|string|max:100',
            'note' => 'nullable|string',
        ] + app(ExpenseAccountingService::class)->rules($user, $request->integer('branch_id') ?: null, $fromStock, $request->boolean('pay_later')));

        app(StockExpenseService::class)->save($user, $validated, $expense);

        return redirect()->route('tenant.expenses.index')->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses') && !$user->hasPermission('delete_expenses')) {
            abort(403, 'Unauthorized access.');
        }
        $this->authorizeBusiness($expense);
        app(StockExpenseService::class)->delete($user, $expense);

        return redirect()->route('tenant.expenses.index')->with('success', 'Expense deleted successfully.');
    }

    public function pay(Request $request, Expense $expense)
    {
        app(\App\Services\Tenant\Accounting\DeferredExpenseService::class)->pay($request->user(), $expense, $request->all());
        return redirect()->route('tenant.expenses.index')->with('success', __('deferred_expense.payment_saved'));
    }

    public function reverseJournal(Request $request, Expense $expense)
    {
        $user = auth()->user();
        $this->authorizeBusiness($expense);

        app(ExpenseAccountingService::class)->reverse($user, $expense, $request->only(['reason', 'reversal_date']));

        return redirect()->route('tenant.expenses.index')->with('success', 'Expense journal reversed successfully.');
    }

    /**
     * Delete multiple expenses.
     */
    public function bulkDestroy(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses') && !$user->hasPermission('delete_expenses')) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'expense_ids' => 'required|array',
            'expense_ids.*' => 'integer|exists:expenses,id'
        ]);

        $businessId = $user->business_id;
        $expenseIds = $request->expense_ids;

        try {
            $deletedCount = DB::transaction(function () use ($user, $businessId, $expenseIds) {
                DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
                $expenses = Expense::whereIn('id', $expenseIds)->where('business_id', $businessId)->lockForUpdate()->get();
                foreach ($expenses as $expense) {
                    app(StockExpenseService::class)->delete($user, $expense);
                }

                return $expenses->count();
            });

            return redirect()
                ->route('tenant.expenses.index')
                ->with('success', $deletedCount . ' expenses deleted successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Error during bulk deletion: ' . $e->getMessage());
        }
    }

    protected function authorizeBusiness($model)
    {
        if ($model->business_id !== auth()->user()->business_id) {
            abort(403);
        }
    }
}
