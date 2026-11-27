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
        // PRODUCTS (Matching Inventory)
        // =============================
        $totalProducts = Product::query()
            ->where('products.business_id', $businessId)
            ->where('products.status', 'active')
            ->where(function ($typeQuery) {
                $typeQuery->whereNull('products.product_type')
                    ->orWhere('products.product_type', '!=', 'ingredient');
            })
            ->when($branchId, function ($q) use ($branchId) {
                $q->where(function ($sub) use ($branchId) {
                    $sub->where('products.branch_id', $branchId)
                        ->orWhereExists(function ($existsQuery) use ($branchId) {
                            $existsQuery->select(\Illuminate\Support\Facades\DB::raw(1))
                                ->from('product_stocks')
                                ->whereColumn('product_stocks.product_id', 'products.id')
                                ->where('product_stocks.branch_id', $branchId)
                                ->where('product_stocks.quantity', '>', 0);
                        });
                });
            })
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
