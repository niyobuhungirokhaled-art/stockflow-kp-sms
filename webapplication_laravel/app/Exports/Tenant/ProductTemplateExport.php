<?php

namespace App\Exports\Tenant;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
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
                'purchase_unit' => 'Box',
                'units_in_package' => '24',
                'package_sell_price' => '32000',
                'allows_decimal' => 'no',
                'sku' => 'BEV-001',
                'barcode' => '6151234567890',
                'buy_price' => '1000',
                'sell_price' => '1500',
                'wholesale_price' => '1300',
                'quantity' => '48',
                'quantity_unit' => 'base',
                'alert_level' => '12',
                'description' => 'Refreshing soft drink (1 Box = 24 Bottles)',
                'is_service' => 'no',
            ],
            [
                'name' => 'Aluminium Sliding Profile 6m',
                'category' => 'Aluminium Profiles',
                'unit' => 'Length',
                'purchase_unit' => 'Bundle',
                'units_in_package' => '10',
                'package_sell_price' => '400000',
                'allows_decimal' => 'no',
                'sku' => 'ALU-001',
                'barcode' => '',
                'buy_price' => '28000',
                'sell_price' => '42000',
                'wholesale_price' => '40000',
                'quantity' => '50',
                'quantity_unit' => 'base',
                'alert_level' => '5',
                'description' => 'Aluminium Profile (1 Bundle = 10 Lengths)',
                'is_service' => 'no',
            ],
            [
                'name' => 'Sugar 1kg',
                'category' => 'Groceries',
                'unit' => 'kg',
                'purchase_unit' => 'Sack 50kg',
                'units_in_package' => '50',
                'package_sell_price' => '120000',
                'allows_decimal' => 'yes',
                'sku' => 'GRO-001',
                'barcode' => '6159876543210',
                'buy_price' => '2000',
                'sell_price' => '2500',
                'wholesale_price' => '2400',
                'quantity' => '100',
                'quantity_unit' => 'base',
                'alert_level' => '20',
                'description' => 'Fine white sugar (allows fractions like 0.5kg)',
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
            'Purchase Unit',
            'Units in Package',
            'Package Sell Price',
            'Allows Decimal',
            'SKU',
            'Barcode',
            'Buy Price',
            'Sell Price',
            'Wholesale Price',
            'Quantity',
            'Quantity Unit',
            'Alert Level',
            'Description',
            'Is Service',
        ];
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
}
