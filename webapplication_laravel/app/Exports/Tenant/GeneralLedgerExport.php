<?php

namespace App\Exports\Tenant;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GeneralLedgerExport extends DefaultValueBinder implements FromCollection, WithColumnFormatting, WithColumnWidths, WithCustomValueBinder, WithStrictNullComparison, WithStyles, WithTitle
{
    public function __construct(
        protected array $ledgerData,
        protected $business,
        protected ?string $branchName = null,
        protected string $currency = 'TZS'
    ) {}

    public function collection(): Collection
    {
        $rows = collect();

        // Row 1: Company Title
        $rows->push([$this->business->name ?? config('app.name'), null, null, null, null, null, null]);

        // Row 2: Report Title & Account
        $account = $this->ledgerData['selectedAccount'] ?? null;
        $accInfo = $account ? "{$account->code} · {$account->name} (" . strtoupper($account->normal_balance) . ")" : 'All Accounts';
        $rows->push(["GENERAL LEDGER — {$accInfo}", null, null, null, null, null, null]);

        // Row 3: Filter info
        $branch = $this->branchName ?? __('accounting.all_branches');
        $from = $this->ledgerData['fromDate'] ?? 'Start';
        $to = $this->ledgerData['toDate'] ?? now()->toDateString();
        $rows->push(["Branch: {$branch}   |   Period: {$from} to {$to}   |   Currency: {$this->currency}", null, null, null, null, null, null]);

        // Row 4: Empty spacer row
        $rows->push([null, null, null, null, null, null, null]);

        // Row 5: Column Headings
        $rows->push([
            __('accounting.entry_date'),
            __('accounting.entry_number'),
            __('accounting.branch'),
            __('accounting.description'),
            __('accounting.debit') . " ({$this->currency})",
            __('accounting.credit') . " ({$this->currency})",
            __('accounting.running_balance') . " ({$this->currency})",
        ]);

        // Row 6: Opening Balance
        $normalBal = strtoupper($account->normal_balance ?? 'DEBIT');
        $rows->push([
            __('accounting.opening_balance') . " ({$normalBal})",
            null,
            null,
            null,
            null,
            null,
            (float) ($this->ledgerData['openingBalance'] ?? 0),
        ]);

        // Data Rows
        foreach ($this->ledgerData['rows'] ?? [] as $line) {
            $entryNo = $line->entry_number;
            if (!empty($line->reference)) {
                $entryNo .= " ({$line->reference})";
            }

            $rows->push([
                \Illuminate\Support\Carbon::parse($line->entry_date)->format('Y-m-d'),
                $entryNo,
                $line->branch_name ?? __('accounting.all_branches'),
                $line->description,
                (float) $line->debit > 0 ? (float) $line->debit : null,
                (float) $line->credit > 0 ? (float) $line->credit : null,
                (float) $line->running_balance,
            ]);
        }

        // Closing Balance Row
        $rows->push([
            __('accounting.closing_balance') . " ({$normalBal})",
            null,
            null,
            null,
            (float) ($this->ledgerData['periodDebit'] ?? 0),
            (float) ($this->ledgerData['periodCredit'] ?? 0),
            (float) ($this->ledgerData['closingBalance'] ?? 0),
        ]);

        return $rows;
    }

    public function title(): string
    {
        $account = $this->ledgerData['selectedAccount'] ?? null;
        if ($account) {
            $name = $account->code . ' - ' . substr($account->name, 0, 20);
            $safeName = preg_replace('/[*:\/?\\\\\[\]]/', '-', $name);
            return mb_substr($safeName, 0, 31);
        }

        return 'General Ledger';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 16,  // Date
            'B' => 22,  // Entry No / Ref
            'C' => 24,  // Branch
            'D' => 45,  // Description
            'E' => 18,  // Debit
            'F' => 18,  // Credit
            'G' => 22,  // Running Balance
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => 'yyyy-mm-dd',
            'B' => '@',
            'C' => '@',
            'D' => '@',
            'E' => '#,##0.00',
            'F' => '#,##0.00',
            'G' => '#,##0.00',
        ];
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();

        // Global font & vertical center
        $sheet->getStyle("A1:G{$lastRow}")->getFont()->setName('Calibri')->setSize(11);
        $sheet->getStyle("A1:G{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        // Header Row 1: Company Title
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setARGB('FF0F172A');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Header Row 2: Report & Account Title
        $sheet->mergeCells('A2:G2');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF1E3A8A');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getRowDimension(2)->setRowHeight(24);

        // Header Row 3: Meta Info (Branch / Period / Currency)
        $sheet->mergeCells('A3:G3');
        $sheet->getStyle('A3')->getFont()->setSize(10)->getColor()->setARGB('FF64748B');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getRowDimension(3)->setRowHeight(20);

        // Spacer Row 4
        $sheet->getRowDimension(4)->setRowHeight(12);

        // Table Headings: Row 5
        $headingStyle = [
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1E293B'], // Dark slate
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FF334155'],
                ],
            ],
        ];
        $sheet->getStyle('A5:G5')->applyFromArray($headingStyle);
        $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('E5:G5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension(5)->setRowHeight(26);

        // Opening Balance: Row 6
        $sheet->mergeCells('A6:D6');
        $sheet->getStyle('A6')->getFont()->setBold(true)->getColor()->setARGB('FF334155');
        $sheet->getStyle('G6')->getFont()->setBold(true);
        $sheet->getStyle('A6:G6')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFF1F5F9'); // Light soft slate
        $sheet->getStyle('A6:G6')->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE2E8F0');
        $sheet->getRowDimension(6)->setRowHeight(22);

        // Data Rows: 7 to (lastRow - 1)
        if ($lastRow > 7) {
            $sheet->getStyle("A7:A" . ($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B7:D" . ($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("E7:G" . ($lastRow - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G7:G" . ($lastRow - 1))->getFont()->setBold(true);
            $sheet->getStyle("A7:G" . ($lastRow - 1))->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE2E8F0');

            for ($r = 7; $r < $lastRow; $r++) {
                $sheet->getRowDimension($r)->setRowHeight(22);
            }
        }

        // Closing Balance: Row $lastRow
        $sheet->mergeCells("A{$lastRow}:D{$lastRow}");
        $closingStyle = [
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FF0F172A'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFE2E8F0'],
            ],
            'borders' => [
                'top' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['argb' => 'FF0F172A'],
                ],
                'bottom' => [
                    'borderStyle' => Border::BORDER_DOUBLE,
                    'color' => ['argb' => 'FF0F172A'],
                ],
                'left' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCBD5E1'],
                ],
                'right' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCBD5E1'],
                ],
            ],
        ];
        $sheet->getStyle("A{$lastRow}:G{$lastRow}")->applyFromArray($closingStyle);
        $sheet->getStyle("A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$lastRow}:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($lastRow)->setRowHeight(26);

        // Freeze pane below headings (row 5)
        $sheet->freezePane('A6');

        return [];
    }
}
