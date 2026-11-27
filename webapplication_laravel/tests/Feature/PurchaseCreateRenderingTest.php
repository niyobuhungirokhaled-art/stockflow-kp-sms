<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class PurchaseCreateRenderingTest extends TestCase
{
    private function renderForm(string $plan, array $old = [], string $status = 'active', ?array $permissions = null): string
    {
        $subscription = (new Subscription(['status' => $status]))->setRelation('plan', new Plan(['name' => $plan]));
        $business = (new Business)->forceFill(['id' => 1]);
        $business->setRelation('activeSubscription', $subscription);
        $business->setRelation('settings', null);
        $business->setRelation('category', null);
        $user = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'role' => $permissions === null ? 'business_owner' : 'store_keeper']);
        $user->setRelation('business', $business);
        $user->setRelation('permissions', collect($permissions ?? [])->map(fn ($name) => new \App\Models\Permission(['name' => $name])));
        $this->actingAs($user);
        $session = $this->app['session']->driver();
        $session->flashInput($old);
        $this->app['request']->setLaravelSession($session);
        $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/purchases/create.blade.php')));

        return Blade::render($source."\n@yield('content')\n@stack('scripts')", [
            'suppliers' => collect(), 'products' => collect(), 'categories' => collect(), 'units' => collect(),
            'branchId' => 10, 'errors' => new ViewErrorBag,
        ]);
    }

    private function xpath(string $html): \DOMXPath
    {
        $document = new \DOMDocument;
        @$document->loadHTML($html);

        return new \DOMXPath($document);
    }

    public function test_enterprise_buttons_require_their_own_permission(): void
    {
        foreach ([[], ['manage_purchases'], ['submit_purchase_drafts'], ['receive_purchase_stock'], ['submit_purchase_drafts', 'receive_purchase_stock']] as $permissions) {
            $xpath = $this->xpath($this->renderForm('Enterprise', permissions: $permissions));
            $this->assertSame(in_array('submit_purchase_drafts', $permissions) ? 1 : 0,
                $xpath->query('//button[@name="store_status" and @value="draft"]')->length);
            $this->assertSame(in_array('receive_purchase_stock', $permissions) ? 1 : 0,
                $xpath->query('//button[@name="store_status" and @value="active"]')->length);
        }
        $xpath = $this->xpath($this->renderForm('Professional', permissions: ['manage_purchases']));
        $this->assertSame(2, $xpath->query('//button[@name="store_status"]')->length);
    }

    public function test_enterprise_create_form_renders_finance_workflow_and_zero_readonly_payment(): void
    {
        $html = $this->renderForm('Enterprise', ['paid_amount' => '2500']);
        $xpath = $this->xpath($html);
        $payment = $xpath->query('//input[@id="paid-amount"]')->item(0);
        $this->assertNotNull($payment);
        $this->assertTrue($payment->hasAttribute('readonly'));
        $this->assertSame('0', $payment->getAttribute('value'));
        $this->assertStringContainsString(e(__('accounting.payables_enterprise_purchase_form_title')), $html);
        $this->assertStringNotContainsString('@foreach', $html);
        $this->assertStringNotContainsString('$isEnterpriseFinance =', $html);
    }

    public function test_other_plans_and_inactive_enterprise_preserve_editable_payment_and_old_items(): void
    {
        foreach ([['Professional', 'active'], ['Starter', 'active'], ['Enterprise', 'expired']] as [$plan, $status]) {
            $html = $this->renderForm($plan, ['paid_amount' => '2500', 'items' => [3 => ['product_id' => 7, 'quantity' => 2, 'buy_price' => 100]]], $status);
            $payment = $this->xpath($html)->query('//input[@id="paid-amount"]')->item(0);
            $this->assertNotNull($payment);
            $this->assertFalse($payment->hasAttribute('readonly'));
            $this->assertSame('2500', $payment->getAttribute('value'));
            $this->assertStringNotContainsString(e(__('accounting.payables_enterprise_purchase_form_title')), $html);
            $this->assertStringContainsString('"product_id":7', $html);
            $this->assertStringNotContainsString('@foreach', $html);
        }
    }
}
