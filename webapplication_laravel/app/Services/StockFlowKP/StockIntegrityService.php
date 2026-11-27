<?php

namespace App\Services\StockFlowKP;

use App\Models\PurchaseItem;
use Illuminate\Support\Facades\DB;

class StockIntegrityService
{
    /** Read-only inspection; incomplete historical data must never be guessed. */
    public function inspect(int $businessId, int $productId, int $branchId): array
    {
        // Keep the three readings in one database snapshot while sales are running.
        return DB::transaction(fn () => $this->snapshot($businessId, $productId, $branchId));
    }

    private function snapshot(int $businessId, int $productId, int $branchId): array
    {
        $scope = ['business_id' => $businessId, 'product_id' => $productId, 'branch_id' => $branchId];
        $stock = (float) DB::table('product_stocks')->where($scope)->sum('quantity');
        $batch = (float) PurchaseItem::query()->inInventory()->where($scope)->sum('remaining_qty');
        $movements = DB::table('stock_movements')->where($scope)->orderBy('created_at')->orderBy('id')->get();
        $issues = [];
        if (abs(max(0, $stock) - $batch) > 0.0005) {
            $issues[] = 'batch_balance';
        }
        $previous = null;
        foreach ($movements as $movement) {
            if ($previous !== null && abs((float) $movement->before_quantity - $previous) > 0.0005) {
                $issues[] = 'history_gap';
            }
            $previous = (float) $movement->after_quantity;
        }
        if (($previous !== null && abs($previous - $stock) > 0.0005) || ($previous === null && abs($stock) > 0.0005)) {
            $issues[] = 'history_balance';
        }
        if ($movements->isNotEmpty() && abs((float) $movements->first()->before_quantity) > 0.0005) {
            $issues[] = 'missing_opening';
        }
        return $scope + ['stock' => $stock, 'batch' => $batch, 'history' => $previous, 'issues' => array_values(array_unique($issues))];
    }
}
