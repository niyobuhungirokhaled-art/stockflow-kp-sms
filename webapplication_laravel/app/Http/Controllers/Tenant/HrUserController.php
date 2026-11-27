<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\EmployeeSalary;
use App\Models\EmployeeLoan;
use App\Models\PayrollItem;
use App\Models\PayrollPayment;
use App\Models\PayrollRun;
use App\Models\Sale;
use App\Services\Tenant\Hr\EmployeeSalaryAccess;
use App\Services\Tenant\Hr\EmployeeLoanAccess;
use App\Services\Tenant\Hr\PayrollAccess;
use App\Support\PayrollMoney;
use App\Services\Tenant\Hr\HrAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HrUserController extends Controller
{
    public function show(Request $request, int $user, HrAccess $access)
    {
        $actor = $request->user();
        abort_unless($access->canViewUsers($actor), 403);
        $member = User::forBusiness($actor->business_id)->where('role', '!=', 'super_admin')
            ->with('branch')->findOrFail($user);

        $salaryAccess = app(EmployeeSalaryAccess::class);
        $payrollAccess = app(PayrollAccess::class);
        $loanAccess = app(EmployeeLoanAccess::class);
        $inBranch = $actor->isBusinessOwner()
            || ($member->branch_id !== null && in_array((int) $member->branch_id, $actor->assignedBranchIds(), true));
        $canViewSalaries = $inBranch && $salaryAccess->canView($actor);
        $canViewHistory = $canViewSalaries && $salaryAccess->canViewHistory($actor);
        $canViewPayroll = $payrollAccess->canView($actor);
        $canViewPayslips = $payrollAccess->canViewPayslips($actor);
        $canViewLoans = $loanAccess->canView($actor);
        $canViewSales = $actor->isBusinessOwner() || $actor->hasPermission('view_reports')
            || $actor->hasPermission('view_sales_reports');
        $canOpenSales = ($actor->isBusinessOwner() || $actor->hasPermission('view_sales') || $actor->hasPermission('manage_sales'))
            && (! $actor->isSeller() || (int) $actor->id === (int) $member->id);
        $salesFilters = $request->validate([
            'sales_from' => ['nullable', 'date_format:Y-m-d'],
            'sales_to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('sales_from') ? ['after_or_equal:sales_from'] : [])],
        ]);
        $salesSummary = $salesHistory = null;
        if ($canViewSales) {
            $sales = Sale::where('business_id', $actor->business_id)->withoutProforma()
                ->where(fn ($q) => $q->whereNull('sale_status')->orWhereNotIn('sale_status', ['draft', 'cancelled']))
                ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $actor->assignedBranchIds()))
                ->when($salesFilters['sales_from'] ?? null, fn ($q, $date) => $q->whereDate('sale_date', '>=', $date))
                ->when($salesFilters['sales_to'] ?? null, fn ($q, $date) => $q->whereDate('sale_date', '<=', $date));
            $businessSales = (clone $sales)->sum('total');
            $memberSales = (clone $sales)->where('created_by', $member->id);
            // Sale totals already decrease when goods are returned; do not subtract returns again.
            $salesSummary = (clone $memberSales)->selectRaw('COUNT(*) as transactions, COALESCE(SUM(total),0) as total, COALESCE(SUM(paid_amount),0) as paid, COALESCE(SUM(due_amount),0) as due')->first();
            $salesSummary->share = (float) $businessSales > 0
                ? round((float) $salesSummary->total / (float) $businessSales * 100, 2) : 0;
            $salesHistory = $memberSales->with(['customer', 'branch'])->orderByDesc('sale_date')->orderByDesc('id')
                ->paginate(10, ['*'], 'sales_page')->withQueryString();
        }

        $currentSalary = $salaryHistory = $payrollItems = $loans = null;
        $payrollSummary = null;
        if ($canViewSalaries) {
            $salaries = EmployeeSalary::forBusiness($actor->business_id)->where('user_id', $member->id);
            $currentSalary = (clone $salaries)->active()->effectiveOn(today())
                ->with('salaryItems')->orderByDesc('effective_from')->orderByDesc('id')->first();
            if ($canViewHistory) {
                $salaryHistory = $salaries->with('salaryItems')->orderByDesc('effective_from')->orderByDesc('id')
                    ->paginate(10, ['*'], 'salaries_page')->withQueryString();
            }
        }
        if ($canViewPayroll) {
            $items = PayrollItem::where('business_id', $actor->business_id)->where('user_id', $member->id)
                ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $actor->assignedBranchIds()));
            $approved = (clone $items)->whereHas('run', fn ($q) => $q->where('business_id', $actor->business_id)
                ->whereIn('status', [PayrollRun::APPROVED, PayrollRun::PARTIALLY_PAID, PayrollRun::PAID]));
            $totals = (clone $approved)->selectRaw('COALESCE(SUM(gross_salary),0) as gross, COALESCE(SUM(total_deductions),0) as deductions, COALESCE(SUM(net_salary),0) as net')->first();
            $paid = PayrollPayment::where('business_id', $actor->business_id)
                ->whereIn('payroll_item_id', (clone $approved)->select('id'))->sum('amount');
            $payrollSummary = ['gross' => $totals->gross, 'deductions' => $totals->deductions,
                'net' => $totals->net, 'paid' => $paid,
                'outstanding' => PayrollMoney::subtract((string) $totals->net, (string) $paid)];
            $payrollItems = $items->with(['run.period', 'components', 'payments.paymentAccount'])
                ->orderByDesc('payroll_period_id')->orderByDesc('id')
                ->paginate(10, ['*'], 'payroll_page')->withQueryString();
        }
        if ($canViewLoans) {
            $loans = EmployeeLoan::where('business_id', $actor->business_id)->where('user_id', $member->id)
                ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $actor->assignedBranchIds()))
                ->orderByDesc('id')->paginate(10, ['*'], 'loans_page')->withQueryString();
        }

        return view('tenant.hr.user-profile', compact('member', 'canViewSalaries', 'canViewHistory',
            'canViewPayroll', 'canViewPayslips', 'canViewLoans', 'currentSalary', 'salaryHistory',
            'payrollItems', 'payrollSummary', 'loans', 'canViewSales', 'canOpenSales', 'salesFilters', 'salesSummary', 'salesHistory'));
    }

    public function index(Request $request, HrAccess $access)
    {
        abort_unless($access->canViewUsers($request->user()), 403);

        $directory = User::forBusiness($request->user()->business_id)
            ->where('role', '!=', 'super_admin');
        $roles = (clone $directory)->distinct()->orderBy('role')->pluck('role');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'role' => ['nullable', Rule::in($roles->all())],
        ]);
        $search = trim($filters['search'] ?? '');
        $totals = [
            'all' => (clone $directory)->count(),
            'active' => (clone $directory)->where('status', 'active')->count(),
            'inactive' => (clone $directory)->where('status', 'inactive')->count(),
        ];
        $users = $directory->with('branch')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('job_title', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();

        $salaryAccess = app(\App\Services\Tenant\Hr\EmployeeSalaryAccess::class);
        $canViewSalaries = $salaryAccess->canView($request->user());

        return view('tenant.hr.users', compact('users', 'roles', 'totals', 'filters', 'canViewSalaries'));
    }
}
