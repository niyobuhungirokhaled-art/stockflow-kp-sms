# DOM STAR inventory comparison — 14 November 2026

Read-only audit of business 64, branch 76, cutoff 2026-11-14. All database reads ran in read-only transactions that were rolled back. No journal, stock, mapping or opening balance was changed.

| Basis | TZS |
| --- | ---: |
| Inventory page: remaining active FIFO layers and configured fallback | 212,254,449 |
| Posted Inventory ledger (1150) | 190,277,138 |
| Stock value above ledger | 21,977,311 |

The business has one branch. Company-level inventory balance is zero, so the all-branches versus branch-76 filters do not explain this difference. The current inventory controller uses FIFO, not latest displayed buying price. Latest displayed-price valuation would be 226,477,549 and does not match either screenshot value.

## Ledger bridge

Posted purchase summary JE-0001 debits Inventory by 194,177,511. Individual opening-stock journals debit 643,875 in total. Sales and returns produce a net inventory credit of 4,544,248. Thus:

`194,177,511 + 643,875 − 4,544,248 = 190,277,138`.

Opening entry JE-0004 originally debits Inventory by 211,962,866; adjustment JE-0102 credits exactly 211,962,866 against that source. Their net inventory effect is zero. Counting the original opening without its adjustment would give a false ledger balance.

## Source discrepancies requiring reconciliation

- 61 active OPEN receipts have no individual `inventory:opening:{purchase_id}` posted source journal. Their original layer cost totals 49,450,615 and remaining layer cost totals 46,947,495. Absence of that source key alone does not establish that all these receipts are absent from historical aggregate postings or justify adding their full amount to capital.
- Imported purchase 855 (`IMP-VFARTOWI`) has header total 169,917,717 but original layer cost 166,620,717: layers are 3,297,000 below the header. Remaining layers total 141,537,118.
- Opening receipt 959 was posted as 99,000 in JE-0035, while its original and remaining layer values are now 9,900: a difference of 89,100. Receipt 880 also has original layer cost 4,000 above its header.
- Stock history includes 143 adjustment additions with recorded cost 26,206,662 and 319 adjustment reductions with recorded cost 32,502,041. The posted inventory journals inspected have no corresponding adjustment source entries. These history costs require source-by-source review: movement counts and recorded costs alone do not prove the FIFO value change or its correct accounting counterpart.

These findings show that stock layers and posted accounting sources have diverged. They are not a fully allocated explanation of the 21,977,311 difference. Do not sum the flagged receipts and movement costs as independent corrections: they may overlap, and historical stock edits, returns and aggregate posting coverage need review.

Correction requires a source-by-source bridge, verified receipt costs, and classification of stock differences before balanced journal corrections can be selected. Replacing the balance-sheet inventory amount with the live inventory total would conceal the source discrepancies and break agreement with the ledger.

Reproduce the built-in read-only audit with `php artisan accounting:audit-stock-ledger 64` from `webapplication_laravel`.

## Inventory display restored

The proposed ledger-based summary display was withdrawn following the owner’s clarification. Inventory retains its FIFO valuation. The ledger and FIFO difference remains unresolved; no stock or accounting records were changed.

## Journal investigation and owner review workbook

The owner clarified that stock-count corrections combine opening errors and operating shortages/surpluses, and requested a breakdown. The workbook `domstar-journal-breakdown-2026-11-14.xlsx` contains 921 product source rows (including inactive products), 462 adjustment movements across 392 products, 88 receipts, posted journal lines, FIFO layers, and stock-integrity findings. Yellow columns allow the owner to record classification and reasons. No accounting corrections have been posted.

The existing `InventoryAccountingReconciliation::plan(64)` returns no correction items. Its purchase-reclassification and sales-summary scope cannot resolve these stock edits. Re-running that command alone will not eliminate the difference.

### Exact numerical bridge (not proposed journal entries)

