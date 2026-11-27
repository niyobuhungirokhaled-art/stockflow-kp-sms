<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Product;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class PurchaseIndexRenderingTest extends TestCase
{
    public function test_purchase_rows_render_profit_with_and_without_correction_alerts(): void
    {
        $business = (new Business)->forceFill(['id' => 1]);
        $business->setRelation('activeSubscription', (new Subscription(['status' => 'active']))
            ->setRelation('plan', new Plan(['name' => 'Enterprise'])));
        $business->setRelation('settings', null);
        $user = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'role' => 'business_owner']);
        $user->setRelation('business', $business);
        $this->actingAs($user);
        $this->app['request']->setLaravelSession($this->app['session']->driver());

        $purchase = (new Purchase)->forceFill([
            'id' => 1, 'purchase_no' => 'PUR-123', 'purchase_date' => '2026-11-17',
            'store_status' => 'draft', 'total' => 1000, 'due_amount' => 1000,
        ]);
        $item = (new PurchaseItem)->forceFill(['quantity' => 2]);
        $item->setRelation('product', new Product(['name' => 'Test item', 'sell_price' => 800]));
        $purchase->setRelation('items', collect([$item]));
        $purchase->setRelation('supplier', null);
        $alert = new DatabaseNotification(['data' => [
            'purchase_id' => 1, 'purchase_no' => 'PUR-123',
            'requested_by' => 'Owner', 'reason' => 'Correct <quantity>',
        ]]);
        $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/purchases/index.blade.php')));
        foreach ([collect(), collect([$alert])] as $alerts) {
            $html = Blade::render($source."\n@yield('content')", [
                'purchases' => new LengthAwarePaginator([$purchase], 1, 15),
                'branches' => collect(), 'supplierDebts' => collect(), 'supplierDebtTotals' => [],
                'totalPurchaseAmount' => 1000, 'purchaseCorrectionAlerts' => $alerts,
                'errors' => new ViewErrorBag,
            ]);
            $this->assertStringContainsString('PUR-123', $html);
            $this->assertStringContainsString('600.00', $html);
            $this->assertStringNotContainsString('@php', $html);
            $this->assertStringNotContainsString('$expectedSellingTotal', $html);
            if ($alerts->isNotEmpty()) {
                $this->assertStringContainsString('Correct &lt;quantity&gt;', $html);
                $this->assertStringContainsString(route('tenant.purchases.edit', 1), $html);
            }
        }
    }
}
