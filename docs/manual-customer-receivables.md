# Manual customer debts

Accounting & Finance → Debtors & Receivables → Add historical debt opens a dedicated page (`/tenant/accounting/receivables/create`) to enter existing customer debts without creating sales or changing inventory. Record the debtor name, optional phone, amount, branch, entry date, optional due date, contract number, debtor address, reference and notes. The form marks optional fields explicitly; only the debtor name, outstanding amount, entry date and branch are required. Open Details & payments to receive partial or full payments and review the payment history. Search by debtor name, phone, contract number or reference and filter by permitted branch.

These are historical debts that have not already been included in Sales or Opening Balances. Each debt debits the business's mapped Accounts Receivable ledger (default 1140) and credits Owner Capital (3100), matching opening-equity treatment. Collections debit the selected cash/bank/mobile ledger and credit the original receivable account. Neither action records sales revenue. Do not re-enter an existing ledger balance here: that would duplicate assets.

## Install the database changes

From `webapplication_laravel`, run only these two new migrations:

```sh
php artisan migrate --path=database/migrations/2026_11_12_100000_create_manual_receivables_tables.php --path=database/migrations/2026_11_12_100100_add_receivable_permissions.php
```

The permissions migration adds `view_receivables` and `manage_receivables` to Enterprise plans. Business owners have access automatically. Assign the appropriate permission to other staff through Staff permissions; creating debts and receiving payments require `manage_receivables`. Existing staff permissions are preserved.

The configured database has not been migrated as part of this code change.

## Posting and access rules

- Debts are scoped to their business and branch; staff can only access assigned branches.
- Dates must be valid and cannot be in the future; payments cannot precede their debt.
- Open financial years/periods are created when absent. Closed periods reject postings atomically.
- Receiving accounts must be active cash, bank or mobile accounts allowed for the debt's branch. Accounts owned by another branch are excluded.
- A business transaction lock and form UUID prevent duplicate submissions and concurrent overpayment. Changed retries are rejected.
- These journal entries cannot be reversed independently from Journals, so journal balances and debtor payment history remain consistent. There is currently no edit/delete/cancellation action for a recorded debt or receipt.

## Verification

```sh
vendor/bin/phpunit tests/Feature/ManualReceivableWorkflowTest.php
vendor/bin/phpunit tests/Feature/SharedBusinessNavigationTest.php
vendor/bin/phpunit tests/Unit/AccountingPermissionBoundaryTest.php --filter manual_receivable
```

The workflow suite uses an isolated SQLite memory database and covers posting, partial/full collections, overpayments, duplicate and changed retries, tenant/branch restrictions, closed periods, dates/accounts, permissions and Blade rendering.

## Historical contract details

Existing installations should apply the additive migration from `webapplication_laravel`:

```sh
php artisan migrate --path=database/migrations/2026_11_17_130000_add_contract_details_to_accounting_receivables.php
```

Contract number and debtor address are nullable; existing records remain valid. Enter the outstanding balance as of the selected entry date. Earlier collections are already reflected in that balance; subsequent collections belong in Details & payments.

## Additional optional history and documents

Apply the next additive migration for old invoice numbers, contract dates, original amounts, earlier payments, goods/services descriptions, installment amounts, payment frequency/terms, contact people and documents:

```sh
php artisan migrate --path=database/migrations/2026_11_17_140000_add_historical_details_to_accounting_receivables.php
```

All these fields are nullable. `amount` remains the outstanding balance as of `entry_date`, which alone is posted to receivables and opening equity. Original debt and earlier payments are informational; if both are entered, their difference must equal that opening balance. Contract dates cannot follow the entry date. Installment terms are descriptive and do not create scheduled collections.

Up to five PDF/JPEG/PNG documents may be uploaded during creation. Source images may be up to 5 MB and 20 megapixels; uploads are resized to a maximum of 1920 pixels on the longest side and JPEG quality 82. The smaller of the optimized JPEG and original image is kept, with a 2 MB stored-file limit. PDFs are preserved and limited to 2 MB. Compression preserves JPEG camera orientation and flattens PNG transparency onto white when converting. Stored names/extensions match the resulting format, while original filenames and SHA-256 hashes support safe retries. This applies to new uploads only. They are stored on the private local disk and downloaded through an authorized business/branch route. Failed debt creation removes uploaded files; identical retries reuse the debt and files, while changed document retries are rejected. After a validation error the browser requires selecting files again. Include the private `storage/app/receivables` directory in normal backups.

## Live form validation

The dedicated create page validates fields on input/change/blur, rechecks related amounts and dates, and blocks submission at the first invalid field. Optional fields remain optional. Messages use the current English/Swahili locale, appear beside fields, and are connected through accessible error descriptions. Source-file count/type/size checks run before submission; file content, image dimensions, permissions and posting checks remain enforced by the server. HTML validation remains available if JavaScript cannot load.