| Component | TZS |
| --- | ---: |
| Posted Inventory ledger | 190,277,138 |
| Original layer costs of 61 OPEN receipts without individual source journals | +49,450,615 |
| Active non-OPEN original layers less purchase headers (import 855) | −3,297,000 |
| Posted OPEN receipt original layers less journal value (receipt 959) | −89,100 |
| Net posted COGS less original-to-remaining layer depletion | −23,056,471 |
| Inventory screen scope/fallback less remaining active receipt layers | −1,030,733 |
| Inventory screen FIFO/fallback value | 212,254,449 |

Remaining active receipt layers are 213,285,182. The screen excludes 3,844,325 of layers on inactive products, and adds 2,813,592 of product-price fallback where no positive active receipt layer exists. This explains the −1,030,733 scope/fallback row exactly. The depletion row compares posted net COGS 4,544,248 with original-minus-remaining active receipt layer cost 27,600,719; it is an aggregate value-change residual, not proof of an operating expense.

### Largest recorded stock-count changes

| Product | Excel-import corrections, net TZS | Other stock-count corrections, net TZS |
| --- | ---: | ---: |
| ACADEMY CARBON PAPER | +13,464,000 | 0 |
| HAND WASH 500MLS | −3,312,000 | +3,600 |
| HP TONNER 415A MAGENTA | 0 | −2,124,000 |
| HP COLOR LASER JET PRO MFP 4303 FDW | 0 | +1,534,000 |
| PAPER CLIPS PENGUIN | 0 | +1,529,550 |

These recorded movement costs are review evidence and must not be treated as confirmed FIFO-value journal deltas. Across all movements, Excel-import count additions total 17,122,992 and reductions total 11,137,227; other count additions total 9,083,670 and reductions total 21,364,814.

### Stock valuation findings before journal posting

- Purchase-less remaining FIFO layers total 17,120,992, including 17,092,192 on active sellable products. The inventory value service currently joins purchase headers when valuing layers, so these layers are not directly summed. It uses product-price fallback when no positive purchase-linked layer exists. If linked layers exist, that fallback does not include the additional purchase-less layers. For example, ACADEMY CARBON PAPER has 800 units across its layers and system stock, including 13,464,000 of purchase-less layer cost.
- A3 ENVELOPE has system quantity 1,229 versus active batch quantity 1,230; it is currently inactive.
- 0RIMO SHAVER MACHINE CL-30 has system quantity 7 versus active batch quantity 8.

Consequently, the screen value 212,254,449 is verified as the current application output, not as a fully validated physical FIFO valuation or a final journal target. Correcting journals to this number without validating these layers would risk preserving a stock valuation error.

Workbook validation reopened the saved artifact and checked that the bridge sums exactly to 212,254,449 and that its product-level screen values total the same amount. Original journal entries, stock quantities and application valuation code were not changed during this investigation.

## Subsequent correction workflow change

New quantity and batch-price corrections now post their FIFO inventory value changes automatically for Enterprise businesses. Explicit losses use operating expenses; unclassified corrections use account 1190, Inventory Corrections Pending Review. Purchase-less layers are now included in Inventory valuation. The workbook and amounts above describe the earlier audit snapshot, before that query fix; the old screen total is not a validated correction target. Historical journals and stock records have not been backfilled. See `stock-corrections-accounting.md` for behavior, classification and validation details.

## Current ledger alignment posted

Following the owner's instruction to include Not Correct products, JE-0103 was posted on 14 November 2026: Debit Inventory 36,255,911; Credit account 1190 (Inventory Corrections Pending Review) 36,255,911. Inventory and both branch/consolidated Financial Statements now agree at 226,533,049, with a zero difference. Correct products contribute 164,197,343 and Not Correct products 62,335,706. The clearing balance still requires historical source classification; quantities and verification flags have not been changed or certified. Existing journals and all other businesses' records are preserved. Full verification is in `domstar-inventory-alignment-result-2026-11-14.json`.

## Latest state: temporary alignment removed at owner's request

JE-0103 was subsequently reversed by JE-0104, restoring Inventory ledger/Financial Statements to 190,277,138. Account 1190's active balance is now zero, and it is absent from default Financial Statements. Inventory remains 226,533,049; the historical difference of 36,255,911 has returned. Original records and reversal history are retained. See `domstar-remove-clearing-result-2026-11-14.json` for the verified current state.
