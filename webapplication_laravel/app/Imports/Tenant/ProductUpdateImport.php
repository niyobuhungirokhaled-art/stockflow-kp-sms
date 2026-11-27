<?php

namespace App\Imports\Tenant;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Services\StockFlowKP\StockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;

class ProductUpdateImport implements OnEachRow, WithHeadingRow, SkipsEmptyRows
{
    protected int $businessId;
    protected int $updatedCount = 0;
    protected int $skippedCount = 0;

    public function __construct(
        protected int $branchId,
        protected StockService $stockService
    ) {
        $this->businessId = Auth::user()->business_id;
    }

    public function onRow(Row $row)
    {
        $rowData = $row->toArray();
        $productId = $rowData['product_id'] ?? $rowData['id'] ?? null;

        if (! $productId) {
            $this->skippedCount++;
            Log::warning('ProductUpdateImport: Skipping row without product ID', ['row' => $rowData]);
            return;
        }

        DB::transaction(function () use ($rowData, $productId) {
            app(\App\Services\Tenant\Accounting\StockCorrectionJournalService::class)->lockBusiness(auth()->user());
            $product = Product::query()
                ->where('business_id', $this->businessId)
                ->where('id', $productId)
                ->lockForUpdate()
                ->first();

            if (! $product) {
                $this->skippedCount++;
                Log::warning('ProductUpdateImport: Product ID not found for business', ['product_id' => $productId]);
                return;
            }

            $updates = [];

            if (filled($rowData['name'] ?? null)) {
                $updates['name'] = trim($rowData['name']);
                $updates['slug'] = Str::slug($updates['name']) . '-' . Str::random(5);
            }

            if (array_key_exists('category', $rowData) && filled($rowData['category'])) {
                $updates['category_id'] = $this->getOrCreateCategory($rowData['category'])->id;
            }

            if (array_key_exists('unit', $rowData) && filled($rowData['unit'])) {
                $updates['unit_id'] = $this->getOrCreateUnit($rowData['unit'])->id;
            }

            if (array_key_exists('purchase_unit', $rowData) && filled($rowData['purchase_unit'])) {
                $updates['purchase_unit_id'] = $this->getOrCreateUnit(trim($rowData['purchase_unit']))->id;
            }

            if (array_key_exists('purchase_unit_factor', $rowData) && filled($rowData['purchase_unit_factor'])) {
                $updates['purchase_unit_factor'] = max(0.000001, $this->parseDecimal($rowData['purchase_unit_factor']));
            } elseif (array_key_exists('units_in_package', $rowData) && filled($rowData['units_in_package'])) {
                $updates['purchase_unit_factor'] = max(0.000001, $this->parseDecimal($rowData['units_in_package']));
            }

            if (array_key_exists('purchase_unit_sell_price', $rowData)) {
                $updates['purchase_unit_sell_price'] = filled($rowData['purchase_unit_sell_price']) 
                    ? $this->parseDecimal($rowData['purchase_unit_sell_price']) 
                    : null;
            } elseif (array_key_exists('package_sell_price', $rowData)) {
                $updates['purchase_unit_sell_price'] = filled($rowData['package_sell_price']) 
                    ? $this->parseDecimal($rowData['package_sell_price']) 
                    : null;
            }

            if (array_key_exists('allows_decimal', $rowData) && $rowData['allows_decimal'] !== null && $rowData['allows_decimal'] !== '') {
                $updates['allows_decimal'] = $this->parseBoolean($rowData['allows_decimal']);
            }

            if (array_key_exists('sku', $rowData)) {
                $updates['sku'] = $this->resolveUniqueSku($rowData['sku'] ?? null, $product);
            }

            if (array_key_exists('barcode', $rowData)) {
                $updates['barcode'] = $this->resolveUniqueBarcode($rowData['barcode'] ?? null, $product);
            }

            foreach ([
                'buy_price' => 'buy_price',
                'sell_price' => 'sell_price',
                'wholesale_price' => 'wholesale_price',
                'alert_level' => 'stock_alert_level',
            ] as $column => $field) {
                if (array_key_exists($column, $rowData) && $rowData[$column] !== null && $rowData[$column] !== '') {
                    $updates[$field] = $this->parseDecimal($rowData[$column]);
                }
            }

            if (array_key_exists('description', $rowData)) {
                $updates['description'] = filled($rowData['description'] ?? null) ? trim($rowData['description']) : null;
            }

            if (array_key_exists('is_service', $rowData) && $rowData['is_service'] !== null && $rowData['is_service'] !== '') {
                $updates['is_service'] = $this->parseBoolean($rowData['is_service']);
            }

            if ($updates) {
                $product->update($updates);
            }

            if (array_key_exists('quantity', $rowData) && $rowData['quantity'] !== null && $rowData['quantity'] !== '') {
                $this->setBranchStock($product->fresh(), $this->parseDecimal($rowData['quantity']));
            }

            $this->updatedCount++;
        });
    }

    public function getUpdatedCount(): int
    {
        return $this->updatedCount;
    }

    public function getSkippedCount(): int
    {
        return $this->skippedCount;
    }

    protected function setBranchStock(Product $product, float $quantity): void
    {
        Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
        $stock = $this->stockService->getOrCreateStock($product->id, $this->branchId, $this->businessId);
        $before = (float) $stock->quantity;
        $after = max(0, $quantity);

        if (abs($before - $after) < 0.0001) {
            return;
        }

        if ($after > $before) {
            $this->stockService->addStock(
                product: $product, quantity: $after - $before, cost: (float) $product->buy_price,
                type: 'adjustment_add', note: 'Stock count correction from product Excel update', branchId: $this->branchId
            );
        } else {
            $this->stockService->reduceStock(
                product: $product, quantity: $before - $after, type: 'adjustment_reduce',
                note: 'Stock count correction from product Excel update', branchId: $this->branchId
            );
        }
    }

    protected function getOrCreateCategory($name)
    {
        return Category::firstOrCreate(
            ['business_id' => $this->businessId, 'name' => trim($name)],
            ['status' => 'active']
        );
    }

    protected function getOrCreateUnit($name)
    {
        $name = trim($name);

        return Unit::firstOrCreate(
            ['business_id' => $this->businessId, 'name' => $name],
            ['short_name' => substr($name, 0, 5)]
        );
    }

    protected function resolveUniqueSku($sku, Product $product): ?string
    {
        $sku = filled($sku) ? trim($sku) : null;

        if (! $sku) {
            return $product->sku ?: $this->generateSku($product->name);
        }

        $exists = Product::where('sku', $sku)->where('id', '!=', $product->id)->exists();

        return $exists ? $this->generateSku($product->name) : $sku;
    }

    protected function resolveUniqueBarcode($barcode, Product $product): ?string
    {
        $barcode = filled($barcode) ? trim($barcode) : null;

        if (! $barcode) {
            return $product->barcode;
        }

        $exists = Product::where('barcode', $barcode)->where('id', '!=', $product->id)->exists();

        return $exists ? $this->generateUniqueBarcode() : $barcode;
    }

    protected function generateSku($name): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 3)) ?: 'SKU';

        do {
            $sku = $prefix . '-' . strtoupper(Str::random(6));
        } while (Product::where('sku', $sku)->exists());

        return $sku;
    }

    protected function generateUniqueBarcode(): string
    {
        do {
            $barcode = Str::random(12);
        } while (Product::where('barcode', $barcode)->exists());

        return $barcode;
    }

    protected function parseBoolean($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['yes', '1', 'true', 'y'], true);
    }

    protected function parseDecimal($value): float
    {
        return (float) str_replace(',', '', trim((string) $value));
    }
}
