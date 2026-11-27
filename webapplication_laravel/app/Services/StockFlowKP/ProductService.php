<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService extends BaseService
{
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            return Product::create($this->prepareData($data));
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $product->update($this->prepareData($data, $product));
            return $product->fresh();
        });
    }

    protected function prepareData(array $data, ?Product $product = null): array
    {
        $name = $data['name'] ?? $product?->name;

        return [
            'business_id'       => $product?->business_id ?? $this->businessId(),
            'branch_id'         => $data['branch_id'] ?? $product?->branch_id ?? $this->branchId(),
            'category_id'       => $data['category_id'] ?? $product?->category_id,
            'unit_id'           => $data['unit_id'] ?? $product?->unit_id,
            'name'              => $name,
            'slug'              => $this->generateSlug($name, $product),
            'sku'               => $data['sku'] ?? $product?->sku,
            'barcode'           => $data['barcode'] ?? $product?->barcode,
            'buy_price'         => $data['buy_price'] ?? $product?->buy_price ?? 0,
            'sell_price'        => $data['sell_price'] ?? $product?->sell_price ?? 0,
            'wholesale_price'   => $data['wholesale_price'] ?? $product?->wholesale_price,
            'stock_alert_level' => $data['stock_alert_level'] ?? $product?->stock_alert_level ?? 0,
            'image'             => $data['image'] ?? $product?->image,
            'description'       => $data['description'] ?? $product?->description,
            'is_service'        => $data['is_service'] ?? $product?->is_service ?? false,
            'status'            => $data['status'] ?? $product?->status ?? 'active',
        ];
    }

    protected function generateSlug(string $name, ?Product $product = null): string
    {
        $baseSlug = Str::slug($name);

        if ($product && $product->name === $name) {
            return $product->slug;
        }

        return $baseSlug . '-' . uniqid();
    }
}
