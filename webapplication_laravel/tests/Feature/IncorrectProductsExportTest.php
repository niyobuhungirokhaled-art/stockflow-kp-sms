<?php

namespace Tests\Feature;

use App\Exports\Tenant\ProductStockTemplateExport;
use App\Http\Controllers\Tenant\InventoryImportController;
use App\Imports\Tenant\ProductImport;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\StockLifecycleTestCase;
use ZipArchive;

class IncorrectProductsExportTest extends StockLifecycleTestCase
{
    public function test_incorrect_filter_uses_selected_branch_and_includes_unchecked_products(): void
    {
        ProductStock::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $this->wire->id,
            'quantity' => 5, 'is_stock_correct' => false]);
        ProductStock::create(['business_id' => 1, 'branch_id' => 2, 'product_id' => $this->wire->id,
            'quantity' => 5, 'is_stock_correct' => true]);
        $unchecked = $this->product('Unchecked');
        $correct = $this->product('Correct');
        ProductStock::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $correct->id,
            'quantity' => 5, 'is_stock_correct' => true]);
        $this->product('Other branch', ['branch_id' => 2]);
        $emptyExternal = $this->product('Other branch with zero stock', ['branch_id' => 2]);
        ProductStock::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $emptyExternal->id,
            'quantity' => 0, 'is_stock_correct' => false]);
        $shared = $this->product('Shared with this branch', ['branch_id' => 2]);
        ProductStock::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $shared->id,
            'quantity' => 3, 'is_stock_correct' => false]);
        $this->product('Other business', ['business_id' => 2]);
        $this->product('Inactive', ['status' => 'inactive']);
        $this->product('Ingredient', ['product_type' => 'ingredient']);

        $export = new ProductStockTemplateExport(1, 1, incorrectOnly: true);
        $this->assertSame([$this->wire->id, $unchecked->id, $shared->id], $export->collection()->pluck('id')->all());
    }

    public function test_zip_batches_include_every_product_once_and_can_be_reimported_by_id(): void
    {
        ProductStock::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $this->wire->id,
            'quantity' => 5, 'is_stock_correct' => false]);
        for ($i = 0; $i < 4; $i++) {
            $this->product('Item ' . $i);
        }
        $expectedIds = Product::orderBy('id')->pluck('id')->all();
        $response = $this->download(2);
        $this->assertStringContainsString('.zip', $response->headers->get('Content-Disposition'));
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $path = tempnam(sys_get_temp_dir(), 'correction-test-');
        try {
            $this->assertSame(3, $zip->numFiles);
            $actualIds = [];
            foreach ([2, 2, 1] as $index => $count) {
                $this->assertSame(sprintf('incorrect_products_branch_1_batch_%03d_%d_products.xlsx', $index + 1, $count), $zip->getNameIndex($index));
                file_put_contents($path, $zip->getFromIndex($index));
                $sheet = IOFactory::load($path)->getActiveSheet();
                $this->assertSame('Product ID', $sheet->getCell('A1')->getValue());
                $this->assertSame($count + 1, $sheet->getHighestRow());
                for ($row = 2; $row <= $count + 1; $row++) {
                    $actualIds[] = (int) $sheet->getCell('A' . $row)->getValue();
                    $this->assertSame('Correct', $sheet->getCell('R' . $row)->getValue());
                }
            }
            $this->assertSame($expectedIds, $actualIds);

            file_put_contents($path, $zip->getFromIndex(0));
            $workbook = IOFactory::load($path);
            $workbook->getActiveSheet()->setCellValue('B2', 'Corrected Wire');
            $workbook->getActiveSheet()->setCellValue('K2', 1250);
            IOFactory::createWriter($workbook, 'Xlsx')->save($path);
            $import = new ProductImport(1);
            Excel::import($import, $path, null, \Maatwebsite\Excel\Excel::XLSX);
            $this->assertSame(2, $import->getUpdatedCount());
            $this->assertSame(0, $import->getCreatedCount());
            $this->assertSame(5, Product::count());
            $this->assertSame('Corrected Wire', $this->wire->fresh()->name);
            $this->assertSame('1250.00', $this->wire->fresh()->buy_price);
            $this->assertEquals(5, ProductStock::where('product_id', $this->wire->id)->value('quantity'));
            $stock = ProductStock::where('product_id', $this->wire->id)->firstOrFail();
            $this->assertTrue($stock->is_stock_correct);
            $this->assertSame(auth()->id(), $stock->stock_checked_by);
            $this->assertNotNull($stock->stock_checked_at);
        } finally {
            $zip->close();
            unlink($path);
            unlink($response->getFile()->getPathname());
        }
    }

    public function test_batch_size_must_be_between_one_and_one_thousand(): void
    {
        foreach ([0, -1, 1001, 'abc', 1.5, null] as $size) {
            try {
                $this->download($size);
                $this->fail('Invalid batch size was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('batch_size', $exception->errors());
            }
        }
    }

    public function test_644_products_make_six_batches_of_100_and_one_of_44(): void
    {
        for ($index = 1; $index < 644; $index++) {
            $this->product('Batch item ' . $index);
        }
        $response = $this->download(100);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $path = tempnam(sys_get_temp_dir(), 'batch-644-');
        try {
            $this->assertSame(7, $zip->numFiles);
            $ids = [];
            foreach ([100, 100, 100, 100, 100, 100, 44] as $index => $expectedCount) {
                $this->assertSame(sprintf('incorrect_products_branch_1_batch_%03d_%d_products.xlsx', $index + 1, $expectedCount), $zip->getNameIndex($index));
                file_put_contents($path, $zip->getFromIndex($index));
                $sheet = IOFactory::load($path)->getActiveSheet();
                $this->assertSame($expectedCount + 1, $sheet->getHighestDataRow(), 'Wrong size for batch ' . ($index + 1));
                for ($row = 2; $row <= $sheet->getHighestDataRow(); $row++) {
                    $ids[] = (int) $sheet->getCell('A' . $row)->getValue();
                }
            }
            $this->assertCount(644, $ids);
            $this->assertCount(644, array_unique($ids));
            $this->assertSame(Product::orderBy('id')->pluck('id')->all(), $ids);
        } finally {
            $zip->close();
            unlink($path);
            unlink($response->getFile()->getPathname());
        }
    }

    public function test_import_status_is_scoped_to_branch_and_blank_status_keeps_existing_value(): void
    {
        foreach ([1, 2] as $branchId) {
            ProductStock::create(['business_id' => 1, 'branch_id' => $branchId, 'product_id' => $this->wire->id,
                'quantity' => 5, 'is_stock_correct' => true]);
        }
        $this->importStatus('Not Correct');
        $this->assertFalse(ProductStock::where('branch_id', 1)->first()->is_stock_correct);
        $this->assertTrue(ProductStock::where('branch_id', 2)->first()->is_stock_correct);
        $this->importStatus('Correct');
        $this->importStatus('');
        $this->assertTrue(ProductStock::where('branch_id', 1)->first()->is_stock_correct);
        $this->assertEquals(5, ProductStock::where('branch_id', 1)->value('quantity'));
    }

    public function test_staff_upload_cannot_mark_stock_correct(): void
    {
        auth()->user()->role = 'staff';
        $import = $this->importStatus('Correct');
        $this->assertSame(1, $import->getUpdatedCount());
        $this->assertSame(0, ProductStock::count());
    }

    public function test_invalid_status_skips_the_row_without_changing_product_details(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'invalid-status-');
        try {
            file_put_contents($path, "Product ID,Name,Stock Status\n{$this->wire->id},Changed,Invalid\n");
            $import = new ProductImport(1);
            Excel::import($import, $path, null, \Maatwebsite\Excel\Excel::CSV);
            $this->assertSame(1, $import->getSkippedCount());
            $this->assertSame(0, $import->getUpdatedCount());
            $this->assertSame('Wire', $this->wire->fresh()->name);
        } finally {
            unlink($path);
        }
    }

    private function importStatus(string $status): ProductImport
    {
        $path = tempnam(sys_get_temp_dir(), 'correction-status-');
        try {
            file_put_contents($path, "Product ID,Stock Status\n{$this->wire->id},{$status}\n");
            $import = new ProductImport(1);
            Excel::import($import, $path, null, \Maatwebsite\Excel\Excel::CSV);
            return $import;
        } finally {
            unlink($path);
        }
    }

    public function test_another_business_branch_is_rejected(): void
    {
        DB::table('branches')->insert(['id' => 2, 'business_id' => 2, 'name' => 'Other']);
        try {
            $this->download(100, 2);
            $this->fail('Another business branch was accepted.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_empty_export_returns_a_message(): void
    {
        ProductStock::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $this->wire->id,
            'quantity' => 5, 'is_stock_correct' => true]);
        $response = $this->download(100);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(__('inventory_corrections.no_products'), session('error'));
    }

    public function test_selected_columns_keep_product_id_and_omitted_fields_are_unchanged_on_upload(): void
    {
        $response = $this->download(100, columns: ['sell_price']);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $path = tempnam(sys_get_temp_dir(), 'selected-columns-');
        try {
            file_put_contents($path, $zip->getFromIndex(0));
            $workbook = IOFactory::load($path);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame(['Product ID', 'Sell Price'], $sheet->rangeToArray('A1:B1')[0]);
            $this->assertSame('B', $sheet->getHighestColumn());
            $this->assertEquals($this->wire->id, $sheet->getCell('A2')->getValue());
            $this->assertEquals(2000, $sheet->getCell('B2')->getValue());
            $sheet->setCellValue('B2', 2500);
            IOFactory::createWriter($workbook, 'Xlsx')->save($path);
            $import = new ProductImport(1);
            Excel::import($import, $path, null, \Maatwebsite\Excel\Excel::XLSX);
            $this->assertSame(1, $import->getUpdatedCount());
            $this->assertSame(0, $import->getCreatedCount());
            $product = $this->wire->fresh();
            $this->assertSame('2500.00', $product->sell_price);
            $this->assertSame('1000.00', $product->buy_price);
            $this->assertSame('Wire', $product->name);
            $this->assertSame('WIRE', $product->sku);
            $this->assertSame(0, ProductStock::count());
        } finally {
            $zip->close();
            unlink($path);
            unlink($response->getFile()->getPathname());
        }
    }

    public function test_only_product_id_can_be_selected_and_id_is_always_first(): void
    {
        foreach ([[], ['product_id'], ['sell_price', 'name', 'product_id']] as $columns) {
            $export = new ProductStockTemplateExport(1, 1, columns: $columns);
            $this->assertSame('Product ID', $export->headings()[0]);
            $this->assertSame($this->wire->id, $export->map($this->wire)[0]);
            $this->assertCount(count($export->headings()), $export->map($this->wire));
        }
        $this->assertSame(['Product ID'], (new ProductStockTemplateExport(1, 1, columns: []))->headings());
    }

    public function test_unknown_or_malformed_column_selections_are_rejected(): void
    {
        foreach (['name', [], ['unknown'], ['name', 'name'], [['name']]] as $columns) {
            try {
                app(InventoryImportController::class)->downloadIncorrectProducts(
                    Request::create('/', 'GET', ['branch_id' => 1, 'batch_size' => 100, 'columns' => $columns])
                );
                $this->fail('Invalid column selection was accepted.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
    }

    private function download($size, int $branchId = 1, ?array $columns = null)
    {
        return app(InventoryImportController::class)->downloadIncorrectProducts(
            Request::create('/', 'GET', array_merge(['branch_id' => $branchId, 'batch_size' => $size],
                $columns === null ? [] : ['columns' => $columns]))
        );
    }

    private function product(string $name, array $attributes = []): Product
    {
        return Product::create(array_merge(['business_id' => 1, 'branch_id' => 1, 'name' => $name,
            'unit_id' => $this->metre->id, 'status' => 'active', 'buy_price' => 100, 'sell_price' => 200], $attributes));
    }
}
