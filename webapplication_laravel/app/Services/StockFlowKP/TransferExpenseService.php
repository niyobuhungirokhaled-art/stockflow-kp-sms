<?php

namespace App\Services\StockFlowKP;

use App\Models\Expense;
use App\Models\StockTransfer;

class TransferExpenseService
{
    /** Called inside the dispatch transaction so a failed transfer has no expense. */
    public function recordShippingCost(StockTransfer $transfer): void
    {
        if ((float) $transfer->shipping_cost <= 0) {
            return;
        }

        Expense::create([
            'business_id' => $transfer->business_id,
            'branch_id' => $transfer->from_branch_id,
            'title' => 'Stock transfer transport - ' . $transfer->transfer_number,
            'amount' => $transfer->shipping_cost,
            'expense_date' => $transfer->dispatched_at->toDateString(),
            'category' => 'Transport',
            'note' => 'Shipping cost for stock transfer ' . $transfer->transfer_number,
            'created_by' => $transfer->created_by,
        ]);
    }
}
