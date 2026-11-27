<?php

namespace App\Exports\Tenant;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BranchToolExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle
{
    protected $tools;

    public function __construct($tools)
    {
        $this->tools = $tools;
    }

    public function collection()
    {
        return $this->tools;
    }

    public function title(): string
    {
        return 'Branch Tools List';
    }

    public function headings(): array
    {
        return [
            'Branch',
            'Name',
            'Code',
            'Type',
            'Unit',
            'Cost Price',
            'Stock Quantity',
            'Condition',
            'Created At',
        ];
    }

    /**
     * @param mixed $row
     */
    public function map($row): array
    {
        return [
            $row->branch?->name ?? 'N/A',
            $row->name,
            $row->code,
            ucfirst($row->type),
            $row->unit,
            number_format($row->cost_price, 2),
            $row->stock_quantity,
            $row->type === 'non-consumable' ? ucfirst($row->condition) : 'N/A',
            $row->created_at ? $row->created_at->format('Y-m-d H:i') : 'N/A',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
