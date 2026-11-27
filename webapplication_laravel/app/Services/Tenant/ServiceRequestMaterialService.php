<?php

namespace App\Services\Tenant;

use App\Models\{Product, ServiceRequest};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceRequestMaterialService
{
    public function update(ServiceRequest $request, int $materialId, float $quantity, bool $buyOutside, float $outsidePrice): void
    {
        DB::transaction(function () use ($request, $materialId, $quantity, $buyOutside, $outsidePrice) {
            $locked = $request->newQuery()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $locked->ensureEditable();
            if ($locked->sales()->exists()) {
                throw ValidationException::withMessages(['quantity' => __('request_materials.billed')]);
            }
            $material = DB::table('service_request_products')
                ->where('service_request_id', $locked->id)
                ->where('id', $materialId)->lockForUpdate()->first();
            abort_unless($material, 404);
            $product = Product::where('business_id', $locked->business_id)->findOrFail($material->product_id);
            $adjustment = $this->plan($product, $material, $quantity, $buyOutside, $outsidePrice);

            $query = DB::table('service_request_products')
                ->where('service_request_id', $locked->id)->where('id', $materialId);
            if ($quantity === 0.0) {
                $query->delete();
            } else {
                $values = ['quantity' => $quantity, 'updated_at' => now()];
                if (property_exists($material, 'input_quantity')) {
                    $values += [
                        'input_unit_id' => $product->unit_id,
                        'input_unit_name' => $product->unit?->short_name ?: $product->unit?->name,
                        'input_quantity' => $quantity,
                        'input_price' => $material->unit_price,
                        'conversion_factor' => 1,
                    ];
                }
                $query->update($values);
            }
            if ($adjustment['external']) {
                $external = $locked->external_materials ?? [];
                if (count($external) >= 100) {
                    throw ValidationException::withMessages(['quantity' => __('request_materials.limit')]);
                }
                $external[] = $adjustment['external'];
                $locked->update(['external_materials' => $external]);
            }
        });
    }

    public function plan(Product $product, object $material, float $quantity, bool $buyOutside, float $outsidePrice): array
    {
        if ($material->stock_deducted) {
            throw ValidationException::withMessages(['quantity' => __('request_materials.deducted')]);
        }
        if (!is_finite($quantity) || $quantity < 0 || $quantity > (float) $material->quantity) {
            throw ValidationException::withMessages(['quantity' => __('request_materials.invalid_quantity')]);
        }
        if ($quantity > 0) {
            $product->validateQuantity($quantity, 'quantity');
        }
        if (!is_finite($outsidePrice) || $outsidePrice < 0 || $outsidePrice > 1000000000) {
            throw ValidationException::withMessages(['outside_price' => __('request_materials.invalid_price')]);
        }
        $remainder = round((float) $material->quantity - $quantity, 3);
        return ['quantity' => $quantity, 'external' => $buyOutside && $remainder > 0 ? [
            'name' => mb_substr($product->name, 0, 150),
            'source' => 'external',
            'quantity' => $remainder,
            'unit_price' => $outsidePrice,
        ] : null];
    }
}
