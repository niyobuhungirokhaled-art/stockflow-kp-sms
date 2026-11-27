<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

class PurchaseUnitService
{
    /** Normalize quantities and costs to the product's stock unit, preserving input. */
    public function normalize(Product $product, array $item, string $field): array
    {
        $unitId = $item['unit_id'] ?? $product->unit_id;
        $factor = 1.0;
        if ($unitId && (int) $unitId !== (int) $product->unit_id) {
            if ((int) $unitId !== (int) $product->purchase_unit_id || (float) $product->purchase_unit_factor <= 0) {
                throw ValidationException::withMessages(["$field.unit_id" => 'Invalid purchase unit for this product.']);
            }
            $factor = (float) $product->purchase_unit_factor;
        }
        $inputQuantity = (float) ($item['quantity'] ?? 0);
        $inputPrice = (float) ($item['buy_price'] ?? 0);
        if (!is_finite($inputQuantity) || $inputQuantity <= 0 || abs($inputQuantity - round($inputQuantity, 3)) > 0.0000001) {
            throw ValidationException::withMessages(["$field.quantity" => 'Enter a positive quantity with at most 3 decimal places.']);
        }
        if (!is_finite($inputPrice) || $inputPrice < 0) {
            throw ValidationException::withMessages(["$field.buy_price" => 'Buy price must be zero or greater.']);
        }
        $quantity = $inputQuantity * $factor;
        $product->validateQuantity($quantity, "$field.quantity");

        return [
            'product_id' => $product->id,
            'quantity' => round($quantity, 3),
            'buy_price' => round($inputPrice / $factor, 6),
            'subtotal' => round($inputQuantity * $inputPrice, 2),
            'input_unit_id' => $unitId ?: null,
            'input_quantity' => $inputQuantity,
            'input_buy_price' => $inputPrice,
            'conversion_factor' => $factor,
        ];
    }
}
