<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

class TransferUnitService
{
    /** Stock, FIFO costs and receipts always use the product's base unit. */
    public function normalize(Product $product, array $item, string $field): array
    {
        $unitId = $item['unit_id'] ?? $product->unit_id;
        $factor = 1.0;
        $unit = $product->unit;
        if ((int) $unitId !== (int) $product->unit_id) {
            if (!$product->purchase_unit_id || (int) $unitId !== (int) $product->purchase_unit_id || (float) $product->purchase_unit_factor <= 0) {
                throw ValidationException::withMessages(["$field.unit_id" => 'Invalid transfer unit for this product.']);
            }
            $factor = (float) $product->purchase_unit_factor;
            $unit = $product->purchaseUnit;
        }
        $inputQuantity = (float) $item['quantity'];
        if (!is_finite($inputQuantity) || $inputQuantity <= 0 || abs($inputQuantity - round($inputQuantity, 3)) > 0.0000001) {
            throw ValidationException::withMessages(["$field.quantity" => 'Enter a positive quantity with at most 3 decimal places.']);
        }
        $quantity = $inputQuantity * $factor;
        $product->validateQuantity($quantity, "$field.quantity");

        return [
            'quantity_sent' => round($quantity, 3),
            'input_quantity' => $inputQuantity,
            'input_unit_name' => $unit?->short_name ?: $unit?->name,
            'conversion_factor' => $factor,
        ];
    }
}
