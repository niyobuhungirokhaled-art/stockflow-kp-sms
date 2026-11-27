<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingJournalLine;
use App\Models\AccountingLoan;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class LiabilityWorkspaceViewTest extends TestCase
{
    private function renderWorkspace(string $section = 'loans', bool $manage = true, bool $empty = false, bool $fixed = false): string
    {
        $business = (new Business)->forceFill(['id' => 1])->setRelation('settings', null);
        $business->setRelation('activeSubscription', (new Subscription(['status' => 'active']))
            ->setRelation('plan', new Plan(['name' => 'Enterprise'])));
        $actor = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'role' => $manage ? 'business_owner' : 'seller']);
        $actor->setRelation('business', $business)->setRelation('permissions', collect([new Permission(['name' => 'view_liabilities'])]));
        $this->actingAs($actor);
        $request = Request::create('/tenant/accounting/liabilities', 'GET', ['section' => $section, 'branch_id' => 10, 'as_of_date' => '2026-11-11']);
        $request->setLaravelSession($this->app['session']->driver());
        $this->app->instance('request', $request);
        $branch = (new Branch)->forceFill(['id' => 10, 'name' => 'Main Branch']);
        $loans = collect();
        $summaries = [];
        foreach ($empty ? [] : ['NMB Bank', 'CRDB Business Finance', 'Equipment Finance'] as $index => $name) {
            $loan = (new AccountingLoan)->forceFill([
                'id' => $index + 1, 'business_id' => 1, 'branch_id' => 10, 'lender' => $name,
                'reference' => 'LN-2026-00'.($index + 1), 'principal' => 6000000,
                'interest_rate' => '12.00', 'frequency' => 'monthly', 'matures_on' => '2027-11-11',
                'fixed_interest_amount' => $fixed ? 3300000 : null,
            ]);
            $loan->setRelation('payments', $index === 2 ? collect([(object) ['id' => 1]]) : collect());
            $paid = $index === 2;
            $remaining = $paid ? 0 : ($index === 0 ? 4200000 : 3000000);
            $loans->push($loan);
            $summaries[$loan->id] = [
                'principalRemaining' => $remaining, 'totalRemaining' => $remaining,
                'overdueAmount' => $index === 0 ? 350000 : 0,
                'rows' => $paid ? collect() : collect([(object) [
                    'remaining' => 35000000, 'installment' => (object) ['due_on' => CarbonImmutable::parse($index === 0 ? '2026-11-01' : '2026-12-01')],
                ]]),
            ];
        }
        $account = (new AccountingAccount)->forceFill(['id' => 7, 'code' => '2310', 'name' => 'Bank Loans', 'type' => 'liability']);
        $entry = (new AccountingJournalEntry)->forceFill(['id' => 9, 'entry_date' => '2026-11-10', 'entry_number' => 'JE-2026-001', 'description' => 'Business loan received']);
        $entry->setRelation('branch', $branch)->setRelation('lines', collect([
            (new AccountingJournalLine)->forceFill(['credit' => 7200000, 'debit' => 0])->setRelation('account', $account),
        ]));
        $path = route('tenant.accounting.liabilities.index');
        $loanPaginator = (new LengthAwarePaginator($loans, $empty ? 0 : 23, 10, 1, ['path' => $path, 'pageName' => 'loans_page']))->appends($request->query());
        $entries = (new LengthAwarePaginator($empty ? [] : [$entry], $empty ? 0 : 30, 15, 1, ['path' => $path]))->appends($request->query());
        $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/accounting/liabilities/index.blade.php')));

        return Blade::render($source."\n@yield('content')\n@stack('styles')", [
            'asOfDate' => '2026-11-11', 'branchId' => 10, 'branches' => collect([$branch]),
            'balances' => $empty ? collect() : collect([(object) ['account' => $account, 'balance' => 7200000]]),
            'loans' => $loanPaginator, 'loanSummaries' => $summaries, 'entries' => $entries,
            'canManage' => $manage, 'errors' => new ViewErrorBag,
        ]);
    }

    public function test_loans_are_the_primary_view_with_direct_payment_links_and_accurate_statuses(): void
    {
        $html = $this->renderWorkspace();
        $this->assertStringContainsString('NMB Bank', $html);
        $this->assertStringContainsString(__('accounting.liabilities_view_pay'), html_entity_decode($html));
        $this->assertStringContainsString('30% principal repaid', $html);
        $this->assertStringContainsString(__('accounting.loan_overdue'), $html);
        $this->assertStringContainsString(__('accounting.loan_paid'), $html);
        $this->assertStringContainsString(__('accounting.liabilities_current_page'), $html);
        $this->assertStringContainsString('loans_page=2', $html);
        $this->assertStringNotContainsString('loanDrawer-', $html);
        $this->assertStringNotContainsString('JE-2026-001', $html);
        $this->assertStringNotContainsString('name="amount"', $html);
        $this->assertStringContainsString('data-bs-target="#deleteLoan-1"', $html);
        $this->assertStringContainsString('name="reason"', $html);
        $this->assertStringContainsString(route('tenant.accounting.liabilities.edit', 1), $html);
        $this->assertStringContainsString(route('tenant.accounting.liabilities.edit', 2), $html);
        $this->assertStringNotContainsString(route('tenant.accounting.liabilities.edit', 3), $html);
        $this->assertStringNotContainsString('data-bs-target="#deleteLoan-3"', $html);
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $this->assertCount(1, $xpath->query('//nav[contains(@class,"liabilities-tabs")]/a[@aria-current="page"]'));
        $this->assertCount(3, $xpath->query('//a[contains(@class,"liabilities-lender") and contains(@href,"as_of_date=2026-11-11")]'));
        if ($directory = getenv('LIABILITY_PREVIEW_DIR')) {
            if (! is_dir($directory)) {
                mkdir($directory, 0700, true);
            }
            file_put_contents($directory.'/workspace.html', '<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="file://'.public_path('assets/css/hope-ui.min.css').'"></head><body style="font-family:Arial,sans-serif;background:#f4f6fa;padding:20px">'.$html.'</body></html>');
        }
    }

    public function test_account_and_history_views_preserve_date_branch_and_pagination_context(): void
    {
        $accounts = $this->renderWorkspace('accounts');
        $this->assertStringContainsString('Bank Loans', $accounts);
        $this->assertStringContainsString('account_id=7', $accounts);
        $this->assertStringNotContainsString('NMB Bank', $accounts);
        $history = $this->renderWorkspace('history');
        $this->assertStringContainsString('JE-2026-001', $history);
        $this->assertStringContainsString('section=history', $history);
        $this->assertStringContainsString('branch_id=10', $history);
        $this->assertStringContainsString('page=2', $history);
    }

    public function test_agreed_interest_is_shown_instead_of_a_percentage_in_both_languages(): void
    {
        foreach (['en', 'sw'] as $locale) {
            app()->setLocale($locale);
            $html = html_entity_decode($this->renderWorkspace(fixed: true));
            $this->assertStringContainsString(__('accounting.loan_fixed_interest_summary', [
                'amount' => '3,300,000.00', 'currency' => 'TZS',
            ]), $html);
            $this->assertStringNotContainsString('12.00%', $html);
            $form = view('tenant.accounting.liabilities.terms', [
                'loan' => new AccountingLoan(['fixed_interest_amount' => 3300000, 'first_due_on' => '2026-11-30']),
                'expenseAccounts' => collect(),
            ])->render();
            $this->assertStringContainsString('name="fixed_interest_amount"', $form);
            $this->assertStringContainsString('value="3300000.00"', $form);
        }
    }

    public function test_read_only_and_empty_views_render_in_both_languages(): void
    {
        foreach (['en', 'sw'] as $locale) {
            app()->setLocale($locale);
            $readonly = $this->renderWorkspace('loans', false);
            $this->assertStringNotContainsString(route('tenant.accounting.liabilities.create'), $readonly);
            $this->assertStringNotContainsString(__('accounting.liabilities_view_pay'), html_entity_decode($readonly));
            $this->assertStringContainsString(__('accounting.liabilities_view_details'), $readonly);
            $this->assertStringNotContainsString('data-bs-target="#deleteLoan-', $readonly);
            $this->assertStringNotContainsString(route('tenant.accounting.liabilities.edit', 1), $readonly);
            $empty = $this->renderWorkspace('loans', true, true);
            $this->assertStringContainsString(__('accounting.loan_register_empty'), $empty);
            $this->assertStringNotContainsString('accounting.liabilities_', strip_tags($empty));
        }
    }
}
