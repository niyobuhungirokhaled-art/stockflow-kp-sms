<?php

namespace App\Services\StockFlowKP;

use App\Models\Expense;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\SaleItem;

class ReportService extends BaseService
{
    public function dashboard(): array
    {
        $businessId = $this->businessId();
        $branchId   = $this->branchId();
        $today      = now()->toDateString();

        // =============================
        // PRODUCTS
        // =============================
        $totalProducts = Product::query()
            ->where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->count();

        // =============================
        // SALES
        // =============================
        $todaySales = Sale::query()
            ->where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereDate('sale_date', $today)
            ->sum('total');

        // =============================
        // EXPENSES
        // =============================
        $todayExpenses = Expense::query()
            ->where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereDate('expense_date', $today)
            ->sum('amount');

        // =============================
        // COGS (FIFO COST)
        // =============================
        $todayCogs = SaleItem::query()
            ->whereHas('sale', function ($q) use ($businessId, $branchId, $today) {
                $q->where('business_id', $businessId)
                    ->when($branchId, fn($qq) => $qq->where('branch_id', $branchId))
                    ->whereDate('sale_date', $today);
            })
            ->sum('total_cost');

        // =============================
        // GROSS PROFIT
        // =============================
        $todayGrossProfit = SaleItem::query()
            ->whereHas('sale', function ($q) use ($businessId, $branchId, $today) {
                $q->where('business_id', $businessId)
                    ->when($branchId, fn($qq) => $qq->where('branch_id', $branchId))
                    ->whereDate('sale_date', $today);
            })
            ->sum('profit_amount');

        // =============================
        // NET PROFIT
        // =============================
        $todayNetProfit = $todayGrossProfit - $todayExpenses;

        // =============================
        // LOW STOCK
        // =============================
        $lowStockCount = ProductStock::query()
            ->join('products', 'product_stocks.product_id', '=', 'products.id')
            ->where('product_stocks.business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('product_stocks.branch_id', $branchId))
            ->whereColumn('product_stocks.quantity', '<=', 'products.stock_alert_level')
            ->count();

        return [
            'total_products'     => $totalProducts,
            'today_sales'        => $todaySales,
            'today_expenses'     => $todayExpenses,
            'today_cogs'         => $todayCogs,
            'today_gross_profit' => $todayGrossProfit,
            'today_net_profit'   => $todayNetProfit,
            'low_stock_count'    => $lowStockCount,
        ];
    }
}
