<?php

namespace App\Exports\Tenant;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SaleTemplateExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return collect([
            [
                'date' => now()->subMonths(6)->format('d-m-Y'),
                'product_name' => 'Historical Example Item',
                'category' => 'General',
                'unit' => 'pcs',
                'quantity' => '10',
                'buy_price' => '1000',
                'sell_price' => '1500',
                'customer_name' => 'Walk-in Customer',
                'invoice_number' => 'OLD-001',
                'paid_amount' => '15000',
            ],
            [
                'date' => now()->subYear()->format('d-m-Y'),
                'product_name' => 'Old Stock Sale',
                'category' => 'Electronics',
                'unit' => 'unit',
                'quantity' => '1',
                'buy_price' => '50000',
                'sell_price' => '75000',
                'customer_name' => 'Jane Doe',
                'invoice_number' => 'OLD-002',
                'paid_amount' => '25000',
            ],
        ]);
    }

    public function headings(): array
    {
        return [
            'Date (DD-MM-YYYY)',
            'Product Name',
            'Category',
            'Unit',
            'Quantity',
            'Buying Price (Per Unit)',
            'Selling Price (Per Unit)',
            'Customer Name',
            'Invoice Number',
            'Paid Amount',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
