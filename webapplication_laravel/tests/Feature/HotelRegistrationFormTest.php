<?php

namespace Tests\Feature;

use App\Models\{BusinessCategory, Plan};
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class HotelRegistrationFormTest extends TestCase
{
    private function renderForm(int $selectedPlan): string
    {
        $plans = collect([
            (new Plan)->forceFill(['id' => 1, 'name' => 'POS Starter', 'price' => 10000, 'max_rooms' => null]),
            (new Plan)->forceFill(['id' => 2, 'name' => 'Hotel Standard', 'price' => 50000, 'max_rooms' => 20]),
        ]);
        foreach ($plans as $plan) $plan->setRelation('features', collect());
        $categories = collect([
            (new BusinessCategory)->forceFill(['id' => 10, 'name' => 'Retail Shop', 'slug' => 'retail']),
            (new BusinessCategory)->forceFill(['id' => 11, 'name' => 'Hotel', 'slug' => 'hotel']),
            (new BusinessCategory)->forceFill(['id' => 12, 'name' => 'Guest House', 'slug' => 'guest-house']),
        ]);
        $this->app['request']->setLaravelSession($this->app['session']->driver());
        $source = str_replace("@extends('layouts.landing')", '', file_get_contents(resource_path('views/auth/register.blade.php')));
        return Blade::render($source."\n@yield('content')", [
            'plans' => $plans, 'categories' => $categories, 'selectedPlanId' => $selectedPlan, 'errors' => new ViewErrorBag,
        ]);
    }

    public function test_hotel_plan_shows_only_hotel_information_and_categories(): void
    {
        $html = $this->renderForm(2);
        foreach (['Hotel Information', 'Hotel / Property Name', 'Hotel / Property Location', 'Hotel Management', 'value="Hotel" readonly', 'name="business_category_id" value="11"', 'name="type" value="both"', 'name="plan_id" value="2"'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        foreach (['id="type_pos"', 'id="type_service"', 'id="type_both"', 'Retail Shop', 'Guest House', '<select name="business_category_id"', 'POS + Hotel Bundle', 'POS Only System'] as $text) {
            $this->assertStringNotContainsString($text, $html);
        }
    }

    public function test_pos_plan_keeps_existing_business_choices(): void
    {
        $html = $this->renderForm(1);
        foreach (['Business Information', 'id="type_pos"', 'id="type_service"', 'id="type_both"', 'Retail Shop'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_validation_retry_preserves_hotel_plan_and_discards_non_hotel_category(): void
    {
        $this->app['session']->driver()->flashInput(['plan_id' => 2, 'business_category_id' => 10, 'type' => 'pos']);
        $html = $this->renderForm(1);
        $this->assertStringContainsString('Hotel Information', $html);
        $this->assertStringContainsString('name="plan_id" value="2"', $html);
        $this->assertStringNotContainsString('Retail Shop', $html);
        $this->assertStringNotContainsString('id="type_pos"', $html);
    }
    public function test_backend_keeps_hotel_type_and_rejects_another_category(): void
    {
        $connection = \Mockery::mock(\Illuminate\Database\MySqlConnection::class)->makePartial();
        $connection->setQueryGrammar(new \Illuminate\Database\Query\Grammars\MySqlGrammar);
        $connection->setPostProcessor(new \Illuminate\Database\Query\Processors\MySqlProcessor);
        $connection->shouldReceive('select')->andReturnUsing(function ($sql) {
            if (str_contains($sql, 'count(*)')) return [(object) ['aggregate' => 1]];
            if (str_contains($sql, '`plans`')) return [(object) ['id' => 2, 'max_rooms' => 20, 'is_active' => 1]];
            return [(object) ['id' => 11, 'name' => 'Hotel', 'slug' => 'hotel', 'status' => 'active']];
        });
        $connection->shouldNotReceive('insert');
        $resolver = \Mockery::mock(\Illuminate\Database\ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($connection);
        $original = Plan::getConnectionResolver();
        Plan::setConnectionResolver($resolver);
        \Illuminate\Support\Facades\DB::shouldReceive('connection')->andReturn($connection);
        $request = \Illuminate\Http\Request::create('/register', 'POST', ['plan_id' => 2, 'type' => 'pos', 'business_category_id' => 12]);
        try {
            (new \App\Http\Controllers\Auth\RegistrationController)->register($request);
            $this->fail('Hotel plan must reject any other category.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('business_category_id', $e->errors());
            $this->assertSame('both', $request->input('type'));
        } finally {
            Plan::setConnectionResolver($original);
        }
    }

}
