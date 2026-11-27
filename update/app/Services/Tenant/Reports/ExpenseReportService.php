<?php

namespace App\Services\Tenant\Reports;

use App\Models\Expense;
use Illuminate\Support\Facades\DB;

class ExpenseReportService extends BaseReportService
{
    public function getExpenseSummary($filters)
    {
        $businessId = auth()->user()->business_id;
        $query = Expense::where('business_id', $businessId);
        $this->applyFilters($query, $filters, 'expense_date');

        return [
            'total_amount' => $query->sum('amount'),
            'count' => $query->count(),
        ];
    }

    public function getExpensesByCategory($filters)
    {
        $businessId = auth()->user()->business_id;
        $query = Expense::where('business_id', $businessId);
        $this->applyFilters($query, $filters, 'expense_date');

        return $query->select(
            'category',
            DB::raw('SUM(amount) as total_amount'),
            DB::raw('COUNT(*) as expense_count')
        )
            ->groupBy('category')
            ->orderBy('total_amount', 'desc')
            ->get();
    }
}
