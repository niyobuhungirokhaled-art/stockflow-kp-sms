# Accounting and Finance: multiple-branch review

Reviewed the current Laravel implementation on 30 October 2026. The module supports multiple branches within one business, but the following access and reconciliation gaps remain. This is a code review, not a full production accounting certification.

## Existing support

- Shared business chart of accounts and fiscal calendar, with branch-specific account mappings.
- Journal entries, opening balances, supplier bills, and loans carry a branch ID.
- General ledger, trial balance, and financial statements accept branch filters; staff reports are restricted to assigned branches.
- Supplier payments support branch-owned and shared/company payment accounts. Paired clearing entries allocate payments between the purchasing branch and funding scope.
- Stock transfer journals track dispatch, receipt, and return across branches.
- Owner and staff account selections preserve configured account sharing restrictions.

## Findings to address before delegating finance across branches

1. **High: operations sync without a branch can post across the business.** `AccountingJournalService::syncBranchOperations()` accepts a nullable branch and does not restrict a missing branch to the actor's assignments. `EnsureAccountingBranchAccess` validates an explicit branch but does not populate a missing one. The source queries then read business-wide sales, purchases, and expenses. Staff with `sync_accounting_operations` can therefore trigger postings beyond their branches. Add server-side scope enforcement and regression coverage for omitted/empty branch input and direct service calls.

2. **High: opening-balance writes without a branch can target company balances.** The opening-balance GET rejects staff company scope, but `AccountingOpeningBalanceController::store()` passes input directly to `OpeningBalanceService::saveOpeningBalances()`. The latter treats an omitted branch as company scope and does not require ownership for that scope. An assigned staff member with `manage_opening_balances` can reach this path. Require an assigned branch for staff before writes or clearing existing balances.

3. **Payment account ownership checks differ between modules.** Supplier payment selection validates branch access and sharing, whereas `ExpenseAccountingService::rules()` only verifies that a payment account is an active, non-group asset in the same business. It does not restrict selection to Cash/Bank/Mobile or validate registration ownership/sharing. Apply consistent source-account validation before relying on expense payment accounts for branch-level cash isolation.

4. **Historical stock totals remain unreconciled.** The reviewed business previously had duplicate opening inventory, different import header and batch costs, and historical opening-stock batches excluded from purchase summaries. Balancing an opening amount to the current screen total does not establish the historical opening balance. Reconcile source records and preserve a correction trail before relying on the financial statements.

## Operational implications

- Use a separate registered cash account for each branch when physical cash is separate. Select branch-specific mappings for automatic sales and purchase posting.
- Deliberately configure shared bank/mobile accounts and their owner/allowed branches.
- The fiscal calendar and chart are business-wide; permission to close years or change the chart can affect all branches.
- A balance labelled “all branches” includes company entries for owners. Staff balances should explicitly say they cover assigned branches; that is not necessarily the total balance of a shared bank account.
- Keep business-wide sync and company opening-balance administration with the owner until the write-scope findings above are fixed.

## Verification

- Two temporary HTTP integration probes reproduced findings 1 and 2 in an isolated MariaDB database. Neither probe touched application data.
- A targeted ten-test run passed six checks, including the new supplier balance display. Two existing report tests failed on an “All branches” option and the expected `branchId` being `10` rather than `null`; this does not itself demonstrate leaked totals. Two stock-transfer tests could not run with that configuration because the SQLite driver is missing.
- The previous supplier-payment regression run passed 49 tests and 480 assertions before the balance-label change. Do not interpret that run as proof that all finance modules enforce identical branch rules.
- Follow-up focused checks passed: supplier balances and shared payments (3 tests, 29 assertions), and cross-branch stock transfers using the supported isolated MariaDB configuration (2 tests, 18 assertions). The two report expectation failures remain unresolved by this review.

## Related UI change

Supplier payment account options now include posted debit-minus-credit balances through today's date. Owners see all business branches and company entries; staff see assigned-branch movements only. Future and non-posted entries are excluded, empty accounts display zero, and the page states the date/scope and that refreshing updates balances. Displaying a balance does not introduce an insufficient-funds payment block.
