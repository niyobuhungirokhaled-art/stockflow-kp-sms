<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ServiceRequestController;
use App\Models\{Expense, Permission, ServiceRequest, User};
use App\Services\Tenant\ServiceRequestLabourPaymentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ServiceRequestLabourPaymentTest extends TestCase
{
    private User $owner;
    private ServiceRequest $job;

    protected function setUp(): void
    {
        parent::setUp();
        if ($socket = getenv('LABOUR_PAYMENT_TEST_SOCKET')) {
            config(['database.default' => 'labour_test', 'database.connections.labour_test' => [
                'driver' => 'mysql', 'unix_socket' => $socket, 'database' => 'stockflow_labour_payments_test',
                'username' => 'root', 'password' => '', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ]]);
            DB::purge('labour_test');
        } elseif (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        } else {
            $this->markTestSkipped('SQLite or an isolated LABOUR_PAYMENT_TEST_SOCKET is required.');
        }
        Schema::dropAllTables();
        Schema::create('businesses', fn (Blueprint $table) => $table->id());
        Schema::create('branches', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id');
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable(); $table->string('name');
            $table->string('role'); $table->timestamps();
        });
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->unsignedBigInteger('branch_id');
            $table->string('request_number'); $table->decimal('labour_cost', 12, 2)->default(0); $table->timestamps();
        });
        Schema::create('service_request_user', function (Blueprint $table) {
            $table->unsignedBigInteger('service_request_id'); $table->unsignedBigInteger('user_id'); $table->timestamps();
        });
        (require database_path('migrations/2026_04_04_000014_create_expenses_table.php'))->up();
        (require database_path('migrations/2026_10_19_100000_link_labour_payments_to_expenses.php'))->up();
        DB::table('businesses')->insert([['id' => 1], ['id' => 2]]);
        DB::table('branches')->insert([['id' => 43, 'business_id' => 1], ['id' => 44, 'business_id' => 1], ['id' => 45, 'business_id' => 2]]);
        DB::table('users')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => 43, 'name' => 'Owner', 'role' => 'business_owner'],
            ['id' => 2, 'business_id' => 1, 'branch_id' => 43, 'name' => 'Fundi', 'role' => 'technician'],
            ['id' => 3, 'business_id' => 2, 'branch_id' => 45, 'name' => 'Other business', 'role' => 'business_owner'],
            ['id' => 4, 'business_id' => 1, 'branch_id' => 43, 'name' => 'Unassigned', 'role' => 'technician'],
        ]);
        DB::table('service_requests')->insert(['id' => 30, 'business_id' => 1, 'branch_id' => 43,
            'request_number' => 'REQ-30', 'labour_cost' => 20000]);
        DB::table('service_request_user')->insert(['service_request_id' => 30, 'user_id' => 2]);
        $this->owner = User::findOrFail(1);
        $this->job = ServiceRequest::findOrFail(30);
        $this->actingAs($this->owner);
    }

    private function data(array $overrides = []): array
    {
        return array_merge(['staff_id' => 2, 'amount' => '10000.00', 'expense_date' => '2026-10-19',
            'note' => 'First instalment', 'payment_token' => (string) Str::uuid()], $overrides);
    }

    public function test_payment_is_an_expense_with_job_staff_branch_and_creator_and_does_not_change_labour_cost(): void
    {
        $data = $this->data();
        $response = (new ServiceRequestController)->recordLabourPayment(Request::create('/', 'POST', $data), $this->job);
        $this->assertSame(302, $response->getStatusCode());
        $expense = Expense::sole();
        $this->assertEquals(10000, Expense::where('business_id', 1)->sum('amount'));
        $this->assertSame('Labour Payment', $expense->category);
        $this->assertEquals(43, $expense->branch_id);
        $this->assertEquals(1, $expense->created_by);
        $this->assertEquals(2, $expense->staff_id);
        $this->assertSame('2026-10-19', $expense->expense_date->toDateString());
        $this->assertSame('Fundi', $expense->staff->name);
        $this->assertEquals(30, $expense->service_request_id);
        $this->assertSame('First instalment', $expense->note);
        $this->assertEquals(20000, $this->job->fresh()->labour_cost);
    }

    public function test_partial_payments_accumulate_but_replaying_the_form_is_not_a_second_expense(): void
    {
        $service = new ServiceRequestLabourPaymentService;
        $data = $this->data();
        $first = $service->record($this->owner, $this->job, $data);
        $again = $service->record($this->owner, $this->job, $data);
        $this->assertEquals($first->id, $again->id);
        $service->record($this->owner, $this->job, $this->data(['amount' => '5000.00']));
        $this->assertEquals(2, Expense::count());
        $this->assertEquals(15000, $this->job->labourPayments()->sum('amount'));
        $first->delete();
        $this->assertEquals(5000, $this->job->labourPayments()->sum('amount'));
    }

    public function test_different_payload_cannot_reuse_a_payment_token(): void
    {
        $service = new ServiceRequestLabourPaymentService;
        $data = $this->data();
        $service->record($this->owner, $this->job, $data);
        try {
            $service->record($this->owner, $this->job, array_merge($data, ['amount' => '12000.00']));
            $this->fail('Reused token accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }
        $this->assertEquals(1, Expense::count());
    }

    public function test_staff_must_belong_to_this_business_and_be_assigned_to_the_job(): void
    {
        foreach ([3, 4] as $staffId) {
            try {
                (new ServiceRequestLabourPaymentService)->record($this->owner, $this->job, $this->data(['staff_id' => $staffId]));
                $this->fail('Invalid staff accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('staff_id', $e->errors());
            }
        }
        $this->assertEquals(0, Expense::count());
    }

    public function test_other_business_and_staff_without_expense_permission_cannot_record_payments(): void
    {
        $staff = User::findOrFail(2);
        $staff->setRelation('permissions', collect());
        foreach ([User::findOrFail(3), $staff] as $actor) {
            try {
                (new ServiceRequestLabourPaymentService)->record($actor, $this->job, $this->data());
                $this->fail('Unauthorized payment accepted.');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
        $staff->setRelation('permissions', collect([new Permission(['name' => 'manage_expenses'])]));
        $staff->branch_id = 44;
        $this->assertFalse((new ServiceRequestLabourPaymentService)->canRecord($staff, $this->job));
        $staff->branch_id = 43;
        $this->assertTrue((new ServiceRequestLabourPaymentService)->canRecord($staff, $this->job));
        $this->assertEquals(0, Expense::count());
    }

    public function test_payment_form_and_history_render_the_expense_and_hide_without_permission(): void
    {
        $expense = (new ServiceRequestLabourPaymentService)->record($this->owner, $this->job, $this->data());
        $this->job->load(['technicians', 'labourPayments.staff']);
        $html = view('tenant.service-requests.partials.labour-payments', [
            'service_request' => $this->job, 'canRecordLabourPayments' => true, 'currency' => 'TZS',
        ])->render();
        $this->assertStringContainsString('/tenant/service-requests/30/labour-payments', $html);
        $this->assertStringContainsString('name="payment_token"', $html);
        $this->assertStringContainsString('Fundi', $html);
        $this->assertStringContainsString('First instalment', $html);
        $this->assertStringContainsString('10,000.00', $html);
        $hidden = view('tenant.service-requests.partials.labour-payments', [
            'service_request' => $this->job, 'canRecordLabourPayments' => false, 'currency' => 'TZS',
        ])->render();
        $this->assertStringNotContainsString('name="payment_token"', $hidden);
    }

    public function test_invalid_amount_date_and_token_are_rejected_before_saving(): void
    {
        foreach ([['amount' => 0], ['amount' => -1], ['amount' => '1.001'], ['expense_date' => 'invalid'],
            ['payment_token' => 'invalid']] as $invalid) {
            try {
                (new ServiceRequestController)->recordLabourPayment(Request::create('/', 'POST', $this->data($invalid)), $this->job);
                $this->fail('Invalid payment accepted.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertEquals(0, Expense::count());
    }
}
