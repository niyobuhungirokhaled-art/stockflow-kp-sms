<?php

namespace App\Exports\Tenant;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class AccountingJournalsExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, WithColumnFormatting, WithCustomValueBinder, ShouldAutoSize
{
    public function __construct(private Collection $entries) {}

    public function collection(): Collection
    {
        return $this->entries;
    }

    public function headings(): array
    {
        return array_map(fn ($key) => __('accounting.'.$key), [
            'entry_date', 'entry_number', 'branch', 'period', 'entry_type', 'reference',
            'description', 'status', 'total_debit', 'total_credit',
        ]);
    }

    public function map($entry): array
    {
        return [
            $entry->entry_date->toDateString(), $entry->entry_number,
            $entry->branch?->name ?? __('accounting.all_branches'),
            $entry->period?->fiscalYear?->name.' / P'.$entry->period?->period_number,
            __('accounting.type_'.$entry->entry_type), $entry->reference ?? '',
            $entry->description, __('accounting.'.$entry->status),
            (float) $entry->total_debit, (float) $entry->total_credit,
        ];
    }

    public function columnFormats(): array
    {
        return ['I' => '#,##0.00', 'J' => '#,##0.00'];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        // Preserve references and user-entered descriptions as literal text.
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
