<?php

namespace Tests\Feature;

use App\Exports\Tenant\ProductStockTemplateExport;
use App\Http\Controllers\Tenant\InventoryImportController;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\StockLifecycleTestCase;

class CorrectProductsExportTest extends StockLifecycleTestCase
{
    public function test_edit_file_exports_stock_status_from_the_selected_branch_for_each_product(): void
    {
        ProductStock::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $this->wire->id,
            'quantity' => 12, 'is_stock_correct' => true]);
        $unchecked = Product::create(['business_id' => 1, 'branch_id' => 1,
            'name' => 'Unchecked', 'unit_id' => $this->metre->id, 'status' => 'active',
            'buy_price' => 100, 'sell_price' => 200]);
        ProductStock::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $unchecked->id,
            'quantity' => 5, 'is_stock_correct' => false]);
        // A Correct status in another branch must not change this branch's status.
        ProductStock::create(['business_id' => 1, 'branch_id' => 2, 'product_id' => $unchecked->id,
            'quantity' => 5, 'is_stock_correct' => true]);
        Product::create(['business_id' => 1, 'branch_id' => 1, 'name' => 'No stock record',
            'unit_id' => $this->metre->id, 'status' => 'active', 'buy_price' => 100, 'sell_price' => 200]);

        $response = app(InventoryImportController::class)->downloadProductsForUpdate(
            Request::create('/', 'GET', ['branch_id' => 1])
        );
        try {
            $sheet = IOFactory::load($response->getFile()->getPathname())->getActiveSheet();
            $this->assertSame('Stock Status', $sheet->getCell('R1')->getValue());
            $this->assertSame('Wire', $sheet->getCell('B2')->getValue());
            $this->assertSame('Correct', $sheet->getCell('R2')->getValue());
            $this->assertSame('Unchecked', $sheet->getCell('B3')->getValue());
            $this->assertSame('Not Correct', $sheet->getCell('R3')->getValue());
            $this->assertSame('No stock record', $sheet->getCell('B4')->getValue());
            $this->assertSame('Not Correct', $sheet->getCell('R4')->getValue());
            $this->assertSame('Quantity', $sheet->getCell('N1')->getValue());
            $this->assertEquals(12, $sheet->getCell('N2')->getValue());
        } finally {
            unlink($response->getFile()->getPathname());
        }
    }

    public function test_excel_contains_only_correct_inventory_products_for_the_selected_branch(): void
    {
        ProductStock::create(['business_id' => 1, 'branch_id' => 1, 'product_id' => $this->wire->id,
            'quantity' => 12, 'is_stock_correct' => true]);
        foreach ([
            ['name' => 'Unchecked'],
            ['name' => 'Inactive', 'status' => 'inactive'],
            ['name' => 'Ingredient', 'product_type' => 'ingredient'],
            ['name' => 'Other business', 'business_id' => 2],
            ['name' => 'Other branch', 'branch_id' => 2],
        ] as $attributes) {
            $product = Product::create(array_merge(['business_id' => 1, 'branch_id' => 1,
                'unit_id' => $this->metre->id, 'status' => 'active', 'buy_price' => 100,
                'sell_price' => 200], $attributes));
            ProductStock::create(['business_id' => $product->business_id, 'branch_id' => $product->branch_id,
                'product_id' => $product->id, 'quantity' => 5, 'is_stock_correct' => $product->name !== 'Unchecked']);
        }

        $export = new ProductStockTemplateExport(1, 1, correctOnly: true);
        $this->assertSame([$this->wire->id], $export->collection()->pluck('id')->all());
        $this->assertCount(2, (new ProductStockTemplateExport(1, 1))->collection());

        $path = tempnam(sys_get_temp_dir(), 'correct-products-');
        try {
            file_put_contents($path, Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX));
            $sheet = IOFactory::load($path)->getActiveSheet();
            $this->assertSame('Name', $sheet->getCell('B1')->getValue());
            $this->assertSame('Wire', $sheet->getCell('B2')->getValue());
            $this->assertEquals(12, $sheet->getCell('N2')->getValue());
            $this->assertSame('Correct', $sheet->getCell('R2')->getValue());
            $this->assertSame(2, $sheet->getHighestRow());
        } finally {
            unlink($path);
        }
    }

    public function test_download_returns_an_excel_attachment(): void
    {
        $response = app(InventoryImportController::class)->downloadCorrectProducts(
            Request::create('/', 'GET', ['branch_id' => 1])
        );
        $this->assertStringContainsString('correct_products_branch_1_', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));
        $this->assertSame('PK', file_get_contents($response->getFile()->getPathname(), false, null, 0, 2));
    }

    public function test_download_rejects_another_business_branch(): void
    {
        DB::table('branches')->insert(['id' => 2, 'business_id' => 2, 'name' => 'Other business']);
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(0);
        try {
            app(InventoryImportController::class)->downloadCorrectProducts(Request::create('/', 'GET', ['branch_id' => 2]));
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
            throw $exception;
        }
    }
}
