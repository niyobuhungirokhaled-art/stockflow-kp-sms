<?php

namespace App\Services\StockFlowKP;

use App\Models\BatchPriceAdjustment;
use App\Models\ProductStock;
use App\Models\PurchaseItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatchPriceService
{
    public function update(int $batchId, int $businessId, ?int $branchId, int $userId, array $data): void
    {
        DB::transaction(function () use ($batchId, $businessId, $branchId, $userId, $data) {
            $accounting = app(\App\Services\Tenant\Accounting\StockCorrectionJournalService::class);
            $accounting->lockBusiness(auth()->user());
            $query = PurchaseItem::where('business_id', $businessId);
            if ($branchId !== null) {
                $query->where('branch_id', $branchId);
            }
            $target = (clone $query)->findOrFail($batchId);

            // Match consumption: product, stock, then batch.
            \App\Models\Product::whereKey($target->product_id)->lockForUpdate()->firstOrFail();
            $stock = ProductStock::where('business_id', $businessId)
                ->where('branch_id', $target->branch_id)
                ->where('product_id', $target->product_id)
                ->lockForUpdate()->first();
            $batch = (clone $query)->lockForUpdate()->findOrFail($batchId);
            $purchase = $batch->purchase;
            if ((float) $batch->remaining_qty <= 0 || ($batch->purchase_id && $purchase?->store_status !== 'active')) {
                throw ValidationException::withMessages(['new_price' => __('batch_prices.unavailable')]);
            }
            $oldPrice = $batch->effective_buy_price;
            if (number_format($oldPrice, 6, '.', '') !== number_format((float) $data['expected_price'], 6, '.', '')) {
                throw ValidationException::withMessages(['new_price' => __('batch_prices.stale')]);
            }
            $newPrice = round((float) $data['new_price'], 6);
            if ($oldPrice === $newPrice) {
                return;
            }

            $change = BatchPriceAdjustment::create([
                'purchase_item_id' => $batch->id,
                'business_id' => $businessId,
                'branch_id' => $batch->branch_id,
                'created_by' => $userId,
                'old_price' => $oldPrice,
                'new_price' => $newPrice,
                'remaining_qty' => $batch->remaining_qty,
                'reason' => trim($data['reason']),
            ]);
            $batch->stock_buy_price = $newPrice;
            $batch->save();

            if ($stock && (float) $stock->quantity > 0) {
                $valueChange = ($newPrice - $oldPrice) * (float) $batch->remaining_qty;
                $stock->average_cost = max(0, ((float) $stock->average_cost * (float) $stock->quantity + $valueChange) / (float) $stock->quantity);
                $stock->save();
            }
            $accounting->price(auth()->user(), $change);
        });
    }
}
