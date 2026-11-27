<?php

namespace Tests\Feature;

use App\Models\{AccountingJournalEntry, AccountingLoan, User};
use App\Services\Tenant\Accounting\{AccountingMappingService, LoanService};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FixedLoanInterestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('Requires isolated SQLite database.');
        }
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::disableForeignKeyConstraints();
        Schema::create('accounting_journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('sync_key')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_10_28_180000_create_accounting_loans_tables.php'))->up();
        (require database_path('migrations/2026_11_14_180000_add_fixed_interest_amount_to_accounting_loans.php'))->up();
        $this->mock(AccountingMappingService::class, function ($mock) {
            $mock->shouldReceive('resolveMappedAccounts')->andReturn(['operating_expenses' => (object) ['id' => 9]]);
        });
    }

    private function attach(array $terms = []): AccountingLoan
    {
        $actor = (new User)->forceFill(['id' => 1, 'business_id' => 1]);
        $entry = new AccountingJournalEntry;
        $entry->save();

        return app(LoanService::class)->attach($actor, [
            'entry_date' => '2026-11-01', 'amount' => 26700000, 'lender' => 'MILLIONAIRE CLUB',
            'branch_id' => 1, 'liability_account_id' => 2, 'receiving_account_id' => 3,
        ], array_replace([
            'term_length' => 15, 'frequency' => 'monthly', 'first_due_on' => '2026-11-30',
            'interest_method' => 'flat', 'interest_rate' => 11, 'fixed_interest_amount' => 3300000,
        ], $terms), $entry);
    }

    public function test_agreed_interest_persists_and_produces_fifteen_two_million_payments(): void
    {
        $loan = $this->attach()->fresh();
        $this->assertSame('3300000.00', $loan->fixed_interest_amount);
        $this->assertEquals(0, $loan->interest_rate);
        $this->assertCount(15, $loan->installments);
        $this->assertEquals(26700000, $loan->installments->sum('principal'));
        $this->assertEquals(3300000, $loan->installments->sum('interest'));
        foreach ($loan->installments as $row) {
            $this->assertEquals(2000000, (float) $row->principal + (float) $row->interest);
        }
        $statement = app(LoanService::class)->statement($loan, '2026-11-14');
        $this->assertEquals(30000000, $statement['totalRemaining']);
    }

    public function test_blank_amount_retains_percentage_calculation_and_zero_overrides_it(): void
    {
        $percentage = $this->attach(['fixed_interest_amount' => null]);
        $this->assertNull($percentage->fresh()->fixed_interest_amount);
        $this->assertEquals(3671250, $percentage->installments()->sum('interest'));
        $free = $this->attach(['fixed_interest_amount' => 0]);
        $this->assertSame('0.00', $free->fresh()->fixed_interest_amount);
        $this->assertEquals(0, $free->installments()->sum('interest'));
    }

    public function test_fixed_interest_cannot_be_combined_with_reducing_interest(): void
    {
        $this->expectException(ValidationException::class);
        $this->attach(['interest_method' => 'reducing']);
    }

    public function test_negative_agreed_interest_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->attach(['fixed_interest_amount' => -1]);
    }
}
