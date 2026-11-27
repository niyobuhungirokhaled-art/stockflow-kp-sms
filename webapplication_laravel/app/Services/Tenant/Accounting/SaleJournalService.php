<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalEntry;
use App\Models\Business;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SaleJournalService
{
    public function enabled(?User $actor): bool
    {
        return $actor && Schema::hasTable('accounting_journal_entries')
            && app(AccountingAccess::class)->availableTo($actor);
    }

    public function lockBusiness(?User $actor): void
    {
        if ($this->enabled($actor)) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
        }
    }

    /** Post once, after items and initial payments have been saved. */
    public function sale(?User $actor, Sale $sale): ?AccountingJournalEntry
    {
        if (! $this->enabled($actor) || $sale->sale_status === 'proforma' || $sale->payment_status === 'proforma') {
            return null;
        }
        abort_unless((int) $actor->business_id === (int) $sale->business_id, 403);

        return DB::transaction(function () use ($actor, $sale) {
            $this->lockBusiness($actor);
            $key = 'sales:sale:'.$sale->id;
            $existing = $this->entry($sale, $key);
            if ($existing) {
                return $existing;
            }
            $amount = round((float) $sale->total, 2);
            $cost = round((float) $sale->items()->sum('total_cost'), 2);
            if ($amount <= 0 && $cost <= 0) {
                return null;
            }
            app(ChartOfAccountsService::class)->initialize($sale->business_id);
            $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($sale->business_id, $sale->branch_id);
            $lines = [];
            $this->pair($lines, $mapped, 'accounts_receivable', 'sales_revenue', $amount);
            $this->pair($lines, $mapped, 'cost_of_goods_sold', 'inventory_asset', $cost);
            $entry = $this->post($actor, $sale, $key, $sale->sale_date->toDateString(), __('accounting.sale_journal', ['no' => $sale->sale_no]), $lines);
            foreach ($sale->payments()->where('amount', '>', 0)->get() as $payment) {
                $this->payment($actor, $sale, $payment);
            }

            return $entry;
        });
    }

    public function payment(?User $actor, Sale $sale, Payment $payment, ?int $depositAccountId = null): ?AccountingJournalEntry
    {
        if (! $this->enabled($actor) || ! $this->entry($sale, 'sales:sale:'.$sale->id)) {
            return null; // Historical sales remain in the existing operations-sync workflow.
        }
        abort_unless((int) $actor->business_id === (int) $sale->business_id
            && (int) $payment->business_id === (int) $sale->business_id
            && (int) $payment->branch_id === (int) $sale->branch_id
            && (int) $payment->payable_id === (int) $sale->id
            && in_array($payment->payable_type, [Sale::class, (new Sale)->getMorphClass(), 'sale'], true), 403);
        if ((float) $payment->amount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($actor, $sale, $payment, $depositAccountId) {
            $this->lockBusiness($actor);
            $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($sale->business_id, $sale->branch_id);
            $source = $this->entry($sale, 'sales:sale:'.$sale->id)->load('lines.account');
            $receivable = $source->lines->first(fn ($line) => $line->account->type === AccountType::Asset && (float) $line->debit > 0);
            if ($receivable) {
                $mapped['accounts_receivable'] = $receivable->account;
            }
            $channel = app(AccountingMappingService::class)->classifyPaymentMethod($payment->method);
            if ($depositAccountId) {
                $chosenAccount = app(ManualReceivableService::class)
                    ->receivingAccounts($actor, (int) $sale->branch_id)
                    ->firstWhere('id', $depositAccountId);
                if (! $chosenAccount) {
                    throw ValidationException::withMessages([
                        'deposit_account_id' => 'Selected deposit account is not available for this branch.',
                    ]);
                }
                $mapped['payment_'.$channel] = $chosenAccount;
            }
            $lines = [];
            $this->pair($lines, $mapped, 'payment_'.$channel, 'accounts_receivable', (float) $payment->amount);

            return $this->post($actor, $sale, 'sales:payment:'.$payment->id,
                $payment->paid_at->toDateString(), __('accounting.sale_payment_journal', ['no' => $sale->sale_no]), $lines);
        });
    }

    public function refund(User $actor, Sale $sale, Payment $payment): ?AccountingJournalEntry
    {
        if (! $this->enabled($actor) || ! $this->entry($sale, 'sales:sale:'.$sale->id)) {
            return null;
        }
        abort_unless((int) $actor->business_id === (int) $sale->business_id
            && (int) $payment->business_id === (int) $sale->business_id
            && (int) $payment->branch_id === (int) $sale->branch_id
            && (int) $payment->payable_id === (int) $sale->id
            && $payment->payable_type === $sale->getMorphClass() && (float) $payment->amount < 0, 403);

        return DB::transaction(function () use ($actor, $sale, $payment) {
            $this->lockBusiness($actor);
            $source = $this->entry($sale, 'sales:sale:'.$sale->id)->load('lines.account');
            $receivable = $source->lines->first(fn ($line) => $line->account->type === AccountType::Asset && (float) $line->debit > 0);
            $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($sale->business_id, $sale->branch_id);
            if ($receivable) {
                $mapped['accounts_receivable'] = $receivable->account;
            }
            $channel = app(AccountingMappingService::class)->classifyPaymentMethod($payment->method);
            $lines = [];
            $this->pair($lines, $mapped, 'accounts_receivable', 'payment_'.$channel, -(float) $payment->amount);

            return $this->post($actor, $sale, 'sales:payment:'.$payment->id, $payment->paid_at->toDateString(),
                __('messages.sale_edit_refund_note', ['no' => $sale->sale_no]), $lines);
        });
    }

    public function returned(?User $actor, Sale $sale, SaleReturn $return): ?AccountingJournalEntry
    {
        if (! $this->enabled($actor) || ! $this->entry($sale, 'sales:sale:'.$sale->id)) {
            return null;
        }
        abort_unless((int) $actor->business_id === (int) $sale->business_id
            && (int) $return->business_id === (int) $sale->business_id
            && (int) $return->sale_id === (int) $sale->id, 403);

        return DB::transaction(function () use ($actor, $sale, $return) {
            $this->lockBusiness($actor);
            // Reverse using the original posting accounts, even if mappings have since changed.
            $source = $this->entry($sale, 'sales:sale:'.$sale->id)->load('lines.account');
            $mapped = app(AccountingMappingService::class)->resolveMappedAccounts($sale->business_id, $sale->branch_id);
            foreach (['accounts_receivable' => ['asset', 'debit'], 'sales_revenue' => ['income', 'credit'],
                'cost_of_goods_sold' => ['expense', 'debit'], 'inventory_asset' => ['asset', 'credit']] as $key => [$type, $side]) {
                $line = $source->lines->first(fn ($line) => $line->account->type->value === $type && (float) $line->$side > 0);
                if ($line) {
                    $mapped[$key] = $line->account;
                }
            }
            $cost = round((float) $return->items()->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) as returned_cost')->value('returned_cost'), 2);
            $refund = round((float) $return->refund_amount, 2);
            $unpaid = round((float) $return->return_value - $refund, 2);
            $channel = app(AccountingMappingService::class)->classifyPaymentMethod($return->refund_method);
            $lines = [];
            $this->pair($lines, $mapped, 'sales_revenue', 'payment_'.$channel, $refund);
            $this->pair($lines, $mapped, 'sales_revenue', 'accounts_receivable', $unpaid);
            $this->pair($lines, $mapped, 'inventory_asset', 'cost_of_goods_sold', $cost);
            if (! $lines) {
                return null;
            }

            return $this->post($actor, $sale, 'sales:return:'.$return->id,
                $return->created_at->toDateString(), __('accounting.sale_return_journal', ['no' => $sale->sale_no, 'return' => $return->return_no]), $lines);
        });
    }

    /** Keep the original sale posting and record only its price adjustment. */
    public function edited(User $actor, Sale $sale, float $oldTotal): void
    {
        if (! $this->enabled($actor)) {
            return;
        }
        $journals = app(AccountingJournalService::class);
        $period = $journals->resolveOrCreateOpenPeriodForDate($sale->business_id, $sale->sale_date->toDateString(), $actor->id);
        $source = $this->entry($sale, 'sales:sale:'.$sale->id);
        if (! $source) {
            app(OpeningBalanceService::class)->syncSales($actor, $period->id, $sale->branch_id);
            return;
        }
        $source->load('lines.account');
        $receivable = $source->lines->first(fn ($line) => $line->account->type === AccountType::Asset && (float) $line->debit > 0);
        $revenue = $source->lines->first(fn ($line) => $line->account->type === AccountType::Income && (float) $line->credit > 0);
        if (! $receivable || ! $revenue) {
            throw ValidationException::withMessages(['accounting' => __('accounting.posting_account_required')]);
        }
        $net = $journals->effectiveSourceLines($source);
        $delta = (int) round((float) $sale->total * 100) - (int) round($oldTotal * 100);
        $net[$receivable->account_id] = ($net[$receivable->account_id] ?? 0) + $delta;
        $net[$revenue->account_id] = ($net[$revenue->account_id] ?? 0) - $delta;
        $target = [];
        foreach ($net as $id => $value) {
            if ($value !== 0) {
                $target[] = ['account_id' => $id, 'debit' => max(0, $value) / 100, 'credit' => max(0, -$value) / 100];
            }
        }
        $journals->syncSummary($sale->business_id, $sale->branch_id, $period, $sale->sale_date->toDateString(),
            $source->sync_key, $sale->sale_no, __('messages.sale_edit_journal', ['no' => $sale->sale_no]), $actor->id, $target);
    }

    /** Cancel the net posted amounts without removing the accounting audit trail. */
    public function deleting(?User $actor, Sale $sale): void
    {
        if (! $this->enabled($actor) || ! $this->entry($sale, 'sales:sale:'.$sale->id)) {
            return;
        }
        abort_unless((int) $actor->business_id === (int) $sale->business_id, 403);

        DB::transaction(function () use ($actor, $sale) {
            $this->lockBusiness($actor);
            $keys = ['sales:sale:'.$sale->id];
            foreach ($sale->payments()->pluck('id') as $id) {
                $keys[] = 'sales:payment:'.$id;
            }
            if (Schema::hasTable('sale_returns')) {
                foreach (SaleReturn::where('business_id', $sale->business_id)->where('sale_id', $sale->id)->pluck('id') as $id) {
                    $keys[] = 'sales:return:'.$id;
                }
            }
            $net = [];
            $entries = AccountingJournalEntry::where('business_id', $sale->business_id)->whereIn('sync_key', $keys)->with('lines')->get();
            foreach ($entries as $entry) {
                foreach (app(AccountingJournalService::class)->effectiveSourceLines($entry) as $accountId => $amount) {
                    $net[$accountId] = ($net[$accountId] ?? 0) + $amount;
                }
            }
            $lines = [];
            foreach ($net as $id => $amount) {
                if ($amount) {
                    $lines[] = ['account_id' => $id, 'debit' => max(0, -$amount) / 100, 'credit' => max(0, $amount) / 100];
                }
            }
            if ($lines) {
                $this->post($actor, $sale, 'sales:delete:'.$sale->id, now()->toDateString(), __('accounting.sale_cancellation_journal', ['no' => $sale->sale_no]), $lines);
            }
        });
    }

    private function entry(Sale $sale, string $key): ?AccountingJournalEntry
    {
        return AccountingJournalEntry::where('business_id', $sale->business_id)->where('sync_key', $key)->first();
    }

    private function post(User $actor, Sale $sale, string $key, string $date, string $description, array $lines): AccountingJournalEntry
    {
        return app(AccountingJournalService::class)->postAutomaticSource($actor, [
            'sync_key' => $key, 'branch_id' => $sale->branch_id, 'entry_date' => $date,
            'reference' => (string) $sale->sale_no, 'description' => $description, 'lines' => $lines,
        ]);
    }

    private function pair(array &$lines, array $mapped, string $debit, string $credit, float $amount): void
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return;
        }
        $types = ['sales_revenue' => AccountType::Income, 'cost_of_goods_sold' => AccountType::Expense];
        foreach ([$debit, $credit] as $key) {
            $account = $mapped[$key] ?? null;
            if (! $account instanceof AccountingAccount || $account->type !== ($types[$key] ?? AccountType::Asset)) {
                throw ValidationException::withMessages(['accounting' => __('accounting.posting_account_required')]);
            }
        }
        $lines[] = ['account_id' => $mapped[$debit]->id, 'debit' => $amount, 'credit' => 0];
        $lines[] = ['account_id' => $mapped[$credit]->id, 'debit' => 0, 'credit' => $amount];
    }
}
