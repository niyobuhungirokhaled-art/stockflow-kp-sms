# Financial statements verification — 12 November 2026

Scope: business 69, 1 January–12 November 2026, all branches. Compared the supplied review with actual payroll records, posted journal lines, Trial Balance, Financial Statements, stock movements, and remaining FIFO layers. Database audit ran in a transaction that was rolled back; no accounting records were changed.

## Verified balances (TZS)

| Item | Verified amount |
| --- | ---: |
| Product Sales (4110) | 42,000.00 |
| Cost of Goods Sold (5110) | 36,000.00 |
| Gross profit | 6,000.00 |
| Salaries and Wages (5220) | 1,600,000.00 |
| Net loss | (1,594,000.00) |
| Cash on Hand (1110) | 182,506.67 |
| Main Bank Account (1121) | 8,110,000.00 |
| Mobile Money Wallet (1131) | 270,000.00 |
| Inventory (1150) | 24,000.00 |
| Net Salaries Payable (2150) | 0.00 |
| Employee Deductions Payable (2160) | 506.67 |
| Owner Capital (3100) | 10,180,000.00 |
| Cumulative earnings | (1,594,000.00) |
| Total assets | 8,586,506.67 |
| Total liabilities and equity | 8,586,506.67 |
| Trial Balance debit | 10,222,506.67 |
| Trial Balance credit | 10,222,506.67 |
| Trial Balance difference | 0.00 |

No unbalanced posted journals were found for the selected cutoff.

## Payroll and deductions

- Run PR-202609-0001: gross 750,000.00; net 750,000.00; paid 750,000.00.
- Run PR-202611-0002: gross 850,000.00; net 849,493.33; deductions 506.67; paid 849,493.33.
- Active accrual journals 60 and 77 debit salary expense by 750,000.00 and 850,000.00 respectively. The superseded November accrual is reversed and excluded from active expense totals.
- Payment journals 61, 72 and 73 debit Net Salaries Payable by 1,599,493.33 in total. They do not debit salary expense. No duplicate salary expense appears in the selected ledger.
- Deduction 506.67 comes from the saved NHIF salary deduction: 800.00 × 19 / 30, rounded to two decimals. This is a configured salary component, not an unexplained rounding residual. This check does not establish whether the configured deduction meets statutory requirements.
- Account 2160 has credit 506.67 and no debits up to the cutoff: the ledger contains no settlement of that deduction.

## Payment source discrepancy — requires confirmation

All three salary payments have `payment_method = bank_transfer`, but explicitly select payment account ID 97, which is Cash on Hand (1110). The journal credits match the selected account exactly:

| Payment reference | Amount | Credited account |
| --- | ---: | --- |
| Reference-00899 | 750,000.00 | 1110 Cash on Hand |
| PAY-00000003 | 749,493.33 | 1110 Cash on Hand |
| PAY-00000004 | 100,000.00 | 1110 Cash on Hand |

The cash ledger therefore contains all 1,599,493.33 of salary outflows. These payroll payments do not reduce account 1121. Confirm whether the money actually came from cash, bank, or different sources before changing historical postings. The current payroll form defaults to Bank transfer while its source-account dropdown starts with Cash on Hand; this allows inconsistent selections.

## Inventory and sales

- Opening stock: 10 units × 6,000.00 = 60,000.00.
- Sale 2127: 5 units; revenue 35,000.00; allocated FIFO cost 30,000.00.
- Sale 2128: 1 unit; revenue 7,000.00; allocated FIFO cost 6,000.00.
- Remaining FIFO layer 4555: 4 units × 6,000.00 = 24,000.00, matching physical system stock quantity and account 1150.
- No stock movements after the selected cutoff were present during verification. This validates the current data at that cutoff, not a general historical stock reconstruction.

## Branch scope and limitations

- This business currently has one branch (82). All active ledger amounts in the audit belong to it.
- No registered shared cash/bank accounts were found for this business. A live multi-branch shared-account consolidation cannot be demonstrated using this dataset.
- Report code uses period activity for Profit & Loss and cumulative postings through the end date for the Balance Sheet. Current-year and cumulative earnings match in this dataset; for shorter periods or prior-year activity they need not be equal.
- Eleven existing tests passed for FIFO inventory value, branch aggregation, staff branch boundaries, and branch-filter bypass prevention (145 assertions).
- Two additional tests passed for displaying shared ledgers once and eliminating paired shared-wallet branch entries into one company balance (25 assertions). These verify software behavior using test fixtures, not live multi-branch transactions in business 69.

Conclusion: the supplied financial amounts reconcile to the database. The payment-method/source-account discrepancy remains unresolved pending confirmation of the actual source of funds.
