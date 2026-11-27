<?php

namespace Tests\Feature;

use App\Models\{Branch, Business, Customer, Product, Sale, Service, ServiceRequest, Unit, User};
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ServiceRequestDetailsRenderingTest extends TestCase
{
    private function job(string $status = 'pending'): ServiceRequest
    {
        $business = (new Business)->forceFill(['id' => 1]);
        $business->setRelation('settings', null);
        $business->setRelation('activeSubscription', null);
        $owner = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'role' => 'business_owner']);
        $owner->setRelation('business', $business);
        $this->actingAs($owner);
        $this->app['request']->setLaravelSession($this->app['session']->driver());
        $job = (new ServiceRequest)->setDateFormat('Y-m-d H:i:s')->forceFill([
            'id' => 40, 'business_id' => 1, 'request_number' => 'REQ-TEST', 'status' => $status,
            'priority' => 'medium', 'service_price' => 100000, 'labour_cost' => 40000,
            'requested_date' => '2026-10-23 12:00:00', 'problem' => 'Install wiring safely <script>alert(1)</script>',
            'created_at' => '2026-10-23 12:00:00', 'updated_at' => '2026-10-24 12:00:00',
            'external_materials' => [['name' => 'Outside cable', 'source' => 'external', 'quantity' => 3, 'unit_price' => 5000]],
        ]);
        $service = new Service(['name' => 'Electrical wiring']);
        $service->setRelation('category', null);
        $job->setRelation('service', $service);
        $job->setRelation('customer', new Customer(['name' => 'Asha', 'phone' => '0712345678']));
        $job->setRelation('branch', new Branch(['name' => 'Main']));
        $product = new Product(['name' => 'Wire']);
        $product->setRelation('unit', new Unit(['name' => 'Metre', 'short_name' => 'm']));
        $product->setRelation('pivot', new Pivot([
            'quantity' => 10, 'unit_price' => 1200, 'unit_cost' => 1000, 'is_billable' => true,
            'input_quantity' => 1, 'input_unit_name' => 'Bundle', 'input_price' => 12000,
            'conversion_factor' => 10, 'stock_deducted' => true,
        ]));
        $job->setRelation('products', collect([$product]));
        $job->setRelation('tools', collect());
        $job->setRelation('technicians', collect());
        $job->setRelation('sales', collect([(new Sale)->forceFill([
            'id' => 230, 'sale_no' => 'SAL-TEST', 'total' => 127000, 'paid_amount' => 27000, 'due_amount' => 100000,
        ])->setRelation('payments', collect())]));
        return $job;
    }

    private function render(ServiceRequest $job): string
    {
        $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/service-requests/show.blade.php')));
        return Blade::render($source."\n@yield('content')", [
            'service_request' => $job, 'canRecordLabourPayments' => false, 'errors' => new ViewErrorBag,
        ]);
    }

    public function test_page_uses_plain_translations_and_shows_bill_paid_and_balance_in_both_languages(): void
    {
        foreach (['en', 'sw'] as $locale) {
            app()->setLocale($locale);
            $html = $this->render($this->job());
            $this->assertStringContainsString(__('service_request_show.bill_total'), $html);
            $this->assertStringContainsString(__('service_request_show.paid_amount'), $html);
            $this->assertStringContainsString(__('service_request_show.balance'), $html);
            foreach (['127,000.00', '27,000.00', '100,000.00', 'SAL-TEST', 'Bundle', 'Outside cable'] as $text) {
                $this->assertStringContainsString($text, $html);
            }
            $this->assertStringNotContainsString('service_request_show.', $html);
            $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
            $this->assertStringContainsString('&lt;script&gt;', $html);
        }
    }

    public function test_completed_request_keeps_payment_and_owner_unlock_without_status_changes(): void
    {
        $html = $this->render($this->job('completed'));
        $this->assertStringContainsString(route('tenant.service-requests.payment', 40), $html);
        $this->assertStringContainsString(route('tenant.service-requests.unlock', 40), $html);
        $this->assertStringNotContainsString(route('tenant.service-requests.status-update', 40), $html);
        $this->assertStringNotContainsString(route('tenant.service-requests.dispatch-form', 40), $html);
    }

    public function test_quick_navigation_links_to_the_visible_request_sections(): void
    {
        $html = $this->render($this->job());
        foreach (['request-details', 'request-products', 'request-billing', 'request-payments', 'request-customer'] as $section) {
            $this->assertStringContainsString('href="#'.$section.'"', $html);
            $this->assertStringContainsString('id="'.$section.'"', $html);
        }
    }

    public function test_paid_walk_in_request_renders_without_a_payment_form(): void
    {
        $job = $this->job('completed');
        $job->setRelation('customer', null);
        $job->sales->first()->paid_amount = 127000;
        $job->sales->first()->due_amount = 0;
        $html = $this->render($job);
        $this->assertStringContainsString(__('service_request_show.guest'), $html);
        $this->assertStringContainsString(__('service_request_show.fully_paid'), $html);
        $this->assertStringNotContainsString('id="recordPaymentModal"', $html);
    }
}
