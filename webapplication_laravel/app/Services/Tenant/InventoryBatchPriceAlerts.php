<?php

namespace App\Services\Tenant;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class InventoryBatchPriceAlerts
{
    /** Compare remaining physical batches in stock units, including transferred batches. */
    public static function batches(int $businessId, int $branchId): Builder
    {
        return DB::table('purchase_items as batches')
            ->leftJoin('purchases as headers', 'headers.id', '=', 'batches.purchase_id')
            ->join('products as batch_products', 'batch_products.id', '=', 'batches.product_id')
            ->where('batches.business_id', $businessId)
            ->where('batch_products.business_id', $businessId)
            ->where('batches.branch_id', $branchId)
            ->where('batches.remaining_qty', '>', 0)
            ->where(fn (Builder $query) => $query->whereNull('batches.purchase_id')->orWhere('headers.store_status', 'active'))
            ->whereRaw('COALESCE(batches.stock_buy_price, batches.buy_price) > batch_products.sell_price')
            ->select('batches.product_id')
            ->selectRaw('COUNT(*) as loss_batch_count')
            ->selectRaw('MAX(COALESCE(batches.stock_buy_price, batches.buy_price)) as highest_loss_buy_price')
            ->groupBy('batches.product_id');
    }
}
