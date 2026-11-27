# DOM STAR inventory gap research — 21 November 2026

Read-only investigation, business 64 and branch 76. No inventory, product, journal or account was modified. Current screen FIFO value is TZS 231,881,994; account 1150 is TZS 232,051,594, a difference of 169,600. Account 1190 is a separate credit of 36,932,264.

JE-0315 was posted on 15 November at 20:17:08 to align inventory: debit 1150 and credit 1190 for 36,753,933. The currently posted 1150 ledger entries created through that time total 226,641,473. The journal description says its counterpart was pending source review. Further stock-correction entries debit 1190 by 333,900 and credit it by 512,231, yielding its current credit of 36,932,264.

The following bridge exactly reproduces the current difference, subject to validating historical product status at alignment:

| Candidate driver since alignment | Ledger minus displayed stock (TZS) |
| --- | ---: |
| KASPERSKY INTERNET USER 3 (4141), now inactive, 3 units × 53,100 | +159,300 |
| ANYCOLOR TONER 26A (4759), now inactive, 1 unit × 41,300 | +41,300 |
| Service request 33 stock movement 9405, cost 59,000, with no matching source journal found | +59,000 |
| JE-0654, a later correction for the pre-alignment SAL-00034, credited inventory | -90,000 |
| Net | +169,600 |

Evidence: the 14 November workbook recorded product 4141 active with stock value 159,300; it is now inactive and was last updated 16 November. Product 4759 and opening journal JE-0375 were created 16 November for 41,300, and the product was updated again three minutes later and is now inactive. The UI excludes inactive products, while 1150 retains the opening entry. The exact status at the alignment timestamp is not available in the current records and must not be represented as proven solely from updated_at.

Stock movement 9405 records consumption of one TONER COMPATIBLE 150A for service request REQ-7SBSDCQK on 20 November at cost 59,000. No journal referencing this request was found in the searched keys/descriptions; other possible postings require confirmation before backfilling. All 36 post-alignment inventory stock-count correction movements have corresponding stock-correction journals. Aggregate post-alignment purchase, opening-stock, sale, cancellation and sale-return movement costs match their corresponding 1150 journal groups.

JE-0654 was posted during the sales reconciliation on 21 November, backdated to 13 November. It credits inventory by 90,000 for the item retained on SAL-00034. The sale occurred before JE-0315; because the latter aligned to then-current stock, the inventory side of JE-0654 may duplicate that stock reduction in the aligned ledger. The appropriate correction and counterpart depend on the purpose and classification of JE-0315 / account 1190, not on arithmetic alone. The 90,000 COGS component and 120,000 sales/cash correction should be considered separately.

Additional valuation finding: 0RIMO SHAVER MACHINE CL-30 (4207) has stock quantity 7 but an active batch balance of 8 at 55,500 each; the FIFO screen values the 8 batch units. This issue existed before the 14 November audit and was already present when JE-0315 was created, so it is not automatically an additional 55,500 explanation of the change since alignment. Twenty-one inactive sellable products have positive active batches totalling 4,339,455; do not assume their current status or value at 15 November without records.

Inventory page is current, while the statements have an end-date cutoff. Product verification flags are not independent evidence of physical count. Do not post a balancing journal, alter historical returns or adjust stock until physical quantities, service usage, opening alignment and the classification of account 1190 have been reviewed.

## Follow-up verification — service sale and duplicate consumption

The original bridge above is superseded for the service-request explanation. A read-only VPS query confirmed that REQ-7SBSDCQK is linked to SAL-00274 (sale 2904). Its JE-0575 (`sales:sale:2904`, journal 738) already credits inventory 1150 and debits COGS 5110 by TZS 139,000, including the TZS 59,000 toner and the TZS 80,000 material. JE-0589 records its TZS 300,000 payment. Do not backfill a service-request journal for this toner.

Movement 9403 consumes product 4645 for sale 2904 at TZS 59,000. Movement 9404 consumes product 4766 at TZS 80,000. Movement 9405 consumes product 4645 again for service request 33 at TZS 59,000. Thus the evidence shows duplicate recorded toner consumption, rather than a missing sale COGS journal. Physical use is still unconfirmed: the owner explicitly answered that they are unsure about the toner. No production stock or accounting correction has been posted in this follow-up.

