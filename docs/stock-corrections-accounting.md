# Automatic accounting for stock corrections

Implemented on 14 November 2026 for Enterprise businesses. Saving a new stock correction now posts its inventory value change in the same database transaction. No migration or historical backfill is performed by this change.

## Covered actions

- Batch quantity corrections create `inventory:correction:{stock_movement_id}` source journals.
- Batch buying-price corrections create `inventory:price:{batch_price_adjustment_id}` source journals, valued on the remaining quantity. Original purchase totals and costs of units already sold are preserved.
- Product stock reconciliation posts the difference between FIFO value before and after repair. It does not multiply the quantity change by the average price after repair.
- Excel stock quantity corrections flowing through StockService post their actual FIFO value changes, including purchase-less correction layers.
- Marking a product Correct/Not Correct without changing quantity or value does not create an accounting amount.

## Counterparts

Explicit Lost/Damaged/Theft reductions debit the branch-mapped operating expense account and credit inventory. Unclassified count corrections and remaining-stock price corrections use account **1190 — Inventory Corrections Pending Review**, a temporary balance-sheet clearing account. An increase debits inventory and credits this clearing account; a decrease reverses those sides. This records the inventory change without assuming an owner contribution, a cash/supplier transaction, or operating profit/loss. The clearing balance still requires source classification and a separate reviewed reclassification entry.

Account 1190 is initialized lazily when the first nonzero correction is saved. An existing unrelated or inactive account at that code is rejected and the stock edit is rolled back; it is not overwritten or silently reused.

Changing a newly posted batch correction reason from Count correction to an explicit loss, or back, adds an immutable adjustment between the clearing and expense accounts. Original journal lines and the inventory amount are preserved. Reason edits on historical movements without a correction source journal do not automatically backfill them.

## Consistency

Business, product, stock and batch locks serialize corrections. Unique source keys and unchanged-save checks prevent duplicate journals. Posting into a closed accounting period fails and rolls back the stock/price edit and its history. Source-generated inventory correction journals cannot be manually reversed independently of their source.

The Inventory valuation query now includes active purchase-less FIFO layers, consistent with stock consumption and reconciliation. Live search uses the same query. Draft purchase layers remain excluded. This fixes previously omitted correction/transfer batches and can change the displayed stock value even before a new correction is saved.

## Historical balances

This prevents new unposted corrections. It does not resolve the historical DOM STAR ledger gap, classify the previously audited mixed adjustments, or backfill old opening stock. That review remains in `domstar-journal-breakdown-2026-11-14.xlsx`. The earlier 212,254,449 screen total was based on the query that omitted some purchase-less layers, so it must not be treated as the target of a blanket journal adjustment.

## Validation

Focused inventory/accounting coverage: 54 passed, one existing skipped test, 329 assertions. Coverage includes count increases/decreases, explicit losses, reason reclassification, preserved source lines, repeated saves, price changes after sales, FIFO layer costs, purchase-less layers, closed-period rollback, cross-business rejection, account-code collisions, non-Enterprise behavior, and financial-statement balance.

A separate comparison of 74 broader existing tests found the same 25 failing cases before and after this change, with no new failures. The baseline used isolated copies of the affected service classes with only this change removed; workspace files were not swapped. Existing failures include incomplete batch-price/profit test schemas, unrelated accounting permission/branch fixtures, and a fractional stock-transfer assertion.

## Explicit current-stock alignment, including Not Correct

`php artisan accounting:align-inventory BUSINESS BRANCH` generates a read-only current-date preview including both verification statuses. Apply requires a business owner with journal-management access, an unchanged preview hash, an explanation, and an open accounting period. The hash includes source records, not just aggregate balances. The command locks inventory records, adds one balanced adjusting entry against account 1190 and verifies the inventory balance in its transaction. An identical retry returns the previously posted journal. It does not change product quantities, buying prices, batch quantities or verification flags.

On the owner's instruction, DOM STAR business 64 / branch 76 was explicitly aligned on 14 November 2026 via **JE-0103** (journal ID 172, actor 99): Debit Inventory (1150) 36,255,911; Credit Inventory Corrections Pending Review (1190) 36,255,911. The reviewed plan is `domstar-inventory-alignment-plan-2026-11-14.json`; verification is `domstar-inventory-alignment-result-2026-11-14.json`.

Both Inventory and Financial Statements now show **226,533,049**, including Correct products 164,197,343 (678 products) and Not Correct products 62,335,706 (241 products). Branch and All branches statements agree. Trial Balance difference is zero; assets and liabilities/equity both total 203,025,426.99. Net profit remains 1,465,551.99.

The historical numerical gap is now carried visibly in account 1190 with credit 36,255,911. This is a temporary ledger-to-system-stock alignment, not classification of the mixed historical corrections or certification of physical stock. Source review remains necessary before settling the clearing balance. Do not backfill historical sources a second time without reviewing this alignment.

Verification compared every existing source row against the pre-posting snapshot: quantities, verification flags, batches, purchases, stock movements, existing journal entries/lines and existing accounts are unchanged. Only account 1190 and JE-0103's two lines were added; other businesses were unchanged. The snapshot is `/tmp/domstar-alignment-before-2026-11-14.json` with mode 0600; this temporary file is not a full durable database backup.

Expanded focused coverage: **58 passed, one skipped, 375 assertions**. Added tests cover inclusion of Not Correct stock, unchanged source rows, stale hashes, retry safety, closed periods and cross-business branches. An endpoint-level Correct → Not Correct → Correct test confirms that only verification metadata changes; stock quantities, FIFO value and journals remain unchanged.

## Stock without purchase references

Purchase references are not required for correction/transfer batches to contribute to Inventory (1150). The opening-balance FIFO calculation now delegates directly to the same branch valuation service as Inventory, removing its separate purchase-header-only aggregate. Financial Statements continue to use posted journal balances; stock additions and remaining-stock repricing create the corresponding inventory postings even when the layer has a null purchase ID. No purchase document is fabricated.

An additional integration test adds a purchase-less FIFO layer, verifies inventory and opening-balance valuation, reprices that layer, and checks that Financial Statements match the resulting FIFO value and remain balanced without creating a purchase reference. Latest focused suite: **59 passed, one skipped, 382 assertions**. This query consolidation does not post another historical journal or settle account 1190.

## Owner requested removal of the temporary alignment

On the owner's subsequent request to remove account 1190's displayed balance, **JE-0103 was reversed through JE-0104** (ID 173) on 14 November 2026, actor 99. Account 1190 now has zero active balance and is absent from the default Financial Statements. Its account record and original/reversal journals remain for audit history; the account was not deleted or disabled, preserving the existing new-correction workflow.

The reversal restores Financial Statements inventory to **190,277,138**, while the Inventory page remains **226,533,049**. The **36,255,911** historical inventory-to-ledger difference is therefore unresolved again. No alternate capital, supplier, income or expense classification was invented to make account 1190 disappear. Financial Statements and Trial Balance remain balanced; net profit is unchanged. No stock mutations were performed by the reversal.

Verification is recorded in `domstar-remove-clearing-result-2026-11-14.json`. Comparison to the earlier alignment snapshot found intervening stock-check metadata updates and one additional product-stock row; these were not reverted. Journals preceding JE-0103 were verified unchanged. Unclassified future stock corrections still use account 1190, so new legitimate activity can make it appear again until that workflow has a confirmed alternative counterpart.
