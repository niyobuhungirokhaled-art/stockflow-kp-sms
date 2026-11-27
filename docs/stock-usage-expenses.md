# Expenses from inventory

The web expense create and edit forms now support two expense types:

- **Regular payment**: enter an amount and, where accounting is available, a payment account.
- **Product from stock**: select one inventory product and a quantity in its base unit. The server calculates the expense amount using the existing FIFO batch costs. An expense debits the selected expense account and credits the branch's mapped inventory asset account. It does not credit cash, bank, or mobile money.

Each expense supports one product. Products with serial tracking and services are excluded. Internal usage requires sufficient physical stock even if negative-stock sales are enabled. Existing stock/batch reconciliation checks still apply.

The expense list shows the product and quantity. Inventory history records an `internal_use` movement with FIFO allocations and an expense reference. Usage is not classified as stock loss, preventing a second expense through loss reporting.

Editing notes or other descriptive details preserves the original cost and allocations. Changing product, quantity, branch, or expense type restores the original batches before applying the replacement usage in one database transaction. Deleting, including bulk deletion or mobile API deletion, restores the batches and stock, and reconciles accounting. Closed accounting periods or invalid stock operations roll back the whole change.

The mobile create API continues to accept regular payment expenses. It rejects stock expense creation and does not mass assign inventory fields from mobile requests; use the web form for stock expenses.

## Deployment

Deploy the application changes and run the new migration from `webapplication_laravel`:

```sh
php artisan migrate --force
php artisan view:clear
```

The migration `2026_11_13_100000_add_stock_usage_to_expenses_table.php` adds the expense type, product, quantity, unit cost, and stock movement reference. Existing expenses default to regular payments. Production deployment and migrations have not been run as part of this change.

## Verification

Focused coverage in `tests/Feature/StockExpenseTest.php` verifies FIFO costs across batches, ignored client amounts, cash balances, accounting synchronization without duplication, editing, type conversion, deletion, bulk deletion, stock rollback, closed periods, business/branch isolation, product restrictions, and form rendering.

The broader supplier-payment suite has three existing failures, reproduced while preloading the original versions of the classes changed here: company/branch funding selection, access to unconfigured funding accounts, and historical funding in closed periods. These failures are outside the stock-expense flow.
