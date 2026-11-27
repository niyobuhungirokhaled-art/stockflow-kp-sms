<?php

namespace App\Exports\Tenant;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductTemplateExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return collect([
            [
                'name' => 'Coca Cola 500ml',
                'category' => 'Soft Drinks',
                'unit' => 'Bottle',
                'sku' => 'BEV-001',
                'barcode' => '6151234567890',
                'buy_price' => '1000',
                'sell_price' => '1500',
                'wholesale_price' => '1300',
                'quantity' => '24',
                'alert_level' => '5',
                'description' => 'Refreshing soft drink',
                'is_service' => 'no',
            ],
            [
                'name' => 'Sugar 1kg',
                'category' => 'Groceries',
                'unit' => 'kg',
                'sku' => 'GRO-001',
                'barcode' => '6159876543210',
                'buy_price' => '2000',
                'sell_price' => '2500',
                'wholesale_price' => '2300',
                'quantity' => '50',
                'alert_level' => '10',
                'description' => 'Fine white sugar',
                'is_service' => 'no',
            ],
        ]);
    }

    public function headings(): array
    {
        return [
            'Name',
            'Category',
            'Unit',
            'SKU',
            'Barcode',
            'Buy Price',
            'Sell Price',
            'Wholesale Price',
            'Quantity',
            'Alert Level',
            'Description',
            'Is Service',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
