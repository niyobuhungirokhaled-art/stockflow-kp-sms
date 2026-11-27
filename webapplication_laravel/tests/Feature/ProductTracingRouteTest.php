<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProductTracingRouteTest extends TestCase
{
    public function test_product_print_url_reaches_the_authenticated_pdf_handler(): void
    {
        $route = Route::getRoutes()->match(Request::create('/api/reports/products/123/export-pdf'));

        $this->assertSame(ReportController::class . '@productTracingExportPdf', $route->getActionName());
        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
        $this->assertSame('123', $route->parameter('product'));

        $this->getJson('/api/reports/products/123/export-pdf')->assertUnauthorized();
    }
}
