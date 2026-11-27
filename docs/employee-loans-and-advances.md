# Employee loans and salary advances

Employee loans use the existing Enterprise HR and Accounting infrastructure. They are separate from business borrowing (`accounting_loans`).

## Workflow

1. HR opens `/tenant/hr/loans` and submits the employee, principal, monthly installment, first deduction date and reason. Salary advances use the full principal as one installment. Requests begin as `pending_approval`, with no outstanding receivable or journal until disbursed.
2. Finance opens `/tenant/accounting/employee-loans`, reviews the request and approves/disburses it using a cash, bank or mobile account available to the loan's branch. Approval and disbursement happen together. The journal debits asset account **1145 Staff Loans & Advances Receivable** and credits the selected payment account. The loan becomes `active`. Requests can alternatively be rejected with a reason.
3. Payroll calculation snapshots eligible loans as `loan:repayment:{id}` employee deduction components. The amount is the smaller of the installment and balance. Both the first deduction date and disbursement date must fall on or before the payroll period end. There is at most one recovery per loan per calendar month, based on the payroll period end.
4. Payroll approval credits loan receivables separately from other employee deductions. Salary expense remains the full gross, net salaries payable receives the net, and other deductions remain in their existing payable account. Approval records repayments and reduces balances in the same transaction as journal posting. A zero balance closes the loan as `completed`.

Calculation and recalculation do not change loan balances. A new disbursement or other loan change that alters the calculated deduction requires returning the payroll for correction and recalculating before approval. Deductions exceeding gross block approval.

Unpaid payroll cancellation or reverse-and-replace reverses the journal and restores loan balances, retaining reversed repayment records. Payroll runs with recovery history cannot be deleted or reopened; use an audited replacement. Manual payroll item editing is blocked when automatic loan components exist; update the salary and recalculate instead. Loan disbursement journals cannot be independently reversed from the manual journals screen.

## Direct repayments without salary

Finance opens an active loan and selects **Record Repayment**. Enter the amount, payment date, receiving account, reference and optional notes. No salary record or payroll run is required. Business owners on an active Enterprise subscription have access automatically; staff need `record_employee_loan_repayments` and access to the loan's branch. This permission does not grant approval/disbursement powers.

The transaction debits the selected Cash/Bank/Mobile account and credits the loan's recorded receivable account. It records the payment, actor, reference and notes in a separate direct repayment history and immediately reduces the outstanding balance. Full repayment closes the loan. Amounts must be positive, cannot exceed the outstanding balance, and cannot be dated before disbursement or in the future. Closed accounting periods reject payments without changing balances. Repeated submissions with the same request UUID return the same payment; changed details with that UUID are rejected.

Direct payments dated in a payroll recovery month reduce that month's installment before calculating payroll. For example, with an installment of 100,000 and direct payments of 40,000, payroll deducts the remaining 60,000, capped at the outstanding balance. A full 100,000 direct installment leaves no payroll deduction that month. The following month's installment resumes normally. A payroll calculated before a payment must be recalculated if its loan deduction changes. Direct payments can also be made after a payroll recovery as additional repayments; they do not modify an already approved payroll journal.

Apply migration `2026_11_11_120000_create_employee_loan_payments_table.php` before using direct repayments. Direct repayment journals are protected from independent reversal through the manual journals screen, preserving agreement between the ledger and loan balance.

## Personal loan requests

On an active Enterprise subscription, staff without loan management permissions can open **My Loan Requests** at `/tenant/hr/loans`. The list is restricted to the authenticated employee within their business, including their own loans from a previous branch. They can read their own request, approval status, balance and repayment history. Changing a user filter or guessing another loan URL cannot reveal another employee's loans. This personal access does not permit creating requests, accessing the Finance pages, approving, rejecting, recording repayments or assigning permissions. Staff with existing loan permissions retain their assigned-branch access.

## Access

- `view_employee_loans`: view loan requests and balances.
- `manage_employee_loans`: create requests.
- `disburse_employee_loans`: approve/disburse or reject in Finance.
- `record_employee_loan_repayments`: record direct cash/bank/mobile repayments in Finance, without payroll.

Assign the four permissions in **Staff & Users → Edit Staff**, under the dedicated **Employee Loans & Advances** group. The group stays visible regardless of the selected staff role. The approval permission is `disburse_employee_loans`, matching the combined approval/disbursement operation.

**Loan Requests** is a direct sidebar link outside the collapsed HR menu. It opens the existing `/tenant/hr/loans` page and remains subject to loan permissions.

Business owners have these capabilities on Enterprise. Staff need the relevant permission and access to the loan's branch. Tenant and branch checks apply in controllers and request/disbursement services, with composite tenant foreign keys protecting stored records. Payment sources follow existing branch cash/bank availability.

## Installation and checks

From `webapplication_laravel`, apply pending project migrations using `php artisan migrate`. This adds `employee_loans`, `employee_loan_repayments`, `employee_loan_payments`, and the four Enterprise permissions. These migrations depend on the existing salary, payroll and accounting migrations. Account 1145 is created when the first loan is disbursed; an incompatible or inactive existing account blocks disbursement instead of being overwritten.

Run the workflow and related payroll checks:

```sh
vendor/bin/phpunit --filter 'EmployeeLoanWorkflowTest|PayrollCalculationServiceTest|test_payroll_accrual_and_payment_are_posted_to_general_ledger_idempotently' --do-not-cache-result
```

Tests cover ledger entries, ordinary versus loan deductions, repeated calculation/posting, final installments, salary advances, completion, cancellation/replacement, monthly recovery limits, tenant isolation, HR/Finance permissions, invalid payment sources, blocked payroll, stale calculations, rollback on closed accounting periods, protected history and both English/Swahili page rendering.

The broader `AccountingJournalsAndStatementsTest` currently reports five errors and five failures in branch scope, business borrowing/account selection, expense account selection and a numeric-type assertion. These reproduce with the loan-specific journal integration removed.
