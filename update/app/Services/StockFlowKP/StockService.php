<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockMovement;
use App\Services\Tenant\FIFOStockService;
use Illuminate\Support\Facades\DB;
use Exception;

class StockService extends BaseService
{
    public function __construct(
        protected FIFOStockService $fifoService
    ) {}

    public function getOrCreateStock(int $productId, ?int $branchId = null): ProductStock
    {
        return ProductStock::firstOrCreate(
            [
                'business_id' => $this->businessId(),
                'branch_id'   => $branchId ?? $this->branchId(),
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
        ?int $branchId = null
    ): ProductStock {
        return DB::transaction(function () use (
            $product,
            $quantity,
            $cost,
            $type,
            $referenceType,
            $referenceId,
            $note,
            $branchId
        ) {
            $stock = $this->getOrCreateStock($product->id, $branchId);

            $before = $stock->quantity;
            $after  = $before + $quantity;

            if ($quantity <= 0) {
                throw new Exception('Quantity lazima iwe zaidi ya sifuri.');
            }

            $newAverageCost = $stock->average_cost;

            if ($cost > 0) {
                $existingValue = $before * $stock->average_cost;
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

            StockMovement::create([
                'business_id'     => $this->businessId(),
                'branch_id'       => $branchId ?? $this->branchId(),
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
                'created_by'      => $this->user()->id,
            ]);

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
        ?int $branchId = null
    ): array { // Changed return type to array to include cost info
        return DB::transaction(function () use (
            $product,
            $quantity,
            $type,
            $referenceType,
            $referenceId,
            $note,
            $branchId
        ) {
            $stock = $this->getOrCreateStock($product->id, $branchId);

            if ($quantity <= 0) {
                throw new Exception('Quantity lazima iwe zaidi ya sifuri.');
            }

            if ($stock->quantity < $quantity && !$this->setting('allow_negative_stock', false)) {
                throw new Exception("Stock haitoshi kwa bidhaa: {$product->name}");
            }

            // FIFO Consumption
            $costInfo = $this->fifoService->consumeStock(
                $product->id,
                $quantity,
                $this->businessId(),
                $branchId ?? $this->branchId(),
                $referenceType,
                $referenceId
            );

            $before = $stock->quantity;
            $after  = $before - $quantity;

            $stock->update([
                'quantity' => $after,
            ]);

            StockMovement::create([
                'business_id'     => $this->businessId(),
                'branch_id'       => $branchId ?? $this->branchId(),
                'product_id'      => $product->id,
                'type'            => $type,
                'reference_type'  => $referenceType,
                'reference_id'    => $referenceId,
                'quantity'        => $quantity,
                'before_quantity' => $before,
                'after_quantity'  => $after,
                'unit_cost'       => $costInfo['unit_cost'],
                'total_cost'      => $costInfo['total_cost'],
                'note'            => $note,
                'created_by'      => $this->user()->id,
            ]);

            return [
                'stock' => $stock->fresh(),
                'cost'  => $costInfo['total_cost'],
                'unit_cost' => $costInfo['unit_cost']
            ];
        });
    }

    public function setOpeningStock(Product $product, float $quantity, float $cost = 0): ProductStock
    {
        return DB::transaction(function () use ($product, $quantity, $cost) {
            $stock = $this->getOrCreateStock($product->id);

            $before = $stock->quantity;
            $after  = $quantity;

            $stock->update([
                'quantity'     => $after,
                'average_cost' => $cost,
            ]);

            StockMovement::create([
                'business_id'     => $this->businessId(),
                'branch_id'       => $this->branchId(),
                'product_id'      => $product->id,
                'type'            => 'opening_stock',
                'reference_type'  => null,
                'reference_id'    => null,
                'quantity'        => $quantity,
                'before_quantity' => $before,
                'after_quantity'  => $after,
                'note'            => 'Opening stock',
                'created_by'      => $this->user()->id,
            ]);

            return $stock->fresh();
        });
    }
}
