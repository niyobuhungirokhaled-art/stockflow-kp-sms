<?php

namespace App\Exports\Tenant;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesExport extends DefaultValueBinder implements FromQuery, WithColumnFormatting, WithColumnWidths, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles, WithTitle
{
    public function __construct(protected Builder $salesQuery, protected array $report = []) {}

    public function query()
    {
        return $this->salesQuery;
    }

    public function title(): string
    {
        return 'Sales';
    }

    public function headings(): array
    {
        return ['Date', 'Sale No', 'Customer', 'Items', 'Total', 'Paid', 'Due', 'Status', 'Profit', 'Daily Total Sales', 'Daily Profit', 'Sold by'];
    }

    public function map($sale): array
    {
        $returns = $sale->returns->flatMap->items->groupBy('sale_item_id');
        $returnedProfit = $sale->returns->flatMap->items->sum(
            fn ($item) => (float) $item->return_value - ((float) $item->quantity * (float) $item->unit_cost)
        );
        $profit = (float) $sale->items->sum('profit_amount') - (float) $sale->discount
            + (float) $sale->profit_additional_charges - $returnedProfit;
        $customer = $sale->customer?->name ?? $sale->order?->customer_name
            ?? $sale->order?->user?->name ?? __('messages.walk_in_customer');
        $items = $sale->items->map(function ($item) use ($returns) {
            $name = $item->product?->name ?? $item->service?->name ?? 'Deleted Item';
            $sold = (float) $item->quantity;
            $returned = (float) $returns->get($item->id, collect())->sum('quantity');
            $remaining = max(0, $sold - $returned);
            $text = $name.' x'.$sold;
            if ($returned > 0) {
                $text .= ' (Returned: '.$returned.', Remaining: '.$remaining.')';
            }

            return $text;
        })->implode("\n");

        return [
            $sale->sale_date?->format('Y-m-d'),
            $sale->sale_no,
            $customer,
            $items !== '' ? $items : 'No Items',
            (float) $sale->total,
            (float) $sale->paid_amount,
            (float) $sale->due_amount,
            $sale->payment_status,
            $profit,
            null,
            null,
            $sale->creator?->name ?? '—',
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

    public function columnFormats(): array
    {
        return array_fill_keys(['E', 'F', 'G', 'I', 'J', 'K'], '#,##0.00');
    }

    public function columnWidths(): array
    {
        return ['A' => 16, 'B' => 16, 'C' => 24, 'D' => 56, 'E' => 18, 'F' => 18, 'G' => 18, 'H' => 16, 'I' => 18, 'J' => 22, 'K' => 20];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
        $sheet->getStyle($sheet->calculateWorksheetDimension())->getFont()->setName('Calibri')->setSize(11);
        $sheet->getStyle($sheet->calculateWorksheetDimension())->getAlignment()->setVertical('center');
        $sheet->getStyle('C1:D'.$sheet->getHighestRow())->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(1)->setRowHeight(24);
        for ($row = 2; $row <= $sheet->getHighestRow(); $row++) {
            $lines = 1;
            foreach (['C' => 22, 'D' => 54] as $column => $width) {
                $text = (string) $sheet->getCell($column.$row)->getValue();
                $lines = max($lines, array_sum(array_map(fn ($line) => max(1, (int) ceil(mb_strlen($line) / $width)), explode("\n", $text))));
            }
            $sheet->getRowDimension($row)->setRowHeight(min(409, max(24, $lines * 15 + 6)));
        }

        // Adjacent sales on the same date share one cell on the left.
        $lastRow = $sheet->getHighestRow();
        $totals = array_fill_keys(['E', 'F', 'G', 'I'], 0.0);
        for ($start = 2; $start <= $lastRow; $start = $end + 1) {
            $date = $sheet->getCell('A'.$start)->getValue();
            $end = $start;
            while ($end < $lastRow && $sheet->getCell('A'.($end + 1))->getValue() === $date) {
                $end++;
            }
            $dailySales = 0.0;
            $dailyProfit = 0.0;
            for ($row = $start; $row <= $end; $row++) {
                $dailySales += (float) $sheet->getCell('E'.$row)->getValue();
                $dailyProfit += (float) $sheet->getCell('I'.$row)->getValue();
                foreach ($totals as $column => $total) {
                    $totals[$column] += (float) $sheet->getCell($column.$row)->getValue();
                }
            }
            $sheet->setCellValue('J'.$start, $dailySales);
            $sheet->setCellValue('K'.$start, $dailyProfit);
            foreach (['A', 'J', 'K'] as $column) {
                if ($date !== null && $end > $start) {
                    $sheet->mergeCells($column.$start.':'.$column.$end);
                }
                $sheet->getStyle($column.$start)->getAlignment()->setHorizontal('center')->setVertical('center');
            }
            $sheet->getStyle('J'.$start.':K'.$end)->getFont()->setBold(true);
            $sheet->getStyle('J'.$start.':K'.$end)->getFill()
                ->setFillType('solid')->getStartColor()->setARGB('FFE8F0FE');
            $sheet->getStyle('A'.$end.':K'.$end)->getBorders()->getBottom()->setBorderStyle('thin');
        }

        $totalRow = $lastRow + 1;
        $sheet->setCellValue('A'.$totalRow, 'Grand Total');
        foreach ($totals as $column => $total) {
            $sheet->setCellValue($column.$totalRow, $total);
        }
        $sheet->setCellValue('J'.$totalRow, $totals['E']);
        $sheet->setCellValue('K'.$totalRow, $totals['I']);
        $sheet->getStyle('A'.$totalRow.':K'.$totalRow)->getFont()->setBold(true);
        $sheet->getStyle('A'.$totalRow.':K'.$totalRow)->getFill()
            ->setFillType('solid')->getStartColor()->setARGB('FF17365D');
        $sheet->getStyle('A'.$totalRow.':K'.$totalRow)->getFont()->getColor()->setARGB('FFFFFFFF');
        $sheet->getRowDimension($totalRow)->setRowHeight(24);

        // Column formatting runs before styles(), so include the totals added here.
        foreach ($this->columnFormats() as $column => $format) {
            $sheet->getStyle($column.'2:'.$column.$totalRow)
                ->getNumberFormat()->setFormatCode($format);
        }

        $this->reportHeader($sheet, $lastRow, $totalRow, $totals);

        return [];
    }

    private function reportHeader(Worksheet $sheet, int $lastDataRow, int $totalRow, array $totals): void
    {
        // Keep daily totals available in hidden columns; the visible layout follows the report design.
        $sheet->insertNewColumnBefore('A', 1);
        $sheet->insertNewColumnBefore('F', 1);
        for ($row = 1; $row <= $lastDataRow; $row++) {
            $sheet->setCellValueExplicit('F'.$row, (string) $sheet->getCell('N'.$row)->getValue(), DataType::TYPE_STRING);
        }
        $sheet->removeColumn('N');
        for ($row = 2; $row <= $lastDataRow; $row++) {
            $sheet->setCellValue('A'.$row, $row - 1);
        }
        $sheet->setCellValueExplicit('A1', '#', DataType::TYPE_STRING);
        $sheet->insertNewRowBefore(1, 9);
        $lastDataRow += 9;
        $totalRow += 9;
        $currency = $this->report['currency'] ?? 'TZS';
        $business = $this->report['business'] ?? config('app.name', 'StockFlow');
        $sheet->getStyle('A1:M'.$totalRow)->getFont()->setName('Calibri')->setSize(11);
        $sheet->getStyle('A1:K'.$totalRow)->getAlignment()->setVertical('center');
        $headerText = [
            'A1:K1' => $business,
            'A2:K2' => $this->report['title'] ?? 'SALES REPORT',
            'A3:K3' => 'Period: '.($this->report['period'] ?? 'All dates'),
            'A4:D4' => 'Branch: '.($this->report['branch'] ?? 'All branches'),
            'E4:F4' => 'Currency: '.$currency,
            'G4:K4' => 'Generated: '.now()->format('d M Y, H:i'),
            'A8:K8' => collect(['Seller: '.($this->report['seller'] ?? 'All sellers'), $this->report['filters'] ?? null])->filter()->implode('    |    '),
        ];
        foreach ($headerText as $range => $text) {
            $sheet->mergeCells($range);
            $sheet->setCellValueExplicit(explode(':', $range)[0], $text, DataType::TYPE_STRING);
            $sheet->getStyle($range)->getAlignment()->setWrapText(true);
        }
        $sheet->getStyle('A1:K3')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF07376E');
        $sheet->getStyle('A1:K3')->getFont()->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:K4')->getAlignment()->setHorizontal('center');
        $sheet->getStyle('A8:K8')->getAlignment()->setHorizontal('center');
        $sheet->getStyle('A8:K8')->getFont()->getColor()->setARGB('FF475569');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(24);
        $sheet->getStyle('A2')->getFont()->setSize(12);
        $sheet->getRowDimension(1)->setRowHeight(36);
        $sheet->getRowDimension(2)->setRowHeight(28);
        $sheet->getRowDimension(3)->setRowHeight(24);
        $sheet->getStyle('A4:K4')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFEDF5FF');
        $sheet->getStyle('A4:K4')->getFont()->setBold(true)->getColor()->setARGB('FF254569');
        $sheet->getRowDimension(4)->setRowHeight(28);
        $sheet->getRowDimension(5)->setRowHeight(10);
        $cards = [
            ['A6:D6', 'A7:D7', 'Total Sales', $totals['E'], 'FF006BD6', 'FFFFFFFF'],
            ['E6:E6', 'E7:E7', 'Total Paid', $totals['F'], 'FFD5F3DE', 'FF14532D'],
            ['F6:H6', 'F7:H7', 'Total Due', $totals['G'], 'FFFFE5D1', 'FF9A3412'],
            ['I6:K6', 'I7:K7', 'Total Profit', $totals['I'], 'FFE6DEFF', 'FF4C1D95'],
        ];
        foreach ($cards as [$labelRange, $valueRange, $label, $value, $background, $foreground]) {
            if (explode(':', $labelRange)[0] !== explode(':', $labelRange)[1]) {
                $sheet->mergeCells($labelRange)->mergeCells($valueRange);
            }
            $labelCell = explode(':', $labelRange)[0];
            $valueCell = explode(':', $valueRange)[0];
            $sheet->setCellValueExplicit($labelCell, $label, DataType::TYPE_STRING);
            $sheet->setCellValue($valueCell, $value);
            $block = $labelCell.':'.explode(':', $valueRange)[1];
            $sheet->getStyle($block)->getFill()->setFillType('solid')->getStartColor()->setARGB($background);
            $sheet->getStyle($block)->getFont()->setBold(true)->getColor()->setARGB($foreground);
            $sheet->getStyle($block)->getAlignment()->setHorizontal('center');
            $sheet->getStyle($valueCell)->getFont()->setSize(18);
            $sheet->getStyle($valueCell)->getNumberFormat()->setFormatCode('"'.str_replace('"', '', $currency).'" #,##0.00');
        }
        $sheet->getRowDimension(6)->setRowHeight(24);
        $sheet->getRowDimension(7)->setRowHeight(32);
        $sheet->getRowDimension(8)->setRowHeight(empty($headerText['A8:K8']) ? 10 : 24);
        $sheet->getRowDimension(9)->setRowHeight(10);
        foreach (['G' => 'Total', 'H' => 'Paid', 'I' => 'Due', 'K' => 'Profit'] as $column => $label) {
            $sheet->setCellValueExplicit($column.'10', $label.' ('.$currency.')', DataType::TYPE_STRING);
        }
        $sheet->setCellValueExplicit('F10', 'Seller / Aliyeuza', DataType::TYPE_STRING);
        $sheet->getStyle('A10:K10')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A10:K10')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF07529B');
        $sheet->getStyle('A10:K10')->getAlignment()->setWrapText(true)->setHorizontal('center');
        $sheet->getRowDimension(10)->setRowHeight(30);
        for ($row = 11; $row <= $lastDataRow; $row++) {
            $lines = 1;
            foreach (['D' => 16, 'E' => 46, 'F' => 16] as $column => $width) {
                $text = (string) $sheet->getCell($column.$row)->getValue();
                $lines = max($lines, array_sum(array_map(fn ($line) => max(1, (int) ceil(mb_strlen($line) / $width)), explode("\n", $text))));
            }
            $sheet->getRowDimension($row)->setRowHeight(min(409, max(24, $lines * 15 + 6)));
            $sheet->getStyle('A'.$row.':K'.$row)->getFill()->setFillType('solid')->getStartColor()
                ->setARGB(($row - 11) % 2 === 0 ? 'FFFFFFFF' : 'FFEDF5FF');
            $sheet->getStyle('A'.$row.':K'.$row)->getBorders()->getBottom()->setBorderStyle('hair')
                ->getColor()->setARGB('FFDCE7F5');
            $sheet->getStyle('B'.$row)->getFill()->setFillType('solid')->getStartColor()->setARGB('FFE3EEFC');
            $sheet->getStyle('A'.$row.':C'.$row)->getAlignment()->setHorizontal('center');
            $sheet->getStyle('C'.$row.':D'.$row)->getFont()->setBold(true);
            $sheet->getStyle('G'.$row.':K'.$row)->getAlignment()->setHorizontal('right');
            $this->statusStyle($sheet, 'J'.$row, (string) $sheet->getCell('J'.$row)->getValue());
            if ((float) $sheet->getCell('K'.$row)->getValue() < 0) {
                $sheet->getStyle('K'.$row)->getFont()->getColor()->setARGB('FFB91C1C');
            }
        }
        $sheet->setCellValueExplicit('A'.$totalRow, 'Totals ('.max(0, $lastDataRow - 10).' sales)', DataType::TYPE_STRING);
        $sheet->mergeCells('A'.$totalRow.':F'.$totalRow);
        $sheet->getStyle('A'.$totalRow.':K'.$totalRow)->getFill()->setFillType('solid')->getStartColor()->setARGB('FF07376E');
        $sheet->getStyle('A'.$totalRow.':K'.$totalRow)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getRowDimension($totalRow)->setRowHeight(32);
        if ($lastDataRow >= 11) {
            $this->statusStyle($sheet, 'J'.$totalRow, $totals['G'] > 0 ? 'due' : 'paid');
        }
        foreach (['G', 'H', 'I', 'K', 'L', 'M'] as $column) {
            $sheet->getStyle($column.'11:'.$column.$totalRow)->getNumberFormat()->setFormatCode('#,##0.00');
        }
        foreach (['A' => 5, 'B' => 12, 'C' => 14, 'D' => 18, 'E' => 48, 'F' => 18, 'G' => 15, 'H' => 15, 'I' => 15, 'J' => 15, 'K' => 18] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->getColumnDimension('M')->setVisible(false);
        $sheet->getColumnDimension('L')->setVisible(false);
        $sheet->freezePane('A11');
        $sheet->setAutoFilter('A10:K'.max(10, $lastDataRow));
        $sheet->getStyle('D11:F'.$totalRow)->getAlignment()->setWrapText(true);
        $sheet->getSheetView()->setZoomScale(85);
        $sheet->setShowGridlines(false);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(1, 10)->setPrintArea('A1:K'.$totalRow);
        $sheet->getHeaderFooter()->setOddFooter('&L'.str_replace('&', '&&', $business).'&RPage &P of &N');
    }

    private function statusStyle(Worksheet $sheet, string $cell, string $status): void
    {
        [$background, $foreground] = match ($status) {
            'paid' => ['FFD5F7D6', 'FF166534'],
            'partial' => ['FFFFF0C2', 'FF92400E'],
            'due', 'unpaid' => ['FFFFDFDF', 'FFB91C1C'],
            default => ['FFE8EDF3', 'FF475569'],
        };
        $sheet->setCellValueExplicit($cell, ucfirst(str_replace('_', ' ', $status)), DataType::TYPE_STRING);
        $sheet->getStyle($cell)->getFill()->setFillType('solid')->getStartColor()->setARGB($background);
        $sheet->getStyle($cell)->getFont()->setBold(true)->getColor()->setARGB($foreground);
        $sheet->getStyle($cell)->getAlignment()->setHorizontal('center');
    }
}
