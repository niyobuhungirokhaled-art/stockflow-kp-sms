<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\RoomController;
use App\Models\{Business, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class RoomsIndexFiltersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $database = getenv('STOCK_INTEGRITY_TEST_DATABASE');
        if (!$database || !preg_match('/^stockflow_integrity_test_[a-f0-9]+$/', $database)) {
            $this->markTestSkipped('An isolated test database is required.');
        }
        config(['database.default' => 'rooms_test', 'database.connections.rooms_test' => array_merge(config('database.connections.mysql'), ['database' => $database])]);
        DB::purge('rooms_test');
        Schema::dropAllTables();
        Schema::create('room_types', function (Blueprint $table) { $table->id(); $table->string('name'); });
        Schema::create('floors', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('branch_id')->nullable(); $table->string('name');
        });
        Schema::create('rooms', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('room_type_id'); $table->unsignedBigInteger('floor_id')->nullable();
            $table->string('room_number'); $table->string('name')->nullable(); $table->string('floor')->nullable(); $table->string('status');
        });
        DB::table('room_types')->insert(['id' => 1, 'name' => 'Standard']);
        DB::table('floors')->insert([['id' => 1, 'business_id' => 1, 'branch_id' => 1, 'name' => 'Ground'], ['id' => 2, 'business_id' => 1, 'branch_id' => 2, 'name' => 'Other branch']]);
        $business = (new Business)->forceFill(['id' => 1]);
        $owner = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'role' => 'business_owner']);
        $owner->setRelation('business', $business);
        $this->actingAs($owner);
        $this->app['request']->setLaravelSession($this->app['session']->driver());
        session(['branch_id' => 1]);
    }

    private function room(string $number, string $status, int $branch = 1, int $business = 1, ?string $name = null): void
    {
        DB::table('rooms')->insert(['business_id' => $business, 'branch_id' => $branch, 'room_type_id' => 1,
            'floor_id' => $branch === 1 ? 1 : 2, 'room_number' => $number, 'name' => $name, 'status' => $status]);
    }

    private function index(array $filters): array
    {
        $request = Request::create('/tenant/rooms', 'GET', $filters);
        $request->setLaravelSession($this->app['session']->driver());
        $this->app->instance('request', $request);
        return (new RoomController)->index($request)->getData();
    }

    public function test_cleaning_filter_and_counts_stay_within_the_active_business_and_branch(): void
    {
        foreach (['available', 'occupied', 'dirty', 'cleaning', 'maintenance'] as $i => $status) $this->room((string) (101 + $i), $status);
        $this->room('201', 'available', 2);
        $this->room('301', 'available', 1, 2);
        $data = $this->index(['status' => 'cleaning']);
        $this->assertEquals(['dirty', 'cleaning'], $data['rooms']->pluck('status')->all());
        $this->assertSame(5, (int) $data['roomCounts']['all']);
        $this->assertSame(1, $data['roomCounts']['available']);
        $this->assertSame(2, $data['roomCounts']['cleaning']);
        $this->assertCount(1, $data['floors']);
        $this->assertSame(5, $data['floors'][0]->rooms_count);
    }

    public function test_search_finds_rooms_beyond_the_first_page_and_matches_type_or_floor(): void
    {
        for ($i = 1; $i <= 17; $i++) $this->room((string) (100 + $i), 'available', 1, 1, $i === 17 ? 'Penthouse' : null);
        $data = $this->index(['search' => 'Penthouse']);
        $this->assertSame(1, $data['rooms']->total());
        $this->assertSame('117', $data['rooms'][0]->room_number);
        $this->assertSame(17, $this->index(['search' => 'Standard'])['rooms']->total());
        $this->assertSame(17, $this->index(['search' => 'Ground'])['rooms']->total());
        $this->assertSame(0, $this->index(['floor_id' => 2])['rooms']->total());
    }
}
