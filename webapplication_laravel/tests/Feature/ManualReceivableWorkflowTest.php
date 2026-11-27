<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\AccountingReceivableController;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingReceivable;
use App\Models\Business;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\ManualReceivableService;
use App\Services\Tenant\Accounting\HistoricalReceivablePaymentService;
use App\Services\Tenant\Accounting\ReceivablePdfReport;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ManualReceivableWorkflowTest extends TestCase
{
    private User $actor;

    private ManualReceivableService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-12 12:00:00'));
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('name');
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('branch_id')->nullable();
            $t->string('name');
            $t->string('role');
            $t->timestamps();
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('business_id'); $t->string('name'); $t->string('phone')->nullable();
        });
        Schema::create('sales', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('business_id'); $t->unsignedBigInteger('branch_id');
            $t->unsignedBigInteger('customer_id')->nullable(); $t->unsignedBigInteger('created_by')->nullable();
            $t->string('sale_no'); $t->date('sale_date'); $t->string('sale_status')->nullable(); $t->string('payment_status')->nullable();
            $t->decimal('total', 18, 2); $t->decimal('paid_amount', 18, 2); $t->decimal('due_amount', 18, 2);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('business_id'); $t->unsignedBigInteger('branch_id');
            $t->string('payable_type'); $t->unsignedBigInteger('payable_id');
            $t->string('method'); $t->decimal('amount', 18, 2); $t->dateTime('paid_at');
            $t->string('reference')->nullable(); $t->unsignedBigInteger('received_by')->nullable(); $t->timestamps();
        });
        DB::table('businesses')->insert([['id' => 1, 'name' => 'Shop'], ['id' => 2, 'name' => 'Other']]);
        DB::table('branches')->insert([
            ['id' => 10, 'business_id' => 1, 'name' => 'Main'],
            ['id' => 11, 'business_id' => 1, 'name' => 'Second'],
            ['id' => 20, 'business_id' => 2, 'name' => 'Other'],
        ]);
        DB::table('users')->insert(['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Owner', 'role' => 'business_owner']);
        foreach ([
            '2026_10_27_100000_create_accounting_accounts_table.php',
            '2026_10_27_110000_create_accounting_calendar_tables.php',
            '2026_10_27_120000_create_accounting_journals_tables.php',
            '2026_11_12_100000_create_manual_receivables_tables.php',
            '2026_11_17_130000_add_contract_details_to_accounting_receivables.php',
            '2026_11_17_140000_add_historical_details_to_accounting_receivables.php',
            '2026_11_17_150000_create_receivable_historical_payments_table.php',
            '2026_11_17_160000_allow_receivables_without_accounting_posting.php',
            '2026_11_17_170000_add_payment_schedule_to_receivables.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        $business = Business::findOrFail(1)->setRelation('settings', null)->setRelation('activeSubscription',
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => 'Enterprise'])));
        $this->actor = User::findOrFail(1)->setRelation('business', $business);
        $this->service = app(ManualReceivableService::class);
    }

    private function debt(array $overrides = []): AccountingReceivable
    {
        return $this->service->record($this->actor, array_replace([
            'token' => (string) Str::uuid(), 'debtor_name' => 'Asha', 'phone' => '0712345678',
            'amount' => '1000.50', 'entry_date' => '2026-11-01', 'due_date' => '2026-11-30', 'branch_id' => 10,
        ], $overrides));
    }

    public function test_historical_details_are_optional_and_contract_can_be_searched(): void
    {
        $minimal = $this->service->record($this->actor, [
            'token' => (string) Str::uuid(), 'debtor_name' => 'Historical customer',
            'amount' => '250.00', 'entry_date' => '2024-03-01', 'branch_id' => 10,
        ]);
        $this->assertNull($minimal->fresh()->contract_number);
        $this->assertNull($minimal->fresh()->debtor_address);
        $this->assertNull($minimal->fresh()->due_date);
        $this->assertSame('250.00', $minimal->outstanding);
        $debt = $this->debt(['contract_number' => 'CTR-2024-012', 'debtor_address' => 'Arusha', 'reference' => 'OLD-012']);
        $this->assertSame('Arusha', $debt->fresh()->debtor_address);
        foreach (['CTR-2024-012', 'OLD-012'] as $search) {
            $request = Request::create('/', 'GET', ['search' => $search]);
            $request->setUserResolver(fn () => $this->actor);
            $data = app(AccountingReceivableController::class)->index($request, $this->service, app(AccountingAccess::class))->getData();
            $this->assertSame($debt->id, $data['receivables']->sole()->id);
        }
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('accounting_journal_entries', 2);
    }

    public function test_all_historical_details_are_saved_without_changing_opening_balance(): void
    {
        $debt = $this->debt([
            'historical_invoice_number' => 'INV-OLD-123', 'contract_date' => '2024-01-01',
            'original_amount' => '1500.75', 'historical_paid_amount' => '500.25',
            'debt_description' => 'Equipment', 'installment_amount' => '250.00',
            'payment_frequency' => 'Monthly', 'payment_terms' => 'Pay by the 5th',
            'contact_name' => 'Manager', 'contact_phone' => '0711000000',
        ])->fresh();
        $this->assertSame('1500.75', $debt->original_amount);
        $this->assertSame('500.25', $debt->historical_paid_amount);
        $this->assertSame('2024-01-01', $debt->contract_date->toDateString());
        $this->assertSame('INV-OLD-123', $debt->historical_invoice_number);
        $this->assertSame('Equipment', $debt->debt_description);
        $this->assertSame('250.00', $debt->installment_amount);
        $this->assertSame('Monthly', $debt->payment_frequency);
        $this->assertSame('Pay by the 5th', $debt->payment_terms);
        $this->assertSame('Manager', $debt->contact_name);
        $this->assertSame('0711000000', $debt->contact_phone);
        $this->assertSame('1000.50', $debt->outstanding);
        $this->assertEquals(1000.50, AccountingJournalEntry::findOrFail($debt->journal_entry_id)->total_debit);
        $this->assertDatabaseCount('accounting_receivable_payments', 0);
        $this->service->receive($this->actor, $debt, $this->payment());
        $this->assertSame('600.25', $debt->fresh()->outstanding);
    }

    public function test_invalid_historical_values_are_rejected_before_posting(): void
    {
        foreach ([
            ['original_amount' => '1500.00', 'historical_paid_amount' => '100.00'],
            ['original_amount' => '500.00'], ['historical_paid_amount' => '-1'],
            ['installment_amount' => '0'], ['contract_date' => '2026-11-02'],
            ['payment_terms' => str_repeat('x', 2001)],
        ] as $input) {
            try {
                $this->debt($input);
                $this->fail('Invalid historical details accepted');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertDatabaseCount('accounting_journal_entries', 0);
        $this->assertDatabaseCount('accounting_receivables', 0);
    }

    public function test_documents_are_private_downloads_with_tenant_and_branch_checks_and_safe_retries(): void
    {
        Storage::fake('local');
        $input = ['token' => (string) Str::uuid(), 'attachments' => [UploadedFile::fake()->create('contract.pdf', 10, 'application/pdf')]];
        $debt = $this->debt($input)->fresh();
        $file = $debt->attachments[0];
        Storage::disk('local')->assertExists($file['path']);
        $this->assertSame('contract.pdf', $file['name']);
        $this->assertSame($debt->id, $this->debt($input)->id);
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $controller = app(AccountingReceivableController::class);
        $request = Request::create('/');
        $request->setUserResolver(fn () => $this->actor);
        $response = $controller->attachment($request, $debt, 0, $this->service);
        $this->assertSame('attachment; filename=contract.pdf', $response->headers->get('content-disposition'));
        foreach ([1, -1] as $index) {
            try {
                $controller->attachment($request, $debt, $index, $this->service);
                $this->fail('Missing attachment downloaded');
            } catch (HttpException $e) {
                $this->assertSame(404, $e->getStatusCode());
            }
        }
        $other = clone $this->actor;
        $other->business_id = 2;
        $request->setUserResolver(fn () => $other);
        try {
            $controller->attachment($request, $debt, 0, $this->service);
            $this->fail('Other tenant downloaded attachment');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        $manager = \Mockery::mock(User::class)->makePartial();
        $manager->business_id = 1;
        $manager->shouldReceive('isBusinessOwner')->andReturn(false);
        $manager->shouldReceive('assignedBranchIds')->andReturn([11]);
        $this->mock(AccountingAccess::class, function ($mock) {
            $mock->shouldReceive('canViewReceivables')->andReturn(true);
            $mock->shouldReceive('canManageReceivables')->andReturn(true);
        });
        $request->setUserResolver(fn () => $manager);
        try {
            $controller->attachment($request, $debt, 0, $this->service);
            $this->fail('Unassigned branch downloaded attachment');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->expectException(ValidationException::class);
        $this->debt(array_replace($input, ['attachments' => [UploadedFile::fake()->create('changed.pdf', 10, 'application/pdf')]]));
    }

    public function test_uploaded_images_are_compressed_and_resized_with_idempotent_retries(): void
    {
        Storage::fake('local');
        $image = imagecreatetruecolor(2400, 1600);
        for ($y = 0; $y < 1600; $y += 4) {
            for ($x = 0; $x < 2400; $x += 4) {
                $color = (($x * 73 + $y * 31) % 256) << 16 | (($x * 29 + $y * 67) % 256) << 8 | (($x * 97 + $y * 43) % 256);
                imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, $color);
            }
        }
        ob_start();
        imagejpeg($image, null, 92);
        $original = ob_get_clean();
        imagedestroy($image);
        $input = ['token' => (string) Str::uuid(), 'attachments' => [UploadedFile::fake()->createWithContent('scan.jpeg', $original)]];
        $debt = $this->debt($input)->fresh();
        $file = $debt->attachments[0];
        $saved = Storage::disk('local')->get($file['path']);
        $dimensions = getimagesizefromstring($saved);
        $this->assertSame(1920, $dimensions[0]);
        $this->assertSame(1280, $dimensions[1]);
        $this->assertLessThan(strlen($original), strlen($saved));
        $this->assertLessThanOrEqual(2 * 1024 * 1024, strlen($saved));
        $this->assertSame('image/jpeg', $dimensions['mime']);
        $this->assertSame('scan.jpg', $file['name']);
        $this->assertSame('scan.jpeg', $file['original_name']);
        $this->assertSame($debt->id, $this->debt($input)->id);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_small_png_is_kept_when_compression_would_make_it_larger_and_pdf_is_unchanged(): void
    {
        Storage::fake('local');
        $png = UploadedFile::fake()->image('small.png', 20, 10);
        $original = file_get_contents($png->getRealPath());
        $pdf = "%PDF-1.4\nTest document\n%%EOF";
        $debt = $this->debt(['attachments' => [$png, UploadedFile::fake()->createWithContent('invoice.pdf', $pdf)]])->fresh();
        $this->assertSame($original, Storage::disk('local')->get($debt->attachments[0]['path']));
        $this->assertSame($pdf, Storage::disk('local')->get($debt->attachments[1]['path']));
        $this->assertSame('small.png', $debt->attachments[0]['name']);
    }

    public function test_oversized_pdf_rolls_back_and_removes_earlier_files(): void
    {
        Storage::fake('local');
        try {
            $this->debt(['attachments' => [
                UploadedFile::fake()->image('small.png', 20, 10),
                UploadedFile::fake()->create('large.pdf', 2049, 'application/pdf'),
            ]]);
            $this->fail('Oversized PDF accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attachments', $e->errors());
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('accounting_receivables', 0);
        $this->assertDatabaseCount('accounting_journal_entries', 0);
    }

    public function test_invalid_uploads_are_rejected_without_records_or_files(): void
    {
        Storage::fake('local');
        foreach ([
            [UploadedFile::fake()->create('script.html', 1, 'text/html')],
            [UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf')],
            array_map(fn ($i) => UploadedFile::fake()->create("file-$i.pdf", 1, 'application/pdf'), range(1, 6)),
        ] as $files) {
            try {
                $this->debt(['attachments' => $files]);
                $this->fail('Invalid document accepted');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertDatabaseCount('accounting_receivables', 0);
        $this->assertDatabaseCount('accounting_journal_entries', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_failed_database_write_removes_uploaded_documents_and_rolls_back_journal(): void
    {
        Storage::fake('local');
        DB::unprepared("CREATE TRIGGER reject_receivable BEFORE INSERT ON accounting_receivables BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        try {
            $this->debt(['attachments' => [UploadedFile::fake()->create('contract.pdf', 10, 'application/pdf')]]);
            $this->fail('Expected database write failure');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertStringContainsString('test failure', $e->getMessage());
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('accounting_receivables', 0);
        $this->assertDatabaseCount('accounting_journal_entries', 0);
    }

    private function historicalPayment(array $overrides = []): array
    {
        return array_replace([
            'token' => (string) Str::uuid(), 'amount' => '200.25', 'paid_on' => '2026-10-31',
            'received_by' => 'Former cashier', 'payment_method' => 'Old bank account',
            'reference' => 'RECEIPT-OLD-1', 'note' => 'Included in opening balances',
        ], $overrides);
    }

    public function test_historical_payments_leave_all_ledger_opening_and_current_balances_unchanged(): void
    {
        $debt = $this->debt(['original_amount' => '1500.75', 'historical_paid_amount' => '500.25']);
        $this->service->receive($this->actor, $debt, $this->payment());
        $beforeEntries = DB::table('accounting_journal_entries')->orderBy('id')->get()->toJson();
        $beforeLines = DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson();
        $beforeDebt = $debt->fresh()->getAttributes();
        DB::table('accounting_periods')->update(['status' => 'closed']);
        $service = app(HistoricalReceivablePaymentService::class);
        $payment = $service->record($this->actor, $debt, $this->historicalPayment());
        $service->record($this->actor, $debt, $this->historicalPayment(['amount' => '300.00', 'paid_on' => '2026-11-01']));
        $this->assertSame(1, $payment->created_by);
        $this->assertSame('Owner', $payment->creator->name);
        $this->assertNotNull($payment->created_at);
        $this->assertSame('Former cashier', $payment->received_by);
        $this->assertSame('Old bank account', $payment->payment_method);
        $this->assertSame('RECEIPT-OLD-1', $payment->reference);
        $this->assertEquals(500.25, $debt->historicalPayments()->sum('amount'));
        $this->assertSame($beforeDebt, $debt->fresh()->getAttributes());
        $this->assertSame('600.25', $debt->fresh()->outstanding);
        $this->assertSame($beforeEntries, DB::table('accounting_journal_entries')->orderBy('id')->get()->toJson());
        $this->assertSame($beforeLines, DB::table('accounting_journal_lines')->orderBy('id')->get()->toJson());
        $this->assertDatabaseCount('accounting_receivable_payments', 1);
    }

    public function test_historical_payment_retries_are_idempotent_and_changed_retries_rejected(): void
    {
        $debt = $this->debt();
        $input = $this->historicalPayment();
        $service = app(HistoricalReceivablePaymentService::class);
        $payment = $service->record($this->actor, $debt, $input);
        $this->assertSame($payment->id, $service->record($this->actor, $debt, $input)->id);
        $this->assertDatabaseCount('accounting_receivable_historical_payments', 1);
        $this->expectException(ValidationException::class);
        $service->record($this->actor, $debt, array_replace($input, ['note' => 'Changed']));
    }

    public function test_historical_payments_cannot_exceed_declared_history_or_inferred_original_difference(): void
    {
        $service = app(HistoricalReceivablePaymentService::class);
        foreach ([['historical_paid_amount' => '200.25'], ['original_amount' => '1200.75'], ['historical_paid_amount' => '0']] as $details) {
            $debt = $this->debt($details);
            try {
                $service->record($this->actor, $debt, $this->historicalPayment(['amount' => '200.26']));
                $this->fail('Historical total exceeded');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('historical.amount', $e->errors());
            }
        }
        $debt = $this->debt(['historical_paid_amount' => '200.25']);
        $service->record($this->actor, $debt, $this->historicalPayment(['amount' => '100.00']));
        try {
            $service->record($this->actor, $debt, $this->historicalPayment(['amount' => '100.26']));
            $this->fail('Cumulative historical total exceeded');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('historical.amount', $e->errors());
        }
        $this->assertDatabaseCount('accounting_receivable_historical_payments', 1);
    }

    public function test_historical_payment_invalid_dates_and_amounts_are_rejected(): void
    {
        $debt = $this->debt();
        foreach ([['paid_on' => '2026-11-02'], ['paid_on' => '2026-11-13'], ['amount' => '0'], ['amount' => '-1'], ['amount' => '1.001']] as $input) {
            try {
                app(HistoricalReceivablePaymentService::class)->record($this->actor, $debt, $this->historicalPayment($input));
                $this->fail('Invalid history accepted');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertDatabaseCount('accounting_receivable_historical_payments', 0);
    }

    public function test_historical_payments_require_manage_permission_and_tenant_branch_access(): void
    {
        $debt = $this->debt();
        $service = app(HistoricalReceivablePaymentService::class);
        $other = clone $this->actor;
        $other->business_id = 2;
        $this->mock(AccountingAccess::class, function ($mock) {
            $mock->shouldReceive('canManageReceivables')->andReturn(true);
            $mock->shouldReceive('canViewReceivables')->andReturn(true);
        });
        try {
            $service->record($other, $debt, $this->historicalPayment());
            $this->fail('Other tenant recorded history');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        $manager = \Mockery::mock(User::class)->makePartial();
        $manager->business_id = 1;
        $manager->shouldReceive('isBusinessOwner')->andReturn(false);
        $manager->shouldReceive('assignedBranchIds')->andReturn([11]);
        try {
            $service->record($manager, $debt, $this->historicalPayment());
            $this->fail('Unassigned branch recorded history');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->mock(AccountingAccess::class, fn ($mock) => $mock->shouldReceive('canManageReceivables')->andReturn(false));
        $this->expectException(HttpException::class);
        $service->record($this->actor, $debt, $this->historicalPayment());
    }

    public function test_payment_selector_records_history_without_a_receiving_account_or_ledger_changes(): void
    {
        $debt = $this->debt();
        $input = $this->historicalPayment() + ['affects_accounting' => '0'];
        $request = Request::create('/', 'POST', $input);
        $request->setUserResolver(fn () => $this->actor);
        $controller = app(AccountingReceivableController::class);
        $controller->pay($request, $debt, $this->service);
        $controller->pay($request, $debt, $this->service);
        $this->assertDatabaseCount('accounting_receivable_historical_payments', 1);
        $this->assertDatabaseCount('accounting_receivable_payments', 0);
        $this->assertDatabaseCount('accounting_journal_entries', 1);
        $this->assertSame('1000.50', $debt->fresh()->outstanding);
        $this->assertEquals(0, DB::table('accounting_journal_lines')->where('account_id', AccountingAccount::where('code', '1110')->value('id'))->sum('debit'));
        $flipped = Request::create('/', 'POST', array_replace($input, ['affects_accounting' => '1', 'paid_on' => '2026-11-12',
            'receiving_account_id' => AccountingAccount::where('code', '1110')->value('id')]));
        $flipped->setUserResolver(fn () => $this->actor);
        $this->expectException(ValidationException::class);
        $controller->pay($flipped, $debt, $this->service);
    }

    public function test_payment_selector_posts_real_receipts_and_rejects_switching_existing_receipts_to_history(): void
    {
        $debt = $this->debt();
        $input = $this->payment() + ['affects_accounting' => '1'];
        $request = Request::create('/', 'POST', $input);
        $request->setUserResolver(fn () => $this->actor);
        $controller = app(AccountingReceivableController::class);
        $controller->pay($request, $debt, $this->service);
        $this->assertDatabaseCount('accounting_receivable_payments', 1);
        $this->assertDatabaseCount('accounting_receivable_historical_payments', 0);
        $this->assertDatabaseCount('accounting_journal_entries', 2);
        $this->assertSame('600.25', $debt->fresh()->outstanding);
        $flipped = Request::create('/', 'POST', array_replace($input, ['affects_accounting' => '0', 'paid_on' => '2026-10-31']));
        $flipped->setUserResolver(fn () => $this->actor);
        $this->expectException(ValidationException::class);
        $controller->pay($flipped, $debt, $this->service);
    }

    public function test_payment_selector_rejects_unknown_modes_and_applies_mode_specific_validation(): void
    {
        $debt = $this->debt();
        foreach ([
            ['affects_accounting' => 'invalid'],
            ['affects_accounting' => '1', 'receiving_account_id' => null],
            ['affects_accounting' => '0', 'paid_on' => '2026-11-12'],
        ] as $overrides) {
            $request = Request::create('/', 'POST', array_replace($this->payment(), $overrides));
            $request->setUserResolver(fn () => $this->actor);
            try {
                app(AccountingReceivableController::class)->pay($request, $debt, $this->service);
                $this->fail('Invalid payment mode accepted');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertDatabaseCount('accounting_journal_entries', 1);
        $this->assertDatabaseCount('accounting_receivable_payments', 0);
        $this->assertDatabaseCount('accounting_receivable_historical_payments', 0);
    }

    public function test_creation_can_store_a_debt_without_any_accounting_or_calendar_entries(): void
    {
        $token = (string) Str::uuid();
        $debt = $this->debt(['token' => $token, 'affects_accounting' => '0'])->fresh();
        $this->assertFalse($debt->affects_accounting);
        $this->assertNull($debt->journal_entry_id);
        $this->assertNull($debt->receivable_account_id);
        $this->assertSame('1000.50', $debt->outstanding);
        $this->assertSame($debt->id, $this->debt(['token' => $token, 'affects_accounting' => false])->id);
        app(HistoricalReceivablePaymentService::class)->record($this->actor, $debt, $this->historicalPayment());
        $this->assertDatabaseCount('accounting_receivable_historical_payments', 1);
        $this->assertDatabaseCount('accounting_receivables', 1);
        $this->assertDatabaseCount('accounting_accounts', 0);
        $this->assertDatabaseCount('accounting_periods', 0);
        $this->assertDatabaseCount('accounting_journal_entries', 0);
        $this->assertDatabaseCount('accounting_journal_lines', 0);
        $this->assertSame('1000.50', $debt->fresh()->outstanding);
        $this->expectException(ValidationException::class);
        $this->debt(['token' => $token, 'affects_accounting' => '1']);
    }

    public function test_unposted_debt_cannot_post_a_receipt_against_missing_receivables(): void
    {
        $debt = $this->debt(['affects_accounting' => '0']);
        try {
            $this->service->receive($this->actor, $debt, ['token' => (string) Str::uuid(), 'amount' => '100', 'paid_on' => '2026-11-12', 'receiving_account_id' => 1]);
            $this->fail('Posted a receipt for an unposted debt');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('affects_accounting', $e->errors());
        }
        $this->assertDatabaseCount('accounting_receivable_payments', 0);
        $this->assertDatabaseCount('accounting_journal_entries', 0);
    }

    public function test_creation_rejects_invalid_accounting_choices(): void
    {
        foreach (['invalid', '', null] as $value) {
            try {
                $this->debt(['affects_accounting' => $value]);
                $this->fail('Invalid accounting choice accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('affects_accounting', $e->errors());
            }
        }
        $this->assertDatabaseCount('accounting_receivables', 0);
    }

    public function test_posting_option_migration_preserves_existing_debts_payments_and_defaults_to_posted(): void
    {
        $debt = $this->debt();
        $this->service->receive($this->actor, $debt, $this->payment());
        app(HistoricalReceivablePaymentService::class)->record($this->actor, $debt, $this->historicalPayment());
        $migration = require database_path('migrations/2026_11_17_160000_allow_receivables_without_accounting_posting.php');
        $migration->down();
        $migration->up();
        $updated = $debt->fresh();
        $this->assertTrue($updated->affects_accounting);
        $this->assertSame($debt->journal_entry_id, $updated->journal_entry_id);
        $this->assertSame('600.25', $updated->outstanding);
        $this->assertCount(1, $updated->payments);
        $this->assertCount(1, $updated->historicalPayments);
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
    }

    private function schedule(): array
    {
        return [
            ['label' => 'Deposit', 'amount' => '500.25', 'due_date' => '2026-12-01'],
            ['label' => 'Final stage', 'amount' => '500.25', 'due_date' => '2027-01-01'],
        ];
    }

    public function test_installment_schedule_allows_future_contract_and_tracks_collections_without_double_counting_history(): void
    {
        $debt = $this->debt(['contract_date' => '2026-12-01', 'payment_schedule' => $this->schedule()])->fresh();
        $this->assertSame('2026-12-01', $debt->contract_date->toDateString());
        $this->assertSame('Deposit', $debt->payment_schedule[0]['label']);
        $this->assertDatabaseCount('accounting_journal_entries', 1);
        $this->assertSame('0.00', $debt->installment_progress[0]['paid']);
        app(HistoricalReceivablePaymentService::class)->record($this->actor, $debt, $this->historicalPayment());
        $this->assertSame('0.00', $debt->fresh()->installment_progress[0]['paid']);
        $this->service->receive($this->actor, $debt, $this->payment(['amount' => '600.00']));
        $progress = $debt->fresh()->installment_progress;
        $this->assertSame('500.25', $progress[0]['paid']);
        $this->assertSame('0.00', $progress[0]['remaining']);
        $this->assertSame('99.75', $progress[1]['paid']);
        $this->assertSame('400.50', $progress[1]['remaining']);
        $this->assertSame('400.50', $debt->fresh()->outstanding);
        $this->assertDatabaseCount('accounting_journal_entries', 2);
        $this->assertDatabaseCount('accounting_receivable_payments', 1);
    }

    public function test_schedule_total_dates_and_stage_amounts_are_validated_before_posting(): void
    {
        foreach ([
            [['amount' => '500.00', 'due_date' => '2026-12-01']],
            [['amount' => '1000.50', 'due_date' => '2026-10-31']],
            [['amount' => '1000.50', 'due_date' => '2026-11-30']],
            [['amount' => '500.25', 'due_date' => '2027-01-01'], ['amount' => '500.25', 'due_date' => '2026-12-01']],
            [['amount' => '0', 'due_date' => '2026-12-01']],
            [['amount' => '1000.501', 'due_date' => '2026-12-01']],
            [['amount' => '1000.50', 'due_date' => '']],
        ] as $stages) {
            try {
                $this->debt(['contract_date' => '2026-12-01', 'payment_schedule' => $stages]);
                $this->fail('Invalid payment stages accepted');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertDatabaseCount('accounting_receivables', 0);
        $this->assertDatabaseCount('accounting_journal_entries', 0);
    }

    public function test_record_only_schedule_and_retries_do_not_post_or_duplicate_debts(): void
    {
        $input = ['token' => (string) Str::uuid(), 'affects_accounting' => '0', 'contract_date' => '2026-12-01', 'payment_schedule' => $this->schedule()];
        $debt = $this->debt($input);
        $this->assertSame($debt->id, $this->debt($input)->id);
        $this->assertDatabaseCount('accounting_receivables', 1);
        $this->assertDatabaseCount('accounting_journal_entries', 0);
        $changed = $input;
        $changed['payment_schedule'][0]['label'] = 'Changed';
        $this->expectException(ValidationException::class);
        $this->debt($changed);
    }

    public function test_grouped_amounts_are_saved_as_numbers_including_installment_stages(): void
    {
        $debt = $this->debt([
            'amount' => '1,000.50', 'original_amount' => '5,000.75', 'historical_paid_amount' => '4,000.25',
            'installment_amount' => '1,000.50',
            'payment_schedule' => [['amount' => '1,000.50', 'due_date' => '2026-12-01']],
        ])->fresh();
        $this->assertSame('1000.50', $debt->amount);
        $this->assertSame('5000.75', $debt->original_amount);
        $this->assertSame('4000.25', $debt->historical_paid_amount);
        $this->assertSame('1000.50', $debt->installment_amount);
        $this->assertSame('1000.50', $debt->payment_schedule[0]['amount']);
        $this->assertEquals(1000.50, AccountingJournalEntry::findOrFail($debt->journal_entry_id)->total_debit);
    }

    public function test_individual_pdf_contains_debt_history_schedule_and_correct_totals_without_posting(): void
    {
        $debt = $this->debt(['contract_number' => '<b>CONTRACT-123</b>', 'contract_date' => '2026-12-01', 'payment_schedule' => $this->schedule()]);
        $this->service->receive($this->actor, $debt, $this->payment());
        app(HistoricalReceivablePaymentService::class)->record($this->actor, $debt, $this->historicalPayment());
        $report = app(ReceivablePdfReport::class);
        $data = $report->manual($debt);
        $this->assertEquals(400.25, $data['totals']['debtor_paid']);
        $this->assertSame('600.25', $data['totals']['debtor_outstanding']);
        $this->assertSame('Owner', $data['payments'][0]['creator']);
        $html = view('tenant.accounting.receivables.pdf', $data + [
            'business' => $this->actor->business, 'currency' => 'TZS', 'issuedAt' => now(), 'generatedBy' => 'Owner',
        ])->render();
        $this->assertStringContainsString('&lt;b&gt;CONTRACT-123&lt;/b&gt;', $html);
        $this->assertStringContainsString('Final stage', $html);
        $this->assertStringContainsString('RECEIPT-OLD-1', $html);
        $this->assertStringNotContainsString(__('receivables.contact_name'), $html);
        $request = Request::create('/', 'GET');
        $request->setUserResolver(fn () => $this->actor);
        $response = app(AccountingReceivableController::class)->pdf($request, $debt, $this->service, $report);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('Receivable-'.$debt->id.'.pdf', $response->headers->get('Content-Disposition'));
        $this->assertDatabaseCount('accounting_journal_entries', 2);
        $this->assertDatabaseCount('accounting_receivable_payments', 1);
    }

    public function test_individual_pdf_rejects_wrong_tenant_and_unassigned_branch(): void
    {
        $debt = $this->debt();
        $controller = app(AccountingReceivableController::class);
        $request = Request::create('/', 'GET');
        $other = clone $this->actor;
        $other->business_id = 2;
        $request->setUserResolver(fn () => $other);
        try {
            $controller->pdf($request, $debt, $this->service, app(ReceivablePdfReport::class));
            $this->fail('Other tenant downloaded PDF');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        $manager = \Mockery::mock(User::class)->makePartial();
        $manager->business_id = 1;
        $manager->shouldReceive('isBusinessOwner')->andReturn(false);
        $manager->shouldReceive('assignedBranchIds')->andReturn([11]);
        $this->mock(AccountingAccess::class, fn ($mock) => $mock->shouldReceive('canViewReceivables')->andReturn(true));
        $request->setUserResolver(fn () => $manager);
        $this->expectException(HttpException::class);
        $controller->pdf($request, $debt, $this->service, app(ReceivablePdfReport::class));
    }

    public function test_sales_receivable_pdf_includes_payments_and_rejects_non_due_sales(): void
    {
        $id = DB::table('sales')->insertGetId([
            'business_id' => 1, 'branch_id' => 10, 'created_by' => 1, 'sale_no' => 'SAL-PDF',
            'sale_date' => '2026-11-01', 'sale_status' => 'completed', 'payment_status' => 'partial',
            'total' => 1000, 'paid_amount' => 400, 'due_amount' => 600,
        ]);
        DB::table('payments')->insert([
            'business_id' => 1, 'branch_id' => 10, 'payable_type' => \App\Models\Sale::class, 'payable_id' => $id,
            'method' => 'cash', 'amount' => 400, 'paid_at' => '2026-11-01 12:00', 'received_by' => 1,
        ]);
        $sale = \App\Models\Sale::findOrFail($id);
        $report = app(ReceivablePdfReport::class);
        $data = $report->sale($sale);
        $this->assertEquals(600, $data['totals']['debtor_outstanding']);
        $this->assertSame('Owner', $data['payments'][0]['creator']);
        $request = Request::create('/', 'GET');
        $request->setUserResolver(fn () => $this->actor);
        $response = app(AccountingReceivableController::class)->salePdf($request, $sale, app(AccountingAccess::class), $report);
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertDatabaseCount('accounting_journal_entries', 0);
        DB::table('sales')->where('id', $id)->update(['sale_status' => 'draft']);
        $this->expectException(HttpException::class);
        app(AccountingReceivableController::class)->salePdf($request, $sale, app(AccountingAccess::class), $report);
    }

    public function test_changed_contract_retry_is_rejected(): void
    {
        $token = (string) Str::uuid();
        $this->debt(['token' => $token, 'contract_number' => 'CTR-001']);
        $this->expectException(ValidationException::class);
        $this->debt(['token' => $token, 'contract_number' => 'CTR-002']);
    }

    public function test_index_includes_sales_debts_and_manual_debts_without_posting_duplicate_journals(): void
    {
        $debt = $this->debt();
        $this->service->receive($this->actor, $debt, $this->payment());
        DB::table('customers')->insert(['id' => 1, 'business_id' => 1, 'name' => 'RAPHAEL', 'phone' => '0712000000']);
        $base = ['business_id' => 1, 'branch_id' => 10, 'customer_id' => 1, 'sale_date' => '2026-11-01',
            'sale_status' => 'completed', 'payment_status' => 'partial', 'total' => 2660000, 'paid_amount' => 2000000, 'due_amount' => 660000];
        DB::table('sales')->insert([
            $base + ['sale_no' => 'SAL-00048'],
            array_replace($base, ['sale_no' => 'SAL-00197', 'customer_id' => null, 'total' => 45000, 'paid_amount' => 40000, 'due_amount' => 5000]),
            array_replace($base, ['sale_no' => 'PROFORMA', 'sale_status' => 'proforma']),
            array_replace($base, ['sale_no' => 'DRAFT', 'sale_status' => 'draft']),
            array_replace($base, ['sale_no' => 'CANCELLED', 'sale_status' => 'cancelled']),
            array_replace($base, ['sale_no' => 'PAID', 'paid_amount' => 2660000, 'due_amount' => 0, 'payment_status' => 'paid']),
            array_replace($base, ['sale_no' => 'OTHER-TENANT', 'business_id' => 2, 'branch_id' => 20]),
            array_replace($base, ['sale_no' => 'OTHER-BRANCH', 'branch_id' => 11]),
        ]);
        $before = AccountingJournalEntry::count();
        $controller = app(AccountingReceivableController::class);
        $request = Request::create('/', 'GET', ['branch_id' => 10]);
        $request->setUserResolver(fn () => $this->actor);
        $data = $controller->index($request, $this->service, app(AccountingAccess::class))->getData();
        $this->assertSame(2, $data['dueSales']->total());
        $this->assertSame(665000.0, $data['salesOutstanding']);
        $this->assertEquals(665600.25, $data['total'] - $data['paid']);
        $this->assertSame(1, $data['receivables']->total());
        foreach (['RAPHAEL' => 'SAL-00048', 'SAL-00197' => 'SAL-00197', '0712000000' => 'SAL-00048'] as $search => $number) {
            $request = Request::create('/', 'GET', ['branch_id' => 10, 'search' => $search]);
            $request->setUserResolver(fn () => $this->actor);
            $data = $controller->index($request, $this->service, app(AccountingAccess::class))->getData();
            $this->assertSame($number, $data['dueSales']->sole()->sale_no);
        }
        $this->assertSame($before, AccountingJournalEntry::count());
        $this->assertDatabaseCount('accounting_receivables', 1);
    }

    private function payment(array $overrides = []): array
    {
        return array_replace([
            'token' => (string) Str::uuid(), 'amount' => '400.25', 'paid_on' => '2026-11-12',
            'receiving_account_id' => AccountingAccount::where('code', '1110')->value('id'),
        ], $overrides);
    }

    public function test_manual_debt_posts_receivable_and_equity_without_sales_and_receipts_settle_exact_balance(): void
    {
        $debt = $this->debt();
        $entry = AccountingJournalEntry::findOrFail($debt->journal_entry_id);
        $this->assertSame('manual', $entry->entry_type);
        $this->assertEquals(1000.50, $entry->total_debit);
        $this->assertEquals(1000.50, $entry->total_credit);
        $ar = AccountingAccount::where('code', '1140')->value('id');
        $capital = AccountingAccount::where('code', '3100')->value('id');
        $this->assertDatabaseHas('accounting_journal_lines', ['journal_entry_id' => $entry->id, 'account_id' => $ar, 'debit' => 1000.50]);
        $this->assertDatabaseHas('accounting_journal_lines', ['journal_entry_id' => $entry->id, 'account_id' => $capital, 'credit' => 1000.50]);
        $this->service->receive($this->actor, $debt, $this->payment());
        $this->assertSame('600.25', $debt->fresh()->outstanding);
        $this->service->receive($this->actor, $debt, $this->payment(['amount' => '600.25']));
        $this->assertSame('0.00', $debt->fresh()->outstanding);
        $this->assertDatabaseCount('accounting_journal_entries', 3);
        $this->assertEquals(0, DB::table('accounting_journal_lines')->where('account_id', $ar)->sum(DB::raw('debit - credit')));
        $this->assertEquals(1000.50, DB::table('accounting_journal_lines')->where('account_id', AccountingAccount::where('code', '1110')->value('id'))->sum('debit'));
    }

    public function test_retries_do_not_duplicate_debts_or_payments(): void
    {
        $token = (string) Str::uuid();
        $debt = $this->debt(['token' => $token]);
        $this->assertSame($debt->id, $this->debt(['token' => $token])->id);
        $input = $this->payment();
        $payment = $this->service->receive($this->actor, $debt, $input);
        $this->assertSame($payment->id, $this->service->receive($this->actor, $debt, $input)->id);
        $this->assertDatabaseCount('accounting_receivables', 1);
        $this->assertDatabaseCount('accounting_receivable_payments', 1);
        $this->assertDatabaseCount('accounting_journal_entries', 2);
        $this->expectException(ValidationException::class);
        $this->service->receive($this->actor, $debt, array_replace($input, ['amount' => '300.00']));
    }

    public function test_changed_debt_retry_is_rejected(): void
    {
        $token = (string) Str::uuid();
        $this->debt(['token' => $token]);
        $this->expectException(ValidationException::class);
        $this->debt(['token' => $token, 'debtor_name' => 'Someone else']);
    }

    public function test_overpayment_is_rejected_without_additional_journals(): void
    {
        $debt = $this->debt();
        $this->service->receive($this->actor, $debt, $this->payment());
        try {
            $this->service->receive($this->actor, $debt, $this->payment(['amount' => '600.26']));
            $this->fail('Overpayment accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }
        $this->assertDatabaseCount('accounting_journal_entries', 2);
        $this->assertDatabaseCount('accounting_receivable_payments', 1);
    }

    public function test_wrong_tenant_and_unassigned_branch_are_rejected(): void
    {
        $debt = $this->debt();
        $other = clone $this->actor;
        $other->business_id = 2;
        try {
            $this->service->authorize($other, $debt);
            $this->fail('Other business accessed debt');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        $manager = \Mockery::mock(User::class)->makePartial();
        $manager->business_id = 1;
        $manager->shouldReceive('isBusinessOwner')->andReturn(false);
        $manager->shouldReceive('assignedBranchIds')->andReturn([11]);
        $this->mock(AccountingAccess::class, fn ($mock) => $mock->shouldReceive('canViewReceivables')->andReturn(true));
        $this->expectException(HttpException::class);
        $this->service->authorize($manager, $debt);
    }

    public function test_closed_period_rejects_debt_and_payment_atomically(): void
    {
        $debt = $this->debt();
        DB::table('accounting_periods')->where('business_id', 1)->update(['status' => 'closed']);
        foreach (['debt', 'payment'] as $operation) {
            try {
                $operation === 'debt' ? $this->debt() : $this->service->receive($this->actor, $debt, $this->payment());
                $this->fail('Closed period accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('entry_date', $e->errors());
            }
        }
        $this->assertDatabaseCount('accounting_receivables', 1);
        $this->assertDatabaseCount('accounting_journal_entries', 1);
        $this->assertDatabaseCount('accounting_receivable_payments', 0);
    }

    public function test_receivable_journals_cannot_be_reversed_independently(): void
    {
        $debt = $this->debt();
        $this->expectException(ValidationException::class);
        app(AccountingJournalService::class)->reverse($this->actor, $debt->journal_entry_id, ['entry_date' => '2026-11-12', 'reason' => 'Test']);
    }

    public function test_invalid_payment_accounts_and_dates_are_rejected(): void
    {
        $debt = $this->debt();
        foreach ([
            ['receiving_account_id' => $debt->receivable_account_id],
            ['paid_on' => '2026-10-31'], ['paid_on' => '2026-11-13'], ['amount' => '0'], ['amount' => '1.001'],
        ] as $override) {
            try {
                $this->service->receive($this->actor, $debt, $this->payment($override));
                $this->fail('Invalid payment accepted');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertDatabaseCount('accounting_receivable_payments', 0);
    }

    public function test_read_only_permission_cannot_open_the_create_page(): void
    {
        $this->mock(AccountingAccess::class, fn ($mock) => $mock->shouldReceive('canManageReceivables')->andReturn(false));
        $request = Request::create('/tenant/accounting/receivables/create');
        $request->setUserResolver(fn () => $this->actor);
        $this->expectException(HttpException::class);
        app(AccountingReceivableController::class)->create($request, $this->service, app(AccountingAccess::class));
    }

    public function test_read_only_permission_cannot_record_a_debt(): void
    {
        $this->mock(AccountingAccess::class, fn ($mock) => $mock->shouldReceive('canManageReceivables')->andReturn(false));
        $this->expectException(HttpException::class);
        $this->debt();
    }

    public function test_pages_render_debtor_names_and_payment_history(): void
    {
        $debt = $this->debt(['debtor_name' => '<script>Asha</script>', 'contract_number' => '<b>CTR-001</b>', 'debtor_address' => '<b>Arusha</b>', 'debt_description' => '<script>equipment</script>', 'payment_terms' => 'Monthly installments', 'contract_date' => '2026-12-01', 'payment_schedule' => $this->schedule()]);
        app(HistoricalReceivablePaymentService::class)->record($this->actor, $debt, $this->historicalPayment(['received_by' => '<script>Old cashier</script>']));
        $saleId = DB::table('sales')->insertGetId([
            'business_id' => 1, 'branch_id' => 10, 'created_by' => 1, 'sale_no' => 'SAL-CREDIT',
            'sale_date' => '2026-11-01', 'sale_status' => 'completed', 'payment_status' => 'partial',
            'total' => 1000, 'paid_amount' => 500, 'due_amount' => 500,
        ]);
        $this->service->receive($this->actor, $debt, $this->payment());
        $this->actingAs($this->actor);
        View::share('errors', new ViewErrorBag);
        $viewDir = sys_get_temp_dir().'/receivable-views-'.Str::uuid();
        mkdir($viewDir.'/layouts', 0700, true);
        file_put_contents($viewDir.'/layouts/business.blade.php', "@yield('content') @stack('scripts')");
        View::getFinder()->prependLocation($viewDir);
        try {
            $request = Request::create('/tenant/accounting/receivables');
            $request->setUserResolver(fn () => $this->actor);
            $controller = app(AccountingReceivableController::class);
            $index = $controller->index($request, $this->service, app(AccountingAccess::class))->render();
            $this->assertStringContainsString('&lt;script&gt;Asha&lt;/script&gt;', $index);
            $this->assertStringContainsString('600.25', $index);
            $this->assertStringContainsString('&lt;b&gt;CTR-001&lt;/b&gt;', $index);
            $this->assertStringContainsString(route('tenant.accounting.receivables.create'), $index);
            $this->assertStringContainsString(route('tenant.accounting.receivables.pdf', $debt), $index);
            $this->assertStringContainsString(route('tenant.accounting.receivables.sales.pdf', $saleId), $index);
            $this->assertStringNotContainsString('addReceivableModal', $index);
            $create = $controller->create($request, $this->service, app(AccountingAccess::class))->render();
            $this->assertStringContainsString('name="contract_number"', $create);
            $this->assertStringContainsString('id="debtor-affects-accounting"', $create);
            $this->assertStringContainsString('js/receivable-create-accounting.js', $create);
            $this->assertStringContainsString('id="add-payment-stage"', $create);
            $this->assertStringContainsString('js/receivable-payment-schedule.js', $create);
            $this->assertStringContainsString('enctype="multipart/form-data"', $create);
            $this->assertStringContainsString('name="attachments[]"', $create);
            $this->assertStringContainsString('js/receivable-create-validation.js', $create);
            $this->assertStringContainsString('id="receivable-validation-config"', $create);
            $this->assertStringContainsString('history_mismatch', $create);
            $this->assertStringContainsString(route('tenant.accounting.receivables.store'), $create);
            $this->assertStringContainsString(route('tenant.accounting.receivables.index'), $create);
            $this->assertStringContainsString(route('tenant.accounting.receivables.sales.payment', $saleId), $index);
            $salePayment = $controller->salePayment($request, \App\Models\Sale::findOrFail($saleId),
                app(\App\Services\Tenant\Accounting\SalesReceivablePaymentService::class))->render();
            $this->assertStringContainsString(route('tenant.accounting.receivables.sales.pay', $saleId), $salePayment);
            $this->assertStringContainsString('name="token"', $salePayment);
            $this->assertStringContainsString('max="500.00"', $salePayment);
            $show = $controller->show($request, $debt, $this->service, app(AccountingAccess::class))->render();
            $this->assertStringContainsString('400.25', $show);
            $this->assertStringContainsString('Owner', $show);
            $this->assertStringContainsString('2026-11-12 12:00', $show);
            $this->assertStringContainsString('&lt;script&gt;Old cashier&lt;/script&gt;', $show);
            $this->assertStringContainsString('RECEIPT-OLD-1', $show);
            $this->assertStringContainsString(route('tenant.accounting.receivables.pay', $debt), $show);
            $this->assertStringContainsString('name="affects_accounting"', $show);
            $this->assertStringContainsString('id="receivablePaymentModal"', $show);
            $this->assertStringContainsString('data-bs-target="#receivablePaymentModal"', $show);
            $this->assertStringContainsString('class="modal-content"', $show);
            $this->assertStringContainsString('js/receivable-payment-mode.js', $show);
            $this->assertStringContainsString('&lt;b&gt;CTR-001&lt;/b&gt;', $show);
            $this->assertStringContainsString('&lt;b&gt;Arusha&lt;/b&gt;', $show);
            $this->assertStringContainsString('&lt;script&gt;equipment&lt;/script&gt;', $show);
            $this->assertStringContainsString('Monthly installments', $show);
            $this->assertStringContainsString('Final stage', $show);
            $this->assertStringContainsString('data-stage-payment="100.00"', $show);
            $this->assertStringContainsString('600.25', $show);
            $this->assertStringNotContainsString('<script>Asha</script>', $show);
        } finally {
            unlink($viewDir.'/layouts/business.blade.php');
            rmdir($viewDir.'/layouts');
            rmdir($viewDir);
        }
    }
}
