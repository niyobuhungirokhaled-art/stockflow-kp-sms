<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\PayrollRun;
use App\Services\Tenant\Hr\PayrollAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollBalanceReportController extends Controller
{
    public function __invoke(Request $request, PayrollAccess $access)
    {
        $actor = $request->user();
        abort_unless($access->canView($actor), 403);
        $filters = $request->validate([
            'payroll_run_id' => ['nullable', 'integer', 'min:1'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'branch_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        if (!empty($filters['branch_id'])) {
            abort_unless($access->canAccessBranch($actor, (int) $filters['branch_id']), 403);
        }
        $payments = DB::table('payroll_payments')->where('business_id', $actor->business_id)
            ->selectRaw('payroll_item_id, SUM(amount) as paid_amount, MAX(payment_date) as last_payment_date')
            ->groupBy('payroll_item_id');
        $query = DB::table('payroll_items as items')
            ->join('payroll_runs as runs', 'runs.id', '=', 'items.payroll_run_id')
            ->join('payroll_periods as periods', 'periods.id', '=', 'runs.payroll_period_id')
            ->join('users', 'users.id', '=', 'items.user_id')
            ->leftJoin('branches', 'branches.id', '=', 'items.branch_id')
            ->leftJoinSub($payments, 'payments', 'payments.payroll_item_id', '=', 'items.id')
            ->where('items.business_id', $actor->business_id)
            ->where('runs.business_id', $actor->business_id)
            ->whereIn('runs.status', [PayrollRun::APPROVED, PayrollRun::PARTIALLY_PAID])
            ->whereRaw('items.net_salary > COALESCE(payments.paid_amount, 0)')
            ->when(!$actor->isBusinessOwner(), fn ($q) => $q
                ->whereIn('items.branch_id', $actor->assignedBranchIds())
                ->where(fn ($scope) => $scope->whereNull('runs.branch_id')->orWhereIn('runs.branch_id', $actor->assignedBranchIds())))
            ->when($filters['payroll_run_id'] ?? null, fn ($q, $id) => $q->where('runs.id', $id))
            ->when($filters['branch_id'] ?? null, fn ($q, $id) => $q->where('items.branch_id', $id))
            ->when($filters['year'] ?? null, fn ($q, $year) => $q->where('periods.year', $year))
            ->when($filters['month'] ?? null, fn ($q, $month) => $q->where('periods.month', $month))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('users.name', 'like', '%'.$search.'%'));
        $summary = (clone $query)->selectRaw('COUNT(DISTINCT items.user_id) as employees, SUM(items.net_salary - COALESCE(payments.paid_amount, 0)) as balance')->first();
        $payrolls = (clone $query)
            ->select('runs.id as payroll_run_id', 'runs.run_number', 'periods.year', 'periods.month')
            ->selectRaw('COUNT(DISTINCT items.user_id) as employees, SUM(items.net_salary) as net_salary, SUM(COALESCE(payments.paid_amount, 0)) as paid_amount, SUM(items.net_salary - COALESCE(payments.paid_amount, 0)) as balance')
            ->groupBy('runs.id', 'runs.run_number', 'periods.year', 'periods.month')
            ->orderByDesc('periods.year')->orderByDesc('periods.month')->orderByDesc('runs.id')
            ->paginate(25)->withQueryString();
        $rows = $query->select('items.id', 'items.payroll_run_id', 'items.net_salary', 'users.name', 'branches.name as branch_name',
            'periods.year', 'periods.month', 'runs.run_number', 'payments.last_payment_date')
            ->selectRaw('COALESCE(payments.paid_amount, 0) as paid_amount')
            ->selectRaw('items.net_salary - COALESCE(payments.paid_amount, 0) as balance')
            ->orderBy('periods.year')->orderBy('periods.month')->orderBy('users.name')->orderBy('items.id')
            ->paginate(25)->withQueryString();
        $branches = Branch::withoutGlobalScope('manager_branches')->where('business_id', $actor->business_id)
            ->when(!$actor->isBusinessOwner(), fn ($q) => $q->whereIn('id', $actor->assignedBranchIds()))
            ->orderBy('name')->get();

        return view('tenant.hr.payroll.balances', compact('rows', 'payrolls', 'summary', 'branches', 'filters'));
    }
}
