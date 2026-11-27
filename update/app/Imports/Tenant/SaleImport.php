<?php

namespace App\Imports\Tenant;

use App\Models\Product;
use App\Models\Category;
use App\Models\Unit;
use App\Models\Sale;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\SaleItem;
use App\Services\StockFlowKP\StockService;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Row;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SaleImport implements OnEachRow, WithHeadingRow, SkipsEmptyRows
{
    protected $business_id;
    protected $branch_id;
    protected $stockService;
    public $rowCount = 0;

    public function __construct($branch_id = null, StockService $stockService = null)
    {
        $this->business_id = Auth::user()->business_id;
        $this->branch_id = $branch_id ?? session('active_branch_id');
        $this->stockService = $stockService ?? app(StockService::class);
    }

    public function getRowCount(): int
    {
        return $this->rowCount;
    }

    public function onRow(Row $row)
    {
        $rowData = $row->toArray();

        if (empty($rowData['product_name']) || empty($rowData['quantity'])) {
            return;
        }

        DB::transaction(function () use ($rowData) {
            $date = $this->parseDate($rowData['date_dd_mm_yyyy'] ?? $rowData['date_yyyy_mm_dd'] ?? $rowData['date'] ?? now());
            $quantity = (float) $rowData['quantity'];
            $buyPrice = (float) ($rowData['buying_price_per_unit'] ?? 0);
            $sellPrice = (float) ($rowData['selling_price_per_unit'] ?? 0);

            // 1. Find or create Category & Unit
            $category = $this->getOrCreateCategory($rowData['category'] ?? 'General');
            $unit = $this->getOrCreateUnit($rowData['unit'] ?? 'pcs');

            // 2. Find or Create Product
            $product = Product::firstOrCreate(
                [
                    'business_id' => $this->business_id,
                    'name' => $rowData['product_name'],
                    'branch_id' => $this->branch_id,
                ],
                [
                    'category_id' => $category->id,
                    'unit_id' => $unit->id,
                    'slug' => Str::slug($rowData['product_name']) . '-' . Str::random(5),
                    'buy_price' => $buyPrice,
                    'sell_price' => $sellPrice,
                    'status' => 'active',
                ]
            );

            // 3. Stock In (Purchase Adjustment) - This handles "iingie kama stock"
            $purchase = Purchase::create([
                'business_id' => $this->business_id,
                'branch_id' => $this->branch_id,
                'purchase_no' => 'H-PUR-' . strtoupper(Str::random(8)),
                'purchase_date' => $date,
                'subtotal' => $quantity * $buyPrice,
                'total' => $quantity * $buyPrice,
                'paid_amount' => $quantity * $buyPrice,
                'status' => 'paid',
                'note' => 'Historical stock entry for imported sale',
                'created_by' => Auth::id(),
            ]);

            PurchaseItem::create([
                'purchase_id' => $purchase->id,
                'product_id' => $product->id,
                'business_id' => $this->business_id,
                'branch_id' => $this->branch_id,
                'quantity' => $quantity,
                'remaining_qty' => $quantity,
                'buy_price' => $buyPrice,
                'subtotal' => $quantity * $buyPrice,
            ]);

            $this->stockService->addStock(
                product: $product,
                quantity: $quantity,
                cost: $buyPrice,
                type: 'purchase',
                referenceType: Purchase::class,
                referenceId: $purchase->id,
                note: 'Historical entry',
                branchId: $this->branch_id
            );

            // 4. Stock Out (Sale) - This handles "itolewe"
            $sale = Sale::create([
                'business_id' => $this->business_id,
                'branch_id' => $this->branch_id,
                'sale_no' => 'H-SAL-' . strtoupper(Str::random(8)),
                'sale_date' => $date,
                'subtotal' => $quantity * $sellPrice,
                'total' => $quantity * $sellPrice,
                'paid_amount' => $quantity * $sellPrice,
                'due_amount' => 0,
                'payment_status' => 'paid',
                'sale_status' => 'completed',
                'note' => 'Historical sale entry from Excel',
                'created_by' => Auth::id(),
            ]);

            // We use reduceStock to handle FIFO and COGS correctly
            $stockResult = $this->stockService->reduceStock(
                product: $product,
                quantity: $quantity,
                type: 'sale',
                referenceType: Sale::class,
                referenceId: $sale->id,
                note: 'Historical sale stock out',
                branchId: $this->branch_id
            );

            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $sellPrice,
                'cost_price' => $buyPrice,
                'total_cost' => $quantity * $buyPrice,
                'profit_amount' => ($quantity * $sellPrice) - ($quantity * $buyPrice),
                'subtotal' => $quantity * $sellPrice,
            ]);

            $this->rowCount++;
        });
    }

    protected function parseDate($value)
    {
        try {
            if (is_numeric($value)) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)->format('Y-m-d');
            }
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return now()->format('Y-m-d');
        }
    }

    protected function getOrCreateCategory($name)
    {
        return Category::firstOrCreate(
            ['business_id' => $this->business_id, 'name' => $name],
            ['status' => 'active']
        );
    }

    protected function getOrCreateUnit($name)
    {
        return Unit::firstOrCreate(
            ['business_id' => $this->business_id, 'name' => $name],
            ['short_name' => substr($name, 0, 5)]
        );
    }
}
