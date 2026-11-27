<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Controller;
use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Branch;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\Permission;
use App\Models\User;

use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Hr\PayrollAccess;
use App\Services\Tenant\Hr\PayrollCalculationService;
use App\Services\Tenant\Hr\PayrollWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PayrollRunController extends Controller
{
    public function index(Request $request, PayrollAccess $access)
    {
        abort_unless($access->canView($request->user()), 403);
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $request->user()->business_id)],
            'status' => ['nullable', Rule::in([
                PayrollRun::DRAFT, PayrollRun::CALCULATED, PayrollRun::PENDING_APPROVAL,
                PayrollRun::APPROVED, PayrollRun::PARTIALLY_PAID, PayrollRun::PAID, PayrollRun::CANCELLED,
            ])],
        ]);
        if (($filters['branch_id'] ?? null) && ! $access->canAccessBranch($request->user(), (int) $filters['branch_id'])) {
            abort(403);
        }

        $query = PayrollRun::forBusiness((int) $request->user()->business_id)
            ->with(['period', 'branch', 'creator'])
            ->when(! $request->user()->isBusinessOwner(), fn ($runs) => $runs
                ->where(fn ($scope) => $scope
                    ->whereNull('branch_id')
                    ->orWhereIn('branch_id', $request->user()->assignedBranchIds())))
            ->when($filters['year'] ?? null, fn ($runs, $year) => $runs->whereHas('period', fn ($period) => $period->where('year', $year)))
            ->when($filters['month'] ?? null, fn ($runs, $month) => $runs->whereHas('period', fn ($period) => $period->where('month', $month)))
            ->when($filters['branch_id'] ?? null, fn ($runs, $branchId) => $runs->where('branch_id', $branchId))
            ->when($filters['status'] ?? null, fn ($runs, $status) => $runs->where('status', $status));

        $summary = (clone $query)->where('status', '!=', PayrollRun::CANCELLED)->selectRaw(
            'COALESCE(SUM(total_gross), 0) as gross, COALESCE(SUM(total_net), 0) as net, COALESCE(SUM(total_deductions), 0) as deductions, COALESCE(SUM(employee_count), 0) as employees'
        )->first();

        $query->withCount(['items', 'approvals']);

        $isSummaryReport = $request->routeIs('tenant.hr.payroll.summary');
        return view('tenant.hr.payroll.index', [
            'isSummaryReport' => $isSummaryReport,
            'runs' => $query->latest()->paginate(20)->withQueryString(),
            'branches' => $this->visibleBranches($request->user()),
            'filters' => $filters,
            'summary' => $summary,
            'canDelete' => !$isSummaryReport && $access->canCreate($request->user()),
            'canCalculate' => !$isSummaryReport && $access->canCalculate($request->user()),
            'pendingApprovals' => PayrollRun::forBusiness((int) $request->user()->business_id)
                ->where('status', PayrollRun::PENDING_APPROVAL)
                ->when(! $request->user()->isBusinessOwner(), fn ($runs) => $runs->whereIn('branch_id', $request->user()->assignedBranchIds()))
                ->when($filters['year'] ?? null, fn ($runs, $year) => $runs->whereHas('period', fn ($period) => $period->where('year', $year)))
                ->when($filters['month'] ?? null, fn ($runs, $month) => $runs->whereHas('period', fn ($period) => $period->where('month', $month)))
                ->when($filters['branch_id'] ?? null, fn ($runs, $branchId) => $runs->where('branch_id', $branchId))
                ->count(),
            'canCreate' => !$isSummaryReport && $access->canCreate($request->user()),
        ]);
    }

    public function create(Request $request, PayrollAccess $access, ChartOfAccountsService $chart)
    {
        abort_unless($access->canCreate($request->user()), 403);
        $validated = $request->validate([
            'branch_id' => [
                'nullable', 'integer',
                Rule::exists('branches', 'id')->where('business_id', $request->user()->business_id),
            ],
        ]);
        $branchId = isset($validated['branch_id'])
            ? (int) $validated['branch_id']
            : ($request->user()->isBusinessOwner() ? null : ($request->user()->assignedBranchIds()[0] ?? null));
        abort_unless($access->canAccessBranch($request->user(), $branchId), 403);
        $employees = User::query()
            ->where('business_id', $request->user()->business_id)
            ->where('status', 'active')
            ->staff()
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId));

        return view('tenant.hr.payroll.create', [
            'periods' => PayrollPeriod::forBusiness((int) $request->user()->business_id)
                ->orderByDesc('year')->orderByDesc('month')->get(),
            'branches' => $this->visibleBranches($request->user()),
            'canRunAllBranches' => $request->user()->isBusinessOwner(),
            'selectedBranchId' => $branchId,
            'eligibleEmployeeCount' => $employees->count(),
            'expenseAccounts' => $this->expenseAccounts((int) $request->user()->business_id, $chart),
        ]);
    }

    public function store(Request $request, PayrollAccess $access)
    {
        abort_unless($access->canCreate($request->user()), 403);
        $validated = $request->validate([
            'payroll_period_id' => [
                'required', 'integer',
                Rule::exists('payroll_periods', 'id')->where('business_id', $request->user()->business_id)->where('status', 'open'),
            ],
            'branch_id' => [
                'nullable', 'integer',
                Rule::exists('branches', 'id')->where('business_id', $request->user()->business_id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'expense_account_id' => [
                'required', 'integer',
                Rule::exists('accounting_accounts', 'id')->where('business_id', $request->user()->business_id),
            ],
        ]);
        $this->assertExpenseAccount((int) $request->user()->business_id, (int) $validated['expense_account_id']);

        $branchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        abort_unless($access->canAccessBranch($request->user(), $branchId), 403);

        $run = DB::transaction(function () use ($request, $validated, $branchId) {
            DB::table('businesses')->where('id', $request->user()->business_id)->lockForUpdate()->first();
            $period = PayrollPeriod::forBusiness((int) $request->user()->business_id)
                ->whereKey($validated['payroll_period_id'])
                ->lockForUpdate()
                ->firstOrFail();
            $existing = PayrollRun::forBusiness((int) $request->user()->business_id)
                ->where('payroll_period_id', $period->id)
                ->where('status', '!=', PayrollRun::CANCELLED)
                ->when($branchId !== null, fn ($runs) => $runs->where(fn ($scope) => $scope
                    ->whereNull('branch_id')
                    ->orWhere('branch_id', $branchId)))
                ->exists();
            if ($existing) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'payroll_period_id' => __('hr.payroll_scope_already_exists'),
                ]);
            }

            $next = (int) PayrollRun::forBusiness((int) $request->user()->business_id)->count() + 1;
            return PayrollRun::create([
                'business_id' => $request->user()->business_id,
                'payroll_period_id' => $period->id,
                'branch_id' => $branchId,
                'expense_account_id' => $validated['expense_account_id'],
                'run_number' => sprintf('PR-%04d%02d-%04d', $period->year, $period->month, $next),
                'description' => $validated['description'] ?? null,
                'status' => PayrollRun::DRAFT,
                'created_by' => $request->user()->id,
            ]);
        }, attempts: 3);

        return redirect()->route('tenant.hr.payroll.show', $run)
            ->with('success', __('hr.payroll_run_created'));
    }

    public function show(Request $request, PayrollRun $payrollRun, PayrollAccess $access, ChartOfAccountsService $chart)
    {
        abort_unless($access->canView($request->user()), 403);
        $access->ensurePermissionsExist();
        $expenseAccounts = $this->expenseAccounts((int) $request->user()->business_id, $chart);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);

        if (! $run->expense_account_id && $expenseAccounts->isNotEmpty() && Schema::hasColumn('payroll_runs', 'expense_account_id')) {
            $defaultExpense = $expenseAccounts->firstWhere('code', '5220') ?? $expenseAccounts->first();
            $run->forceFill(['expense_account_id' => $defaultExpense->id])->save();
        }

        $allAccounts = $chart->accounts((int) $request->user()->business_id)
            ->where('is_group', false)
            ->where('is_active', true);

        $paymentAccounts = $allAccounts
            ->where('type', AccountType::Asset)
            ->sortBy(fn ($a) => in_array($a->code, ['1110', '1121', '1131'], true) ? '0_'.$a->code : '1_'.$a->code)
            ->values();

        $payoutDebitAccounts = $allAccounts
            ->whereIn('type', [AccountType::Liability, AccountType::Expense])
            ->sortBy(fn ($a) => match ($a->code) {
                '2150' => '0_2150',
                '5220' => '1_5220',
                default => '2_'.$a->code,
            })
            ->values();

        if (! $run->payroll_payable_account_id && $payoutDebitAccounts->isNotEmpty() && Schema::hasColumn('payroll_runs', 'payroll_payable_account_id')) {
            $defaultPayable = $payoutDebitAccounts->firstWhere('code', '2150') ?? $payoutDebitAccounts->first();
            $run->forceFill(['payroll_payable_account_id' => $defaultPayable->id])->save();
        }

        $run->load([
            'period', 'branch', 'creator', 'approver', 'approvals.actor',
            'items.employee.branch', 'items.components', 'items.payments.paymentAccount', 'items.payments.recorder', 'expenseAccount', 'payableAccount',
        ]);
        if ($run->status === PayrollRun::DRAFT && $run->items->isEmpty()) {
            $run = app(PayrollCalculationService::class)->preview($request->user(), $run);
        }

        $accountingEntries = Schema::hasTable('accounting_journal_entries')
            ? AccountingJournalEntry::where('business_id', $run->business_id)
                ->where(function ($entries) use ($run) {
                    $entries->where('sync_key', 'payroll:accrual:'.$run->id)
                        ->orWhereIn('sync_key', $run->items->flatMap(fn ($item) => $item->payments)
                            ->map(fn ($payment) => 'payroll:payment:'.$payment->id));
                })->with('lines.account')->orderBy('entry_date')->get()
            : collect();

        $payrollPermissions = Schema::hasTable('permissions')
            ? Permission::whereIn('name', array_keys(PayrollAccess::PAYROLL_PERMISSIONS))->get()->keyBy('name')
            : collect();
        $staffMembers = User::forBusiness((int) $run->business_id)
            ->staff()
            ->where('status', 'active')
            ->with(['permissions', 'branch'])
            ->orderBy('name')
            ->get();

        return view('tenant.hr.payroll.show', [
            'run' => $run,
            'branches' => $this->visibleBranches($request->user()),
            'expenseAccounts' => $expenseAccounts,
            'paymentAccounts' => $paymentAccounts,
            'payoutDebitAccounts' => $payoutDebitAccounts,
            'accountingEntries' => $accountingEntries,
            'calculationErrors' => $run->currentCalculationErrors(),
            'canCalculate' => $access->canCalculate($request->user()),
            'canApprove' => $access->canApprove($request->user()),
            'canPay' => $access->canPay($request->user()),
            'canViewPayslips' => $access->canViewPayslips($request->user()),
            'canManageSalaries' => app(\App\Services\Tenant\Hr\EmployeeSalaryAccess::class)->canManage($request->user()),
            'canDelete' => $access->canCreate($request->user()),
            'canManagePermissions' => $access->canManagePermissions($request->user()),
            'payrollPermissions' => $payrollPermissions,
            'staffMembers' => $staffMembers,
            'isOwner' => $request->user()->isBusinessOwner(),
        ]);
    }

    public function updatePermissions(Request $request, PayrollAccess $access)
    {
        abort_unless($access->canManagePermissions($request->user()), 403);
        $access->ensurePermissionsExist();

        $validated = $request->validate([
            'staff_permissions' => ['nullable', 'array'],
            'staff_permissions.*' => ['nullable', 'array'],
            'staff_permissions.*.*' => ['string', Rule::in(array_keys(PayrollAccess::PAYROLL_PERMISSIONS))],
        ]);

        $payrollPermissionMap = Permission::whereIn('name', array_keys(PayrollAccess::PAYROLL_PERMISSIONS))
            ->pluck('id', 'name');
        $payrollPermissionIds = $payrollPermissionMap->values()->all();

        $staffList = User::forBusiness((int) $request->user()->business_id)
            ->staff()
            ->where('status', 'active')
            ->with('permissions')
            ->get();

        $submitted = $validated['staff_permissions'] ?? [];

        DB::transaction(function () use ($staffList, $submitted, $payrollPermissionMap, $payrollPermissionIds) {
            foreach ($staffList as $staff) {
                $selectedNames = $submitted[$staff->id] ?? [];
                if (in_array('approve_payroll', $selectedNames, true) && ! in_array('view_payroll', $selectedNames, true)) {
                    $selectedNames[] = 'view_payroll';
                }
                $selectedPayrollIds = collect($selectedNames)
                    ->map(fn ($name) => $payrollPermissionMap->get($name))
                    ->filter()
                    ->values()
                    ->all();

                $otherPermissionIds = $staff->permissions
                    ->pluck('id')
                    ->reject(fn ($id) => in_array($id, $payrollPermissionIds, true))
                    ->values()
                    ->all();

                $staff->permissions()->sync(array_values(array_unique([...$otherPermissionIds, ...$selectedPayrollIds])));
            }
        });

        return back()->with('success', __('hr.payroll_permissions_saved'));
    }

    public function update(Request $request, PayrollRun $payrollRun, PayrollAccess $access, PayrollWorkflowService $workflow)
    {
        abort_unless($access->canCreate($request->user()) || $access->canCalculate($request->user()), 403);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:255'],
            'branch_id' => [
                'nullable', 'integer',
                Rule::exists('branches', 'id')->where('business_id', $request->user()->business_id),
            ],
            'expense_account_id' => [
                'nullable', 'integer',
                Rule::exists('accounting_accounts', 'id')->where('business_id', $request->user()->business_id),
            ],
            'reopen' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['expense_account_id'])) {
            $this->assertExpenseAccount((int) $request->user()->business_id, (int) $validated['expense_account_id']);
        }
        if (array_key_exists('branch_id', $validated)) {
            $branchId = $validated['branch_id'] !== null ? (int) $validated['branch_id'] : null;
            abort_unless($access->canAccessBranch($request->user(), $branchId), 403);
            $validated['branch_id'] = $branchId;
        }

        $workflow->updateRun($request->user(), $run, $validated);

        return back()->with('success', __('hr.payroll_run_updated'));
    }

    public function planPayment(Request $request, PayrollRun $payrollRun, PayrollItem $payrollItem, PayrollAccess $access, PayrollWorkflowService $workflow)
    {
        abort_unless($access->canCalculate($request->user()) || $access->canCreate($request->user()), 403);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $data = $request->validate([
            'planned_payment_amount' => ['required', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
        ]);
        $workflow->planPayment($request->user(), $run, $payrollItem, $data['planned_payment_amount']);

        return back()->with('success', __('hr.payroll_plan_saved'));
    }

    public function updateItem(
        Request $request,
        PayrollRun $payrollRun,
        PayrollItem $payrollItem,
        PayrollAccess $access,
        PayrollWorkflowService $workflow
    ) {
        abort_unless($access->canCalculate($request->user()) || $access->canCreate($request->user()), 403);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $validated = $request->validate([
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'total_allowances' => ['nullable', 'numeric', 'min:0'],
            'total_deductions' => ['nullable', 'numeric', 'min:0'],
            'employer_contributions' => ['nullable', 'numeric', 'min:0'],
            'sync_employee_salary' => ['nullable', 'boolean'],
        ]);

        $workflow->updateItem($request->user(), $run, $payrollItem, $validated);

        return back()->with('success', __('hr.payroll_item_updated'));
    }

    public function destroyItem(
        Request $request,
        PayrollRun $payrollRun,
        PayrollItem $payrollItem,
        PayrollAccess $access,
        PayrollWorkflowService $workflow
    ) {
        abort_unless($access->canCalculate($request->user()) || $access->canCreate($request->user()), 403);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $workflow->deleteItem($request->user(), $run, $payrollItem);

        return back()->with('success', __('hr.payroll_item_deleted'));
    }

    public function updateExpenseAccount(Request $request, PayrollRun $payrollRun, PayrollAccess $access, ChartOfAccountsService $chart)
    {
        abort_unless($access->canCreate($request->user()) || $access->canCalculate($request->user()), 403);
        $chart->ensurePayrollAccounts((int) $request->user()->business_id);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $validated = $request->validate([
            'expense_account_id' => [
                'required', 'integer',
                Rule::exists('accounting_accounts', 'id')->where('business_id', $request->user()->business_id),
            ],
        ]);
        $this->assertExpenseAccount((int) $request->user()->business_id, (int) $validated['expense_account_id']);

        DB::transaction(function () use ($request, $run, $validated) {
            $lockedRun = PayrollRun::forBusiness((int) $request->user()->business_id)
                ->whereKey($run->id)->lockForUpdate()->firstOrFail();
            if (! in_array($lockedRun->status, [PayrollRun::DRAFT, PayrollRun::CALCULATED, PayrollRun::PENDING_APPROVAL, PayrollRun::CANCELLED], true)) {
                throw ValidationException::withMessages([
                    'expense_account_id' => __('hr.payroll_account_frozen'),
                ]);
            }
            if (Schema::hasTable('accounting_journal_entries')
                && AccountingJournalEntry::where('business_id', $lockedRun->business_id)
                    ->where('sync_key', 'payroll:accrual:'.$lockedRun->id)->exists()) {
                throw ValidationException::withMessages([
                    'expense_account_id' => __('hr.payroll_account_frozen'),
                ]);
            }

            $lockedRun->update(['expense_account_id' => $validated['expense_account_id']]);
        });

        return back()->with('success', __('hr.payroll_expense_account_saved'));
    }

    public function calculate(
        Request $request,
        PayrollRun $payrollRun,
        PayrollAccess $access,
        PayrollCalculationService $calculation
    ) {
        abort_unless($access->canCalculate($request->user()), 403);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $calculation->calculate($request->user(), $run);

        return redirect()->route('tenant.hr.payroll.show', $run)
            ->with('success', __('hr.payroll_calculated'));
    }

    public function submitForApproval(Request $request, PayrollRun $payrollRun, PayrollAccess $access, PayrollWorkflowService $workflow)
    {
        abort_unless($access->canCalculate($request->user()), 403);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $workflow->submit($request->user(), $run);

        return back()->with('success', __('hr.payroll_submitted'));
    }

    public function approve(Request $request, PayrollRun $payrollRun, PayrollAccess $access, PayrollWorkflowService $workflow)
    {
        abort_unless($access->canApprove($request->user()), 403);
        $validated = $request->validate(['comments' => ['nullable', 'string', 'max:2000']]);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $workflow->approve($request->user(), $run, $validated['comments'] ?? null);

        return back()->with('success', __('hr.payroll_approved'));
    }

    public function reject(Request $request, PayrollRun $payrollRun, PayrollAccess $access, PayrollWorkflowService $workflow)
    {
        abort_unless($access->canApprove($request->user()), 403);
        $validated = $request->validate(['comments' => ['required', 'string', 'max:2000']]);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $workflow->reject($request->user(), $run, $validated['comments']);

        return back()->with('success', __('hr.payroll_rejected'));
    }

    public function cancel(Request $request, PayrollRun $payrollRun, PayrollAccess $access, PayrollWorkflowService $workflow)
    {
        abort_unless($access->canCreate($request->user()), 403);
        $validated = $request->validate(['comments' => ['required', 'string', 'max:2000']]);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $workflow->cancel($request->user(), $run, $validated['comments']);

        return back()->with('success', __('hr.payroll_cancelled'));
    }

    public function reverseAndReplace(Request $request, PayrollRun $payrollRun, PayrollAccess $access, PayrollWorkflowService $workflow)
    {
        abort_unless($access->canApprove($request->user()) || $access->canCreate($request->user()), 403);
        $validated = $request->validate(['comments' => ['required', 'string', 'max:2000']]);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $replacement = $workflow->reverseAndReplace($request->user(), $run, $validated['comments']);

        return redirect()->route('tenant.hr.payroll.show', $replacement)
            ->with('success', __('hr.payroll_reversed_and_replaced', ['old' => $run->run_number, 'new' => $replacement->run_number]));
    }

    public function destroy(Request $request, PayrollRun $payrollRun, PayrollAccess $access, PayrollWorkflowService $workflow)
    {
        abort_unless($access->canCreate($request->user()), 403);
        $run = $this->visibleRun($payrollRun, $request->user(), $access);
        $workflow->deleteDraft($request->user(), $run);

        return redirect()->route('tenant.hr.payroll.index')
            ->with('success', __('hr.payroll_run_deleted'));
    }

    private function visibleRun(PayrollRun $run, User $actor, PayrollAccess $access): PayrollRun
    {
        $run = PayrollRun::forBusiness((int) $actor->business_id)
            ->whereKey($run->id)
            ->firstOrFail();
        abort_unless($access->canAccessBranch($actor, $run->branch_id), 404);
        return $run;
    }

    private function visibleBranches(User $actor)
    {
        $query = Branch::withoutGlobalScope('manager_branches')
            ->where('business_id', $actor->business_id);
        if (! $actor->isBusinessOwner()) {
            $query->whereIn('id', $actor->assignedBranchIds());
        }
        return $query->orderBy('name')->get();
    }

    private function expenseAccounts(int $businessId, ChartOfAccountsService $chart)
    {
        $chart->ensurePayrollAccounts($businessId);

        return $chart->accounts($businessId)
            ->where('type', AccountType::Expense)
            ->where('is_group', false)
            ->where('is_active', true)
            ->values();
    }

    private function assertExpenseAccount(int $businessId, int $accountId): void
    {
        $account = AccountingAccount::where('business_id', $businessId)->whereKey($accountId)->first();
        if (! $account || $account->type !== AccountType::Expense || $account->is_group || ! $account->is_active) {
            throw ValidationException::withMessages([
                'expense_account_id' => __('hr.payroll_expense_account_invalid'),
            ]);
        }
    }
}
