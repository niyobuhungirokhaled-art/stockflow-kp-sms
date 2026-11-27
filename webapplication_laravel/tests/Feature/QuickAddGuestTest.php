<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\GuestController;
use App\Models\{Business, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Blade, DB, Schema};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class QuickAddGuestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $business = (new Business)->forceFill(['id' => 7]);
        $owner = (new User)->forceFill(['id' => 1, 'business_id' => 7, 'role' => 'business_owner']);
        $owner->setRelation('business', $business);
        $this->actingAs($owner);
        $this->app['request']->setLaravelSession($this->app['session']->driver());
        session(['branch_id' => 9]);
    }

    private function database(): void
    {
        $database = getenv('STOCK_INTEGRITY_TEST_DATABASE');
        if (!$database || !preg_match('/^stockflow_integrity_test_[a-f0-9]+$/', $database)) {
            $this->markTestSkipped('An isolated test database is required.');
        }
        config(['database.default' => 'guests_test', 'database.connections.guests_test' => array_merge(config('database.connections.mysql'), ['database' => $database])]);
        DB::purge('guests_test');
        Schema::dropAllTables();
        Schema::create('guests', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('branch_id');
            $table->string('full_name'); $table->string('phone'); $table->string('email')->nullable(); $table->timestamps();
        });
    }

    private function store(array $data, bool $json = true)
    {
        $request = Request::create('/tenant/guests', 'POST', $data, [], [], $json ? ['HTTP_ACCEPT' => 'application/json'] : []);
        $request->setLaravelSession($this->app['session']->driver());
        return (new GuestController)->store($request);
    }

    public function test_quick_add_returns_selectable_guest_and_keeps_server_business_and_branch(): void
    {
        $this->database();
        $response = $this->store(['full_name' => 'Asha Mgeni', 'phone' => '0712345678', 'email' => 'asha@example.com', 'business_id' => 99, 'branch_id' => 99]);
        $this->assertSame(201, $response->status());
        $this->assertSame('Asha Mgeni (0712345678)', $response->getData(true)['guest']['text']);
        $this->assertDatabaseHas('guests', ['id' => $response->getData(true)['guest']['id'], 'business_id' => 7, 'branch_id' => 9, 'email' => 'asha@example.com']);
    }

    public function test_regular_guest_form_keeps_its_redirect(): void
    {
        $this->database();
        $response = $this->store(['full_name' => 'Asha', 'phone' => '0712345678'], false);
        $this->assertSame(route('tenant.guests.index'), $response->getTargetUrl());
        $this->assertDatabaseCount('guests', 1);
    }

    public function test_invalid_guest_details_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->store(['full_name' => '', 'phone' => '', 'email' => 'invalid']);
    }

    public function test_dialog_is_translated_and_has_a_separate_post_form(): void
    {
        foreach (['en', 'sw'] as $locale) {
            app()->setLocale($locale);
            $html = Blade::render("@include('tenant.guests.partials.quick-add-button')\n@include('tenant.guests.partials.quick-add-modal')\n@stack('scripts')");
            $this->assertStringContainsString(e(__('guests.quick_add')), $html);
            $this->assertStringNotContainsString('guests.quick_add', $html);
            $dom = new \DOMDocument;
            @$dom->loadHTML($html);
            $xpath = new \DOMXPath($dom);
            $this->assertCount(1, $xpath->query('//form[@id="quickGuestForm" and @method="POST"]'));
            $this->assertCount(2, $xpath->query('//form[@id="quickGuestForm"]//input[@required]'));
            $this->assertCount(1, $xpath->query('//button[@data-bs-target="#quickGuestModal" and @type="button"]'));
        }
    }
}
