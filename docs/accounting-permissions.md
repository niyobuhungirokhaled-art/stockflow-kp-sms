# Enterprise Accounting & Finance permissions

The business must have an active Enterprise subscription. The business owner has access to every accounting action. Staff access is selected under **Staff → Create/Edit → Finance** (Accountant or Manager role).

| Area | Read permission | Change permission |
| --- | --- | --- |
| Chart of Accounts | `view_chart_of_accounts` | `manage_chart_of_accounts` |
| Financial years and periods | `view_financial_periods` | `manage_financial_periods` |
| Account mappings | `view_account_mappings` | `manage_account_mappings` |
| Opening balances | `view_opening_balances` | `manage_opening_balances` |
| Supplier bills and payments | `view_supplier_payments` | `manage_supplier_payments` |
| Loans and liabilities | `view_liabilities` | `manage_liabilities` |
| Cash and bank account setup | `view_cash_bank` | `manage_cash_bank` |
| Journals | `view_journal_entries` | `manage_journal_entries` |
| General ledger | `view_general_ledger` | — |
| Trial balance and financial statements | `view_financial_statements` | — |

Separate permissions control sensitive actions:

- `close_financial_periods`: close a year or period.
- `reopen_financial_periods`: reopen a year or period.
- `reverse_journal_entries`: reverse a journal.
- `sync_accounting_operations`: sync operational transactions into accounting.
- `transfer_cash_bank`: transfer money between cash/bank accounts.
- `reconcile_cash_bank`: post balance reconciliation adjustments.

Management permissions include reading their own area. Closing/reopening permits viewing the calendar; reversing/syncing permits viewing journals; transferring/reconciling permits viewing Cash & Bank. These permissions do not grant access to unrelated accounting areas. Read permissions include the area's existing print/export actions.

Expenses use the existing `view_expenses`, `create_expenses`, `edit_expenses`, and `delete_expenses` permissions. `manage_expenses` grants all expense actions. Expense mutation permissions also allow opening the expense list. Existing plan availability for Expenses is unchanged.

Branch assignments, tenant isolation, closed-period checks, and owner-only account sharing/funding classification rules still apply.

## Applying the seeder

From `webapplication_laravel`:

```sh
php artisan db:seed --class=EnterpriseAccountingPermissionSeeder --force
```

The seeder is also included in `PermissionSeeder`. It upserts 24 active Finance permissions, adds them to Enterprise plans, and maintains Accountant/Manager role defaults for staff forms. Existing staff assignments and other plan permissions are preserved.

After upgrading, review existing staff permissions. Chart-of-accounts access no longer implicitly grants supplier payments, opening balances, mappings, journals, ledger, or financial statements. Journal management no longer implicitly grants reversals, sync, loans, or supplier payments. Cash/bank account management no longer implicitly grants transfers or reconciliation. Assign the specific permissions each staff member needs.

## Branch privacy

Every Accounting route also runs `EnsureAccountingBranchAccess`. For staff, an omitted/empty branch filter or a stale session selects an assigned branch; a forged, malformed, zero, or unassigned branch is rejected. Managers and accountants can switch between their assigned branches. Only the owner can request consolidated reports or company/unallocated transactions.

Account Mappings balances, opening balances, chart balances, supplier summaries, journals, ledger, statements, print views, and PDF/Excel exports use the selected branch. Direct journal/receipt/reversal, purchase, payment, and loan URLs are checked against branch assignments. Linked purchase/payment details on journal receipts are restricted to the journal branch for staff. Shared cash/bank access continues to permit the configured account, while financial totals show only the selected branch's ledger postings.

Chart definitions, account mappings, and fiscal calendars are business-wide configuration. Branch privacy filters financial movements and balances; it does not create separate copies of the chart or fiscal calendar.


## Assigning multiple branches to an accountant

On Staff Create or Edit, select **Accountant**, then tick the branches under **Branches this staff member can access**. The first checked branch becomes the starting branch when none is selected. Save the staff member and select their Accounting & Finance permissions separately.

The accountant can use the top-bar branch picker to switch between assigned branches. Financial reports, journals, payments and exports use the active branch. Assignments are stored in the existing `branch_user` table; no migration is required. Removing a branch revokes access on the next request. Changing to a role that supports only one branch clears the additional assignments. Existing accountants retain their primary branch until additional branches are explicitly assigned.

## Downloading journals as ZIP

On Journal Entries, choose **Download ZIP** to download a separate receipt PDF for every matching journal, across all pages. The current search, status, entry type, period and branch filters apply. The ZIP also contains `README.txt` with the number of PDFs. A search with no matches downloads a valid ZIP with a count of zero.

Any Enterprise user permitted to view journals can use ZIP export; management permission is not required. Staff exports remain restricted to their selected assigned branch. Temporary PDFs are private and removed after archive generation; the archive is deleted after sending the download.

Account Mappings supports branch-specific posting defaults. Owners may edit business defaults or a selected branch; staff can edit only assigned branches with `manage_account_mappings`. A branch without overrides inherits the business mappings. Branch overrides are stored separately in `accounting_branch_mappings` and used by source postings and branch operation summaries. Selecting the same account for two branches does not grant account access: sharing remains configured in Cash & Bank. Changing defaults does not rewrite existing posted journals.
