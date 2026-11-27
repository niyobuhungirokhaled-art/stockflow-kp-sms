# DOM STAR sales reconciliation — 21 November 2026

Scope: business 64, branch 76; income statement 1 January–21 November 2026. The owner authorized reconciliation of the historical partial return and the return rounding difference. Source sales, returns, payments and existing journals were preserved.

SAL-00034 originally sold two items for 240,000. One item was returned and 120,000 refunded in cash. Its remaining paid sale of 120,000 and its 90,000 FIFO cost were omitted from historical sales sync JE-0003, which excluded any sale with a return. The existing ledger COGS was 8,858,876 and the cost of current sales net of return allocations was 8,948,876. JE-0654, dated 13 November, records debit cash 1110 / credit product sales 4110 for 120,000 and debit COGS 5110 / credit inventory 1150 for 90,000.

SAL-00088 recorded a cash refund of 529,000. Its allocated return values sum to 529,000.01, resulting in JE-0044 debiting product sales and crediting receivables by an extra 0.01. JE-0655, dated 13 November, debits receivables 1140 and credits product sales 4110 by 0.01. The original return and journal remain unchanged; the return allocation itself still totals 529,000.01.

After posting, sales revenue is 12,941,400.00 and COGS 8,948,876.00. The live sales summary is 12,941,400.00 total, 11,161,400.00 paid, and 1,780,000.00 due, for 283 non-fully-returned sales. Posted branch ledger debits and credits through 21 November both total 1,273,869,177.02. The checks are a database snapshot, not independent verification of physical cash or inventory.

The application files for partial returns were deployed after a live-file hash check. The pre-deployment files were backed up on the server at `/tmp/stockflow-return-before-5smj525q`; this is not a durable database backup. The sales changes were tested locally and the production sales summary was verified using a read-only query. The journals were posted in one database transaction with checks for unchanged balances, source records, open period, duplicate references and final revenue/COGS balances.
