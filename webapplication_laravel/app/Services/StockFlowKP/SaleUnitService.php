<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

class SaleUnitService
{
    public function normalize(Product $product, array $item, string $field): array
    {
        $unitId = $item['unit_id'] ?? $product->unit_id;
        $factor = 1.0;
        $unit = $product->unit;
        if ($unitId && (int) $unitId !== (int) $product->unit_id) {
            if ((int) $unitId !== (int) $product->purchase_unit_id || (float) $product->purchase_unit_factor <= 0) {
                throw ValidationException::withMessages(["$field.unit_id" => 'Invalid sale unit for this product.']);
            }
            $factor = (float) $product->purchase_unit_factor;
            $unit = $product->purchaseUnit;
        }

        $inputQuantity = (float) ($item['quantity'] ?? 0);
        // Validate both the entered amount and the resulting stock amount.
        $product->validateQuantity($inputQuantity, "$field.quantity");
        $quantity = $inputQuantity * $factor;
        $product->validateQuantity($quantity, "$field.quantity");
        $defaultPrice = $factor !== 1.0 || (int) $unitId !== (int) $product->unit_id
            ? $product->purchase_unit_sell_price
            : $product->sell_price;
        if (($item['price'] ?? $defaultPrice) === null) {
            throw ValidationException::withMessages(["$field.price" => 'Enter a selling price for this unit.']);
        }
        $inputPrice = (float) ($item['price'] ?? $defaultPrice);
        if (!is_finite($inputPrice) || $inputPrice < 0) {
            throw ValidationException::withMessages(["$field.price" => 'Price must be zero or greater.']);
        }

        return array_merge($item, [
            'quantity' => round($quantity, 3),
            'price' => round($inputPrice / $factor, 6),
            'subtotal' => round($inputQuantity * $inputPrice, 2),
            'input_unit_name' => $unit?->short_name ?: $unit?->name,
            'input_quantity' => $inputQuantity,
            'input_price' => $inputPrice,
            'conversion_factor' => $factor,
        ]);
    }
}
