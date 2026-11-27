<?php

namespace App\Exports\Tenant;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductStockTemplateExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle
{
    public const COLUMNS = [
        'product_id' => 'Product ID',
        'name' => 'Name',
        'category' => 'Category',
        'unit' => 'Unit',
        'purchase_unit' => 'Purchase Unit',
        'units_in_package' => 'Units in Package',
        'package_sell_price' => 'Package Sell Price',
        'allows_decimal' => 'Allows Decimal',
        'sku' => 'SKU',
        'barcode' => 'Barcode',
        'buy_price' => 'Buy Price',
        'sell_price' => 'Sell Price',
        'wholesale_price' => 'Wholesale Price',
        'quantity' => 'Quantity',
        'alert_level' => 'Alert Level',
        'description' => 'Description',
        'is_service' => 'Is Service',
        'stock_status' => 'Stock Status',
    ];

    public function __construct(
        protected int $businessId,
        protected int $branchId,
        protected bool $correctOnly = false,
        protected bool $incorrectOnly = false,
        protected ?array $productIds = null,
        protected ?array $columns = null,
        protected bool $defaultStockCorrect = false
    ) {}

    public function collection()
    {
        return $this->query()->get();
    }

    public function query(): \Illuminate\Database\Eloquent\Builder
    {
        $stockSubQuery = DB::table('product_stocks')
            ->select('product_id', DB::raw('SUM(quantity) as available_stock'))
            ->selectRaw('MAX(CASE WHEN is_stock_correct = 1 THEN 1 ELSE 0 END) as is_stock_correct')
            ->where('business_id', $this->businessId)
            ->where('branch_id', $this->branchId)
            ->groupBy('product_id');

        return Product::query()
            ->with(['category', 'unit', 'purchaseUnit'])
            ->leftJoinSub($stockSubQuery, 'ps', 'products.id', '=', 'ps.product_id')
            ->where('products.business_id', $this->businessId)
            ->where('products.status', 'active')
            ->where('products.product_type', '!=', 'ingredient')
            ->when($this->correctOnly, fn ($query) => $query->where('ps.is_stock_correct', 1))
            ->when($this->incorrectOnly, fn ($query) => $query->whereRaw('COALESCE(ps.is_stock_correct, 0) = 0'))
            ->when($this->productIds !== null, fn ($query) => $query->whereIn('products.id', $this->productIds))
            ->where(function ($query) {
                $query->where('products.branch_id', $this->branchId)
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('product_stocks')
                            ->whereColumn('product_stocks.product_id', 'products.id')
                            ->where('product_stocks.branch_id', $this->branchId)
                            ->when($this->correctOnly || $this->incorrectOnly, fn ($stock) => $stock->where('product_stocks.quantity', '>', 0));
                    });
            })
            ->select('products.*', DB::raw('COALESCE(ps.available_stock, 0) as available_stock'), DB::raw('COALESCE(ps.is_stock_correct, 0) as is_stock_correct'))
            ->orderBy('products.id');
    }

    public function headings(): array
    {
        return array_values($this->selectedColumns());
    }

    private function selectedColumns(): array
    {
        return $this->columns === null
            ? self::COLUMNS
            : array_intersect_key(self::COLUMNS, array_flip(['product_id', ...$this->columns]));
    }

    public function map($product): array
    {
        $values = [
            $product->id,
            $product->name,
            $product->category?->name,
            $product->unit?->name,
            $product->purchaseUnit?->name,
            $product->purchase_unit_factor ?: 1,
            $product->purchase_unit_sell_price,
            $product->allows_decimal ? 'yes' : 'no',
            $product->sku,
            $product->barcode,
            $product->buy_price,
            $product->sell_price,
            $product->wholesale_price,
            $product->available_stock,
            $product->stock_alert_level,
            $product->description,
            $product->is_service ? 'yes' : 'no',
            ($this->defaultStockCorrect || $product->is_stock_correct) ? 'Correct' : 'Not Correct',
        ];

        return array_values(array_intersect_key(
            array_combine(array_keys(self::COLUMNS), $values),
            $this->selectedColumns()
        ));
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1264F4'],
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'Products';
    }
}
