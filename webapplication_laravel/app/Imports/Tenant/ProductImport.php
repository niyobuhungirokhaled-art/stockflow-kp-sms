<?php

namespace App\Imports\Tenant;

use App\Models\Product;
use App\Models\Category;
use App\Models\Unit;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\ProductStock;
use App\Services\StockFlowKP\PurchaseService;
use App\Services\StockFlowKP\StockService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Row;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProductImport implements OnEachRow, WithHeadingRow, SkipsEmptyRows
{
    protected $business_id;
    protected $branch_id;
    protected $purchaseService;
    protected $stockService;
    protected $purchase;
    protected int $createdCount = 0;
    protected int $updatedCount = 0;
    protected int $skippedCount = 0;
    protected array $skipReasons = [];
    protected array $skippedRows = [];
    protected $progressCallback = null;

    public function onProgress(callable $callback): void
    {
        $this->progressCallback = $callback;
    }

    protected function reportProgress(): void
    {
        if ($this->progressCallback) {
            ($this->progressCallback)([
                'created' => $this->createdCount,
                'updated' => $this->updatedCount,
                'skipped' => $this->skippedCount,
            ]);
        }
    }

    public function __construct($branch_id = null, PurchaseService $purchaseService = null, StockService $stockService = null)
    {
        $this->business_id = Auth::user()->business_id;
        $this->branch_id = $branch_id ?? session('active_branch_id');
        $this->purchaseService = $purchaseService ?? app(PurchaseService::class);
        $this->stockService = $stockService ?? app(StockService::class);
    }

    public function onRow(Row $row)
    {
        $rowData = $this->normalizeRow($row->toArray());
        $productId = $rowData['product_id'] ?? $rowData['id'] ?? null;

        if ($productId) {
            $existingProduct = Product::query()
                ->where('business_id', $this->business_id)
                ->where('id', (int) $productId)
                ->exists();

            if ($existingProduct) {
                $this->updateExistingProduct((int) $productId, $rowData, $row->getIndex());
                return;
            }

            Log::info('ProductImport: Product ID not found; creating a new product', [
                'product_id' => $productId,
                'name' => $rowData['name'] ?? null,
            ]);
        }

        if (empty($rowData['name'])) {
            $reason = $productId
                ? 'Product ID was not found and product name is missing, so a new product cannot be created.'
                : 'Product name is missing, so a new product cannot be created.';
            $this->skipRow($reason, $rowData, $row->getIndex());
            Log::warning('ProductImport: Skipping row - empty product name', ['row' => $rowData]);
            return;
        }

        DB::transaction(function () use ($rowData) {
            app(\App\Services\Tenant\Accounting\StockCorrectionJournalService::class)->lockBusiness(Auth::user());
            $barcode = filled($rowData['barcode'] ?? null) ? trim($rowData['barcode']) : null;

            // Imported rows must always create new products, so duplicate barcodes get replaced.
            if ($barcode) {
                $existing = Product::where('barcode', $barcode)->exists();

                if ($existing) {
                    Log::info('ProductImport: Barcode conflict detected, generating unique one: ' . ($rowData['name'] ?? 'N/A'), ['original_barcode' => $barcode]);
                    $barcode = $this->generateUniqueBarcode();
                }
            } else {
                $barcode = $this->generateUniqueBarcode();
            }

            $category = $this->getOrCreateCategory($rowData['category'] ?? 'Uncategorized');
            $unit = $this->getOrCreateUnit($rowData['unit'] ?? 'Unit');
            $sku = $this->resolveUniqueSku($rowData['sku'] ?? null, $rowData['name']);

            // Unit-related settings (Package/Purchase Unit, Conversion Factor, Package Price, Decimal)
            $purchaseUnit = null;
            if (filled($rowData['purchase_unit'] ?? null)) {
                $purchaseUnit = $this->getOrCreateUnit(trim($rowData['purchase_unit']));
            }

            $purchaseUnitFactor = 1.0;
            if (filled($rowData['purchase_unit_factor'] ?? null)) {
                $purchaseUnitFactor = max(0.000001, $this->parseDecimal($rowData['purchase_unit_factor']));
            }

            $purchaseUnitSellPrice = null;
            if (filled($rowData['purchase_unit_sell_price'] ?? null)) {
                $purchaseUnitSellPrice = $this->parseDecimal($rowData['purchase_unit_sell_price']);
            }

            $allowsDecimal = true;
            if (isset($rowData['allows_decimal']) && $rowData['allows_decimal'] !== null && $rowData['allows_decimal'] !== '') {
                $allowsDecimal = $this->parseBoolean($rowData['allows_decimal']);
            }

            $buyPrice = $this->parseDecimal($rowData['buy_price'] ?? 0);
            $sellPrice = $this->parseDecimal($rowData['sell_price'] ?? 0);
            $wholesalePrice = filled($rowData['wholesale_price'] ?? null)
                ? $this->parseDecimal($rowData['wholesale_price'])
                : $sellPrice;
            $alertLevel = filled($rowData['alert_level'] ?? null)
                ? $this->parseDecimal($rowData['alert_level'])
                : 5;

            $product = $this->createProductWithUniqueIdentifiers([
                'business_id' => $this->business_id,
                'branch_id' => $this->branch_id,
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'purchase_unit_id' => $purchaseUnit?->id,
                'purchase_unit_factor' => $purchaseUnitFactor,
                'purchase_unit_sell_price' => $purchaseUnitSellPrice,
                'allows_decimal' => $allowsDecimal,
                'name' => $rowData['name'],
                'slug' => Str::slug($rowData['name']) . '-' . Str::random(5),
                'sku' => $sku,
                'barcode' => $barcode,
                'buy_price' => $buyPrice,
                'sell_price' => $sellPrice,
                'wholesale_price' => $wholesalePrice,
                'stock_alert_level' => $alertLevel,
                'description' => $rowData['description'] ?? null,
                'status' => 'active',
                'is_service' => $this->parseBoolean($rowData['is_service'] ?? 'no'),
            ]);
            $this->createdCount++;
            $this->reportProgress();

            $rawQuantity = $this->parseDecimal($rowData['quantity'] ?? 0);
            $quantityUnit = strtolower(trim((string) ($rowData['quantity_unit'] ?? 'base')));

            // If quantity was entered in purchase/package units, convert to base units
            if (in_array($quantityUnit, ['purchase', 'package', 'kifurushi', 'box', 'carton', 'bundle', 'sack']) && $purchaseUnitFactor > 0) {
                $quantity = $rawQuantity * $purchaseUnitFactor;
            } else {
                $quantity = $rawQuantity;
            }

            if ($quantity > 0 && !$product->is_service) {
                $this->ensureImportPurchase();
                $subtotal = $quantity * $buyPrice;

                PurchaseItem::create([
                    'purchase_id' => $this->purchase->id,
                    'product_id' => $product->id,
                    'business_id' => $this->business_id,
                    'branch_id' => $this->branch_id,
                    'quantity' => $quantity,
                    'remaining_qty' => $quantity,
                    'buy_price' => $buyPrice,
                    'sell_price' => $product->sell_price,
                    'subtotal' => $subtotal,
                ]);

                $this->stockService->addStock(
                    product: $product,
                    quantity: $quantity,
                    cost: $buyPrice,
                    type: 'purchase',
                    referenceType: Purchase::class,
                    referenceId: $this->purchase->id,
                    note: 'Stock from Excel import',
                    branchId: $this->branch_id
                );

                // Update purchase totals
                $this->purchase->increment('subtotal', $subtotal);
                $this->purchase->increment('total', $subtotal);
                $this->purchase->increment('paid_amount', $subtotal);
            }
        });
    }

    protected function normalizeRow(array $rowData): array
    {
        foreach ([
            'name' => ['product_name', 'product', 'item_name', 'item', 'bidhaa', 'jina', 'productname'],
            'category' => ['category_name', 'product_category', 'aina'],
            'unit' => ['unit_name', 'uom', 'measure', 'kipimo', 'base_unit', 'stock_unit', 'selling_unit'],
            'purchase_unit' => ['package_unit', 'buying_unit', 'kifurushi', 'unit_ya_manunuzi', 'packaging_unit', 'purchase_unit_name', 'purchase_uom'],
            'purchase_unit_factor' => ['units_in_package', 'conversion_factor', 'factor', 'package_size', 'idadi_kwa_kifurushi', 'pieces_per_box', 'pieces_per_package', 'idadi_kwenye_kifurushi'],
            'purchase_unit_sell_price' => ['package_sell_price', 'package_price', 'bei_ya_kifurushi', 'box_sell_price'],
            'allows_decimal' => ['decimal', 'allow_decimal', 'inaruhusu_desimali', 'accepts_decimal'],
            'buy_price' => ['buying_price', 'purchase_price', 'cost_price', 'cost', 'bei_ya_kununua'],
            'sell_price' => ['selling_price', 'sale_price', 'price', 'retail_price', 'bei_ya_kuuza'],
            'wholesale_price' => ['whole_sale_price', 'whole_sale', 'wholesale', 'bei_ya_jumla'],
            'quantity' => ['qty', 'stock', 'stock_qty', 'opening_stock', 'stock_quantity', 'idadi', 'idadi_ya_stock'],
            'quantity_unit' => ['qty_unit', 'stock_unit_type', 'kipimo_cha_idadi', 'unit_type'],
            'alert_level' => ['stock_alert_level', 'reorder_level', 'minimum_stock'],
            'product_id' => ['id', 'productid', 'product id', 'product_no'],
            'is_service' => ['service', 'huduma'],
        ] as $canonical => $aliases) {
            if (filled($rowData[$canonical] ?? null)) {
                continue;
            }

            foreach ($aliases as $alias) {
                if (filled($rowData[$alias] ?? null)) {
                    $rowData[$canonical] = $rowData[$alias];
                    break;
                }
            }
        }

        if (filled($rowData['name'] ?? null)) {
            $rowData['name'] = trim((string) $rowData['name']);
        }

        return $rowData;
    }

    protected function updateExistingProduct(int $productId, array $rowData, int $rowNumber): void
    {
        DB::transaction(function () use ($productId, $rowData, $rowNumber) {
            app(\App\Services\Tenant\Accounting\StockCorrectionJournalService::class)->lockBusiness(Auth::user());
            $product = Product::query()
                ->where('business_id', $this->business_id)
                ->where('id', $productId)
                ->lockForUpdate()
                ->first();

            if (! $product) {
                $this->skipRow('Product ID was not found while importing.', $rowData, $rowNumber);
                Log::warning('ProductImport: Skipping update row - product ID not found for business', [
                    'product_id' => $productId,
                    'row' => $rowData,
                ]);
                return;
            }

            $stockStatus = null;
            if (Auth::user()->isBusinessOwner() && filled($rowData['stock_status'] ?? null)) {
                $status = strtolower(trim((string) $rowData['stock_status']));
                if (! in_array($status, ['correct', 'not correct'], true)) {
                    $this->skipRow('Stock Status must be Correct or Not Correct.', $rowData, $rowNumber);
                    return;
                }
                $stockStatus = $status === 'correct';
            }

            $updates = [];

            if (filled($rowData['name'] ?? null)) {
                $updates['name'] = trim((string) $rowData['name']);
                $updates['slug'] = Str::slug($updates['name']) . '-' . Str::random(5);
            }

            if (filled($rowData['category'] ?? null)) {
                $updates['category_id'] = $this->getOrCreateCategory($rowData['category'])->id;
            }

            if (filled($rowData['unit'] ?? null)) {
                $updates['unit_id'] = $this->getOrCreateUnit($rowData['unit'])->id;
            }

            if (filled($rowData['purchase_unit'] ?? null)) {
                $updates['purchase_unit_id'] = $this->getOrCreateUnit(trim($rowData['purchase_unit']))->id;
            }

            if (filled($rowData['purchase_unit_factor'] ?? null)) {
                $updates['purchase_unit_factor'] = max(0.000001, $this->parseDecimal($rowData['purchase_unit_factor']));
            }

            if (array_key_exists('purchase_unit_sell_price', $rowData)) {
                $updates['purchase_unit_sell_price'] = filled($rowData['purchase_unit_sell_price'] ?? null) 
                    ? $this->parseDecimal($rowData['purchase_unit_sell_price']) 
                    : null;
            }

            if (array_key_exists('allows_decimal', $rowData) && $rowData['allows_decimal'] !== null && $rowData['allows_decimal'] !== '') {
                $updates['allows_decimal'] = $this->parseBoolean($rowData['allows_decimal']);
            }

            if (array_key_exists('sku', $rowData)) {
                $updates['sku'] = $this->resolveUniqueSkuForUpdate($rowData['sku'] ?? null, $product);
            }

            if (array_key_exists('barcode', $rowData)) {
                $updates['barcode'] = $this->resolveUniqueBarcodeForUpdate($rowData['barcode'] ?? null, $product);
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
                $updates['description'] = filled($rowData['description'] ?? null) ? trim((string) $rowData['description']) : null;
            }

            if (array_key_exists('is_service', $rowData) && $rowData['is_service'] !== null && $rowData['is_service'] !== '') {
                $updates['is_service'] = $this->parseBoolean($rowData['is_service']);
            }

            if ($updates) {
                $product->update($updates);
            }

            if (array_key_exists('quantity', $rowData) && $rowData['quantity'] !== null && $rowData['quantity'] !== '') {
                $rawQty = $this->parseDecimal($rowData['quantity']);
                $factor = $updates['purchase_unit_factor'] ?? $product->purchase_unit_factor ?? 1.0;
                $quantityUnit = strtolower(trim((string) ($rowData['quantity_unit'] ?? 'base')));

                if (in_array($quantityUnit, ['purchase', 'package', 'kifurushi', 'box', 'carton', 'bundle', 'sack']) && $factor > 0) {
                    $qtyToSet = $rawQty * $factor;
                } else {
                    $qtyToSet = $rawQty;
                }

                $this->setBranchStock($product->fresh(), $qtyToSet);
            }

            if ($stockStatus !== null) {
                $this->stockService->getOrCreateStock($product->id, $this->branch_id, $this->business_id)->update([
                    'is_stock_correct' => $stockStatus,
                    'stock_checked_at' => now(),
                    'stock_checked_by' => Auth::id(),
                ]);
            }

            $this->updatedCount++;
            $this->reportProgress();
        });
    }

    protected function setBranchStock(Product $product, float $quantity): void
    {
        Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
        $stock = $this->stockService->getOrCreateStock($product->id, $this->branch_id, $this->business_id);
        $stock = ProductStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
        $before = (float) $stock->quantity;
        $after = max(0, $quantity);

        if (abs($before - $after) < 0.0001) {
            return;
        }

        if ($after > $before) {
            $this->stockService->addStock(
                product: $product, quantity: $after - $before, cost: (float) $product->buy_price,
                type: 'adjustment_add', note: 'Stock count correction from product Excel import', branchId: $this->branch_id
            );
        } else {
            $this->stockService->reduceStock(
                product: $product, quantity: $before - $after, type: 'adjustment_reduce',
                note: 'Stock count correction from product Excel import', branchId: $this->branch_id
            );
        }
    }

    protected function createProductWithUniqueIdentifiers(array $attributes): Product
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return Product::create($attributes);
            } catch (QueryException $e) {
                if (! $this->isDuplicateIdentifierException($e)) {
                    throw $e;
                }

                Log::info('ProductImport: Duplicate SKU/barcode caught during create, retrying with generated identifiers.', [
                    'name' => $attributes['name'] ?? null,
                    'sku' => $attributes['sku'] ?? null,
                    'barcode' => $attributes['barcode'] ?? null,
                    'attempt' => $attempt + 1,
                ]);

                $attributes['sku'] = $this->generateSku($attributes['name'] ?? 'SKU');
                $attributes['barcode'] = $this->generateUniqueBarcode();
            }
        }

        return Product::create($attributes);
    }

    protected function isDuplicateIdentifierException(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());

        return (str_contains($message, 'duplicate') || str_contains($message, 'unique constraint'))
            && (str_contains($message, 'sku') || str_contains($message, 'barcode'));
    }

    public function getCreatedCount(): int
    {
        return $this->createdCount;
    }

    public function getUpdatedCount(): int
    {
        return $this->updatedCount;
    }

    public function getSkippedCount(): int
    {
        return $this->skippedCount;
    }

    public function getSkipReasons(): array
    {
        return $this->skipReasons;
    }

    public function getSkippedRows(): array
    {
        return $this->skippedRows;
    }

    public function getSkipReasonSummary(): string
    {
        if (empty($this->skipReasons)) {
            return '';
        }

        return collect($this->skipReasons)
            ->map(fn ($count, $reason) => "{$reason}: {$count}")
            ->implode(', ');
    }

    protected function skipRow(string $reason, array $rowData = [], ?int $rowNumber = null): void
    {
        $this->skippedCount++;
        $this->reportProgress();
        $this->skipReasons[$reason] = ($this->skipReasons[$reason] ?? 0) + 1;
        $this->skippedRows[] = [
            'row' => $rowNumber,
            'product_id' => $rowData['product_id'] ?? $rowData['id'] ?? null,
            'name' => $rowData['name'] ?? null,
            'reason' => $reason,
        ];
    }

    protected function ensureImportPurchase(): void
    {
        if ($this->purchase) {
            return;
        }

        $this->purchase = Purchase::create([
            'business_id' => $this->business_id,
            'branch_id' => $this->branch_id,
            'purchase_no' => 'IMP-' . strtoupper(Str::random(8)),
            'purchase_date' => now(),
            'subtotal' => 0,
            'discount' => 0,
            'tax' => 0,
            'total' => 0,
            'paid_amount' => 0,
            'due_amount' => 0,
            'status' => 'paid',
            'note' => 'Automatic purchase from Excel import',
            'created_by' => Auth::id(),
        ]);
    }

    protected function parseBoolean($value)
    {
        if (is_bool($value)) return $value;
        $value = strtolower(trim($value));
        return in_array($value, ['yes', '1', 'true', 'y']);
    }

    protected function getOrCreateCategory($name)
    {
        if (empty($name)) $name = 'Uncategorized';
        return Category::firstOrCreate(
            ['business_id' => $this->business_id, 'name' => $name],
            ['status' => 'active']
        );
    }

    protected function getOrCreateUnit($name)
    {
        if (empty($name)) $name = 'Unit';
        return Unit::firstOrCreate(
            ['business_id' => $this->business_id, 'name' => $name],
            ['short_name' => substr($name, 0, 5)]
        );
    }

    protected function resolveUniqueSku($sku, $name)
    {
        $sku = filled($sku) ? trim($sku) : null;

        if ($sku && ! Product::where('sku', $sku)->exists()) {
            return $sku;
        }

        if ($sku) {
            Log::info('ProductImport: SKU conflict detected, generating unique one: ' . $name, ['original_sku' => $sku]);
        }

        return $this->generateSku($name);
    }

    protected function resolveUniqueSkuForUpdate($sku, Product $product): ?string
    {
        $sku = filled($sku) ? trim((string) $sku) : null;

        if (! $sku) {
            return $product->sku ?: $this->generateSku($product->name);
        }

        $exists = Product::where('sku', $sku)->where('id', '!=', $product->id)->exists();

        return $exists ? $this->generateSku($product->name) : $sku;
    }

    protected function resolveUniqueBarcodeForUpdate($barcode, Product $product): ?string
    {
        $barcode = filled($barcode) ? trim((string) $barcode) : null;

        if (! $barcode) {
            return $product->barcode;
        }

        $exists = Product::where('barcode', $barcode)->where('id', '!=', $product->id)->exists();

        return $exists ? $this->generateUniqueBarcode() : $barcode;
    }

    protected function parseDecimal($value): float
    {
        return (float) str_replace(',', '', trim((string) $value));
    }

    protected function generateSku($name)
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 3)) ?: 'SKU';

        do {
            $sku = $prefix . '-' . strtoupper(Str::random(6));
        } while (Product::where('sku', $sku)->exists());

        return $sku;
    }

    protected function generateUniqueBarcode()
    {
        do {
            $barcode = Str::random(12);
        } while (Product::where('barcode', $barcode)->exists());

        return $barcode;
    }
}
