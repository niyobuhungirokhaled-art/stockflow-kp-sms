<?php

namespace App\Services\Tenant\Reports;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class InventoryValueService
{
    /** The unfiltered inventory visible when switching to a particular branch. */
    public static function branchProducts(int $businessId, int $branchId): Builder
    {
        $stock = DB::table('product_stocks')
            ->select('product_id', DB::raw('SUM(quantity) as available_stock'))
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->groupBy('product_id');

        return Product::query()
            ->leftJoinSub($stock, 'ps', 'products.id', '=', 'ps.product_id')
            ->where('products.business_id', $businessId)
            ->where('products.status', 'active')
            ->where('products.product_type', '!=', Product::TYPE_INGREDIENT)
            ->where(function ($query) use ($branchId) {
                $query->where('products.branch_id', $branchId)
                    ->orWhereExists(function ($stock) use ($branchId) {
                        $stock->select(DB::raw(1))->from('product_stocks')
                            ->whereColumn('product_stocks.product_id', 'products.id')
                            ->where('product_stocks.branch_id', $branchId)
                            ->where('product_stocks.quantity', '>', 0);
                    });
            });
    }

    /** Sum the same unfiltered branch totals shown by the Inventory page. */
    public static function currentTotal(int $businessId, ?int $branchId = null, ?array $allowedBranchIds = null): float
    {
        $branches = \App\Models\Branch::where('business_id', $businessId)->where('status', 'active')
            ->when($branchId !== null, fn ($query) => $query->whereKey($branchId))
            ->when($allowedBranchIds !== null, fn ($query) => $query->whereIn('id', $allowedBranchIds))
            ->pluck('id');

        return round((float) $branches->sum(fn ($id) => self::total(
            self::branchProducts($businessId, (int) $id), self::activeBatchPrice($businessId, (int) $id)
        )), 2);
    }

    public static function activeBatchPrice(int $businessId, int $branchId): QueryBuilder
    {
        return DB::table('purchase_items')
            ->leftJoin('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->selectRaw('COALESCE(purchase_items.stock_buy_price, purchase_items.buy_price)')
            ->whereColumn('purchase_items.product_id', 'products.id')
            ->where('purchase_items.business_id', $businessId)
            ->where('purchase_items.branch_id', $branchId)
            ->where('purchase_items.remaining_qty', '>', 0)
            ->where(fn ($query) => $query->whereNull('purchase_items.purchase_id')->orWhere('purchases.store_status', 'active'))
            ->orderByDesc('purchases.purchase_date')
            ->orderByDesc('purchase_items.id')
            ->limit(1);
    }

    /** Inventory screen value: on-hand quantity times the buying price displayed in its row. */
    public static function displayedTotal(Builder $products, QueryBuilder $activeBatchPrice): float
    {
        $valuedProducts = (clone $products)
            ->select([
                'products.id',
                DB::raw('COALESCE(ps.available_stock, 0) as available_stock'),
                DB::raw('COALESCE(products.buy_price, 0) as fallback_buy_price'),
            ])
            ->addSelect(['displayed_buy_price' => clone $activeBatchPrice]);

        return (float) DB::query()->fromSub($valuedProducts, 'displayed_inventory_values')
            ->sum(DB::raw('available_stock * COALESCE(displayed_buy_price, fallback_buy_price)'));
    }

    /** Sum remaining FIFO layers; use the product price only when no active layers exist. */
    public static function total(Builder $products, ?QueryBuilder $activeBatchPrice = null): float
    {
        if ($activeBatchPrice) {
            $remainingValue = (clone $activeBatchPrice)
                ->cloneWithout(['columns', 'orders', 'limit', 'offset'])
                ->cloneWithoutBindings(['select', 'order'])
                ->selectRaw('SUM(purchase_items.remaining_qty * COALESCE(purchase_items.stock_buy_price, purchase_items.buy_price))');

            $valuedProducts = (clone $products)
                ->select([
                    'products.id',
                    DB::raw('COALESCE(ps.available_stock, 0) as available_stock'),
                    DB::raw('COALESCE(products.buy_price, 0) as fallback_buy_price'),
                ])
                ->addSelect([
                    'remaining_batch_value' => $remainingValue,
                ]);

            return (float) DB::query()
                ->fromSub($valuedProducts, 'inventory_value_products')
                ->sum(DB::raw('COALESCE(remaining_batch_value, available_stock * fallback_buy_price)'));
        }

        return (float) (clone $products)->sum(DB::raw(
            'COALESCE(ps.available_stock, 0) * COALESCE(products.buy_price, 0)'
        ));
    }
}
