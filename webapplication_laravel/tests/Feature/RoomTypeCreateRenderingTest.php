<?php

namespace Tests\Feature;

use App\Models\{Business, User};
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\{MessageBag, ViewErrorBag};
use Tests\TestCase;

class RoomTypeCreateRenderingTest extends TestCase
{
    private function renderForm(array $old = [], array $messages = []): string
    {
        $business = (new Business)->forceFill(['id' => 1]);
        $business->setRelation('settings', null);
        $user = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'role' => 'business_owner']);
        $user->setRelation('business', $business);
        $this->actingAs($user);
        $session = $this->app['session']->driver();
        $session->flashInput($old);
        $this->app['request']->setLaravelSession($session);
        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag($messages));
        $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/room-types/create.blade.php')));
        return Blade::render($source."\n@yield('content')\n@stack('scripts')", ['errors' => $errors]);
    }

    public function test_translated_form_preserves_required_fields_and_accessible_optional_photo_input(): void
    {
        foreach (['en', 'sw'] as $locale) {
            app()->setLocale($locale);
            $html = $this->renderForm();
            $this->assertStringContainsString(e(__('room_types.add')), $html);
            $this->assertStringContainsString(e(__('room_types.save')), $html);
            $this->assertStringNotContainsString('room_types.', $html);
            $dom = new \DOMDocument;
            @$dom->loadHTML($html);
            $xpath = new \DOMXPath($dom);
            foreach (['name', 'code', 'capacity', 'base_price', 'status'] as $name) {
                $this->assertCount(1, $xpath->query('//*[@name="'.$name.'" and @required]'));
            }
            $this->assertCount(24, $xpath->query('//input[@type="checkbox" and @name="amenities[]"]'));
            $this->assertCount(1, $xpath->query('//input[@type="file" and @name="images[]" and @multiple and not(@required)]'));
            $this->assertCount(1, $xpath->query('//form[@enctype="multipart/form-data"]'));
            $this->assertSame('0', $xpath->query('//input[@name="base_price"]')->item(0)->getAttribute('min'));
        }
    }

    public function test_validation_retry_restores_presets_custom_amenities_and_field_errors_safely(): void
    {
        $custom = '<img src=x onerror=alert(1)>';
        $html = $this->renderForm([
            'name' => 'Deluxe', 'code' => 'DLX', 'capacity' => 3, 'base_price' => 75000, 'status' => 'inactive',
            'amenities' => ['Free High-Speed Wi-Fi', $custom],
        ], ['code' => ['Code is already in use.'], 'images.0' => ['Photo is too large.']]);
        $this->assertStringContainsString('Code is already in use.', $html);
        $this->assertStringContainsString('Photo is too large.', $html);
        $this->assertStringNotContainsString($custom, $html);
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $this->assertSame('Deluxe', $xpath->query('//input[@name="name"]')->item(0)->getAttribute('value'));
        $this->assertCount(1, $xpath->query('//input[@value="Free High-Speed Wi-Fi" and @checked]'));
        $this->assertCount(1, $xpath->query('//option[@value="inactive" and @selected]'));
        $this->assertSame($custom, $xpath->query('//input[@type="hidden" and @name="amenities[]"]')->item(0)->getAttribute('value'));
        $this->assertCount(1, $xpath->query('//details[@open]'));
    }
}
