<?php

namespace App\Exports\Tenant;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BranchToolTemplateExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return collect([
            [
                'name' => 'Wrench Set 12pcs',
                'code' => 'TL-WR-001',
                'type' => 'non-consumable',
                'unit' => 'pcs',
                'cost_price' => '35000',
                'stock_quantity' => '0', // Ignored for non-consumables
                'condition' => 'good',
            ],
            [
                'name' => 'Insulating Tape',
                'code' => 'TL-TP-002',
                'type' => 'consumable',
                'unit' => 'box',
                'cost_price' => '1500',
                'stock_quantity' => '10',
                'condition' => 'good', // Ignored for consumables
            ],
        ]);
    }

    public function headings(): array
    {
        return [
            'Name',
            'Code',
            'Type',
            'Unit',
            'Cost Price',
            'Stock Quantity',
            'Condition',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
