<?php

namespace App\Exports\Tenant;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ServiceTemplateExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return collect([
            [
                'name' => 'Full Engine Diagnostics',
                'category' => 'Diagnostics',
                'labour_cost' => '75000',
                'duration' => '60',
                'description' => 'Comprehensive scanning and physical inspection of engine components.',
                'status' => 'active',
            ],
            [
                'name' => 'Wheel Alignment & Balancing',
                'category' => 'Suspension',
                'labour_cost' => '35000',
                'duration' => '45',
                'description' => 'Front and rear wheel alignment plus dynamic wheel balancing.',
                'status' => 'active',
            ],
        ]);
    }

    public function headings(): array
    {
        return [
            'Name',
            'Category',
            'Labour Cost',
            'Duration (Minutes)',
            'Description',
            'Status',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