The controller loaded request products before invoice creation, which subsequently marked the database pivots as deducted. Completion used `loadMissing`, retaining stale pivot flags and attempting another deduction. Local correction reloads products before completion, excludes a separately selected product when it is already an attached material, and checks persisted request movements before repeating legacy selections. Regression coverage executes completion twice after sale creation with the stale relation preloaded.

Local protection also rejects product deactivation while any branch has a nonzero stock quantity or any batch has a positive remaining quantity. The safe-delete path checks before deleting child records. Existing inactive stock is deliberately unchanged: deactivation is not evidence of a physical write-off. Direct database updates bypass Eloquent validation; this protection applies to application model saves and the safe-delete workflow.

JE-0654 / JE-0315 classification and physical verification remain prerequisites for historical accounting correction. The arithmetic bridge must not be treated as authority to post an arbitrary TZS 169,600 balancing journal.

## Current statement inventory source — deployed 21 November 2026

At the owner's request, current-date Financial Statements now replace the displayed 1150 inventory row with the unfiltered Inventory page FIFO valuation, using the same branch-products and batch-price queries. All branches sum active business branches and respect allowed-branch filters. Asset totals use the replaced amount. Historical statement dates retain their ledger cutoff; no historical valuation is inferred from today's remaining batches. The shared web/print/PDF note discloses the source, ledger amount and difference. This presentation change posts no balancing journal and does not change COGS, stock, or account 1190.

Local validation: 29 focused tests passed with 173 assertions, including multiple branches, allowed-branch scopes, historical cutoffs, PDF disclosure and unchanged journal count. Five production files were installed after checking their original SHA-256 hashes, linting staged files and saving backups under `/var/www/stockflowkp/storage/app/statement-inventory-backup-20261121-202917`. Compiled Blade views were cleared.

Read-only production verification returned the following for both branch 76 and all branches: Inventory page TZS 231,881,994; statement inventory TZS 231,881,994; ledger inventory TZS 232,051,594; presentation difference TZS -169,600; total assets TZS 240,898,730. The balance flag is correctly false while the ledger discrepancy remains unresolved. Verification bypassed the report's pre-existing payroll reconciliation hook to keep the audit read-only. Earlier service-request/deactivation guards remain local and were not part of this five-file deployment.

The deployed changes are isolated in `docs/financial-statement-inventory-2026-11-21.patch`.

## Opening balances Inventory display — deployed 21 November 2026

The opening-balances Inventory field now displays the live Inventory page valuation as a read-only field for the selected branch/company scope. Its note separately states the saved opening-journal amount. The live figure is not submitted as an opening posting. Existing opening amounts remain in the form's opening totals and are independently preserved server-side by the opening-balances controller calling `saveOpeningBalances(..., inventoryFromPage: true)`. Manipulated submitted inventory values are ignored in this workflow; a pre-existing credit opening balance requires review instead of being silently removed. Other service callers retain their existing explicit opening-entry behavior. The FIFO helper now delegates to the shared current branch valuation.

Verification: 23 focused tests passed (169 assertions), covering rendered live amounts, preservation of prior openings, tampered inputs, repeated saves and no new inventory opening posting. An expanded run also exposed a pre-existing failure in `OpeningStockJournalPostingTest::test_closed_period_rolls_back_opening_stock_and_batch_together`; rerunning it with the pre-change OpeningBalanceService confirmed the same failure. That separate opening-stock/closed-period issue was not changed in this deployment. The opening-stock test fixture was given the active branch status used by production.

Five files deployed with checked original hashes, staged PHP lint, and backups in `/var/www/stockflowkp/storage/app/opening-inventory-backup-20261121-203450`. Read-only production verification rendered the actual account-table Blade partial for branch 76 and company scope: both displayed TZS 231,881,994, matching Inventory page; saved manual opening-journal inventory was zero and remained unchanged. No production accounting or stock records were modified. Patch: `docs/opening-inventory-page-2026-11-21.patch`.