```sh
node tests/JavaScript/receivable-create-validation.test.cjs
```

## Itemized historical payments and recording staff

The debt details page displays the staff member and recording timestamp for current receipts. A separate **Record historical payment** form itemizes payments already included in the opening debt balance. It records the actual payment date, amount, optional original collector, original payment method/bank name, reference and notes, together with the authenticated recording user and timestamp. Original collector and recording user are distinct.

```sh
php artisan migrate --path=database/migrations/2026_11_17_150000_create_receivable_historical_payments_table.php
```

Historical payments live in a separate table with no journal or bank account relation. They never update the opening debt, opening balances, journals, cash/bank accounts, collection totals or current outstanding debt. Their dates must be on or before the opening entry date. They can be recorded for a closed accounting period because they do not post. Current receipts continue to use **Receive Payment** and post normally.

Where the declared historical paid amount is known (including zero), itemized historical payments cannot exceed it; otherwise the cap is original debt minus opening debt when an original amount was supplied. If neither is known, only the historical record total is displayed, with no inferred change to balances. Partial itemization is supported. Permissions and business/branch scope match receipt management. A business lock protects concurrent itemization and UUID retries cannot duplicate or change an existing record. The list only shows optional payment details that were supplied.

## Select the accounting effect of a payment

The debt payment form now offers **Affect Accounting & Finance?**. **Yes** posts a current receipt through the selected receiving account and reduces the outstanding debt. **No — historical record only** stores itemized opening history without posting or changing any balance. Choosing No hides/disables the receiving-account field and reveals the original collector, payment method and note fields. Dates and amount limits change with the selection; the server enforces both paths independently. The No path remains limited to payments on or before the opening entry date.

Both paths use the same submit endpoint, preserving UUID retries. Switching the effect of an already submitted token is rejected under the business transaction lock. The legacy historical endpoint remains available with its original permissions and history constraints. The selector defaults to Yes for outstanding debts and No for settled debts.

## Accounting choice when creating a debt

The create page also includes **Affect Accounting & Finance?**, defaulting to Yes. Yes retains the existing receivables/opening-equity posting. No stores the debt, documents and historical details without creating accounts, periods, journals or ledger movements. The debt remains visible in the receivables tracker; its accounting choice is displayed on Details.

```sh
php artisan migrate --path=database/migrations/2026_11_17_160000_allow_receivables_without_accounting_posting.php
```

The migration preserves existing postings and defaults existing debts to Yes; posting references become nullable for records created with No. A posted receipt against a record-only debt is rejected because there is no original receivables ledger balance to credit. Historical payment itemization remains available and does not reduce its tracker balance. Resubmitting an existing creation token with a changed accounting choice is rejected. Rolling back this migration is blocked while unposted debts exist.

## Installment payment stages

The create page offers an optional **Installment schedule** with Add/Remove stage controls (up to 60 stages). Each stage has an optional label, a required positive amount and required due date. Stage amounts must equal the opening outstanding debt, not the original amount before historical payments. Stage dates must be chronological and on or after the entry date and contract date when supplied. With a schedule, the contract date may follow the entry date, including a future date; without a schedule the original contract-date rule remains. Live validation follows the same rules and restores rows after server validation errors.

```sh
php artisan migrate --path=database/migrations/2026_11_17_170000_add_payment_schedule_to_receivables.php
```

Schedules are stored as nullable JSON and do not create receipts, revenue or ledger movements. The debt details page shows stage amounts, current payments applied, remaining amounts and statuses. Actual current receipts are applied in stage order using integer cents; supporting historical payments are excluded. The next unpaid stage offers Receive Payment to prefill the normal receipt form. Saving the actual receipt still enforces permissions, available accounts, posting rules and the selected accounting effect. Existing record-only debt restrictions remain.

## Individual receivable PDF reports

Each manual debt and outstanding sales invoice on Receivables has a PDF button. Manual debt details also offer **Receivable PDF report**. Reports download as A4 PDFs using the current interface language and currency. They include debtor/business details, totals and status, supplied references and contract fields, collections with recording staff/timestamps, installment progress and separately identified historical payments where applicable. Empty optional details are omitted; attachments are listed by filename without exposing storage paths or embedding uploaded files.

Manual PDFs require the same business/branch/view access as debt details. Sales PDFs use the same due-invoice scope as the Receivables list. Generating a report never posts transactions or changes balances. Historical payments remain excluded from current collection totals. Tests generate actual PDF responses for both source types and cover tenant/branch access, correct totals and report content.
