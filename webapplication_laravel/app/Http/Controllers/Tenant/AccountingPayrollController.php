<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Branch;
use App\Models\PayrollItem;
use App\Models\PayrollPayment;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Hr\PayrollAccess;
use App\Services\Tenant\Hr\PayrollWorkflowService;
use App\Support\PayrollMoney;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class AccountingPayrollController extends Controller
{
    public function index(Request $request, PayrollAccess $payrollAccess, AccountingAccess $accountingAccess)
    {
        if ($request->routeIs('tenant.accounting.payroll.download-zip')) {
            abort_unless($payrollAccess->canViewPayslips($request->user()), 403);
        }
        abort_unless(
            $payrollAccess->canView($request->user())
            || $payrollAccess->canApprove($request->user())
            || $payrollAccess->canPay($request->user())
            || $accountingAccess->canView($request->user()),
            403
        );

        $businessId = (int) $request->user()->business_id;
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'status' => ['nullable', Rule::in([
                PayrollRun::PENDING_APPROVAL,
                PayrollRun::APPROVED,
                PayrollRun::PARTIALLY_PAID,
                PayrollRun::PAID,
                PayrollRun::CALCULATED,
                PayrollRun::DRAFT,
                PayrollRun::CANCELLED,
            ])],
        ]);

        $baseQuery = PayrollRun::forBusiness($businessId)
            ->with(['period', 'branch', 'creator', 'approver', 'items.payments'])
            ->when(! $request->user()->isBusinessOwner(), fn ($runs) => $runs
                ->where(fn ($scope) => $scope
                    ->whereNull('branch_id')
                    ->orWhereIn('branch_id', $request->user()->assignedBranchIds())))
            ->when($filters['year'] ?? null, fn ($runs, $year) => $runs->whereHas('period', fn ($period) => $period->where('year', $year)))
            ->when($filters['month'] ?? null, fn ($runs, $month) => $runs->whereHas('period', fn ($period) => $period->where('month', $month)))
            ->when($filters['branch_id'] ?? null, fn ($runs, $branchId) => $runs->where('branch_id', $branchId));

        $query = clone $baseQuery;
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        } else {
            $query->whereIn('status', [
                PayrollRun::PENDING_APPROVAL,
                PayrollRun::APPROVED,
                PayrollRun::PARTIALLY_PAID,
                PayrollRun::PAID,
                PayrollRun::CALCULATED,
            ]);
        }

        if ($request->routeIs('tenant.accounting.payroll.download-zip')) {
            return $this->downloadPayslipsZip($request, $query);
        }

        $pendingApprovalCount = (clone $baseQuery)->where('status', PayrollRun::PENDING_APPROVAL)->count();
        $pendingApprovalGross = (string) ((clone $baseQuery)->where('status', PayrollRun::PENDING_APPROVAL)->sum('total_gross') ?? 0);

        $readyRuns = (clone $baseQuery)->whereIn('status', [PayrollRun::APPROVED, PayrollRun::PARTIALLY_PAID, PayrollRun::PAID])->get();
        $totalDisbursed = '0.00';
        $outstandingPayable = '0.00';
        $readyToPayCount = 0;

        foreach ($readyRuns as $r) {
            $runPaid = PayrollMoney::sum(
                $r->items->flatMap(fn ($item) => $item->payments)->pluck('amount')->map(fn ($a) => (string) $a)->all()
            );
            $totalDisbursed = PayrollMoney::add($totalDisbursed, $runPaid);
            if (in_array($r->status, [PayrollRun::APPROVED, PayrollRun::PARTIALLY_PAID], true)) {
                $readyToPayCount++;
                $runOutstanding = PayrollMoney::subtract((string) $r->total_net, $runPaid, allowNegative: true);
                if (PayrollMoney::compareAmounts($runOutstanding, '0.00') > 0) {
                    $outstandingPayable = PayrollMoney::add($outstandingPayable, $runOutstanding);
                }
            }
        }

        $runs = $query->orderByRaw("CASE
            WHEN status = 'pending_approval' THEN 0
            WHEN status = 'approved' THEN 1
            WHEN status = 'partially_paid' THEN 2
            WHEN status = 'paid' THEN 3
            ELSE 4 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('tenant.accounting.payroll.index', [
            'runs' => $runs,
            'branches' => $this->visibleBranches($request->user()),
            'filters' => $filters,
            'pendingApprovalCount' => $pendingApprovalCount,
            'pendingApprovalGross' => $pendingApprovalGross,
            'readyToPayCount' => $readyToPayCount,
            'totalDisbursed' => $totalDisbursed,
            'outstandingPayable' => $outstandingPayable,
            'canApprove' => $payrollAccess->canApprove($request->user()),
            'canPay' => $payrollAccess->canPay($request->user()),
            'canDownloadPayslips' => $payrollAccess->canViewPayslips($request->user()),
        ]);
    }

    private function downloadPayslipsZip(Request $request, Builder $runs)
    {
        $items = PayrollItem::where('business_id', $request->user()->business_id)
            ->whereIn('payroll_run_id', (clone $runs)->reorder()->select('payroll_runs.id'))
            ->where('status', '!=', 'blocked')
            ->when(! $request->user()->isBusinessOwner(), fn ($query) => $query
                ->whereIn('branch_id', $request->user()->assignedBranchIds()))
            ->with(['employee.branch', 'branch', 'components', 'payments', 'run.period', 'run.business']);

        if (! $items->exists()) {
            throw ValidationException::withMessages(['payroll' => __('hr.payroll_zip_empty')]);
        }

        $archivePath = tempnam(sys_get_temp_dir(), 'stockflow-payroll-');
        if ($archivePath === false) {
            throw new RuntimeException('Unable to create the payroll archive.');
        }
        $directory = sys_get_temp_dir().'/stockflow-payslips-'.Str::uuid();
        $files = [];
        try {
            if (! mkdir($directory, 0700)) {
                throw new RuntimeException('Unable to prepare payroll PDFs.');
            }
            $zip = new ZipArchive;
            if ($zip->open($archivePath, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to open the payroll archive.');
            }
            try {
                foreach ($items->lazyById(50) as $item) {
                    $runName = preg_replace('/[^A-Za-z0-9_-]/', '_', $item->run->run_number) ?: 'payroll';
                    $employeeName = Str::slug($item->employee?->name ?? 'employee') ?: 'employee';
                    $name = 'payslip-'.$employeeName.'-'.$item->id.'.pdf';
                    $path = $directory.'/'.$item->id.'.pdf';
                    $files[] = $path;
                    $pdf = Pdf::loadView('tenant.hr.payroll.payslip_pdf', [
                        'item' => $item, 'business' => $item->run->business,
                    ])->setPaper('a4', 'portrait');
                    if (file_put_contents($path, $pdf->output()) === false
                        || ! $zip->addFile($path, $runName.'-'.$item->payroll_run_id.'/'.$name)) {
                        throw new RuntimeException('Unable to add a payslip to the archive.');
                    }
                    unset($pdf);
                }
            } finally {
                if (! $zip->close()) {
                    throw new RuntimeException('Unable to finish the payroll archive.');
                }
            }
            clearstatcache(true, $archivePath);

            return response()->download($archivePath, 'payroll-payslips-'.now()->format('Y-m-d').'.zip', [
                'Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store',
            ])->setPrivate()->deleteFileAfterSend(true);
        } catch (Throwable $exception) {
            if (is_file($archivePath)) unlink($archivePath);
            throw $exception;
        } finally {
            foreach ($files as $path) {
                if (is_file($path)) unlink($path);
            }
            if (is_dir($directory)) rmdir($directory);
        }
    }

    public function show(
        Request $request,
        PayrollRun $payrollRun,
        PayrollAccess $payrollAccess,
        AccountingAccess $accountingAccess,
        ChartOfAccountsService $chart
    ) {
        abort_unless(
            $payrollAccess->canView($request->user())
            || $payrollAccess->canApprove($request->user())
            || $payrollAccess->canPay($request->user())
            || $accountingAccess->canView($request->user()),
            403
        );

        $businessId = (int) $request->user()->business_id;
        $chart->ensurePayrollAccounts($businessId);

        $run = PayrollRun::forBusiness($businessId)
            ->whereKey($payrollRun->id)
            ->firstOrFail();
        abort_unless($payrollAccess->canAccessBranch($request->user(), $run->branch_id), 404);

        $allAccounts = $chart->accounts($businessId)
            ->where('is_group', false)
            ->where('is_active', true);

        $expenseAccounts = $allAccounts
            ->where('type', AccountType::Expense)
            ->sortBy(fn ($a) => $a->code === '5220' ? '0_5220' : '1_'.$a->code)
            ->values();

        if (! $run->expense_account_id && $expenseAccounts->isNotEmpty() && Schema::hasColumn('payroll_runs', 'expense_account_id')) {
            $defaultExpense = $expenseAccounts->firstWhere('code', '5220') ?? $expenseAccounts->first();
            $run->forceFill(['expense_account_id' => $defaultExpense->id])->save();
        }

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
            'items.employee.branch', 'items.components', 'items.payments.paymentAccount', 'items.payments.recorder',
            'expenseAccount', 'payableAccount',
        ]);

        $accountingEntries = Schema::hasTable('accounting_journal_entries')
            ? AccountingJournalEntry::where('business_id', $run->business_id)
                ->where(function ($entries) use ($run) {
                    $entries->where('sync_key', 'payroll:accrual:'.$run->id)
                        ->orWhereIn('sync_key', $run->items->flatMap(fn ($item) => $item->payments)
                            ->map(fn ($payment) => 'payroll:payment:'.$payment->id));
                })->with('lines.account')->orderBy('entry_date')->get()
            : collect();

        $totalPaid = PayrollMoney::sum(
            $run->items->flatMap(fn ($item) => $item->payments)->pluck('amount')->map(fn ($a) => (string) $a)->all()
        );
        $totalOutstanding = PayrollMoney::subtract((string) $run->total_net, $totalPaid, allowNegative: true);

        return view('tenant.accounting.payroll.show', [
            'run' => $run,
            'expenseAccounts' => $expenseAccounts,
            'paymentAccounts' => $paymentAccounts,
            'payoutDebitAccounts' => $payoutDebitAccounts,
            'accountingEntries' => $accountingEntries,
            'totalPaid' => $totalPaid,
            'totalOutstanding' => $totalOutstanding,
            'canApprove' => $payrollAccess->canApprove($request->user()),
            'canPay' => $payrollAccess->canPay($request->user()),
            'canViewPayslips' => $payrollAccess->canViewPayslips($request->user()),
        ]);
    }

    public function approve(
        Request $request,
        PayrollRun $payrollRun,
        PayrollAccess $access,
        PayrollWorkflowService $workflow
    ) {
        abort_unless($access->canApprove($request->user()), 403);
        $validated = $request->validate([
            'expense_account_id' => [
                'nullable', 'integer',
                Rule::exists('accounting_accounts', 'id')->where('business_id', $request->user()->business_id),
            ],
            'comments' => ['nullable', 'string', 'max:2000'],
        ]);

        $run = PayrollRun::forBusiness((int) $request->user()->business_id)
            ->whereKey($payrollRun->id)
            ->firstOrFail();
        abort_unless($access->canAccessBranch($request->user(), $run->branch_id), 404);

        if (! empty($validated['expense_account_id']) && Schema::hasColumn('payroll_runs', 'expense_account_id')) {
            $run->update(['expense_account_id' => (int) $validated['expense_account_id']]);
        }

        $workflow->approve($request->user(), $run, $validated['comments'] ?? null);

        return redirect()->route('tenant.accounting.payroll.show', $run)
            ->with('success', __('hr.payroll_approved'));
    }

    public function reject(
        Request $request,
        PayrollRun $payrollRun,
        PayrollAccess $access,
        PayrollWorkflowService $workflow
    ) {
        abort_unless($access->canApprove($request->user()), 403);
        $validated = $request->validate([
            'comments' => ['required', 'string', 'max:2000'],
        ]);

        $run = PayrollRun::forBusiness((int) $request->user()->business_id)
            ->whereKey($payrollRun->id)
            ->firstOrFail();
        abort_unless($access->canAccessBranch($request->user(), $run->branch_id), 404);

        $workflow->reject($request->user(), $run, $validated['comments']);

        return redirect()->route('tenant.accounting.payroll.show', $run)
            ->with('success', __('hr.payroll_rejected'));
    }

    public function disburseAll(
        Request $request,
        PayrollRun $payrollRun,
        PayrollAccess $access,
        PayrollWorkflowService $workflow
    ) {
        abort_unless($access->canPay($request->user()), 403);
        $validated = $request->validate([
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'payment_method' => ['required', Rule::in(PayrollPayment::METHODS)],
            'payment_account_id' => [
                'required', 'integer',
                Rule::exists('accounting_accounts', 'id')->where('business_id', $request->user()->business_id),
            ],
            'debit_account_id' => [
                'nullable', 'integer',
                Rule::exists('accounting_accounts', 'id')->where('business_id', $request->user()->business_id),
            ],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        $run = PayrollRun::forBusiness((int) $request->user()->business_id)
            ->whereKey($payrollRun->id)
            ->firstOrFail();
        abort_unless($access->canAccessBranch($request->user(), $run->branch_id), 404);

        $count = $workflow->disburseAll(
            $request->user(),
            $run,
            $validated['payment_date'],
            $validated['payment_method'],
            $validated['reference'] ?? null,
            (int) $validated['payment_account_id'],
            isset($validated['debit_account_id']) ? (int) $validated['debit_account_id'] : null
        );

        if ($count === 0) {
            throw ValidationException::withMessages([
                'payroll' => __('hr.payroll_nothing_to_disburse'),
            ]);
        }

        return redirect()->route('tenant.accounting.payroll.show', $run)
            ->with('success', __('hr.payroll_bulk_disbursed', ['count' => $count]));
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
}
