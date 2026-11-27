<?php

namespace App\Services\Tenant;

use App\Models\Product;
use App\Services\StockFlowKP\SaleUnitService;
use Illuminate\Validation\ValidationException;

class ServiceRequestProductUnits
{
    public function options(Product $product): array
    {
        $options = [[
            'id' => $product->unit_id,
            'name' => $product->unit?->short_name ?: $product->unit?->name ?: __('service_request_edit.base_unit'),
            'factor' => 1,
            'price' => (float) ($product->sell_price ?? 0),
            'cost' => (float) ($product->buy_price ?? 0),
        ]];
        if ($product->purchase_unit_id && $product->purchase_unit_id != $product->unit_id && (float) $product->purchase_unit_factor > 0) {
            $options[] = [
                'id' => $product->purchase_unit_id,
                'name' => $product->purchaseUnit?->short_name ?: $product->purchaseUnit?->name,
                'factor' => (float) $product->purchase_unit_factor,
                'price' => $product->purchase_unit_sell_price === null ? null : (float) $product->purchase_unit_sell_price,
                'cost' => (float) ($product->buy_price ?? 0) * (float) $product->purchase_unit_factor,
            ];
        }
        return $options;
    }

    public function normalize(Product $product, array $row, string $field, ?object $existing = null): array
    {
        // Keep the factor already used by this saved material if product settings change later.
        $unitId = $row['unit_id'] ?? $product->unit_id;
        if ($existing && (int) $existing->product_id === (int) $product->id
            && (int) ($existing->input_unit_id ?? 0) === (int) $unitId
            && (float) ($existing->conversion_factor ?? 0) > 0 && (int) $unitId !== (int) $product->unit_id) {
            $product = clone $product;
            $product->purchase_unit_id = $unitId;
            $product->purchase_unit_factor = $existing->conversion_factor;
            $product->setRelation('purchaseUnit', new \App\Models\Unit(['name' => $existing->input_unit_name]));
        }
        $normalized = app(SaleUnitService::class)->normalize($product, [
            'unit_id' => $row['unit_id'] ?? $product->unit_id,
            'quantity' => $row['quantity'] ?? 0,
            'price' => $row['unit_price'] ?? null,
        ], $field);
        $factor = $normalized['conversion_factor'];
        $cost = isset($row['unit_cost']) ? (float) $row['unit_cost'] / $factor : (float) ($product->buy_price ?? 0);
        if (!is_finite($cost) || $cost < 0) {
            throw ValidationException::withMessages(["$field.unit_cost" => 'Invalid product cost.']);
        }
        return [
            'quantity' => $normalized['quantity'],
            'unit_price' => $normalized['price'],
            'unit_cost' => round($cost, 6),
            'input_unit_id' => $row['unit_id'] ?? $product->unit_id,
            'input_unit_name' => $normalized['input_unit_name'],
            'input_quantity' => $normalized['input_quantity'],
            'input_price' => $normalized['input_price'],
            'conversion_factor' => $factor,
        ];
    }
}
