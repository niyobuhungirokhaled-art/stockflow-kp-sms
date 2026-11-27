<?php

namespace App\Services\Tenant\Accounting;

use App\Models\Purchase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurchaseSyncAudit
{
    public function report(int $businessId): array
    {
        $periods = DB::table('accounting_periods')->where('business_id', $businessId)->get();
        $purchases = DB::table('purchases')->where('business_id', $businessId)->get();
        $supplierNames = DB::table('suppliers')->where('business_id', $businessId)
            ->pluck('name', 'id');
        $requireNamedSupplier = (bool) config('accounting.purchase_sync_require_named_supplier');
        $journals = DB::table('accounting_journal_entries')->where('business_id', $businessId)
            ->where(function ($query) {
                foreach (['sync:purchases:%', 'sync-adjust:%', 'payables:purchase:%', 'payables:payment:%', 'inventory:opening:%'] as $key) {
                    $query->orWhere('sync_key', 'like', $key);
                }
            })->get();
        $journalKeys = $journals->keyBy('sync_key');
        $reversedPaymentIds = Schema::hasColumn('payments', 'reversal_of_payment_id')
            ? DB::table('payments')->where('business_id', $businessId)->whereNotNull('reversal_of_payment_id')
                ->pluck('reversal_of_payment_id')->map(fn ($id) => (int) $id)->all()
            : [];
        $payments = DB::table('payments')->where('business_id', $businessId)
            ->whereIn('payable_type', [Purchase::class, 'App\\Models\\Purchase', 'purchase'])
            ->get()->groupBy('payable_id');
        $lines = DB::table('accounting_journal_lines as lines')
            ->join('accounting_accounts as accounts', function ($join) {
                $join->on('accounts.id', '=', 'lines.account_id')->on('accounts.business_id', '=', 'lines.business_id');
            })
            ->where('lines.business_id', $businessId)
            ->whereIn('lines.journal_entry_id', $journals->pluck('id'))
            ->select('lines.journal_entry_id', 'lines.account_id', 'lines.debit', 'lines.credit', 'accounts.code', 'accounts.name')
            ->get()->groupBy('journal_entry_id');

        $expected = [];
        $purchaseFindings = [];
        $paymentFindings = [];
        $mappingService = app(AccountingMappingService::class);
        $branchMappings = [];
        foreach ($purchases as $purchase) {
            $number = (string) $purchase->purchase_no;
            $opening = str_starts_with($number, 'OPEN-');
            $import = str_starts_with($number, 'IMP-');
            $supplierName = trim((string) ($supplierNames->get($purchase->supplier_id) ?? ''));
            $eligibleSupplier = ! $requireNamedSupplier || $supplierName !== '';
            $purchasePayments = $payments->get($purchase->id, collect())->filter(fn ($payment) =>
                (float) $payment->amount > 0
                && (! isset($payment->reversal_of_payment_id) || $payment->reversal_of_payment_id === null)
                && ! in_array((int) $payment->id, $reversedPaymentIds, true));
            $verified = $purchasePayments->filter(function ($payment) use ($purchase, $mappingService) {
                $method = strtolower(trim((string) $payment->method));

                return $method !== '' && ($mappingService->classifyPaymentMethod($method) !== 'cash' || str_contains($method, 'cash'))
                    && $payment->paid_at !== null && (int) $payment->branch_id === (int) $purchase->branch_id;
            });
            $verifiedAmount = round((float) $verified->sum('amount'), 2);
            $total = round((float) $purchase->total, 2);
            $status = $opening ? 'opening_inventory' : ($import ? 'unclassified_import'
                : ($verifiedAmount <= 0 ? 'unpaid_or_unverified'
                    : ($verifiedAmount + 0.005 < $total ? 'partially_paid' : 'fully_paid')));
            $receipt = $journalKeys->get('payables:purchase:'.$purchase->id);
            $openingJournal = $journalKeys->get('inventory:opening:'.$purchase->id);
            $eligibleForLegacySync = ! $opening && ! $import && $eligibleSupplier
                && $purchase->store_status === 'active' && ! $receipt;
            $flags = [];
            if ($import) {
                $flags[] = 'Import has no supplier or payment provenance; classify as opening stock or supplier purchase.';
            }
            if (! $opening && ! $import && ! $eligibleSupplier) {
                $flags[] = 'Excluded from legacy purchase synchronization: no named supplier.';
            }
            if ($opening && ! $openingJournal) {
                $flags[] = 'Opening inventory journal missing or covered by a separate opening balance; review before posting.';
            }
            if (! $opening && ! $import && abs((float) $purchase->paid_amount - $verifiedAmount) > 0.005) {
                $flags[] = 'Purchase paid_amount differs from verified payment records.';
            }
            if ($purchasePayments->count() !== $verified->count()) {
                $flags[] = 'Payment record has missing method/date or mismatched branch.';
            }
            if ($openingJournal && $receipt) {
                $flags[] = 'Opening stock and supplier receipt journals both exist.';
            }
            if ($eligibleForLegacySync) {
                $period = $periods->first(fn ($candidate) => $purchase->purchase_date >= $candidate->starts_on
                    && $purchase->purchase_date <= $candidate->ends_on);
                if ($period) {
                    $scope = $purchase->branch_id === null ? 'unassigned' : (string) $purchase->branch_id;
                    $key = "sync:purchases:period:{$period->id}:branch:{$scope}";
                    $expected[$key]['total'] = round(($expected[$key]['total'] ?? 0) + $total, 2);
                    $expected[$key]['purchase_ids'][] = $purchase->id;
                } else {
                    $flags[] = 'No accounting period covers this purchase.';
                }
            }
            $purchaseFindings[] = [
                'purchase_id' => $purchase->id, 'purchase_no' => $number, 'branch_id' => $purchase->branch_id,
                'supplier_name' => $supplierName, 'eligible_for_legacy_sync' => $eligibleForLegacySync,
                'classification' => $status, 'total' => $total, 'recorded_paid' => (float) $purchase->paid_amount,
                'supported_by_payment_records' => $verifiedAmount,
                'record_based_outstanding' => max(0, round($total - $verifiedAmount, 2)),
                'receipt_journal_id' => $receipt?->id, 'flags' => $flags,
            ];
            foreach ($purchasePayments as $payment) {
                $journal = $journalKeys->get('payables:payment:'.$payment->id);
                $flags = [];
                if (! $verified->contains('id', $payment->id)) {
                    $flags[] = 'Payment method/date missing or payment branch differs from purchase branch.';
                }
                if (! $journal) {
                    $flags[] = 'Payment has no individual supplier payment journal; review funding account and settlement before posting.';
                } elseif ($journal->status !== 'posted' || (int) $journal->branch_id !== (int) $purchase->branch_id) {
                    $flags[] = 'Payment journal is reversed or belongs to a different branch.';
                } else {
                    $branchKey = $purchase->branch_id === null ? 'company' : (string) $purchase->branch_id;
                    $branchMappings[$branchKey] ??= $mappingService->resolveMappedAccounts($businessId, $purchase->branch_id);
                    $channel = $mappingService->classifyPaymentMethod($payment->method);
                    $expectedAccountId = $payment->funding_account_id
                        ?? $branchMappings[$branchKey]['payment_'.$channel]?->id;
                    if (! $expectedAccountId || ! $lines->get($journal->id, collect())->contains(fn ($line) =>
                        (int) $line->account_id === (int) $expectedAccountId
                        && abs((float) $line->credit - (float) $payment->amount) < 0.005)) {
                        $flags[] = 'Payment journal does not credit the recorded funding account for the recorded amount.';
                    }
                }
                $paymentFindings[] = [
                    'payment_id' => $payment->id, 'purchase_id' => $purchase->id, 'branch_id' => $payment->branch_id,
                    'amount' => (float) $payment->amount, 'method' => $payment->method,
                    'paid_at' => $payment->paid_at, 'journal_id' => $journal?->id,
                    'flags' => $flags,
                ];
            }
        }

        $summaryFindings = [];
        foreach ($journals->filter(fn ($journal) => str_starts_with((string) $journal->sync_key, 'sync:purchases:')) as $journal) {
            $posted = $journal->status === 'posted';
            $expectedTotal = (float) ($expected[$journal->sync_key]['total'] ?? 0);
            $journalLines = $lines->get($journal->id, collect());
            $adjustments = $journals->filter(fn ($candidate) => $candidate->status === 'posted'
                && str_starts_with((string) $candidate->sync_key, 'sync-adjust:'.$journal->id.':'));
            $effectiveLines = $journalLines->concat($adjustments->flatMap(fn ($adjustment) => $lines->get($adjustment->id, collect())));
            $branchKey = $journal->branch_id === null ? 'company' : (string) $journal->branch_id;
            $branchMappings[$branchKey] ??= $mappingService->resolveMappedAccounts($businessId, $journal->branch_id);
            $payableId = $branchMappings[$branchKey]['accounts_payable']?->id;
            $inventoryId = $branchMappings[$branchKey]['inventory_asset']?->id;
            $net = $effectiveLines->groupBy('account_id')->map(fn ($accountLines) => round(
                (float) $accountLines->sum('debit') - (float) $accountLines->sum('credit'), 2));
            $credits = $journalLines->filter(fn ($line) => (float) $line->credit > 0)->map(fn ($line) => [
                'account_id' => $line->account_id, 'code' => $line->code, 'name' => $line->name,
                'amount' => (float) $line->credit,
            ])->values()->all();
            $debits = $journalLines->filter(fn ($line) => (float) $line->debit > 0)->map(fn ($line) => [
                'account_id' => $line->account_id, 'code' => $line->code, 'name' => $line->name,
                'amount' => (float) $line->debit,
            ])->values()->all();
            $flags = [];
            if ($posted && $effectiveLines->contains(fn ($line) => (float) $line->credit > 0 && (int) $line->account_id !== (int) $payableId)) {
                $flags[] = 'Purchase summary or adjustment credits a non-payable account; likely inferred supplier cash/bank/mobile payment.';
            }
            if ($posted && (abs((float) ($net[$inventoryId] ?? 0) - $expectedTotal) > 0.005
                || abs((float) ($net[$payableId] ?? 0) + $expectedTotal) > 0.005)) {
                $flags[] = 'Summary amount differs from eligible unsourced purchases; imported stock or duplicate receipt may be included.';
            }
            $summaryFindings[] = [
                'journal_id' => $journal->id, 'entry_number' => $journal->entry_number,
                'reference' => $journal->reference, 'period_id' => $journal->period_id,
                'branch_id' => $journal->branch_id, 'status' => $journal->status,
                'posted_debit' => (float) $journal->total_debit, 'expected_receipts' => $expectedTotal,
                'purchase_ids' => $expected[$journal->sync_key]['purchase_ids'] ?? [],
                'debit_lines' => $debits, 'credit_lines' => $credits,
                'adjustment_journal_ids' => $adjustments->pluck('id')->values()->all(),
                'effective_account_net' => $net->all(), 'flags' => $flags,
                'proposed_action' => $flags && $posted ? 'After approval: reverse this journal and its sync adjustments, then repost Inventory / Accounts Payable and separately verified payments in their actual periods.' : null,
            ];
        }

        return [
            'business_id' => $businessId, 'mode' => 'read_only_dry_run',
            'summary_findings' => $summaryFindings,
            'purchase_findings' => $purchaseFindings,
            'payment_findings' => $paymentFindings,
            'unposted_summary_scopes' => collect($expected)->keys()->reject(fn ($key) => $journalKeys->has($key))->values()->all(),
            'requires_approval_before_correction' => true,
        ];
    }
}
