# Purchase discount na Reverse Payment

Files zote hapa zinatoka ndani ya `webapplication_laravel/`:

- `app/Models/Payment.php`
- `app/Services/Tenant/Accounting/PurchaseCorrectionService.php`
- `app/Services/Tenant/Accounting/PurchaseJournalService.php`
- `app/Services/Tenant/Accounting/AccountingJournalService.php`
- `app/Http/Controllers/Tenant/AccountingPayableController.php`
- `app/Http/Controllers/Tenant/PurchaseController.php`
- `resources/views/tenant/accounting/payables/index.blade.php`
- `resources/views/tenant/accounting/payables/reverse-payments.blade.php`
- `resources/views/tenant/purchases/edit-discount.blade.php`
- `resources/views/tenant/purchases/index.blade.php`
- `resources/views/tenant/purchases/show.blade.php`
- `lang/en/accounting.php`
- `lang/sw/accounting.php`
- `database/migrations/2026_11_14_190000_add_purchase_payment_reversals_and_discount_adjustments.php`

Weka files kwenye VPS. Ndani ya Laravel directory run:

```bash
php artisan migrate --force
php artisan optimize:clear
```

## Discount ya fedha

Fungua purchase, mfano `/tenant/purchases/973`, bonyeza **Edit Discount / Hariri Discount**. Weka discount mpya kama kiasi cha fedha, tarehe na sababu, kisha hifadhi. Kiasi hiki ni jumla mpya ya discount, si nyongeza juu ya discount ya awali.

Mfumo unahifadhi marekebisho, unasasisha total, tax kwa kiwango kilichopo na Due, na unaweka entry ya tofauti kwenye accounting kwa Enterprise. Malipo ya awali, bidhaa, quantities na stock havibadiliki. Ikiwa total mpya iko chini ya kiasi kilicholipwa, reverse payment husika kwanza. Tarehe ya accounting lazima iwe kwenye kipindi kilicho wazi.

## Reverse Payment

Fungua **Accounting → Payables**, kwenye purchase husika bonyeza **Reverse Payment**. Chagua payment, weka tarehe na sababu, kisha hifadhi.

Payment ya awali inabaki. Mfumo unaongeza payment hasi iliyounganishwa nayo, unareverse journal ya payment pamoja na entries zake za funding, na unarudisha kiasi kwenye Due. **Pay Supplier** inaonekana tena. Payment haiwezi kureverse mara mbili. Payment na sababu ya reversal zinaonekana kwenye Payment History ya purchase.

Payment ya zamani isiyo na journal yake inapostiwa kwanza ndani ya transaction hiyo hiyo. Ikiwa kipindi chake kimefungwa au akaunti haijakamilishwa, operesheni yote inakataliwa bila kubadilisha payment au salio.

Mabadiliko haya hayajatumwa VPS na hayajabadilisha purchase au payment yoyote ya production.
