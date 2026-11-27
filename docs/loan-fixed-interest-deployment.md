# Riba ya makubaliano: deployment ya VPS

Files hizi zote zinatoka ndani ya `webapplication_laravel/`:

- `app/Models/AccountingLoan.php`
- `app/Services/Tenant/Accounting/LoanService.php`
- `app/Services/Tenant/Accounting/LoanSchedule.php`
- `resources/views/tenant/accounting/liabilities/terms.blade.php`
- `resources/views/tenant/accounting/liabilities/index.blade.php`
- `resources/views/tenant/accounting/liabilities/show.blade.php`
- `lang/en/accounting.php`
- `lang/sw/accounting.php`
- `database/migrations/2026_11_14_180000_add_fixed_interest_amount_to_accounting_loans.php`

Weka files kwenye Laravel ya VPS. Ndani ya directory hiyo run:

```bash
php artisan migrate --force
php artisan optimize:clear
```

Migration mpya inaongeza `fixed_interest_amount`; haihesabu upya ratiba zilizohifadhiwa.

Kwa MILLIONAIRE CLUB, fungua **Amend Loan** na weka:

| Sehemu | Thamani |
| --- | ---: |
| Principal / Amount | 26700000 |
| Agreed total interest / Jumla ya riba ya makubaliano | 3300000 |
| Interest Method | Flat |
| Term | 15 months |
| Frequency | Monthly |

Weka sababu ya marekebisho, hakiki tarehe, akaunti na branch, kisha hifadhi. Jumla ya ratiba itakuwa TZS 30,000,000: malipo 15 ya TZS 2,000,000, kabla ya penalties. Asilimia haitumiki ukiweka kiasi cha riba ya makubaliano.

Mkopo wenye repayments zilizohifadhiwa hauwezi kufanyiwa Amend Loan kwa utaratibu uliopo.
