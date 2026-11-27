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
        $externalMaterialCharges = 0;
        if ($reportType === 'all' || $reportType === 'sales') {
            $revenueQuery = Sale::query()->where('sales.business_id', $businessId);
            $this->excludeReturnedSales($this->excludeProformas($revenueQuery));
            $this->applyFilters($revenueQuery, $filters, 'sales.sale_date');
            $productRevenue = (float) $revenueQuery->sum(DB::raw('total - COALESCE(tax, 0)'));
            $externalMaterialCharges = (float) (clone $revenueQuery)->whereNotNull('sales.service_request_id')->sum('sales.additional_charges');

            $cogsQuery = DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->where('sales.business_id', $businessId);
            $this->joinReturnedItems($cogsQuery);

            $this->excludeReturnedSales($this->excludeProformas($cogsQuery));
            $this->applyFilters($cogsQuery, $filters, 'sales.sale_date');

            $cogs = (float) $cogsQuery->sum(DB::raw('sale_items.total_cost - COALESCE(returned_items.cost, 0)'));
        }

        // Service Revenue
        $serviceRevenue = 0;
        $serviceCogs = 0;
        if ($reportType === 'all' || $reportType === 'services') {
            $serviceRevenueQuery = \App\Models\ServiceRequest::query()
                ->where('business_id', $businessId)
                ->where('payment_status', '!=', 'due')
                ->where('status', 'completed'); // Only completed requests generate actual profit
                
            $this->applyFilters($serviceRevenueQuery, $filters, 'requested_date');
            
            // Because billed amount is calculated dynamically using relationships (tools and service cost),
            // we retrieve the filtered collection and sum it up.
            $serviceRequests = $serviceRevenueQuery->with(['service', 'tools'])->get();
            $serviceRevenue = (float) $serviceRequests->sum('paid_amount');
            $serviceCogs = (float) $serviceRequests->sum('total_material_cost');
        }

        $totalRevenue = $productRevenue + $serviceRevenue;
        // Include service materials cost in total COGS
        $cogs += $serviceCogs;

        // Expenses (Always show all for now, as they are not categorized by sales/services)
        $expenseQuery = Expense::reportingCosts()->where('business_id', $businessId);
        $this->applyFilters($expenseQuery, $filters, 'expense_date');
        $expenses = (float) $expenseQuery->sum('amount');

        // Adjustment Losses
        $adjustmentLossQuery = \App\Models\StockMovement::query()
            ->where('business_id', $businessId)
            ->financialLosses();
        $this->applyFilters($adjustmentLossQuery, $filters, 'created_at');
        $adjustmentLosses = (float) $adjustmentLossQuery->sum('total_cost');

        $grossProfit = $totalRevenue - $cogs - $externalMaterialCharges;
        $netProfit = $grossProfit - $expenses - $adjustmentLosses;
        $profitMargin = $totalRevenue > 0 ? (($grossProfit / $totalRevenue) * 100) : 0;

        // Profit Share Settings
        $setting = \App\Models\Setting::where('business_id', $businessId)->first();
        $profitShareEnabled = (bool) ($setting->profit_share_enabled ?? false);
        $profitSharePercentage = (float) ($setting->profit_share_percentage ?? 0);

        $profitShareAmount = 0;
        $netProfitAfterShare = $netProfit;

        if ($profitShareEnabled && $netProfit > 0 && $profitSharePercentage > 0) {
            $profitShareAmount = ($netProfit * $profitSharePercentage) / 100;
            $netProfitAfterShare = $netProfit - $profitShareAmount;
        }

        return [
            'revenue' => $totalRevenue,
            'product_revenue' => $productRevenue,
            'service_revenue' => $serviceRevenue,
            'cogs' => $cogs,
            'product_cogs' => $cogs - $serviceCogs,
            'service_cogs' => $serviceCogs,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'adjustment_losses' => $adjustmentLosses,
            'net_profit' => $netProfit,
            'profit_margin' => round($profitMargin, 2),
            'report_type' => $reportType,
            'profit_share_enabled' => $profitShareEnabled,
            'profit_share_percentage' => $profitSharePercentage,
            'profit_share_amount' => $profitShareAmount,
            'net_profit_after_share' => $netProfitAfterShare,
        ];
    }
}
