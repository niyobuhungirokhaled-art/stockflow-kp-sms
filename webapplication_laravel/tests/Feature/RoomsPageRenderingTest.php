<?php

namespace Tests\Feature;

use App\Models\{Business, Floor, Room, RoomType, User};
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class RoomsPageRenderingTest extends TestCase
{
    private function renderRooms(bool $empty = false): string
    {
        $business = (new Business)->forceFill(['id' => 1, 'name' => 'Sunrise Hotel']);
        $business->setRelation('settings', null);
        $owner = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'role' => 'business_owner']);
        $owner->setRelation('business', $business);
        $this->actingAs($owner);
        $this->app['request']->setLaravelSession($this->app['session']->driver());
        $floor = (new Floor)->forceFill(['id' => 1, 'name' => 'Ground', 'rooms_count' => 2]);
        $rooms = collect();
        if (!$empty) {
            foreach ([1, 2] as $id) {
                $room = (new Room)->forceFill(['id' => $id, 'room_number' => '10'.$id, 'branch_id' => 1, 'status' => $id === 1 ? 'available' : 'dirty', 'price_override' => $id === 1 ? 0 : null]);
                $room->setRelation('roomType', new RoomType(['name' => 'Standard', 'base_price' => 50000]));
                $room->setRelation('floorRelation', $floor);
                $rooms->push($room);
            }
        }
        $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/rooms/index.blade.php')));
        return Blade::render($source."\n@yield('content')\n@stack('scripts')", [
            'rooms' => new LengthAwarePaginator($rooms, $rooms->count(), 15, 1), 'floors' => collect([$floor]),
            'roomCounts' => ['all' => $rooms->count(), 'available' => $empty ? 0 : 1, 'occupied' => 0, 'cleaning' => $empty ? 0 : 1, 'maintenance' => 0],
            'errors' => new ViewErrorBag,
        ]);
    }

    public function test_page_is_translated_and_preserves_all_room_actions_without_nested_bulk_forms(): void
    {
        foreach (['en', 'sw'] as $locale) {
            app()->setLocale($locale);
            $html = $this->renderRooms();
            foreach (['title', 'nightly_rate', 'history', 'guest_info', 'qr'] as $key) $this->assertStringContainsString(e(__('rooms.'.$key)), $html);
            foreach (['tenant.rooms.edit', 'tenant.rooms.history', 'tenant.rooms.guest-info.edit', 'tenant.rooms.destroy'] as $route) $this->assertStringContainsString(route($route, 1), $html);
            $this->assertStringContainsString('50,000.00', $html);
            $this->assertStringContainsString('0.00', $html);
            $dom = new \DOMDocument();
            @$dom->loadHTML($html);
            $xpath = new \DOMXPath($dom);
            $this->assertCount(2, $xpath->query('//input[@name="room_ids[]" and @form="bulkDeleteRoomsForm"]'));
            $this->assertCount(0, $xpath->query('//form[@id="bulkDeleteRoomsForm"]//input[@name="room_ids[]"]'));
            $this->assertStringNotContainsString('React Guest Portal', $html);
        }
    }

    public function test_empty_state_displays_zero_instead_of_showing_a_nonexistent_first_room(): void
    {
        $html = $this->renderRooms(true);
        $this->assertStringContainsString(__('rooms.empty'), $html);
        $this->assertStringContainsString(__('rooms.showing', ['from' => 0, 'to' => 0, 'total' => 0]), $html);
    }
}
