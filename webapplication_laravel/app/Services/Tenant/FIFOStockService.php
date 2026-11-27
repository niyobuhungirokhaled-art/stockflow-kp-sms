<?php

namespace App\Services\Tenant;

use App\Models\PurchaseItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Exception;

class FIFOStockService
{
    /**
     * Consume stock from batches using FIFO logic.
     * Returns total cost of consumed items.
     */
    public function consumeStock($productId, $quantity, $businessId, $branchId, $referenceType = null, $referenceId = null)
    {
        $remainingToConsume = $quantity;
        $totalCost = 0;
        $consumedBatches = [];

        // Get available batches (PurchaseItems) for this product in this branch/business
        $batches = PurchaseItem::where('product_id', $productId)
            ->inInventory()
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('remaining_qty', '>', 0)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        foreach ($batches as $batch) {
            if ($remainingToConsume <= 0) break;

            $consumeFromThisBatch = min($batch->remaining_qty, $remainingToConsume);

            // Update batch
            $batch->remaining_qty -= $consumeFromThisBatch;
            $batch->save();

            $totalCost += ($consumeFromThisBatch * $batch->effective_buy_price);
            $remainingToConsume -= $consumeFromThisBatch;
            
            $consumedBatches[] = [
                'purchase_item_id' => $batch->id,
                'quantity'         => $consumeFromThisBatch,
                'unit_cost'        => $batch->effective_buy_price,
            ];
        }

        if ($remainingToConsume > 0) {
            // Handle negative stock or missing batches by falling back to:
            // 1. last known purchase price for the business
            // 2. default product buy_price
            $fallbackPrice = PurchaseItem::where('product_id', $productId)
                ->where('business_id', $businessId)
                ->orderBy('created_at', 'desc')
                ->value('buy_price');

            if ($fallbackPrice === null) {
                $fallbackPrice = \App\Models\Product::where('id', $productId)->value('buy_price') ?? 0;
            }

            $totalCost += ($remainingToConsume * (float)$fallbackPrice);

            // Note: In a strict system, we might throw an exception here if negative stock is not allowed.
        }

        return [
            'total_cost' => $totalCost,
            'unit_cost' => $quantity > 0 ? $totalCost / $quantity : 0,
            'remaining_to_consume' => $remainingToConsume,
            'consumed_batches' => $consumedBatches,
        ];
    }

    /**
     * Add stock to a batch (Purchase).
     */
    public function addStockBatch($purchaseItem)
    {
        // This is typically called after a purchase is saved.
        // The migration already handles existing ones.
        // New ones should have remaining_qty = quantity.
        $purchaseItem->remaining_qty = $purchaseItem->quantity;
        $purchaseItem->save();
    }
}
