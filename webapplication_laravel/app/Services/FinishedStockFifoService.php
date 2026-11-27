<?php

namespace App\Services;

use App\Models\KitchenProductionBatch;
use App\Models\Product;
use DomainException;
use Illuminate\Support\Facades\DB;

class FinishedStockFifoService
{
    /**
     * Consumes finished product stock from completed KitchenProductionBatches using FIFO logic.
     *
     * @param Product|int $product
     * @param float $requestedQty
     * @param int $businessId
     * @param int|null $branchId
     * @return array Contains 'total_cost', 'unit_cost', 'primary_batch_id', and 'allocations'
     * @throws DomainException if available completed yield stock is insufficient.
     */
    public function consumeFinishedStock(
        Product|int $product,
        float $requestedQty,
        int $businessId,
        ?int $branchId = null
    ): array {
        if ($requestedQty <= 0) {
            return [
                'total_cost'       => 0.00,
                'unit_cost'        => 0.00,
                'primary_batch_id' => null,
                'allocations'      => [],
            ];
        }

        $productId = $product instanceof Product ? $product->id : (int)$product;
        $productName = $product instanceof Product ? $product->name : "Product #{$productId}";

        // Query available completed production batches ordered by completed_at ASC, id ASC
        $batches = KitchenProductionBatch::query()
            ->where('business_id', $businessId)
            ->where('product_id', $productId)
            ->where('status', KitchenProductionBatch::STATUS_COMPLETED)
            ->whereNotNull('remaining_yield_qty')
            ->where('remaining_yield_qty', '>', 0)
            ->when($branchId, function ($q, $bId) {
                $q->where(function ($bQ) use ($bId) {
                    $bQ->where('branch_id', $bId)->orWhereNull('branch_id');
                });
            })
            ->orderBy('completed_at', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        $availableTotal = (float) $batches->sum('remaining_yield_qty');

        if ($availableTotal < $requestedQty) {
            throw new DomainException(
                "Insufficient finished stock in kitchen production batches for '{$productName}'. Requested: {$requestedQty}, Available: {$availableTotal}."
            );
        }

        $remainingToConsume = $requestedQty;
        $totalCost = 0.00;
        $allocations = [];

        foreach ($batches as $batch) {
            if ($remainingToConsume <= 0) {
                break;
            }

            $availableInBatch = (float) $batch->remaining_yield_qty;
            if ($availableInBatch <= 0) {
                continue;
            }

            $usedQty = min($availableInBatch, $remainingToConsume);
            $unitCost = (float) ($batch->cost_per_unit ?? 0.00);
            $cost = $usedQty * $unitCost;

            $newRemaining = max(0.0000, $availableInBatch - $usedQty);
            $batch->update(['remaining_yield_qty' => $newRemaining]);

            $allocations[] = [
                'production_batch_id' => $batch->id,
                'quantity'            => $usedQty,
                'unit_cost'           => $unitCost,
                'total_cost'          => round($cost, 2),
            ];

            $totalCost += $cost;
            $remainingToConsume -= $usedQty;
        }

        $weightedUnitCost = $requestedQty > 0 ? round($totalCost / $requestedQty, 4) : 0.00;
        $primaryBatchId = count($allocations) === 1 ? $allocations[0]['production_batch_id'] : null;

        return [
            'total_cost'       => round($totalCost, 2),
            'unit_cost'        => $weightedUnitCost,
            'primary_batch_id' => $primaryBatchId,
            'allocations'      => $allocations,
        ];
    }
}
