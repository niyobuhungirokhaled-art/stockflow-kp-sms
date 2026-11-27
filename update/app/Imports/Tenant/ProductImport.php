<?php

namespace App\Imports\Tenant;

use App\Models\Product;
use App\Models\Category;
use App\Models\Unit;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Services\StockFlowKP\PurchaseService;
use App\Services\StockFlowKP\StockService;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Row;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProductImport implements OnEachRow, WithHeadingRow, SkipsEmptyRows, WithEvents
{
    protected $business_id;
    protected $branch_id;
    protected $purchaseService;
    protected $stockService;
    protected $purchase;

    public function __construct($branch_id = null, PurchaseService $purchaseService = null, StockService $stockService = null)
    {
        $this->business_id = Auth::user()->business_id;
        $this->branch_id = $branch_id ?? session('active_branch_id');
        $this->purchaseService = $purchaseService ?? app(PurchaseService::class);
        $this->stockService = $stockService ?? app(StockService::class);
    }

    public function registerEvents(): array
    {
        return [
            BeforeImport::class => function (BeforeImport $event) {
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
            },
        ];
    }

    public function onRow(Row $row)
    {
        $rowData = $row->toArray();

        if (empty($rowData['name'])) {
            Log::warning('ProductImport: Skipping row - empty product name', ['row' => $rowData]);
            return;
        }

        DB::transaction(function () use ($rowData) {
            $barcode = $rowData['barcode'] ?? null;

            // Check if product with this barcode already exists for this business
            if ($barcode) {
                $existing = Product::where('business_id', $this->business_id)
                    ->where('barcode', $barcode)
                    ->exists();

                if ($existing) {
                    Log::info('ProductImport: Barcode conflict detected, generating unique one: ' . ($rowData['name'] ?? 'N/A'), ['original_barcode' => $barcode]);
                    $barcode = $this->generateUniqueBarcode();
                }
            } else {
                $barcode = $this->generateUniqueBarcode();
            }

            $category = $this->getOrCreateCategory($rowData['category'] ?? 'Uncategorized');
            $unit = $this->getOrCreateUnit($rowData['unit'] ?? 'Unit');
            $sku = $rowData['sku'] ?? $this->generateSku($rowData['name']);

            $product = Product::updateOrCreate(
                [
                    'business_id' => $this->business_id,
                    'sku' => $sku,
                ],
                [
                    'branch_id' => $this->branch_id,
                    'category_id' => $category->id,
                    'unit_id' => $unit->id,
                    'name' => $rowData['name'],
                    'slug' => Str::slug($rowData['name']) . '-' . Str::random(5),
                    'barcode' => $barcode ?? $sku,
                    'buy_price' => $rowData['buy_price'] ?? 0,
                    'sell_price' => $rowData['sell_price'] ?? 0,
                    'wholesale_price' => $rowData['wholesale_price'] ?? $rowData['sell_price'] ?? 0,
                    'stock_alert_level' => $rowData['alert_level'] ?? 5,
                    'description' => $rowData['description'] ?? null,
                    'status' => 'active',
                    'is_service' => $this->parseBoolean($rowData['is_service'] ?? 'no'),
                ]
            );

            $quantity = (float) ($rowData['quantity'] ?? 0);
            $buyPrice = (float) ($rowData['buy_price'] ?? 0);

            if ($quantity > 0) {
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

    protected function generateSku($name)
    {
        return strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 3)) . '-' . strtoupper(Str::random(6));
    }

    protected function generateUniqueBarcode()
    {
        do {
            $barcode = Str::random(12);
        } while (Product::where('business_id', $this->business_id)->where('barcode', $barcode)->exists());

        return $barcode;
    }
}
