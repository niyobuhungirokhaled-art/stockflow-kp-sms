<?php

namespace Tests\Feature;

use App\Http\Middleware\SetBusinessTimezone;
use App\Models\AccountingCalendarEvent;
use App\Models\AccountingFiscalYear;
use App\Models\AccountingPeriod;
use App\Models\Business;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingCalendarService;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountingCalendarTest extends TestCase
{
    private string $viewDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        if ($socket = getenv('ACCOUNTING_TEST_SOCKET')) {
            config(['database.default' => 'accounting_test', 'database.connections.accounting_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_accounting_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('accounting_test');
        } elseif (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        } else {
            $this->markTestSkipped('Requires SQLite or an isolated ACCOUNTING_TEST_SOCKET database.');
        }
        Schema::dropAllTables();
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->string('status')->default('active');
            $table->boolean('is_main')->default(true);
        });
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('label');
            $table->string('module');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('plan_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('permission_id');
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->string('name');
            $table->string('role');
            $table->timestamps();
        });
        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Owner', 'role' => 'business_owner'],
            ['id' => 2, 'business_id' => 2, 'branch_id' => 20, 'name' => 'Other Owner', 'role' => 'business_owner'],
        ]);
        DB::table('businesses')->insert([['id' => 1, 'name' => 'Enterprise Shop'], ['id' => 2, 'name' => 'Other Shop']]);
        DB::table('branches')->insert([['id' => 10, 'business_id' => 1, 'name' => 'Main'], ['id' => 20, 'business_id' => 2, 'name' => 'Other']]);
        DB::table('plans')->insert([['id' => 1, 'name' => 'Enterprise'], ['id' => 2, 'name' => 'Professional']]);
        (require database_path('migrations/2026_10_27_110000_create_accounting_calendar_tables.php'))->up();
        (require database_path('migrations/2026_10_27_110100_add_accounting_calendar_permissions.php'))->up();
        $this->withoutMiddleware(SetBusinessTimezone::class);

        // Exercise the actual module views without unrelated dashboard widgets and their tables.
        $this->viewDirectory = sys_get_temp_dir().'/stockflow-accounting-views-'.uniqid();
        mkdir($this->viewDirectory.'/layouts', 0700, true);
        file_put_contents($this->viewDirectory.'/layouts/business.blade.php', "@yield('content')");
        $this->app['view']->getFinder()->prependLocation($this->viewDirectory);
        $this->actor();
    }

    protected function tearDown(): void
    {
        if (isset($this->viewDirectory)) {
            unlink($this->viewDirectory.'/layouts/business.blade.php');
            rmdir($this->viewDirectory.'/layouts');
            rmdir($this->viewDirectory);
        }
        parent::tearDown();
    }

    private function actor(string $role = 'business_owner', string $plan = 'Enterprise', array $permissions = [], int $businessId = 1): User
    {
        $business = Business::findOrFail($businessId);
        $business->setRelation('activeSubscription', (new Subscription(['status' => 'active']))
            ->setRelation('plan', new Plan(['name' => $plan])));
        $business->setRelation('settings', null);
        $user = (new User)->forceFill(['id' => $businessId, 'name' => 'Owner', 'business_id' => $businessId, 'branch_id' => $businessId === 1 ? 10 : 20, 'role' => $role]);
        $user->setRelation('business', $business);
        $user->setRelation('permissions', collect($permissions)->map(fn ($name) => new Permission(['name' => $name])));
        if ($role === 'accountant') {
            $user->setRelation('managedBranches', collect());
        }
        $this->actingAs($user);

        return $user;
    }

    private function data(array $overrides = []): array
    {
        return array_merge(['name' => 'FY 2026/27', 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30'], $overrides);
    }

    private function year(array $overrides = []): AccountingFiscalYear
    {
        return app(AccountingCalendarService::class)->create(auth()->user(), $this->data($overrides));
    }

    private function transition(AccountingFiscalYear $year, ?AccountingPeriod $period, string $target, array $payload = ['reason' => 'Reviewed and approved'])
    {
        $route = 'tenant.accounting.years.'.($period ? 'periods.' : '').($target === 'closed' ? 'close' : 'reopen');

        return $this->postJson(route($route, $period ? [$year, $period] : [$year]), $payload);
    }

    public function test_creating_a_year_generates_complete_monthly_periods_and_renders_pages(): void
    {
        $this->get(route('tenant.accounting.years.index'))->assertOk()->assertSee(__('accounting.no_years'));
        $this->get(route('tenant.accounting.years.create'))->assertOk()->assertSee('name="starts_on"', false);
        $this->post(route('tenant.accounting.years.store'), $this->data(['business_id' => 2, 'status' => 'closed']))->assertRedirect();
        $year = AccountingFiscalYear::sole();
        $this->assertEquals(1, $year->business_id);
        $this->assertSame('open', $year->status);
        $periods = $year->periods;
        $this->assertCount(12, $periods);
        $this->assertSame('2026-07-01', $periods->first()->starts_on->toDateString());
        $this->assertSame('2027-06-30', $periods->last()->ends_on->toDateString());
        foreach ($periods as $index => $period) {
            $this->assertSame($index + 1, $period->period_number);
            if ($index) {
                $this->assertSame($periods[$index - 1]->ends_on->addDay()->toDateString(), $period->starts_on->toDateString());
            }
        }
        $this->get(route('tenant.accounting.years.index'))->assertOk()->assertSee('FY 2026/27');
        $this->get(route('tenant.accounting.years.show', $year))->assertOk()->assertSee('July 2026')->assertSee('Owner');
        $event = AccountingCalendarEvent::sole();
        $this->assertSame('created', $event->action);
        $this->assertEquals(1, $event->actor_id);
    }

    public function test_partial_months_and_leap_days_are_preserved_without_gaps(): void
    {
        $short = $this->year(['name' => 'Short year', 'starts_on' => '2026-01-15', 'ends_on' => '2026-03-10']);
        $this->assertCount(3, $short->periods);
        $this->assertSame('2026-01-15', $short->periods[0]->starts_on->toDateString());
        $this->assertSame('2026-01-31', $short->periods[0]->ends_on->toDateString());
        $this->assertSame('2026-02-28', $short->periods[1]->ends_on->toDateString());
        $this->assertSame('2026-03-10', $short->periods[2]->ends_on->toDateString());
        $leap = $this->year(['name' => 'Leap year', 'starts_on' => '2024-01-01', 'ends_on' => '2024-12-31']);
        $this->assertCount(12, $leap->periods);
        $this->assertSame('2024-02-29', $leap->periods[1]->ends_on->toDateString());
        $oneDay = $this->year(['name' => 'One day', 'starts_on' => '2025-12-31', 'ends_on' => '2025-12-31']);
        $this->assertCount(1, $oneDay->periods);
    }

    public function test_overlapping_years_including_shared_boundaries_are_rejected_but_adjacent_years_are_allowed(): void
    {
        $this->year();
        foreach ([['2026-01-01', '2026-08-01'], ['2026-08-01', '2026-10-01'], ['2027-05-01', '2027-09-01'], ['2026-07-01', '2027-06-30'], ['2027-06-30', '2027-06-30']] as $index => [$start, $end]) {
            $this->postJson(route('tenant.accounting.years.store'), $this->data(['name' => 'Overlap '.$index, 'starts_on' => $start, 'ends_on' => $end]))
                ->assertUnprocessable()->assertJsonValidationErrors('starts_on');
        }
        $this->post(route('tenant.accounting.years.store'), $this->data(['name' => 'Next year', 'starts_on' => '2027-07-01', 'ends_on' => '2028-06-30']))->assertRedirect();
        $this->assertSame(2, AccountingFiscalYear::count());
        $this->actor(businessId: 2);
        $this->post(route('tenant.accounting.years.store'), $this->data())->assertRedirect();
        $this->assertSame(3, AccountingFiscalYear::count());
    }

    public function test_invalid_dates_long_years_and_duplicate_names_are_rejected_atomically(): void
    {
        foreach ([['starts_on' => 'bad'], ['starts_on' => '2026-02-30'], ['ends_on' => '2026-01-01'], ['starts_on' => '2026-01-01', 'ends_on' => '2027-01-02']] as $invalid) {
            $this->postJson(route('tenant.accounting.years.store'), $this->data($invalid))->assertUnprocessable();
        }
        $this->assertSame(0, AccountingFiscalYear::count());
        $this->assertSame(0, AccountingPeriod::count());
        $this->year();
        $this->postJson(route('tenant.accounting.years.store'), $this->data(['starts_on' => '2028-01-01', 'ends_on' => '2028-12-31']))
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_close_and_reopen_period_records_actor_reason_and_status_and_retries_do_not_duplicate_history(): void
    {
        $year = $this->year();
        $period = $year->periods->first();
        $this->transition($year, $period, 'closed')->assertRedirect();
        $this->assertSame('closed', $period->fresh()->status);
        $this->assertEquals(1, $period->fresh()->closed_by);
        $this->assertNotNull($period->fresh()->closed_at);
        $this->transition($year, $period, 'closed')->assertRedirect();
        $this->assertSame(2, AccountingCalendarEvent::count());
        $this->transition($year, $period, 'open', ['reason' => 'Correction required'])->assertRedirect();
        $this->assertSame('open', $period->fresh()->status);
        $this->assertNull($period->fresh()->closed_at);
        $last = AccountingCalendarEvent::orderByDesc('id')->first();
        $this->assertSame('closed', $last->from_status);
        $this->assertSame('open', $last->to_status);
        $this->assertSame('Correction required', $last->reason);
        $this->get(route('tenant.accounting.years.show', $year))->assertOk()->assertSee('Correction required');
    }

    public function test_year_can_only_close_after_every_period_and_reopening_keeps_periods_closed(): void
    {
        $year = $this->year();
        $this->transition($year, null, 'closed')->assertUnprocessable()->assertJsonValidationErrors('status');
        foreach ($year->periods as $period) {
            $this->transition($year, $period, 'closed')->assertRedirect();
        }
        $this->transition($year, null, 'closed')->assertRedirect();
        $this->assertSame('closed', $year->fresh()->status);
        $this->transition($year, $year->periods->first(), 'open')->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->transition($year, null, 'open')->assertRedirect();
        $this->assertSame(0, $year->periods()->where('status', 'open')->count());
        $this->transition($year, $year->periods->first(), 'open')->assertRedirect();
        $this->assertSame(1, $year->periods()->where('status', 'open')->count());
    }

    public function test_status_changes_require_nonempty_reasons_and_do_not_accept_client_status_fields(): void
    {
        $year = $this->year();
        foreach ([[], ['reason' => '   '], ['reason' => str_repeat('a', 1001)]] as $invalid) {
            $this->transition($year, $year->periods->first(), 'closed', $invalid)->assertUnprocessable()->assertJsonValidationErrors('reason');
        }
        $this->assertSame(1, AccountingCalendarEvent::count());
        $this->assertSame('open', $year->periods->first()->fresh()->status);
    }

    public function test_enterprise_and_individual_staff_permissions_are_enforced(): void
    {
        $year = $this->year();
        $period = $year->periods->first();
        $this->actor(plan: 'Professional');
        $this->getJson(route('tenant.accounting.years.index'))->assertForbidden();
        $this->getJson(route('tenant.accounting.years.show', $year))->assertForbidden();
        $this->postJson(route('tenant.accounting.years.store'), $this->data())->assertForbidden();
        $this->transition($year, $period, 'closed')->assertForbidden();
        $this->actor('accountant', permissions: ['view_financial_periods']);
        $this->get(route('tenant.accounting.years.index'))->assertOk()->assertDontSee(__('accounting.add_year'));
        $this->get(route('tenant.accounting.years.show', $year))->assertOk();
        $this->getJson(route('tenant.accounting.years.create'))->assertForbidden();
        $this->transition($year, $period, 'closed')->assertForbidden();
        $this->actor('accountant', permissions: ['manage_financial_periods']);
        $this->get(route('tenant.accounting.years.create'))->assertOk();
        $this->transition($year, $period, 'closed')->assertForbidden();
        $this->actor('accountant', permissions: ['close_financial_periods']);
        $this->transition($year, $period, 'closed')->assertRedirect();
        $this->transition($year, $period, 'open')->assertForbidden();
        $this->actor('accountant', permissions: ['reopen_financial_periods']);
        $this->transition($year, $period, 'open')->assertRedirect();
        $this->transition($year, $period, 'closed')->assertForbidden();
    }

    public function test_cross_business_and_mismatched_year_period_links_are_rejected(): void
    {
        $year = $this->year();
        $otherYear = $this->year(['name' => 'Next', 'starts_on' => '2027-07-01', 'ends_on' => '2028-06-30']);
        $this->transition($year, $otherYear->periods->first(), 'closed')->assertNotFound();
        $this->actor(businessId: 2);
        $this->get(route('tenant.accounting.years.show', $year))->assertNotFound();
        $this->transition($year, $year->periods->first(), 'closed')->assertNotFound();
        $this->transition($year, null, 'closed')->assertNotFound();
    }

    public function test_database_rejects_cross_business_periods(): void
    {
        $year = $this->year();
        $this->expectException(QueryException::class);
        DB::table('accounting_periods')->insert(['business_id' => 2, 'fiscal_year_id' => $year->id,
            'period_number' => 13, 'starts_on' => '2026-07-01', 'ends_on' => '2026-07-31', 'status' => 'open']);
    }

    public function test_calendar_permissions_and_migrations_are_repeatable_and_dates_have_no_edit_or_delete_endpoints(): void
    {
        (require database_path('migrations/2026_10_27_110100_add_accounting_calendar_permissions.php'))->up();
        $this->assertSame(4, Plan::findOrFail(1)->permissions()->count());
        $this->assertSame(0, Plan::findOrFail(2)->permissions()->count());
        $this->assertFalse($this->app['router']->getRoutes()->hasNamedRoute('tenant.accounting.years.update'));
        $this->assertFalse($this->app['router']->getRoutes()->hasNamedRoute('tenant.accounting.years.destroy'));
        $migration = require database_path('migrations/2026_10_27_110000_create_accounting_calendar_tables.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('accounting_calendar_events'));
        $migration->up();
        $this->assertTrue(Schema::hasTable('accounting_periods'));
    }
}
