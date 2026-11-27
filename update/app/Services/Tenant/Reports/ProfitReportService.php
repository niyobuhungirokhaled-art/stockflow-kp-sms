<?php

namespace App\Services\Tenant\Reports;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Expense;
use Illuminate\Support\Facades\DB;

class ProfitReportService extends BaseReportService
{
    public function getProfitSummary($filters)
    {
        $businessId = auth()->user()->business_id;
        $reportType = $filters['report_type'] ?? 'all';

        // Product Revenue & COGS
        $productRevenue = 0;
        $cogs = 0;
        if ($reportType === 'all' || $reportType === 'sales') {
            $revenueQuery = Sale::query()->where('business_id', $businessId);
            $this->applyFilters($revenueQuery, $filters, 'sale_date');
            $productRevenue = (float) $revenueQuery->sum(DB::raw('total - COALESCE(tax, 0)'));

            $cogsQuery = DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->where('sales.business_id', $businessId);

            $this->applyFilters($cogsQuery, $filters, 'sales.sale_date');

            $cogs = (float) $cogsQuery->sum('sale_items.total_cost');
        }

        // Service Revenue
        $serviceRevenue = 0;
        if ($reportType === 'all' || $reportType === 'services') {
            $serviceRevenueQuery = \App\Models\ServiceRecord::query()->where('business_id', $businessId);
            $this->applyFilters($serviceRevenueQuery, $filters, 'service_date');
            $serviceRevenue = (float) $serviceRevenueQuery->sum('total');
        }

        $totalRevenue = $productRevenue + $serviceRevenue;

        // Expenses (Always show all for now, as they are not categorized by sales/services)
        $expenseQuery = Expense::query()->where('business_id', $businessId);
        $this->applyFilters($expenseQuery, $filters, 'expense_date');
        $expenses = (float) $expenseQuery->sum('amount');

        // Adjustment Losses
        $adjustmentLossQuery = \App\Models\StockMovement::query()
            ->where('business_id', $businessId)
            ->where('type', 'adjustment_reduce');
        $this->applyFilters($adjustmentLossQuery, $filters, 'created_at');
        $adjustmentLosses = (float) $adjustmentLossQuery->sum('total_cost');

        $grossProfit = $totalRevenue - $cogs;
        $netProfit = $grossProfit - $expenses - $adjustmentLosses;
        $profitMargin = $totalRevenue > 0 ? (($grossProfit / $totalRevenue) * 100) : 0;

        return [
            'revenue' => $totalRevenue,
            'product_revenue' => $productRevenue,
            'service_revenue' => $serviceRevenue,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'adjustment_losses' => $adjustmentLosses,
            'net_profit' => $netProfit,
            'profit_margin' => round($profitMargin, 2),
            'report_type' => $reportType,
        ];
    }
}
