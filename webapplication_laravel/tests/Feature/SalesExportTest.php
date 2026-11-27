<?php

namespace Tests\Feature;

use App\Exports\Tenant\SalesExport;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;
use Mockery;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class SalesExportTest extends TestCase
{
    public function test_empty_excel_export_shows_zero_grand_totals(): void
    {
        config(['excel.transactions.handler' => 'null']);

        $query = Mockery::mock(Builder::class, [Mockery::mock(\Illuminate\Database\Query\Builder::class)]);
        $query->shouldReceive('chunk')->once()->andReturn(true);

        $file = tempnam(sys_get_temp_dir(), 'sales-export-');
        try {
            file_put_contents($file, Excel::raw(new SalesExport($query, [
                'business' => '=Test Shop', 'title' => 'SALES REPORT', 'branch' => 'Branch 76',
                'period' => '10 Nov 2026 to 10 Nov 2026', 'currency' => 'TZS',
            ]), \Maatwebsite\Excel\Excel::XLSX));
            \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder(new \PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder);
            $workbook = IOFactory::load($file);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame(11, $sheet->getHighestRow());
            $this->assertSame('Totals (0 sales)', $sheet->getCell('A11')->getValue());
            foreach (['G', 'H', 'I', 'K', 'L', 'M'] as $column) {
                $this->assertEquals(0, $sheet->getCell($column . '11')->getValue());
                $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell($column . '11')->getDataType());
            }
            $this->assertCount(14, $sheet->getMergeCells());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($file);
        }
    }

    public function test_excel_download_preserves_numbers_text_and_return_adjustments(): void
    {
        config(['excel.transactions.handler' => 'null']);

        $sale = new Sale;
        $sale->setDateFormat('Y-m-d H:i:s');
        $sale->setRawAttributes([
            'sale_no' => '000123', 'sale_date' => '2026-10-14',
            'subtotal' => 100, 'discount' => 5, 'tax' => 10,
            'additional_charges' => 2, 'total' => 87,
            'paid_amount' => 50, 'due_amount' => 37,
            'payment_status' => 'partial', 'sale_status' => 'completed',
            'note' => '=1+1',
        ]);
        $item = new SaleItem(['quantity' => 5, 'profit_amount' => 40]);
        $item->id = 1;
        $item->setRelation('product', new Product(['name' => 'Coffee']));
        $item->setRelation('service', null);
        $return = new SaleReturn;
        $return->setRelation('items', collect([
            new SaleReturnItem(['sale_item_id' => 1, 'quantity' => 1, 'return_value' => 20, 'unit_cost' => 12]),
        ]));
        $sale->setRelation('items', collect([$item]));
        $sale->setRelation('returns', collect([$return]));
        $sale->setRelation('customer', new Customer(['name' => '=HYPERLINK("https://example.com")']));
        foreach (['branch', 'order'] as $relation) {
            $sale->setRelation($relation, null);
        }

        $sale->setRelation('creator', new \App\Models\User(['name' => 'Asha Seller']));

        $fullyReturned = clone $sale;
        $fullyReturned->sale_date = '2026-10-13';
        $fullReturn = new SaleReturn;
        $fullReturn->setRelation('items', collect([
            new SaleReturnItem(['sale_item_id' => 1, 'quantity' => 5, 'return_value' => 100, 'unit_cost' => 12]),
        ]));
        $fullyReturned->setRelation('returns', collect([$fullReturn]));

        $multipleItems = clone $sale;
        $secondItem = new SaleItem(['quantity' => 2, 'profit_amount' => 10]);
        $secondItem->id = 2;
        $secondItem->setRelation('product', new Product(['name' => 'Tea']));
        $secondItem->setRelation('service', null);
        $multipleItems->setRelation('items', collect([$item, $secondItem]));

        $query = Mockery::mock(Builder::class, [Mockery::mock(\Illuminate\Database\Query\Builder::class)]);
        $query->shouldReceive('chunk')->once()->andReturnUsing(function ($size, $callback) use ($sale, $fullyReturned, $multipleItems) {
            $callback(collect([$sale]));
            $callback(collect([$multipleItems, $fullyReturned]));

            return true;
        });

        $file = tempnam(sys_get_temp_dir(), 'sales-export-');
        try {
            file_put_contents($file, Excel::raw(new SalesExport($query, [
                'business' => '=Test Shop', 'title' => 'SALES REPORT', 'branch' => 'Branch 76',
                'period' => '10 Nov 2026 to 10 Nov 2026', 'currency' => 'TZS',
            ]), \Maatwebsite\Excel\Excel::XLSX));
            \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder(new \PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder);
            $workbook = IOFactory::load($file);
            $this->assertSame(['Sales'], $workbook->getSheetNames());
            $sheet = $workbook->getActiveSheet();
            $this->assertSame(14, $sheet->getHighestRow());
            $this->assertSame('M', $sheet->getHighestColumn());
            $this->assertSame('=Test Shop', $sheet->getCell('A1')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A1')->getDataType());
            $this->assertSame('SALES REPORT', $sheet->getCell('A2')->getValue());
            $this->assertSame('Period: 10 Nov 2026 to 10 Nov 2026', $sheet->getCell('A3')->getValue());
            $this->assertSame('Branch: Branch 76', $sheet->getCell('A4')->getValue());
            $this->assertStringContainsString('Currency: TZS', $sheet->getCell('E4')->getValue());
            $this->assertSame('A11', $sheet->getFreezePane());
            $this->assertSame('Seller / Aliyeuza', $sheet->getCell('F10')->getValue());
            $this->assertSame('Asha Seller', $sheet->getCell('F11')->getValue());
            $this->assertSame('Asha Seller', $sheet->getCell('F12')->getValue());
            $this->assertContains('A1:K1', $sheet->getMergeCells());
            $this->assertContains('A2:K2', $sheet->getMergeCells());
            foreach (['A1', 'A2', 'A3', 'A4', 'F10'] as $cell) {
                $this->assertSame('center', $sheet->getStyle($cell)->getAlignment()->getHorizontal());
            }
            $this->assertStringContainsString('Seller: All sellers', $sheet->getCell('A8')->getValue());
            $cardWidths = [];
            foreach ([['A', 'B', 'C', 'D'], ['E'], ['F', 'G', 'H'], ['I', 'J', 'K']] as $columns) {
                $cardWidths[] = array_sum(array_map(fn ($col) => $sheet->getColumnDimension($col)->getWidth(), $columns));
            }
            $this->assertLessThanOrEqual(1, max($cardWidths) - min($cardWidths));
            foreach (['A7' => 261, 'E7' => 150, 'F7' => 111, 'I7' => 65] as $cell => $amount) {
                $this->assertEquals($amount, $sheet->getCell($cell)->getValue());
                $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell($cell)->getDataType());
            }
            $this->assertFalse($sheet->getColumnDimension('M')->getVisible());
            $this->assertFalse($sheet->getColumnDimension('L')->getVisible());
            $this->assertSame('FFEDF5FF', $sheet->getStyle('E12')->getFill()->getStartColor()->getARGB());
            $this->assertSame('FFFFF0C2', $sheet->getStyle('J11')->getFill()->getStartColor()->getARGB());
            $zip = new \ZipArchive;
            $zip->open($file);
            $this->assertStringContainsString('showGridLines="false"', $zip->getFromName('xl/worksheets/sheet1.xml'));
            $zip->close();
            $this->assertSame('landscape', $sheet->getPageSetup()->getOrientation());
            $this->assertSame(['1', '10'], $sheet->getPageSetup()->getRowsToRepeatAtTop());
            $this->assertSame('FF07529B', $sheet->getStyle('A10')->getFill()->getStartColor()->getARGB());
            $this->assertSame('000123', $sheet->getCell('C11')->getValue());
            $this->assertSame('Coffee x5 (Returned: 1, Remaining: 4)', $sheet->getCell('E11')->getValue());
            $this->assertSame("Coffee x5 (Returned: 1, Remaining: 4)\nTea x2", $sheet->getCell('E12')->getValue());
            $this->assertSame('Coffee x5 (Returned: 5, Remaining: 0)', $sheet->getCell('E13')->getValue());
            $this->assertEquals(87, $sheet->getCell('G11')->getValue());
            $this->assertEquals(50, $sheet->getCell('H11')->getValue());
            $this->assertEquals(37, $sheet->getCell('I11')->getValue());
            $this->assertSame('Partial', $sheet->getCell('J11')->getValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('G11')->getDataType());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('D11')->getDataType());
            $this->assertSame('=HYPERLINK("https://example.com")', $sheet->getCell('D11')->getValue());
            $this->assertEquals(261, $sheet->getCell('G11')->getValue() + $sheet->getCell('G12')->getValue() + $sheet->getCell('G13')->getValue());
            $this->assertTrue($sheet->getStyle('E12')->getAlignment()->getWrapText());
            $this->assertSame('Date', $sheet->getCell('B10')->getValue());
            $this->assertSame('2026-10-14', $sheet->getCell('B11')->getValue());
            $this->assertNull($sheet->getCell('B12')->getValue());
            $this->assertContains('B11:B12', $sheet->getMergeCells());
            $this->assertSame('2026-10-13', $sheet->getCell('B13')->getValue());
            $this->assertContains('L11:L12', $sheet->getMergeCells());
            $this->assertContains('M11:M12', $sheet->getMergeCells());
            $this->assertCount(17, $sheet->getMergeCells());
            $this->assertSame('Profit (TZS)', $sheet->getCell('K10')->getValue());
            $this->assertSame('Daily Total Sales', $sheet->getCell('L10')->getValue());
            $this->assertSame('Daily Profit', $sheet->getCell('M10')->getValue());
            // Item profit less discount, plus charges, less returned profit.
            $this->assertEquals(29, $sheet->getCell('K11')->getValue());
            $this->assertEquals(39, $sheet->getCell('K12')->getValue());
            $this->assertEquals(-3, $sheet->getCell('K13')->getValue());
            // A day's totals include sales from both query chunks.
            $this->assertEquals(174, $sheet->getCell('L11')->getValue());
            $this->assertEquals(68, $sheet->getCell('M11')->getValue());
            $this->assertNull($sheet->getCell('L12')->getValue());
            $this->assertNull($sheet->getCell('M12')->getValue());
            $this->assertEquals(87, $sheet->getCell('L13')->getValue());
            $this->assertEquals(-3, $sheet->getCell('M13')->getValue());
            $this->assertSame('Totals (3 sales)', $sheet->getCell('A14')->getValue());
            foreach (['G' => 261, 'H' => 150, 'I' => 111, 'K' => 65, 'L' => 261, 'M' => 65] as $column => $total) {
                $this->assertEquals($total, $sheet->getCell($column . '14')->getValue());
                $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell($column . '14')->getDataType());
                $this->assertSame('#,##0.00', $sheet->getStyle($column . '14')->getNumberFormat()->getFormatCode());
                $this->assertSame(number_format($total, 2), $sheet->getCell($column . '14')->getFormattedValue());
            }
            $this->assertSame('A10:K13', $sheet->getAutoFilter()->getRange());
            $this->assertSame('#,##0.00', $sheet->getStyle('M11')->getNumberFormat()->getFormatCode());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($file);
        }
    }
}
