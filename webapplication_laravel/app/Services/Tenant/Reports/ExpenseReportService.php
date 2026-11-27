<?php

namespace App\Services\Tenant\Reports;

use App\Models\Expense;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExpenseReportService extends BaseReportService
{
    public function getExpenseSummary($filters, bool $includePaidPayroll = false)
    {
        $businessId = auth()->user()->business_id;
        $query = Expense::reportingCosts()->where('business_id', $businessId);
        $this->applyFilters($query, $filters, 'expense_date');

        $payroll = $includePaidPayroll ? $this->paidPayrollSummary($filters) : null;

        return [
            'total_amount' => $query->sum('amount') + ($payroll->total_amount ?? 0),
            'count' => $query->count() + ($payroll->expense_count ?? 0),
        ];
    }

    public function getExpensesByCategory($filters, bool $includePaidPayroll = false)
    {
        $businessId = auth()->user()->business_id;
        $query = Expense::reportingCosts()->where('business_id', $businessId);
        $this->applyFilters($query, $filters, 'expense_date');

        $categories = $query->select(
            'category',
            DB::raw('SUM(amount) as total_amount'),
            DB::raw('COUNT(*) as expense_count')
        )
            ->groupBy('category')
            ->orderBy('total_amount', 'desc')
            ->get();

        $payroll = $includePaidPayroll ? $this->paidPayrollSummary($filters) : null;
        if ($payroll && $payroll->expense_count > 0) {
            $categories->push((new Expense)->forceFill([
                'category' => __('expense_report.paid_salaries'),
                'total_amount' => $payroll->total_amount,
                'expense_count' => $payroll->expense_count,
            ]));
        }

        return $categories->sortByDesc('total_amount')->values();
    }

    private function paidPayrollSummary(array $filters): ?object
    {
        if (! Schema::hasTable('payroll_payments') || ! Schema::hasTable('payroll_items')) {
            return null;
        }

        $query = DB::table('payroll_payments')
            ->join('payroll_items', function ($join) {
                $join->on('payroll_items.id', '=', 'payroll_payments.payroll_item_id')
                    ->on('payroll_items.business_id', '=', 'payroll_payments.business_id');
            })
            ->where('payroll_payments.business_id', auth()->user()->business_id);

        if (! empty($filters['branch_id'])) {
            $query->where('payroll_items.branch_id', $filters['branch_id']);
        }
        // Payroll uses its actual payment date, including each partial payment.
        $this->applyFilters($query, array_intersect_key($filters, array_flip([
            'date_range', 'from_date', 'to_date',
        ])), 'payroll_payments.payment_date');

        return $query->selectRaw('COALESCE(SUM(payroll_payments.amount), 0) as total_amount, COUNT(*) as expense_count')->first();
    }
}
