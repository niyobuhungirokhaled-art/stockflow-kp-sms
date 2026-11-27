<?php

namespace App\Services\StockFlowKP;

use App\Models\SaleItem;
use Illuminate\Validation\ValidationException;

class ReturnUnitService
{
    public function options(SaleItem $item): array
    {
        $product = $item->product;
        $options = ['base' => [
            'name' => $product->unit?->name ?: $product->unit?->short_name ?: 'Unit',
            'factor' => 1,
        ]];
        // Preserve the conversion used for this sale if the product was later edited.
        if ((float) $item->conversion_factor > 1 && $item->input_unit_name) {
            $options['package'] = ['name' => $item->input_unit_name, 'factor' => (float) $item->conversion_factor];
        } elseif ($product->purchase_unit_id && $product->purchase_unit_id != $product->unit_id && (float) $product->purchase_unit_factor > 0) {
            $options['package'] = [
                'name' => $product->purchaseUnit?->name ?: $product->purchaseUnit?->short_name ?: 'Package',
                'factor' => (float) $product->purchase_unit_factor,
            ];
        }

        return $options;
    }

    public function toBase(SaleItem $item, float $quantity, string $unit): float
    {
        $options = $this->options($item);
        if (!isset($options[$unit])) {
            throw ValidationException::withMessages(['items' => 'Invalid return unit for this sale item.']);
        }
        $baseQuantity = $quantity * $options[$unit]['factor'];
        $item->product->validateQuantity($baseQuantity, 'items');

        return round($baseQuantity, 3);
    }
}
