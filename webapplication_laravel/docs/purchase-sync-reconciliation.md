# Purchase-to-accounting reconciliation

Run the read-only preview for the affected Enterprise business:

```bash
php artisan accounting:audit-purchase-sync BUSINESS_ID > purchase-sync-review.json
# Or locate a unique business by its journal reference:
php artisan accounting:audit-purchase-sync --reference=SYNC-PURCHASES-P11 > purchase-sync-review.json
```

The command never calls a posting service. On MySQL it also runs its queries in a read-only transaction. Review `summary_findings` for `SYNC-PURCHASES-P11`, its `credit_lines`, `adjustment_journal_ids`, `effective_account_net`, branch, and `flags`. The report also lists each purchase's source `paid_amount`, evidenced payment records, individual payment journals, and unclassified `IMP-` stock imports. A payment record is only a candidate for verification; confirm the actual bank, cash, or mobile statement before approving it.

To exclude legacy purchase receipts without a supplier whose name is not blank, set `ACCOUNTING_PURCHASE_SYNC_REQUIRE_NAMED_SUPPLIER=true` in the Laravel environment and refresh the configuration cache. This only changes eligibility for future legacy receipt synchronization and the audit report's expected totals. It does not alter purchase records, individually posted receipts, payments, or existing summary journals. Existing summaries that no longer match are frozen for reviewed reversal/reposting; changing this setting cannot remove their Cash on Hand credit.

The corrected accounting treatment is:

- Opening stock (`OPEN-`) is Inventory / Equity, subject to checking for an existing opening balance.
- An ordinary purchase receipt is Inventory / Accounts Payable at its own branch, for the full receipt value.
- A supplier payment is Accounts Payable / the verified funding account, dated to the payment and posted once per payment ID.
- An `IMP-` product import is unclassified until its origin is confirmed. It is never inferred to be a supplier cash payment.

An existing purchase summary that differs from the safe receipt-only target is frozen. The engine does not silently overwrite it, create a balancing adjustment, or guess a cash payment from `paid_amount`. Historical paid purchases without individually posted, evidenced payments are also held for review. These guards can temporarily block synchronization or payment posting for an affected legacy scope; complete the reconciliation before resuming it.

After the report and supporting source documents are reviewed and explicitly approved, prepare a correction for the exact journal IDs and branches in the report. Reverse the incorrect original summary and any linked `sync-adjust` journals with a recorded reason. Repost the approved Inventory / Accounts Payable receipt and only the supplier payments with verified payment records, dates, amounts, and funding accounts. Check the branch trial balances, supplier outstanding balances, and inventory valuation before and after. Keep every original and reversal journal in the audit history. This repository does not expose an automatic `--apply` option for this workflow.
