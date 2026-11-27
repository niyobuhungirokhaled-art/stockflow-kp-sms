<?php

namespace App\Services\Tenant\Sales;

use App\Models\Sale;

class InvoiceSummary
{
    /** Build the current invoice without changing the original sale or return history. */
    public function build(Sale $sale): array
    {
        $items = $sale->items->map(function ($item) {
            $originalQuantity = (float) $item->quantity;
            $remaining = max(0, round($originalQuantity - (float) $item->returns->sum('quantity'), 3));

            return [
                'item' => $item,
                'quantity' => $item->displayQuantityFor($remaining),
                'subtotal' => $originalQuantity > 0
                    ? (float) $item->subtotal * $remaining / $originalQuantity
                    : 0.0,
                'remaining' => $remaining,
            ];
        })->filter(fn (array $line) => $line['remaining'] > 0)->values();

        $subtotal = $items->sum('subtotal');
        $remainingShare = (float) $sale->subtotal > 0
            ? min(1, $subtotal / (float) $sale->subtotal)
            : ($items->isEmpty() ? 0 : 1);
        $charges = (int) round((float) $sale->additional_charges * $remainingShare);
        $count = max(1, $items->count());
        $chargeBase = intdiv($charges, $count);
        $chargeRemainder = $charges % $count;

        $items = $items->map(function (array $line, int $index) use ($chargeBase, $chargeRemainder) {
            $charge = $chargeBase + ($index < abs($chargeRemainder) ? ($chargeRemainder <=> 0) : 0);
            $line['total'] = round($line['subtotal'] + $charge);
            $line['price'] = $line['quantity'] > 0
                ? round($line['total'] / $line['quantity'])
                : round($line['item']->display_price);

            return $line;
        });

        return [
            'items' => $items,
            'quantity' => $items->sum('quantity'),
            'subtotal' => round($subtotal + $charges),
            'discount' => (float) $sale->discount * $remainingShare,
            'tax' => (float) $sale->tax * $remainingShare,
        ];
    }
}
