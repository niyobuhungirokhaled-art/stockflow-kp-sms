<?php

namespace App\Services\StockCount;

use App\Models\Product;
use App\Models\StockCountProject;
use App\Models\StockCountTempProduct;

class ProductMatching
{
    public function candidates(StockCountProject $project, StockCountTempProduct $temp): array
    {
        $base = Product::where('business_id', $project->business_id)->where(function ($q) use ($project) {
            $q->whereNull('branch_id')->orWhere('branch_id', $project->branch_id);
        });
        // Compare normalized names in PHP in chunks: portable across SQLite/MySQL,
        // including repeated whitespace. No fuzzy name is ever auto-linked.
        $result = [];
        foreach ($base->select(['id', 'name', 'barcode', 'sku', 'unit_id'])->orderBy('id')->cursor() as $product) {
            $reasons = [];
            if ($temp->barcode !== null && $temp->barcode === $product->barcode) {
                $reasons[] = 'barcode';
            }
            if ($temp->sku !== null && $temp->sku === $product->sku) {
                $reasons[] = 'sku';
            }
            if (StockCountTempProduct::normalizeName($product->name) === $temp->normalized_name) {
                $reasons[] = 'normalized_name';
            }
            if ($reasons) {
                $result[] = ['id' => $product->id, 'name' => $product->name, 'barcode' => $product->barcode, 'sku' => $product->sku, 'unit_id' => $product->unit_id, 'reasons' => $reasons];
            }
            if (count($result) >= 50) {
                break;
            }
        }

        return $result;
    }
}
