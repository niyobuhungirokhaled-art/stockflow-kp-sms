<?php

namespace App\Services\Tenant\Reports;

use Carbon\Carbon;
use Dompdf\Adapter\CPDF;
use Dompdf\Dompdf;

/** Draw rows directly: large reports do not build a full HTML table in memory. */
class SalesPdfExporter
{
    public function render(iterable $rows, array $summary, array $details): string
    {
        $dompdf = new Dompdf;
        $canvas = new CPDF('a4', 'landscape', $dompdf);
        $metrics = $dompdf->getFontMetrics();
        $font = $metrics->getFont('DejaVu Sans');
        $bold = $metrics->getFont('DejaVu Sans', 'bold');
        $ink = [0.12, 0.16, 0.23];
        $muted = [0.39, 0.45, 0.55];
        $blue = [0.15, 0.32, 0.75];
        $red = [0.72, 0.11, 0.11];
        $left = 24;
        $width = $canvas->get_width() - 48;
        $bottom = $canvas->get_height() - 34;
        $columns = [0.20, 0.27, 0.13, 0.10, 0.10, 0.10, 0.10];
        $x = [$left];
        foreach ($columns as $fraction) {
            $x[] = end($x) + $width * $fraction;
        }
        $money = fn ($amount) => number_format((float) $amount, 2);
        $text = function ($atX, $atY, $value, $size = 8, $isBold = false, $color = null) use ($canvas, $font, $bold, $ink) {
            $canvas->text($atX, $atY, (string) $value, $isBold ? $bold : $font, $size, $color ?? $ink);
        };
        $right = function ($edge, $atY, $value, $isBold = false, $color = null) use ($metrics, $font, $bold, $text) {
            $text($edge - $metrics->getTextWidth($value, $isBold ? $bold : $font, 8), $atY, $value, 8, $isBold, $color);
        };
        $wrap = function ($value, $maxWidth, $size = 8, $isBold = false) use ($metrics, $font, $bold): array {
            $lines = [];
            $line = '';
            // Wrap even a single long SKU/name without losing any characters.
            foreach (mb_str_split(preg_replace('/\s+/u', ' ', (string) $value)) as $char) {
                if ($line !== '' && $metrics->getTextWidth($line . $char, $isBold ? $bold : $font, $size) > $maxWidth) {
                    $lines[] = trim($line);
                    $line = '';
                }
                $line .= $char;
            }
            $lines[] = trim($line);
            return $lines;
        };
        $y = 22;
        foreach ($wrap($details['business'], $width * 0.65, 15) as $line) {
            $text($left, $y, $line, 15, true);
            $y += 18;
        }
        $text($left, $y + 2, 'Sales report / ' . $details['currency'], 10);
        $right($left + $width, 24, 'Period: ' . $details['period'], true);
        $right($left + $width, 37, $details['branch']);
        $right($left + $width, 50, number_format($summary['transactions_count']) . ' sales');
        $y = max($y + 24, 72);
        $canvas->line($left, $y, $left + $width, $y, $blue, 1.3);
        $y += 9;
        $cards = [
            ['Total sales', $summary['gross_sales']],
            ['Amount paid', $summary['amount_paid']],
            ['Outstanding due', $summary['outstanding_balance']],
            ['Gross profit (before expenses)', $summary['item_gross_profit']],
        ];
        if (array_key_exists('net_profit', $details)) {
            $cards[] = ['Net profit (after expenses)', $details['net_profit']];
        }
        $cardWidth = $width / count($cards);
        foreach ($cards as $index => [$label, $amount]) {
            $atX = $left + $index * $cardWidth;
            $canvas->filled_rectangle($atX, $y, $cardWidth - 3, 38, [0.94, 0.96, 0.98]);
            $text($atX + 8, $y + 5, $label, 7, false, $muted);
            $text($atX + 8, $y + 16, $money($amount), 12, true, $amount < 0 ? $red : $ink);
        }
        $y += 44;
        $averageSale = ($summary['transactions_count'] ?? 0) > 0
            ? $summary['gross_sales'] / $summary['transactions_count'] : 0;
        $paidShare = ($summary['gross_sales'] ?? 0) > 0
            ? $summary['amount_paid'] / $summary['gross_sales'] * 100 : 0;
        $text($left, $y, 'Average sale: ' . $details['currency'] . ' ' . $money($averageSale)
            . '     Paid / sales: ' . number_format($paidShare, 1) . '%', 8, true, $blue);
        $y += 15;
        $leaders = [];
        if (!empty($details['top_product'])) {
            $leaders[] = 'Top product by revenue: ' . $details['top_product'] . ' (' . $details['currency'] . ' ' . $money($details['top_product_revenue']) . ')';
        }
        if (!empty($details['top_seller'])) {
            $leaders[] = 'Top salesperson: ' . $details['top_seller'] . ' (' . $details['currency'] . ' ' . $money($details['top_seller_sales']) . ')';
        }
        foreach ($leaders as $leader) {
            foreach ($wrap($leader, $width, 7) as $line) {
                $text($left, $y, $line, 7, false, $muted);
                $y += 10;
            }
        }
        $notes = ['Amounts in ' . $details['currency'] . '. Invoice amounts appear once. Returned sales excluded.'];
        if (array_key_exists('net_profit', $details)) {
            $notes[] = 'Gross profit ' . $money($summary['item_gross_profit']) . ' - expenses ' . $money($details['expenses'])
                . ' - stock losses ' . $money($details['adjustment_losses']) . ' = net profit ' . $money($details['net_profit']);
        }
        foreach (['discounts' => 'Discount', 'tax_collected' => 'Tax', 'additional_charges' => 'Additional charges'] as $key => $label) {
            if (($summary[$key] ?? 0) != 0) {
                $notes[] = $label . ': ' . $money($summary[$key]);
            }
        }
        if (!empty($details['profit_share_enabled'])) {
            $share = max(0, $summary['item_gross_profit']) * $details['profit_share_percentage'] / 100;
            $notes[] = 'Profit share: ' . $money($share) . ' / Remaining: ' . $money($summary['item_gross_profit'] - $share);
        }
        foreach ($notes as $note) {
            foreach ($wrap($note, $width, 7) as $line) {
                $text($left, $y, $line, 7, false, $muted);
                $y += 10;
            }
        }
        $header = function () use (&$y, $canvas, $x, $width, $left, $text) {
            $canvas->filled_rectangle($left, $y, $width, 18, [0.94, 0.96, 0.98]);
            foreach (['Sale / Customer', 'Products', 'Qty / Unit', 'Sale total', 'Profit / Loss', 'Paid', 'Due'] as $index => $label) {
                $text($x[$index] + 4, $y + 4, $label, 7, true);
            }
            $y += 20;
        };
        $newPage = function (?string $continuedDate = null) use (&$y, $canvas, $left, $text, $details, $header, $width, $blue) {
            $canvas->new_page();
            $text($left, 15, $details['business'] . ' / Sales report / ' . $details['currency'], 8, true);
            $y = 31;
            $header();
            if ($continuedDate !== null) {
                $canvas->filled_rectangle($left, $y, $width, 15, [0.93, 0.96, 1]);
                $text($left + 4, $y + 2, $continuedDate . ' (continued)', 8, true, $blue);
                $y += 17;
            }
        };
        $dayTotals = ['count' => 0, 'sales' => 0, 'profit' => 0, 'paid' => 0, 'due' => 0];
        $drawDailyTotal = function (?string $dayLabel = null) use (&$y, &$dayTotals, $bottom, $newPage, $canvas, $left, $width, $text, $right, $x, $money, $blue) {
            if ($dayTotals['count'] === 0) {
                return;
            }
            if ($y + 24 > $bottom) {
                $newPage($dayLabel);
            }
            $canvas->filled_rectangle($left, $y, $width, 19, [0.91, 0.95, 1]);
            $text($left + 4, $y + 5, 'Daily total / ' . number_format($dayTotals['count']) . ' sales', 8, true, $blue);
            foreach (['sales', 'profit', 'paid', 'due'] as $index => $key) {
                $right($x[$index + 4] - 4, $y + 5, $money($dayTotals[$key]), true);
            }
            $y += 23;
        };
        $header();
        $previousSale = null;
        $previousDate = null;
        foreach ($rows as $row) {
            $first = $previousSale !== $row->id;
            $saleDate = Carbon::parse($row->sale_date);
            $date = $saleDate->format('Y-m-d');
            $dateLabel = ($saleDate->isToday() ? __('messages.today') . ' / ' : ($saleDate->isYesterday() ? __('messages.yesterday') . ' / ' : ''))
                . $saleDate->locale(app()->getLocale())->translatedFormat('l, d M Y');
            if ($date !== $previousDate) {
                if ($previousDate !== null) {
                    $drawDailyTotal(Carbon::parse($previousDate)->locale(app()->getLocale())->translatedFormat('l, d M Y'));
                }
                $dayTotals = ['count' => 0, 'sales' => 0, 'profit' => 0, 'paid' => 0, 'due' => 0];
                if ($y + 48 > $bottom) {
                    $newPage();
                }
                $canvas->filled_rectangle($left, $y, $width, 15, [0.93, 0.96, 1]);
                $text($left + 4, $y + 2, $dateLabel, 8, true, $blue);
                $y += 17;
                $previousDate = $date;
            }
            $saleLines = [$row->sale_no];
            if ($first) {
                $saleLines = $wrap($row->sale_no . ' / ' . ($row->customer_name ?? 'Walk-in Customer'), $x[1] - $x[0] - 8, 8, true);
                if (!empty($details['all_branches'])) {
                    $saleLines = array_merge($saleLines, $wrap($row->branch_name ?? '-', $x[1] - $x[0] - 8));
                }
            }
            $productLines = $wrap($row->product_name ?? $row->service_name ?? '-', $x[2] - $x[1] - 8);
            $unit = $row->unit_short_name ?: ($row->unit_name ?? '');
            $qtyLines = $row->quantity === null ? ['-'] : $wrap(format_quantity($row->input_quantity ?? $row->quantity) . ' ' . ($row->input_unit_name ?? $unit), $x[3] - $x[2] - 8);
            if ($row->input_quantity !== null && (float) $row->conversion_factor != 1) {
                $qtyLines = array_merge($qtyLines, $wrap('= ' . format_quantity($row->quantity) . ' ' . $unit, $x[3] - $x[2] - 8));
            }
            $lineCount = max(count($saleLines), count($productLines), count($qtyLines));
            if ($first) {
                $dayTotals['count']++;
                $dayTotals['sales'] += (float) $row->total;
                $dayTotals['profit'] += (float) $row->items_sum_profit_amount - (float) $row->discount
                    + ($row->service_request_id ? 0 : (float) $row->additional_charges);
                $dayTotals['paid'] += (float) $row->paid_amount;
                $dayTotals['due'] += (float) $row->due_amount;
            }
            if ($y + min($lineCount * 10 + 4, 50) > $bottom) {
                $newPage($dateLabel);
            }
            $canvas->line($left, $y, $left + $width, $y, [0.86, 0.89, 0.92], 0.4);
            $y += 2;
            for ($line = 0; $line < $lineCount; $line++) {
                if ($y + 10 > $bottom) {
                    $newPage($dateLabel);
                }
                $text($x[0] + 4, $y, $saleLines[$line] ?? '', 8, $first && $line === 0, $line === 0 ? $blue : $muted);
                $text($x[1] + 4, $y, $productLines[$line] ?? '', 8);
                $text($x[2] + 4, $y, $qtyLines[$line] ?? '', 8, false, $line > 0 ? $muted : $ink);
                if ($first && $line === 0) {
                    $profit = (float) $row->items_sum_profit_amount - (float) $row->discount + ($row->service_request_id ? 0 : (float) $row->additional_charges);
                    foreach ([$row->total, $profit, $row->paid_amount, $row->due_amount] as $column => $amount) {
                        $right($x[$column + 4] - 4, $y, $money($amount), $column === 0, $amount < 0 ? $red : $ink);
                    }
                }
                $y += 10;
            }
            $y += 2;
            $previousSale = $row->id;
        }
        if ($previousSale === null) {
            $text($left + 4, $y + 5, 'No sales found for the selected filters.');
            $y += 20;
        }
        if ($previousDate !== null) {
            $drawDailyTotal(Carbon::parse($previousDate)->locale(app()->getLocale())->translatedFormat('l, d M Y'));
        }
        if ($y + 26 > $bottom) {
            $newPage();
        }
        $y += 6;
        $canvas->filled_rectangle($left, $y, $width, 20, [0.94, 0.96, 0.98]);
        $text($left + 4, $y + 5, number_format($summary['transactions_count']) . ' sales / Total', 8, true);
        foreach (['gross_sales', 'item_gross_profit', 'amount_paid', 'outstanding_balance'] as $index => $key) {
            $right($x[$index + 4] - 4, $y + 5, $money($summary[$key]), true);
        }
        $canvas->page_text($left, $canvas->get_height() - 20, 'Prepared by ' . $details['prepared_by'] . ' / ' . $details['generated_at'], $font, 7, $muted);
        $canvas->page_text($canvas->get_width() - 100, $canvas->get_height() - 20, 'Page {PAGE_NUM} / {PAGE_COUNT}', $font, 7, $muted);

        return $canvas->output();
    }
}
