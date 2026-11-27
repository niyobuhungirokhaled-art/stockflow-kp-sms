# Customer due invoice

On **Customers**, users with `view_sales` or `manage_sales` can see each customer's outstanding sales balance and open **Due sales / Mauzo yenye deni** or **Due invoice / Invoice ya madeni**. Both pages extend the business layout with its sidebar and topbar, and offer tabs to switch between the sales list and invoice preview while preserving the selected branch. Each sale in the list links to the existing sale detail page. The invoice can be printed or downloaded as a PDF.

The first page contains business/customer information and a summary of total sales, paid amount and overall outstanding balance. The following pages contain each outstanding sale's reference, date, branch, current total, paid amount and remaining balance. It includes partially paid sales and uses stored balances after payments and returns. Paid sales, proforma documents, drafts and cancelled sales are excluded.

Details start on a new page after the summary, and included sales flow consecutively in a single table, grouped by sale reference and date with their original sale dates, references, branches, remaining products/services, quantities, units, prices, adjustments and current balance. Attachments appear in the parent-layout preview and the print/PDF document. Returned quantities are deducted using the original sale units; fully returned lines are omitted. Attachment item amounts preserve cents, with adjustments shown on one line and total, paid and due on one row per sale. The shared table has one column header and a grand outstanding balance at the bottom. Business and customer details appear on the summary page. After the single page break before the details section, additional pages are added only when the details fill the available space; each sale does not force a new page.

The selected branch filter applies to both the balance and invoice. With no branch filter, owners see all business branches. Staff are restricted to assigned branches and the existing selected branch context; sellers additionally see their own sales only. The endpoint rejects customers outside the user's business.

This is a current summary of existing sales, not an additional sale or accounting entry. Reopening it reflects the latest balances. `DUE-{customer_id}` is a customer reference rather than a new tax invoice number. Record payments against the original sales through the existing payment workflow.

Routes:

- `GET /tenant/customers/{customer}/due-invoice`: HTML preview and print.
- `GET /tenant/customers/{customer}/due-sales`: due sales list inside the business layout.
- `GET /tenant/customers/{customer}/due-invoice?print=1`: print document without the business navigation.
- `GET /tenant/customers/{customer}/due-invoice?download=1`: PDF download.
- Optional `branch_id` limits the document to an accessible business branch.

No database migration or permission seeding is needed.

Validation: `vendor/bin/phpunit tests/Feature/CustomerDueInvoiceTest.php tests/Feature/InvoiceReturnsTest.php tests/Feature/ProductSalesPermissionsTest.php --do-not-cache-result` from `webapplication_laravel`.
