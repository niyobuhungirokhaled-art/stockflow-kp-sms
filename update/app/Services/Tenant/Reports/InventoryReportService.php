<?php

namespace App\Services\Tenant\Reports;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

class InventoryReportService extends BaseReportService
{
    public function getInventorySummary(array $filters = []): array
    {
        $businessId = auth()->user()->business_id;

        $productQuantities = DB::table('product_stocks')
            ->where('business_id', $businessId);

        if (!empty($filters['branch_id'])) {
            $productQuantities->where('branch_id', $filters['branch_id']);
        }

        $productQuantities = $productQuantities
            ->select('product_id', DB::raw('SUM(quantity) as total_quantity'))
            ->groupBy('product_id');

        // Stock value by actual quantities * current product buy_price
        $stockValueQuery = DB::table('product_stocks as ps')
            ->join('products as p', 'p.id', '=', 'ps.product_id')
            ->where('ps.business_id', $businessId);

        if (!empty($filters['branch_id'])) {
            $stockValueQuery->where('ps.branch_id', $filters['branch_id']);
        }

        $stockValue = $stockValueQuery->sum(DB::raw('ps.quantity * p.buy_price'));

        $stockData = DB::table('products')
            ->leftJoinSub($productQuantities, 'pq', function ($join) {
                $join->on('products.id', '=', 'pq.product_id');
            })
            ->where('products.business_id', $businessId)
            ->select(
                DB::raw('COUNT(products.id) as total_items'),
                DB::raw('SUM(COALESCE(pq.total_quantity, 0)) as total_stock'),
                DB::raw('SUM(COALESCE(pq.total_quantity, 0) * products.sell_price) as total_retail_value'),
                DB::raw('SUM(CASE 
                    WHEN COALESCE(pq.total_quantity, 0) <= products.stock_alert_level 
                    AND COALESCE(pq.total_quantity, 0) > 0 
                    THEN 1 ELSE 0 END) as low_stock_count'),
                DB::raw('SUM(CASE 
                    WHEN COALESCE(pq.total_quantity, 0) <= 0 
                    THEN 1 ELSE 0 END) as out_of_stock_count')
            )
            ->first();

        return [
            'total_items'         => (float) ($stockData->total_items ?? 0),
            'total_stock'         => (float) ($stockData->total_stock ?? 0),
            'total_cost_value'    => (float) ($stockValue ?? 0),
            'total_stock_value'   => (float) ($stockValue ?? 0),
            'total_retail_value'  => (float) ($stockData->total_retail_value ?? 0),
            'low_stock_count'     => (float) ($stockData->low_stock_count ?? 0),
            'out_of_stock_count'  => (float) ($stockData->out_of_stock_count ?? 0),
        ];
    }

    public function getInventoryProducts(array $filters = [])
    {
        $businessId = auth()->user()->business_id;

        $productQuantities = DB::table('product_stocks')
            ->where('business_id', $businessId);

        if (!empty($filters['branch_id'])) {
            $productQuantities->where('branch_id', $filters['branch_id']);
        }

        $productQuantities = $productQuantities
            ->select('product_id', DB::raw('SUM(quantity) as total_quantity'))
            ->groupBy('product_id');

        // Pre-filter purchase items in a single grouped subquery (MIN ID is the oldest remaining stock)
        $oldestPurchaseItemIds = DB::table('purchase_items')
            ->where('business_id', $businessId)
            ->where('remaining_qty', '>', 0);

        if (!empty($filters['branch_id'])) {
            $oldestPurchaseItemIds->where('branch_id', $filters['branch_id']);
        }

        $oldestPurchaseItemIds = $oldestPurchaseItemIds
            ->select('product_id', DB::raw('MIN(id) as oldest_pi_id'))
            ->groupBy('product_id');

        $query = Product::query()
            ->where('products.business_id', $businessId)
            ->leftJoinSub($productQuantities, 'pq', function ($join) {
                $join->on('products.id', '=', 'pq.product_id');
            })
            ->leftJoinSub($oldestPurchaseItemIds, 'opi', function ($join) {
                $join->on('products.id', '=', 'opi.product_id');
            })
            ->leftJoin('purchase_items as current_pi', 'current_pi.id', '=', 'opi.oldest_pi_id');

        if (!empty($filters['status'])) {
            if ($filters['status'] === 'low_stock') {
                $query->whereRaw('COALESCE(pq.total_quantity, 0) <= products.stock_alert_level AND COALESCE(pq.total_quantity, 0) > 0');
            } elseif ($filters['status'] === 'out_of_stock') {
                $query->whereRaw('COALESCE(pq.total_quantity, 0) <= 0');
            }
        }

        return $query->orderByRaw('COALESCE(pq.total_quantity, 0) asc')
            ->select([
                'products.*',
                DB::raw('COALESCE(pq.total_quantity, 0) as quantity'),
                DB::raw('products.stock_alert_level as alert_quantity'),
                DB::raw('products.sell_price as current_sell_price'),
                DB::raw('COALESCE(current_pi.buy_price, products.buy_price) as current_buy_price'),
                DB::raw('COALESCE(pq.total_quantity, 0) * products.sell_price as potential_sales_value'),
            ])
            ->with(['category', 'unit'])
            ->get();
    }

    public function getAdjustmentMovements(array $filters = [])
    {
        $businessId = auth()->user()->business_id;
        $query = \App\Models\StockMovement::with(['product', 'branch', 'creator'])
            ->where('business_id', $businessId)
            ->whereIn('type', ['adjustment_add', 'adjustment_reduce']);

        $this->applyFilters($query, $filters, 'created_at');

        return $query->latest()->paginate(25);
    }

    public function getDeadStock(array $filters = [], int $days = 30)
    {
        $businessId = auth()->user()->business_id;
        $branchId = $filters['branch_id'] ?? null;

        $soldProducts = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.business_id', $businessId)
            ->where('sales.sale_date', '>=', now()->subDays($days))
            ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
            ->distinct()
            ->pluck('product_id');

        return Product::where('business_id', $businessId)
            ->whereNotIn('id', $soldProducts)
            ->where('is_service', false)
            ->with(['category', 'unit'])
            ->get();
    }
}
