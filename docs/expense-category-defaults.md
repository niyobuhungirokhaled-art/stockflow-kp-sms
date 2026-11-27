# Utilities and Transport expense categories

Chart of Accounts → Expense categories opens a modal to enable/disable default categories and add a custom category under Utilities (5230) or Transport (5240). Defaults are provisioned once per business when the chart/category controls or expense forms are loaded. Repeated loads do not duplicate categories or re-enable disabled ones. Saving requires chart-management permission, and category IDs are restricted to the current business.

Defaults: electricity, water, internet, telephone/airtime, waste collection and cleaning under Utilities; fuel, business travel/fares, delivery/courier, parking and road tolls under Transport. Template labels are translated into English/Swahili; stored category names remain stable across languages.

From `webapplication_laravel`:

```sh
php artisan migrate --path=database/migrations/2026_11_17_180000_create_expense_categories_table.php
```

Expense Create/Edit now offers a grouped category selector with a custom option. Choosing a known category suggests its existing active expense ledger by code; users may adjust the selected ledger. Existing expense categories remain selectable and existing selections/accounts are preserved on initial render. An inactive category is hidden from new selections but remains visible when editing an expense already using it. Creating/editing expenses continues to use the existing string `category` field, retaining API compatibility.

Category configuration creates no chart accounts, groups, journals or opening balances and never reclassifies old expenses. Accounts with transaction history remain posting accounts. Expense-account and payment-account authorization remains enforced by the existing expense validation.

Verification:

```sh
vendor/bin/phpunit --do-not-cache-result tests/Feature/ExpenseCategoriesTest.php tests/Feature/StockExpenseTest.php
node tests/JavaScript/expense-category-selector.test.cjs
```

## Categories within the account tree

Utilities and Transport rows now expand to display enabled categories underneath the existing posting account. Categories are labeled separately and show their linked account code; they do not become ledger accounts or alter balances. Chart search traverses category names and opens matching parents, while the account counter continues to count actual accounts. The plus action on these rows opens category management. Users allowed to create expenses can choose a category row action to open a new expense with the category and corresponding account preselected. Read-only chart users can see categories without category-management controls.
