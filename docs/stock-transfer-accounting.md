# Stock transfer inventory journals

Enterprise stock transfers post inventory movements through `StockTransferJournalService`.
Web and API dispatch use the FIFO cost saved on the transfer. Receiving and cancellation
post from their stock movements inside the same transaction as stock updates.

| Event | Branch | Debit | Credit |
| --- | --- | --- | --- |
| Dispatch | Sender | 1155 Inventory in Transit | Sender's mapped inventory account |
| Receive | Sender | 1170 Head Office / Branch Current Account | 1155 Inventory in Transit |
| Receive | Receiver | Receiver's mapped inventory account | 1170 Head Office / Branch Current Account |
| Cancel unreceived quantity | Sender | Sender's mapped inventory account | 1155 Inventory in Transit |

Receipt journals cover only the quantity received in that batch. Cancellation restores
only unreceived stock. The final physical receipt/return absorbs any fractional-cent
rounding residue. Transit remains an asset of the sender until receipt; branch current
account balances cancel when viewing the entire business. No cash/bank or income/expense
account is used for the inventory transfer. Shipping expenses retain their existing workflow.

`transfers:dispatch:{transfer_id}` and `transfers:{release|receipt|return}:{movement_id}`
make retries repeatable. Existing source journals must match their date, branch, amounts
and accounts. Manual reversal is blocked. A closed posting period rolls back the stock
operation along with its journals. Non-Enterprise transfers retain their stock workflow.

## Historical transfers

Reading a report does not backfill journals. Existing transfers require a reviewed repair
using their saved transfer cost, receipt/return movements and original event dates. Check
for later manual inventory opening balances that may already cover the movement before
posting, and do not recreate stock or receipt records.

On 30 October 2026, transfer 7 (`TRF-20261030-0001`) for business 66 was found to have
transferred 70,000 from branch 80 to branch 79 without inventory journals. The reviewed
correction was applied after explicit user approval: journals JE-0024, JE-0025 and JE-0026,
one dispatch journal and two receipt journals for movement 7018, dated 30 October 2026.
Branch 79 inventory increased from 0 to 70,000; branch 80 inventory decreased from 182,000
to 112,000. Business-wide assets remained 16,549,000 and inventory remained 182,000.
Both branch balance sheets remain balanced. Branch 79 now also shows 70,000 due to
the sending branch through the internal current account; this cancels in the consolidated
business report. Profit, bank balances and physical stock were not changed by the repair.

Regression tests: `tests/Feature/StockTransferJournalPostingTest.php` covers dispatch,
partial receipt, cancellation, branch-specific mappings, retries, rounding, closed periods,
non-Enterprise behavior and API cumulative receipt retries.
