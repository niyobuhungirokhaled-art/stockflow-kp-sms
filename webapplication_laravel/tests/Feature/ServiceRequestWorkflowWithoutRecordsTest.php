<?php

namespace Tests\Feature;

use App\Services\Tenant\Reports\ServiceModuleReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class ServiceRequestWorkflowWithoutRecordsTest extends TestCase
{
    public function test_request_details_render_without_any_service_record_routes(): void
    {
        $source = file_get_contents(resource_path('views/tenant/service-requests/show.blade.php'));
        $source = preg_replace('/^@extends.*$|^@section.*$|^@endsection.*$/m', '', $source);
        $request = (new \App\Models\ServiceRequest())->setRawAttributes([
            'request_number' => 'REQ-NO-RECORDS', 'service_price' => 10000,
            'labour_cost' => 2000, 'requested_date' => \Carbon\Carbon::parse('2026-10-19 09:00:00'),
            'priority' => 'medium',
        ]);
        $request->id = 27;
        $service = new \App\Models\Service(['name' => 'Repair']);
        $service->setRelation('category', null);
        $request->setRelation('service', $service);
        $request->setRelation('customer', null);
        $request->setRelation('branch', null);
        foreach (['tools', 'products', 'sales', 'technicians'] as $relation) {
            $request->setRelation($relation, collect());
        }

        foreach (['pending', 'in_progress', 'completed', 'cancelled'] as $status) {
            $request->status = $status;
            $html = \Illuminate\Support\Facades\Blade::render($source, [
                'service_request' => $request,
                'errors' => new \Illuminate\Support\ViewErrorBag(),
            ], true);
            $this->assertStringContainsString('REQ-NO-RECORDS', $html);
            $this->assertStringNotContainsString('service-records', $html);
        }
    }

    public function test_records_pages_are_no_longer_accessible_on_the_web(): void
    {
        $routes = app('router')->getRoutes();

        foreach (['tenant', 'seller'] as $prefix) {
            foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'destroy', 'pdf', 'verify'] as $action) {
                $this->assertFalse($routes->hasNamedRoute("{$prefix}.service-records.{$action}"));
            }

            foreach (['service-records', 'service-records/create', 'service-records/27', 'service-records/27/edit'] as $path) {
                try {
                    $routes->match(Request::create("/{$prefix}/{$path}"));
                    $this->fail("Retired records page is still routable: {$prefix}/{$path}");
                } catch (NotFoundHttpException $exception) {
                    $this->assertSame(404, $exception->getStatusCode());
                }
            }
        }
    }

    public function test_requests_dispatch_billing_and_payment_routes_remain_available(): void
    {
        $routes = app('router')->getRoutes();

        foreach (['index', 'create', 'store', 'show', 'edit', 'update', 'dispatch-form', 'dispatch', 'status-update', 'invoice', 'payment'] as $action) {
            $this->assertTrue($routes->hasNamedRoute("tenant.service-requests.{$action}"));
        }

        $this->assertNotContains('records', ServiceModuleReportService::TYPES);
    }
}
