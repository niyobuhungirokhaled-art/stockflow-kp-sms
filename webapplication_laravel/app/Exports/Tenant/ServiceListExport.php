<?php

namespace App\Exports\Tenant;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ServiceListExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithTitle
{
    protected $services;

    public function __construct($services)
    {
        $this->services = $services;
    }

    public function collection()
    {
        return $this->services;
    }

    public function title(): string
    {
        return 'Services List';
    }

    public function headings(): array
    {
        return [
            'Name',
            'Category',
            'Branch',
            'Labour Cost',
            'Duration (Minutes)',
            'Description',
            'Status',
            'Created At',
        ];
    }

    /**
     * @param mixed $row
     */
    public function map($row): array
    {
        return [
            $row->name,
            $row->category?->name ?? 'General',
            $row->branch?->name ?? 'All Branches',
            number_format($row->cost, 2),
            $row->duration ?? 'N/A',
            $row->description ?? '',
            $row->status ? 'Active' : 'Inactive',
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
