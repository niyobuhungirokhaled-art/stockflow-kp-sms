<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductUnitSettings
{
    public static function rules(int $businessId): array
    {
        return [
            'purchase_unit_id' => ['nullable', 'required_with:purchase_unit_sell_price', 'different:unit_id', Rule::exists('units', 'id')->where('business_id', $businessId)],
            'purchase_unit_factor' => ['nullable', 'required_with:purchase_unit_id', 'numeric', 'gt:0', 'decimal:0,6'],
            'purchase_unit_sell_price' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'allows_decimal' => ['sometimes', 'boolean'],
            'initial_stock_unit' => ['nullable', Rule::in(['base', 'purchase'])],
            'add_stock_unit' => ['nullable', Rule::in(['base', 'purchase'])],
            'stock_alert_level_unit' => ['nullable', Rule::in(['base', 'purchase'])],
        ];
    }

    public static function prepare(array $data, ?Product $product = null): array
    {
        if ($product && empty($data['unit_id'])) {
            $data['unit_id'] = $product->unit_id;
        }
        $data['allows_decimal'] = (bool) ($data['allows_decimal'] ?? $product?->allows_decimal ?? true);
        $data['purchase_unit_id'] = !empty($data['purchase_unit_id']) ? $data['purchase_unit_id'] : null;
        $data['purchase_unit_factor'] = $data['purchase_unit_id'] ? ($data['purchase_unit_factor'] ?? 1) : 1;
        $data['purchase_unit_sell_price'] = $data['purchase_unit_id'] ? ($data['purchase_unit_sell_price'] ?? null) : null;
        $probe = new Product($data);
        foreach (['initial_stock', 'add_stock', 'stock_alert_level'] as $field) {
            if (($data[$field . '_unit'] ?? 'base') === 'purchase') {
                if (!$data['purchase_unit_id']) {
                    throw ValidationException::withMessages([$field . '_unit' => __('product_units.select_package')]);
                }
                $data[$field] = (float) ($data[$field] ?? 0) * (float) $data['purchase_unit_factor'];
            }
            unset($data[$field . '_unit']);
            if ((float) ($data[$field] ?? 0) > 0) {
                $probe->validateQuantity((float) $data[$field], $field);
            }
        }
        if ($product && (int) $data['unit_id'] !== (int) $product->unit_id &&
            ($product->purchaseItems()->exists() || $product->stocks()->where('quantity', '!=', 0)->exists())) {
            throw ValidationException::withMessages([
                'unit_id' => 'The stock unit cannot change after stock has been recorded. Create a separate product for a different stock unit.',
            ]);
        }
        if ($product && !$data['allows_decimal']) {
            $hasFractions = $product->stocks()->get()->contains(fn ($stock) =>
                abs((float) $stock->quantity - round((float) $stock->quantity)) > 0.0000001
            );
            if ($hasFractions) {
                throw ValidationException::withMessages([
                    'allows_decimal' => 'This product has fractional stock. Keep decimal quantities enabled.',
                ]);
            }
        }
        return $data;
    }
}
