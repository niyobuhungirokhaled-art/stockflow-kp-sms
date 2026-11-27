<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\ExpenseCategoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ExpenseCategoriesTest extends TestCase
{
    private User $actor;
    private ExpenseCategoryService $categories;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('businesses', fn (Blueprint $t) => $t->id());
        Schema::create('expenses', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('business_id'); $t->string('category')->nullable();
        });
        DB::table('businesses')->insert([['id' => 1], ['id' => 2]]);
        (require database_path('migrations/2026_11_17_180000_create_expense_categories_table.php'))->up();
        $this->actor = (new User)->forceFill(['id' => 1, 'business_id' => 1]);
        $this->categories = app(ExpenseCategoryService::class);
        $this->mock(AccountingAccess::class, fn ($mock) => $mock->shouldReceive('canManage')->andReturn(true));
    }

    public function test_defaults_are_available_once_per_business_without_accounts_or_transactions(): void
    {
        $first = $this->categories->all(1);
        $this->assertCount(26, $first);
        $this->assertCount(26, $this->categories->all(1));
        $this->assertCount(6, $first->where('account_code', '5230'));
        $this->assertCount(5, $first->where('account_code', '5240'));
        $this->assertCount(7, $first->where('account_code', '5291'));
        $this->assertCount(8, $first->where('account_code', '5300'));
        $this->categories->all(2);
        $this->assertDatabaseCount('expense_categories', 52);
        $this->assertDatabaseCount('expenses', 0);
        $this->assertFalse(Schema::hasTable('accounting_journal_entries'));
    }

    public function test_save_can_disable_defaults_and_add_custom_categories_without_touching_other_businesses(): void
    {
        $all = $this->categories->all(1);
        $this->categories->all(2);
        $fuel = $all->firstWhere('template_key', 'fuel');
        DB::table('expenses')->insert(['business_id' => 1, 'category' => 'Electricity']);
        $this->categories->save($this->actor, ['active_ids' => [$fuel->id], 'custom_name' => 'Generator fuel', 'custom_account_code' => '5240']);
        $this->assertCount(2, $this->categories->all(1)->where('is_active', true));
        $this->assertCount(26, $this->categories->all(2)->where('is_active', true));
        $this->assertDatabaseHas('expenses', ['business_id' => 1, 'category' => 'Electricity']);
        $form = $this->categories->formData($this->actor);
        $this->assertFalse($form['expenseCategories']->contains('name', 'Electricity'));
        $this->assertFalse($form['previousExpenseCategories']->contains('Electricity'));
        $this->categories->save($this->actor, ['active_ids' => [$fuel->id], 'custom_name' => 'generator FUEL', 'custom_account_code' => '5240']);
        $this->assertDatabaseCount('expense_categories', 53);
    }

    public function test_other_business_category_ids_are_rejected_atomically(): void
    {
        $this->categories->all(1);
        $other = $this->categories->all(2)->first();
        try {
            $this->categories->save($this->actor, ['active_ids' => [$other->id], 'custom_account_code' => '5230']);
            $this->fail('Other business category accepted');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
        $this->assertCount(26, $this->categories->all(1)->where('is_active', true));
    }

    public function test_conflicting_category_group_rolls_back_and_managing_requires_permission(): void
    {
        $this->categories->all(1);
        try {
            $this->categories->save($this->actor, ['custom_name' => 'Fuel', 'custom_account_code' => '5230']);
            $this->fail('Conflicting group accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('custom_name', $e->errors());
        }
        $this->assertCount(26, $this->categories->all(1)->where('is_active', true));
        $this->mock(AccountingAccess::class, fn ($mock) => $mock->shouldReceive('canManage')->andReturn(false));
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->categories->save($this->actor, ['custom_account_code' => '5230']);
    }

    public function test_utilities_expands_to_show_active_categories_without_converting_the_posting_account(): void
    {
        $categories = $this->categories->all(1);
        $this->categories->save($this->actor, [
            'active_ids' => $categories->reject(fn ($c) => $c->template_key === 'water')->pluck('id')->all(),
            'custom_name' => 'Generator service', 'custom_account_code' => '5230',
        ]);
        $node = (new AccountingAccount)->forceFill([
            'id' => 100, 'code' => '5230', 'name' => 'Utilities', 'type' => 'expense',
            'normal_balance' => 'debit', 'is_active' => true, 'is_group' => false,
        ]);
        $html = view('tenant.accounting.accounts.tree', [
            'nodes' => collect([$node]), 'children' => collect(), 'depth' => 1,
            'balances' => [], 'canManage' => true, 'canCreateExpense' => true,
            'expenseCategories' => $this->categories->all(1),
        ])->render();
        $this->assertStringContainsString('<details', $html);
        $this->assertSame(6, substr_count($html, 'data-category-item'));
        $this->assertStringContainsString('Generator service', $html);
        $this->assertStringContainsString('Electricity', $html);
        $this->assertStringNotContainsString('>Water<', $html);
        $this->assertStringNotContainsString('>Fuel<', $html);
        $this->assertStringContainsString(route('tenant.expenses.create', ['category' => 'Electricity']), $html);
        $this->assertStringContainsString('data-bs-target="#expenseCategoriesModal"', $html);
        $this->assertFalse($node->is_group);
    }

    public function test_dropdown_preserves_existing_custom_values_and_maps_defaults_to_the_correct_accounts(): void
    {
        DB::table('expenses')->insert([['business_id' => 1, 'category' => 'Old local category'], ['business_id' => 2, 'category' => 'Other tenant secret']]);
        $data = $this->categories->formData($this->actor);
        $html = view('tenant.expenses.category_fields', $data + [
            'expense' => (object) ['category' => 'Old local category'], 'errors' => new ViewErrorBag,
            'expenseAccounts' => collect([
                (new AccountingAccount)->forceFill(['id' => 10, 'code' => '5230']),
                (new AccountingAccount)->forceFill(['id' => 11, 'code' => '5240']),
                (new AccountingAccount)->forceFill(['id' => 12, 'code' => '5291']),
                (new AccountingAccount)->forceFill(['id' => 13, 'code' => '5300']),
            ]),
        ])->render();
        $this->assertStringContainsString('value="Electricity" data-account-id="10"', $html);
        $this->assertStringContainsString('value="Fuel" data-account-id="11"', $html);
        $this->assertStringContainsString('value="Social Media Marketing" data-account-id="12"', $html);
        $this->assertStringContainsString('value="TikTok Subscription" data-account-id="13"', $html);
        $this->assertStringContainsString('value="StockFlow KP Subscription" data-account-id="13"', $html);
        $this->assertStringContainsString('value="AI Tools and Information Services" data-account-id="13"', $html);
        $this->assertStringContainsString('Old local category', $html);
        $this->assertStringNotContainsString('Other tenant secret', $html);
        $this->assertStringContainsString('value="__custom__"', $html);
        $modal = view('tenant.accounting.accounts.expense_categories', ['expenseCategories' => $data['expenseCategories'], 'errors' => new ViewErrorBag])->render();
        $this->assertStringContainsString('name="active_ids[]"', $modal);
        $this->assertStringContainsString('name="custom_name"', $modal);
    }
}
