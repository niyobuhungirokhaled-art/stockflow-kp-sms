# Stock integrity

`StockService` owns retail stock changes. Opening stock in web and API creates an active purchase, batch, stock balance and movement atomically. Generic additions and transfer receipts/cancellations create their FIFO batches in that same service; callers must not create a second batch. Excel count updates use additions/FIFO reductions rather than assigning stock directly.

Both Excel update paths (`ProductUpdateImport` and the existing-product path in `ProductImport`) now use `StockService`. The latter previously assigned the stock quantity and wrote a movement without updating FIFO batches, which could create a batch discrepancy after a count correction. It now locks the product and stock before calculating the difference and updates stock, batches and movements in the import row's transaction. This prevents new discrepancies from that path; existing discrepancies still require diagnosis and a verified correction.

Before consumption, stock must agree with the last movement. Transfers and adjustments also require agreement with active batches. A sale with an existing batch discrepancy may continue subject to the normal stock availability and serial checks; it logs a warning with business, branch, product and sale references for review. FIFO consumes available active batches and uses its existing fallback purchase/product cost for quantities missing batch records. No historical balances are invented or reconciled. The audit still reports the discrepancy. Sales starting with consistent batches still validate their resulting balance. Draft purchase batches are excluded from FIFO. Cost overrides still consume batches. Configured negative sales may exhaust physical batches; incoming stock settles that deficit before becoming available.

Sale deletion (including bulk deletion) and customer returns restore recorded active FIFO allocations and create a batch only for returned quantities without an active allocation. They subtract prior returns to prevent duplicate restoration. For nonserialized products, an existing batch discrepancy is logged and preserved for audit instead of blocking the reversal of a sale that was allowed to proceed. History checks, serial checks and ordinary stock additions remain strict; failures roll back the transaction. Deploy `app/Services/StockFlowKP/SaleService.php` and `app/Services/StockFlowKP/StockService.php` together for this reversal fix; no new migration is required.

Balance validation uses locking current reads for batches and the latest movement, matching the locked stock row. Under MySQL repeatable read, ordinary reads can otherwise retain a snapshot from before another sale committed and incorrectly reject consistent inventory. The concurrency regression uses two connections to reproduce this case.

Sales submitted with `client_request_id` retain a business-scoped receipt in `stock_operation_requests`. Identical retries return the existing sale. Changed payloads and retries after deletion are rejected. The POS form supplies an ID; Flutter retains the original request in SQLite for an exact replay after an uncertain network result. Older clients without IDs remain compatible but cannot receive duplicate-request protection. Rebuild/distribute Flutter to enable it there.

Apply only the new migration when deploying this change:

```sh
php artisan migrate --path=database/migrations/2026_10_22_220000_create_stock_operation_requests_table.php --force
```

Read-only diagnosis:

```sh
php artisan stock:audit --business=28 --branch=35
```

The command checks stock, active batch totals, the last balance and gaps in historical snapshots, logs discrepancies and exits 1 when review is needed. It is scheduled daily at 06:00 in the application's configured timezone. The hosting environment must run Laravel's scheduler; adding the schedule alone does not install a cron job. The stock history page also displays discrepancies for the selected branch.

Each JSON discrepancy includes `branch_name` (`Unknown` for a missing branch), so run `php artisan stock:audit` directly to include branch names without a Tinker wrapper. Audit output uses explicit normal verbosity to avoid the null array-offset deprecation in older Laravel console code on newer PHP versions. Deploy `app/Console/Commands/AuditStockIntegrity.php` for this fix; no migration or stock correction is required. The review count reports discrepancies and does not mean records were repaired.

This change does not infer or repair opening quantities for legacy records such as REDME. Verify physical stock before reconciling them. `stock:repair-history-balances` is restricted to complete ledgers whose total already agrees with current stock and batches, and backs up snapshots before applying changes. Specialized hotel/kitchen writers still have their own transaction flows; the audit reports inconsistencies there, but these flows have not all been migrated into the retail service. No claim of complete application-wide prevention should be made until their lifecycle tests and migration are completed.

For a verified excess in one legacy batch, `stock:repair-batch-balance` previews a correction to that batch's `remaining_qty`. Supply the product, business, branch, batch, verified physical `--count`, `--expected-remaining` and a descriptive `--reason`. It requires current stock and the latest movement to agree with the physical count and refuses serialized products, negative remainders, shortages or stale readings. `--apply` first writes original stock, batch and movement records to the local storage disk under `stock-batch-repairs/`, then reduces only the selected remainder. Invoice quantities/prices, physical stock, average cost and movement history stay unchanged. This repairs a legacy balance discrepancy; it does not record a physical stock loss or change purchase payments. Do not select the batch merely because its remainder equals the discrepancy: first inspect the purchase and receipt history and verify the physical count.

Focused verification with an isolated MySQL database (when PHP has no SQLite driver):

```sh
STOCK_INTEGRITY_TEST_DATABASE=stockflow_integrity_test_<hex> vendor/bin/phpunit tests/Feature/StockIntegrityTest.php --filter test_integrity_
```

The test setup drops tables only in a database matching that dedicated test-name pattern. Never set it to the application database.
