<?php

namespace App\Services\StockFlowKP;

use App\Models\{BatchStockAdjustment, ProductStock, PurchaseItem, StockMovement, StockMovementAllocation};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatchStockService
{
    public function updateReason(int $batchId, int $adjustmentId, int $businessId, ?int $branchId, int $userId, array $data): void
    {
        $type = $data['stock_reason_type'];
        if (!array_key_exists($type, BatchStockAdjustment::REASON_TYPES)) {
            throw ValidationException::withMessages(['stock_reason_type' => __('batch_prices.invalid_reason_type')]);
        }
        DB::transaction(function () use ($batchId, $adjustmentId, $businessId, $branchId, $userId, $data, $type) {
            $accounting = app(\App\Services\Tenant\Accounting\StockCorrectionJournalService::class);
            $accounting->lockBusiness(auth()->user());
            $batch = PurchaseItem::where('business_id', $businessId)
                ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))->findOrFail($batchId);
            $change = BatchStockAdjustment::where('business_id', $businessId)->where('branch_id', $batch->branch_id)
                ->where('purchase_item_id', $batch->id)->lockForUpdate()->findOrFail($adjustmentId);
            if ($change->reason !== $data['expected_reason']) {
                throw ValidationException::withMessages(['stock_reason' => __('batch_prices.reason_stale')]);
            }
            if ((float) $change->new_quantity >= (float) $change->old_quantity && in_array($type, ['lost', 'damaged', 'theft'], true)) {
                throw ValidationException::withMessages(['stock_reason_type' => __('batch_prices.loss_requires_reduction')]);
            }
            $reason = '['.BatchStockAdjustment::REASON_TYPES[$type].'] '.trim($data['stock_reason']);
            if ($reason === $change->reason) {
                return;
            }
            $movement = StockMovement::where('business_id', $businessId)->where('branch_id', $batch->branch_id)
                ->where('product_id', $batch->product_id)->where('reference_type', $batch->getMorphClass())
                ->where('reference_id', $batch->id)->lockForUpdate()->findOrFail($change->stock_movement_id);
            $oldReason = $change->reason;
            $category = in_array($type, ['lost', 'damaged', 'theft'], true) ? '[Stock loss]' : '[Reconciliation]';
            $movement->update(['note' => $category.' Batch #'.$batch->id.': '.$reason]);
            $change->update(['reason' => $reason]);
            $accounting->reclassify(auth()->user(), $movement);
            // Preserve the original adjustment actor and quantities; log who reclassified the reason.
            DB::afterCommit(fn () => \Illuminate\Support\Facades\Log::info('Batch stock adjustment reason changed', [
                'business_id' => $businessId, 'branch_id' => $batch->branch_id, 'batch_id' => $batchId,
                'adjustment_id' => $adjustmentId, 'updated_by' => $userId, 'old_reason' => $oldReason, 'new_reason' => $reason,
            ]));
        });
    }

    public function update(int $batchId, int $businessId, ?int $branchId, int $userId, array $data): void
    {
        $reasonType = $data['stock_reason_type'] ?? 'count_correction';
        if (!array_key_exists($reasonType, BatchStockAdjustment::REASON_TYPES)) {
            throw ValidationException::withMessages(['stock_reason_type' => __('batch_prices.invalid_reason_type')]);
        }
        DB::transaction(function () use ($batchId, $businessId, $branchId, $userId, $data, $reasonType) {
            $accounting = app(\App\Services\Tenant\Accounting\StockCorrectionJournalService::class);
            $accounting->lockBusiness(auth()->user());
            $query = PurchaseItem::where('business_id', $businessId);
            if ($branchId !== null) {
                $query->where('branch_id', $branchId);
            }
            $target = (clone $query)->findOrFail($batchId);
            $product = \App\Models\Product::whereKey($target->product_id)->lockForUpdate()->first();
            // Use the same lock order as sales and batch repricing.
            $stock = ProductStock::where('business_id', $businessId)
                ->where('branch_id', $target->branch_id)
                ->where('product_id', $target->product_id)
                ->lockForUpdate()->firstOrFail();
            $batch = (clone $query)->lockForUpdate()->findOrFail($batchId);
            if ($product?->track_serials) {
                throw ValidationException::withMessages(['new_quantity' => __('serial_tracking.use_serial_flow')]);
            }
            if (!$product || (int) $product->business_id !== $businessId || !$product->tracksInventory()
                || ($batch->purchase_id && $batch->purchase?->store_status !== 'active')) {
                throw ValidationException::withMessages(['new_quantity' => __('batch_prices.stock_unavailable')]);
            }
            $before = (float) $batch->remaining_qty;
            if (number_format($before, 3, '.', '') !== number_format((float) $data['expected_quantity'], 3, '.', '')
                || number_format($batch->effective_buy_price, 6, '.', '') !== number_format((float) $data['expected_stock_price'], 6, '.', '')) {
                throw ValidationException::withMessages(['new_quantity' => __('batch_prices.stock_stale')]);
            }
            $after = round((float) $data['new_quantity'], 3);
            if ($after < 0) {
                throw ValidationException::withMessages(['new_quantity' => __('batch_prices.stock_insufficient')]);
            }
            if ($after > 0) {
                $product->validateQuantity($after, 'new_quantity');
            }
            $difference = round($after - $before, 3);
            if ($difference >= 0 && in_array($reasonType, ['lost', 'damaged', 'theft'], true)) {
                throw ValidationException::withMessages(['stock_reason_type' => __('batch_prices.loss_requires_reduction')]);
            }
            if ($difference == 0) {
                return;
            }
            $branchBefore = (float) $stock->quantity;
            $branchAfter = round($branchBefore + $difference, 3);
            if ($branchAfter < 0 || ($difference < 0 && $branchAfter < (float) ($stock->reserved_quantity ?? 0))) {
                throw ValidationException::withMessages(['new_quantity' => __('batch_prices.stock_insufficient')]);
            }
            $unitCost = $batch->effective_buy_price;
            $reason = '['.BatchStockAdjustment::REASON_TYPES[$reasonType].'] '.trim($data['stock_reason']);
            $movementCategory = in_array($reasonType, ['lost', 'damaged', 'theft'], true) ? '[Stock loss]' : '[Reconciliation]';
            $movement = StockMovement::create([
                'business_id' => $businessId, 'branch_id' => $batch->branch_id, 'product_id' => $batch->product_id,
                'type' => $difference > 0 ? 'adjustment_add' : 'adjustment_reduce',
                'reference_type' => $batch->getMorphClass(), 'reference_id' => $batch->id,
                'quantity' => abs($difference), 'before_quantity' => $branchBefore, 'after_quantity' => $branchAfter,
                'unit_cost' => $unitCost, 'total_cost' => abs($difference) * $unitCost,
                'note' => $movementCategory.' Batch #'.$batch->id.': '.$reason, 'created_by' => $userId,
            ]);
            if ($difference < 0) {
                StockMovementAllocation::create([
                    'stock_movement_id' => $movement->id, 'purchase_item_id' => $batch->id,
                    'quantity' => abs($difference), 'unit_cost' => $unitCost,
                ]);
            }
            BatchStockAdjustment::create([
                'purchase_item_id' => $batch->id, 'business_id' => $businessId, 'branch_id' => $batch->branch_id,
                'created_by' => $userId, 'stock_movement_id' => $movement->id,
                'old_quantity' => $before, 'new_quantity' => $after, 'unit_cost' => $unitCost, 'reason' => $reason,
            ]);
            // Preserve original invoice quantities, costs and FIFO arrival order.
            $batch->remaining_qty = $after;
            $batch->save();
            $stock->quantity = $branchAfter;
            $stock->average_cost = $branchAfter > 0
                ? max(0, ($branchBefore * (float) $stock->average_cost + $difference * $unitCost) / $branchAfter)
                : 0;
            $stock->save();
            $accounting->movement(auth()->user(), $movement, round($after * $unitCost, 2) - round($before * $unitCost, 2));
        });
    }
}
