<?php

namespace App\Services\StockFlowKP;

use InvalidArgumentException;

class StockHistoryBalanceService
{
    /** Plan snapshot repairs only when a complete ledger agrees with both stock sources. */
    public function plan(array $movements, float $stockQuantity, float $batchQuantity): array
    {
        if (!$movements || $movements[0]->type !== 'opening_stock'
            || abs((float) $movements[0]->before_quantity) > 0.0005) {
            throw new InvalidArgumentException('History must begin with opening stock from zero.');
        }

        $incoming = ['opening_stock', 'purchase', 'adjustment_add', 'return_in', 'sale_return', 'add', 'transfer_in', 'transfer_cancel'];
        $outgoing = ['sale', 'internal_use', 'adjustment_reduce', 'waste', 'return_out', 'reduce', 'out', 'transfer_out'];
        $balance = 0.0;
        $changes = [];
        foreach ($movements as $index => $movement) {
            if (($index > 0 && $movement->type === 'opening_stock')
                || !in_array($movement->type, array_merge($incoming, $outgoing), true)
                || (float) $movement->quantity < 0) {
                throw new InvalidArgumentException('Unsupported movement; manual investigation required.');
            }
            $before = $balance;
            $balance = round($balance + (in_array($movement->type, $incoming, true) ? 1 : -1) * (float) $movement->quantity, 3);
            if (abs((float) $movement->before_quantity - $before) > 0.0005
                || abs((float) $movement->after_quantity - $balance) > 0.0005) {
                $changes[] = ['id' => $movement->id, 'before_quantity' => $before, 'after_quantity' => $balance];
            }
        }

        if (abs($balance - $stockQuantity) > 0.0005 || abs($balance - $batchQuantity) > 0.0005) {
            throw new InvalidArgumentException('Movement total, current stock and batch balance do not agree.');
        }

        return $changes;
    }
}
