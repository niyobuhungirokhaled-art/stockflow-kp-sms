<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use App\Services\Tenant\Accounting\OpeningStockJournalService;
use App\Models\ProductStock;
use App\Models\Purchase;
use Illuminate\Validation\ValidationException;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Services\Tenant\FIFOStockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class StockService extends BaseService
{
    public function __construct(
        protected FIFOStockService $fifoService
    ) {}

    public function getOrCreateStock(int $productId, ?int $branchId = null, ?int $businessId = null): ProductStock
    {
        $product = Product::find($productId);
        $bid = $businessId ?? $product?->business_id ?? $this->businessId();
        $targetBranchId = $branchId ?? $product?->branch_id ?? $this->branchId() ?? session('branch_id');

        if (!$targetBranchId && $bid) {
            $targetBranchId = DB::table('branches')->where('business_id', $bid)->where('is_main', true)->value('id')
                ?? DB::table('branches')->where('business_id', $bid)->value('id');
        }

        return ProductStock::firstOrCreate(
            [
                'business_id' => $bid,
                'branch_id'   => $targetBranchId,
                'product_id'  => $productId,
            ],
            [
                'quantity'     => 0,
                'average_cost' => 0,
            ]
        );
    }

    public function addStock(
        Product $product,
        float $quantity,
        float $cost = 0,
        string $type = 'adjustment_add',
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $note = null,
        ?int $branchId = null,
        ?int $purchaseItemId = null,
        bool $serialOperation = false,
        ?float $restoredBatchQuantity = null
    ): ProductStock {
        if ($product->track_serials && !$serialOperation) {
            throw \Illuminate\Validation\ValidationException::withMessages(['serial_numbers' => __('serial_tracking.use_serial_flow')]);
        }
        if (!$product->tracksInventory()) {
            return $this->getOrCreateStock($product->id, $branchId, $product->business_id);
        }

        return DB::transaction(function () use (
            $product,
            $quantity,
            $cost,
            $type,
            $referenceType,
            $referenceId,
            $note,
            $branchId,
            $purchaseItemId,
            $serialOperation,
            $restoredBatchQuantity
        ) {
            $accounting = app(\App\Services\Tenant\Accounting\StockCorrectionJournalService::class);
            if ($type === 'adjustment_add') {
                $accounting->lockBusiness($this->user());
            }
            $currentProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            if ($currentProduct->track_serials && !$serialOperation) {
                throw \Illuminate\Validation\ValidationException::withMessages(['serial_numbers' => __('serial_tracking.use_serial_flow')]);
            }
            $businessId = $product->business_id;
            $targetBranchId = $branchId ?? $product->branch_id ?? $this->branchId() ?? session('branch_id');

            if (!$targetBranchId && $businessId) {
                $targetBranchId = DB::table('branches')->where('business_id', $businessId)->where('is_main', true)->value('id')
                    ?? DB::table('branches')->where('business_id', $businessId)->value('id');
            }

            $stock = $this->getOrCreateStock($product->id, $targetBranchId, $businessId);
            // Read the latest quantity under a lock before checking or changing stock.
            $stock = ProductStock::query()->whereKey($stock->id)->lockForUpdate()->firstOrFail();

            $correctionBefore = $type === 'adjustment_add'
                ? $accounting->value($businessId, $stock->branch_id, $product->id) : null;

            $this->assertHistoryBalance($stock);
            $before = (float) $stock->quantity;
            $after  = $before + $quantity;

            $hasExistingBatchDiscrepancy = false;
            if ($restoredBatchQuantity !== null) {
                if (!in_array($type, ['return_in', 'sale_return'], true)
                    || $restoredBatchQuantity < 0 || $restoredBatchQuantity > $quantity + 0.0005) {
                    throw ValidationException::withMessages(['stock' => 'Invalid restored sale batch quantity.']);
                }
                // The caller has already restored the recorded FIFO allocations.
                // Compare the balance before that restoration, so a legacy mismatch
                // does not prevent reversing a sale that was allowed to proceed.
                $previousBatchQuantity = $this->batchQuantity($stock) - $restoredBatchQuantity;
                $hasExistingBatchDiscrepancy = abs($previousBatchQuantity - max(0, $before)) > 0.0005;
                if ($hasExistingBatchDiscrepancy && !$serialOperation) {
                    Log::warning('Sale reversal continuing with an existing stock batch discrepancy', [
                        'business_id' => $businessId, 'branch_id' => $targetBranchId,
                        'product_id' => $product->id, 'stock_quantity' => $before,
                        'batch_quantity' => $previousBatchQuantity,
                        'reference_type' => $referenceType, 'reference_id' => $referenceId,
                    ]);
                }
            }

            if ($quantity <= 0) {
                throw ValidationException::withMessages(['quantity' => 'Quantity must be greater than zero.']);
            }

            $newAverageCost = (float) $stock->average_cost;

            if ($cost > 0) {
                $existingValue = $before * (float) $stock->average_cost;
                $newValue      = $quantity * $cost;
                $totalQty      = $after;

                if ($totalQty > 0) {
                    $newAverageCost = ($existingValue + $newValue) / $totalQty;
                }
            }

            $stock->update([
                'quantity'     => $after,
                'average_cost' => $newAverageCost,
            ]);

            if ($purchaseItemId !== null) {
                $batch = PurchaseItem::query()
                    ->inInventory()
                    ->where('id', $purchaseItemId)
                    ->where('product_id', $product->id)
                    ->where('business_id', $businessId)
                    ->where('branch_id', $targetBranchId)
                    ->lockForUpdate()
                    ->first();

                if (!$batch) {
                    throw ValidationException::withMessages(['purchase_item_id' => 'Selected active purchase batch was not found for this product.']);
                }

                $lineCost = $quantity * ($cost ?: (float) $batch->buy_price);
                $batch->quantity = (float) $batch->quantity + $quantity;
                $batch->remaining_qty = (float) $batch->remaining_qty + $quantity;
                $batch->subtotal = (float) $batch->subtotal + $lineCost;
                $batch->save();

                $purchase = $batch->purchase()->lockForUpdate()->first();
                if ($purchase) {
                    $subtotal = (float) $purchase->subtotal + $lineCost;
                    $total = max(0, $subtotal - (float) $purchase->discount + (float) $purchase->tax);
                    $paid = (float) $purchase->paid_amount;
                    $due = max(0, $total - $paid);

                    $purchase->update([
                        'subtotal' => $subtotal,
                        'total' => $total,
                        'due_amount' => $due,
                        'status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
                    ]);
                }
            }

            if ($purchaseItemId === null && in_array($type, ['add', 'adjustment_add', 'transfer_in', 'transfer_cancel'], true)) {
                PurchaseItem::create([
                    'purchase_id' => null, 'business_id' => $businessId,
                    'branch_id' => $targetBranchId, 'product_id' => $product->id,
                    'quantity' => $quantity, 'remaining_qty' => $quantity,
                    'buy_price' => $cost ?: (float) $product->buy_price,
                    'subtotal' => $quantity * ($cost ?: (float) $product->buy_price),
                ]);
            }

            // Legacy and negative-stock sales may have no FIFO allocation for
            // part of the returned goods. Record only that physical return.
            if ($restoredBatchQuantity !== null && $quantity - $restoredBatchQuantity > 0.0005) {
                $unallocatedQuantity = $quantity - $restoredBatchQuantity;
                $unitCost = $cost ?: (float) $product->buy_price;
                PurchaseItem::create([
                    'purchase_id' => null, 'business_id' => $businessId,
                    'branch_id' => $targetBranchId, 'product_id' => $product->id,
                    'quantity' => $unallocatedQuantity, 'remaining_qty' => $unallocatedQuantity,
                    'buy_price' => $unitCost, 'subtotal' => $unallocatedQuantity * $unitCost,
                ]);
            }

            if ($before < 0) {
                // Receipts first settle the previously sold deficit before becoming available.
                $batchQuantity = (float) PurchaseItem::query()->inInventory()
                    ->where('business_id', $businessId)->where('branch_id', $targetBranchId)
                    ->where('product_id', $product->id)->sum('remaining_qty');
                // A return may have restored only the originally consumed batches already.
                $settleQuantity = min(-$before, $quantity, max(0, $batchQuantity - max(0, $after)));
                $settlement = $this->fifoService->consumeStock(
                    $product->id, $settleQuantity, $businessId, $targetBranchId
                );
                if ($settlement['remaining_to_consume'] > 0.0005) {
                    throw ValidationException::withMessages(['stock' => 'The incoming stock requires an active batch before settling negative stock.']);
                }
            }

            $movement = StockMovement::create([
                'business_id'     => $businessId,
                'branch_id'       => $targetBranchId,
                'product_id'      => $product->id,
                'type'            => $type,
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
                'quantity'        => $quantity,
                'before_quantity' => $before,
                'after_quantity'  => $after,
                'unit_cost'       => $cost ?: $stock->average_cost,
                'total_cost'      => ($cost ?: $stock->average_cost) * $quantity,
                'note'            => $note,
                'created_by'      => $this->user()?->id ?? $product->created_by ?? null,
            ]);

            if (in_array($type, ['transfer_in', 'transfer_cancel'], true)) {
                app(\App\Services\Tenant\Accounting\StockTransferJournalService::class)->movement($this->user(), $movement);
            }

            if (in_array($type, ['add', 'adjustment_add', 'transfer_in', 'transfer_cancel', 'return_in', 'sale_return'], true)
                && (!$hasExistingBatchDiscrepancy || $serialOperation)) {
                $this->assertBatchBalance($stock);
            }
            if ($type === 'adjustment_add') {
                $accounting->movement($this->user(), $movement,
                    $accounting->value($businessId, $stock->branch_id, $product->id) - $correctionBefore);
            }
            return $stock->fresh();
        });
    }

    public function reduceStock(
        Product $product,
        float $quantity,
        string $type = 'sale',
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $note = null,
        ?int $branchId = null,
        ?float $overrideUnitCost = null,
        ?float $overrideTotalCost = null,
        ?int $purchaseItemId = null,
        bool $serialOperation = false
    ): array { // Changed return type to array to include cost info
        if ($product->track_serials && !$serialOperation) {
            throw \Illuminate\Validation\ValidationException::withMessages(['serial_numbers' => __('serial_tracking.use_serial_flow')]);
        }
        if (!$product->tracksInventory() && $type !== 'transfer_out') {
            return [
                'stock' => $this->getOrCreateStock($product->id, $branchId, $product->business_id),
                'cost'  => 0.0,
                'unit_cost' => 0.0
            ];
        }

        return DB::transaction(function () use (
            $product,
            $quantity,
            $type,
            $referenceType,
            $referenceId,
            $note,
            $branchId,
            $overrideUnitCost,
            $overrideTotalCost,
            $purchaseItemId,
            $serialOperation
        ) {
            $accounting = app(\App\Services\Tenant\Accounting\StockCorrectionJournalService::class);
            if ($type === 'adjustment_reduce') {
                $accounting->lockBusiness($this->user());
            }
            $currentProduct = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            if ($currentProduct->track_serials && !$serialOperation) {
                throw \Illuminate\Validation\ValidationException::withMessages(['serial_numbers' => __('serial_tracking.use_serial_flow')]);
            }
            $businessId = $product->business_id;
            $stock = $this->getOrCreateStock($product->id, $branchId, $businessId);
            // Read the latest quantity under a lock before checking or changing stock.
            $stock = ProductStock::query()->whereKey($stock->id)->lockForUpdate()->firstOrFail();

            $correctionBefore = $type === 'adjustment_reduce'
                ? $accounting->value($businessId, $stock->branch_id, $product->id) : null;

            if ($quantity <= 0) {
                throw ValidationException::withMessages(['quantity' => 'Quantity lazima iwe zaidi ya sifuri.']);
            }

            $this->assertHistoryBalance($stock);
            $hasBatchDiscrepancy = false;
            try {
                $this->assertBatchBalance($stock);
            } catch (ValidationException $error) {
                if ($type !== 'sale') {
                    throw $error;
                }
                // Legacy batch discrepancies must not stop a sale backed by stock.
                // Keep the records for audit; do not invent or rewrite purchase batches.
                $hasBatchDiscrepancy = true;
                Log::warning('Sale continuing with an existing stock batch discrepancy', [
                    'business_id' => $businessId,
                    'branch_id' => $stock->branch_id,
                    'product_id' => $product->id,
                    'stock_quantity' => (float) $stock->quantity,
                    'sale_quantity' => $quantity,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                ]);
            }

            // Transfers must be backed by physical stock, even when negative sales are allowed.
            if ($stock->quantity < $quantity && (in_array($type, ['transfer_out', 'internal_use'], true) || !$this->setting('allow_negative_stock', false))) {
                throw ValidationException::withMessages(['stock' => "Stock haitoshi kwa bidhaa: {$product->name}"]);
            }

            // FIFO Consumption from purchase items if not explicitly overridden
            $unitCost = $overrideUnitCost;
            $totalCost = $overrideTotalCost;

            if ($purchaseItemId !== null) {
                $targetBranchId = $branchId ?? $stock->branch_id ?? $this->branchId();
                $batch = PurchaseItem::query()
                    ->inInventory()
                    ->where('id', $purchaseItemId)
                    ->where('product_id', $product->id)
                    ->where('business_id', $businessId)
                    ->where('branch_id', $targetBranchId)
                    ->lockForUpdate()
                    ->first();

                if (!$batch) {
                    throw ValidationException::withMessages(['purchase_item_id' => 'Selected active purchase batch was not found for this product.']);
                }

                if ((float) $batch->remaining_qty < $quantity) {
                    throw ValidationException::withMessages(['quantity' => 'Selected purchase batch does not have enough remaining stock.']);
                }

                $batch->remaining_qty = (float) $batch->remaining_qty - $quantity;
                $batch->save();

                $unitCost = $unitCost ?? (float) $batch->effective_buy_price;
                $totalCost = $totalCost ?? ($quantity * $unitCost);
                $consumedBatches = [[
                    'purchase_item_id' => $batch->id,
                    'quantity'         => $quantity,
                    'unit_cost'        => $unitCost,
                ]];
            } else {
                $costInfo = $this->fifoService->consumeStock(
                    $product->id,
                    $quantity,
                    $businessId,
                    $branchId ?? $stock->branch_id ?? $this->branchId(),
                    $referenceType,
                    $referenceId
                );
                $unitCost = $unitCost ?? $costInfo['unit_cost'];
                $totalCost = $totalCost ?? $costInfo['total_cost'];
                $consumedBatches = $costInfo['consumed_batches'] ?? [];
            }

            $before = $stock->quantity;
            $after  = $before - $quantity;

            $stock->update([
                'quantity' => $after,
            ]);

            $movement = StockMovement::create([
                'business_id'     => $businessId,
                'branch_id'       => $branchId ?? $stock->branch_id ?? $this->branchId(),
                'product_id'      => $product->id,
                'type'            => $type,
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
                'quantity'        => $quantity,
                'before_quantity' => $before,
                'after_quantity'  => $after,
                'unit_cost'       => $unitCost,
                'total_cost'      => $totalCost,
                'note'            => $note,
                'created_by'      => $this->user()?->id ?? $product->created_by ?? null,
            ]);

            foreach ($consumedBatches as $batch) {
                \App\Models\StockMovementAllocation::create([
                    'stock_movement_id' => $movement->id,
                    'purchase_item_id' => $batch['purchase_item_id'],
                    'quantity' => $batch['quantity'],
                    'unit_cost' => $batch['unit_cost'],
                ]);
            }

            if (!$hasBatchDiscrepancy) {
                $this->assertBatchBalance($stock);
            }
            if ($type === 'adjustment_reduce') {
                $accounting->movement($this->user(), $movement,
                    $accounting->value($businessId, $stock->branch_id, $product->id) - $correctionBefore);
            }

            return [
                'stock' => $stock->fresh(),
                'cost'  => $totalCost,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'consumed_batches' => $consumedBatches,
            ];
        });
    }

    /** A single entry point for initial inventory in web, API and service callers. */
    public function setOpeningStock(Product $product, float $quantity, float $cost = 0, ?array $serialEntries = null): ProductStock
    {
        return DB::transaction(function () use ($product, $quantity, $cost, $serialEntries) {
            app(OpeningStockJournalService::class)->lockBusiness($this->user());
            Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $stock = $this->getOrCreateStock($product->id, $product->branch_id, $product->business_id);
            $stock = ProductStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
            if ((float) $stock->quantity != 0 || $product->stockMovements()->where('branch_id', $stock->branch_id)->exists()
                || $product->purchaseItems()->where('branch_id', $stock->branch_id)->exists()) {
                throw ValidationException::withMessages(['initial_stock' => 'Opening stock already exists. Use a purchase or stock count correction.']);
            }
            if ($quantity <= 0 || !$product->tracksInventory()) {
                throw ValidationException::withMessages(['initial_stock' => 'Opening stock requires a positive quantity and an inventory-tracked product.']);
            }
            $product->validateQuantity($quantity, 'initial_stock');
            $subtotal = round($quantity * $cost, 2);
            $purchase = Purchase::create([
                'business_id' => $product->business_id, 'branch_id' => $stock->branch_id,
                'purchase_no' => 'OPEN-'.$product->business_id.'-'.$product->id.'-'.Str::uuid(),
                'purchase_date' => now()->toDateString(), 'subtotal' => $subtotal,
                'discount' => 0, 'tax' => 0, 'total' => $subtotal,
                'paid_amount' => $subtotal, 'due_amount' => 0, 'status' => 'paid',
                'store_status' => 'active', 'note' => 'Opening stock', 'created_by' => $this->user()?->id,
            ]);
            $batch = PurchaseItem::create([
                'purchase_id' => $purchase->id, 'business_id' => $product->business_id,
                'branch_id' => $stock->branch_id, 'product_id' => $product->id,
                'quantity' => $quantity, 'remaining_qty' => $quantity, 'buy_price' => $cost,
                'subtotal' => $subtotal, 'serial_entries' => $serialEntries,
            ]);
            app(SerialTrackingService::class)->receive($batch);
            $stock = $this->addStock(
                product: $product, quantity: $quantity, cost: $cost, type: 'opening_stock',
                referenceType: Purchase::class, referenceId: $purchase->id,
                note: 'Opening stock', branchId: $stock->branch_id, serialOperation: (bool) $product->track_serials
            );
            $this->assertBatchBalance($stock);
            app(OpeningStockJournalService::class)->post($this->user(), $purchase);
            return $stock;
        });
    }

    /**
     * Reconcile physical stock, active FIFO batches, and movement history balance for a product in a branch.
     */
    public function reconcileStockAndBatches(Product $product, int $branchId, float $verifiedQuantity, string $reason): ProductStock
    {
        if (!$product->tracksInventory()) {
            throw ValidationException::withMessages(['verified_quantity' => 'Only inventory-tracked products can be reconciled.']);
        }
        $targetQty = round($verifiedQuantity, 3);
        if ($targetQty < 0) {
            throw ValidationException::withMessages(['verified_quantity' => 'Verified physical stock cannot be negative.']);
        }
        if ($targetQty > 0) {
            $product->validateQuantity($targetQty, 'verified_quantity');
        }

        return DB::transaction(function () use ($product, $branchId, $targetQty, $reason) {
            $accounting = app(\App\Services\Tenant\Accounting\StockCorrectionJournalService::class);
            $accounting->lockBusiness($this->user());
            $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $stock = $this->getOrCreateStock($product->id, $branchId, $product->business_id);
            $stock = ProductStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();

            // Remove any duplicate product_stocks rows for the same (business, branch, product)
            ProductStock::where('business_id', $product->business_id)
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->where('id', '!=', $stock->id)
                ->delete();

            $beforeQty = round((float) $stock->quantity, 3);
            $beforeValue = $accounting->value($product->business_id, $branchId, $product->id);

            $batches = PurchaseItem::query()
                ->inInventory()
                ->where('business_id', $product->business_id)
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($batches as $batch) {
                if ((float) $batch->remaining_qty < 0) {
                    $batch->update(['remaining_qty' => 0]);
                }
            }

            $batchTotal = round((float) $batches->sum('remaining_qty'), 3);

            if ($batchTotal > $targetQty + 0.0005) {
                $excess = round($batchTotal - $targetQty, 3);
                foreach ($batches as $batch) {
                    if ($excess <= 0.0005) {
                        break;
                    }
                    $avail = round((float) $batch->remaining_qty, 3);
                    if ($avail <= 0) {
                        continue;
                    }
                    $take = min($avail, $excess);
                    $batch->update(['remaining_qty' => round($avail - $take, 3)]);
                    $excess = round($excess - $take, 3);
                }
            } elseif ($targetQty > $batchTotal + 0.0005) {
                $missing = round($targetQty - $batchTotal, 3);
                foreach ($batches->reverse() as $batch) {
                    if ($missing <= 0.0005) {
                        break;
                    }
                    $headroom = round(max(0, (float) $batch->quantity - (float) $batch->remaining_qty), 3);
                    if ($headroom <= 0) {
                        continue;
                    }
                    $restore = min($headroom, $missing);
                    $batch->update(['remaining_qty' => round((float) $batch->remaining_qty + $restore, 3)]);
                    $missing = round($missing - $restore, 3);
                }

                if ($missing > 0.0005) {
                    $unitCost = (float) ($stock->average_cost ?: $product->buy_price ?: 0);
                    PurchaseItem::create([
                        'purchase_id'   => null,
                        'business_id'   => $product->business_id,
                        'branch_id'     => $branchId,
                        'product_id'    => $product->id,
                        'quantity'      => $missing,
                        'remaining_qty' => $missing,
                        'buy_price'     => $unitCost,
                        'subtotal'      => round($missing * $unitCost, 2),
                    ]);
                }
            }

            $activeBatches = PurchaseItem::query()
                ->inInventory()
                ->where('business_id', $product->business_id)
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->where('remaining_qty', '>', 0)
                ->get();

            $remSum = (float) $activeBatches->sum('remaining_qty');
            if ($remSum > 0) {
                $weightedCost = $activeBatches->sum(
                    fn ($b) => (float) $b->remaining_qty * (float) ($b->stock_buy_price ?? $b->buy_price)
                );
                $stock->average_cost = round($weightedCost / $remSum, 6);
            } elseif ($targetQty <= 0) {
                $stock->average_cost = 0;
            }

            $stock->quantity = $targetQty;
            $stock->is_stock_correct = true;
            $stock->stock_checked_at = now();
            $stock->stock_checked_by = $this->user()?->id;
            $stock->save();

            $latestMovement = StockMovement::where('business_id', $product->business_id)
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->latest('created_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $historyBefore = $latestMovement ? round((float) $latestMovement->after_quantity, 3) : 0.0;
            $diff = round($targetQty - $historyBefore, 3);
            $unitCost = (float) ($stock->average_cost ?: $product->buy_price ?: 0);
            $valueChange = round($accounting->value($product->business_id, $branchId, $product->id) - $beforeValue, 2);

            if (abs($diff) > 0.0005 || (!$latestMovement && $targetQty > 0.0005) || abs($beforeQty - $targetQty) > 0.0005 || $valueChange != 0) {
                $moveQty = abs($diff) > 0.0005 ? abs($diff) : abs($targetQty - $beforeQty);
                $movement = StockMovement::create([
                    'business_id'     => $product->business_id,
                    'branch_id'       => $branchId,
                    'product_id'      => $product->id,
                    'type'            => $diff >= 0 ? 'adjustment_add' : 'adjustment_reduce',
                    'reference_type'  => ProductStock::class,
                    'reference_id'    => $stock->id,
                    'quantity'        => $moveQty,
                    'before_quantity' => $historyBefore,
                    'after_quantity'  => $targetQty,
                    'unit_cost'       => $unitCost,
                    'total_cost'      => round($moveQty * $unitCost, 2),
                    'note'            => '[Reconciliation] ' . trim($reason),
                    'created_by'      => $this->user()?->id ?? $product->created_by,
                ]);
                $accounting->movement($this->user(), $movement, $valueChange);
            }

            $this->assertBatchBalance($stock);
            $this->assertHistoryBalance($stock);

            return $stock->fresh();
        });
    }

    public function assertBatchBalance(ProductStock $stock): void
    {
        $batchQuantity = $this->batchQuantity($stock);
        // A configured negative-stock sale has no physical batch for its deficit.
        if (abs($batchQuantity - max(0, (float) $stock->quantity)) > 0.0005) {
            throw ValidationException::withMessages(['stock' => 'Stock and batches disagree for product #'.$stock->product_id.'. Verify the physical stock and reconcile it before continuing.']);
        }
    }

    private function batchQuantity(ProductStock $stock): float
    {
        // Match the locked stock's current read in SQL without hydrating Eloquent models.
        return (float) PurchaseItem::query()->inInventory()
            ->where('business_id', $stock->business_id)->where('branch_id', $stock->branch_id)
            ->where('product_id', $stock->product_id)
            ->lockForUpdate()->sum('remaining_qty');
    }

    private function assertHistoryBalance(ProductStock $stock): void
    {
        $latest = StockMovement::where('business_id', $stock->business_id)
            ->where('branch_id', $stock->branch_id)->where('product_id', $stock->product_id)
            ->latest('created_at')->orderByDesc('id')->lockForUpdate()->first();
        if (($latest && abs((float) $latest->after_quantity - (float) $stock->quantity) > 0.0005)
            || (!$latest && abs((float) $stock->quantity) > 0.0005)) {
            throw ValidationException::withMessages(['stock' => 'Stock and history disagree for product #'.$stock->product_id.'. A verified stock reconciliation is required.']);
        }
    }
}
