# Accounting & Finance — hatua ya kwanza

Tarehe: 27 Oktoba 2026.

Moduli ina **Chart of Accounts / Mti wa Akaunti** na **Financial Years & Periods** kwenye Laravel kwa biashara yenye subscription ya Enterprise. Chart na kalenda ni za biashara nzima; matawi yanashiriki account IDs na vipindi vilevile. Katika hatua ya journal, kila entry/line itahitaji branch context kwa ajili ya ripoti za matawi.

## Kilichopo sasa

- Menyu: Accounting & Finance → Chart of Accounts.
- URL: `/tenant/accounting/accounts`.
- Kitufe cha kuanzisha chart huunda akaunti 44, zikiwa na makundi makuu matano.
- Kuongeza na kuhariri makundi na posting accounts; kusitisha akaunti kupitia status.
- Normal balance ya debit/credit, pamoja na contra accounts kama Accumulated Depreciation na Owner Drawings.
- Kiolesura kina tafsiri za Kiingereza na Kiswahili. Majina ya starter accounts yanawekwa kwa Kiingereza na yanaweza kuhaririwa.

| Root code | Classification | Normal balance |
| --- | --- | --- |
| 1000 | Assets / Mali | Debit |
| 2000 | Liabilities / Madeni | Credit |
| 3000 | Equity / Mtaji | Credit |
| 4000 | Income / Mapato | Credit |
| 5000 | Expenses / Matumizi | Debit |

Account codes ni vitambulisho vya kupanga akaunti, si kiwango cha kitaifa kilicholazimishwa. Starter chart inaweza kubadilishwa kulingana na biashara; haijumuishi tax rates au sheria za kodi.

## Masharti ya data

Model ni `App\Models\AccountingAccount`; table ni `accounting_accounts`.

- `business_id`: inatokana na mtumiaji aliyeingia, haiaminiwi kutoka form.
- `parent_id`: lazima iwe group ya biashara ileile. Composite foreign key inalinda hilo pia kwenye database.
- `code`: hadi herufi 20; herufi, namba, dot, underscore na dash. Ni unique ndani ya biashara.
- `name`: hadi herufi 150.
- `type`: `asset`, `liability`, `equity`, `income`, `expense`; inarithiwa kutoka parent.
- `normal_balance`: `debit` au `credit`; ina default kulingana na type na inaweza kubadilishwa kwa contra accounts.
- `is_group`: group hupanga akaunti; posting account ndiyo inayokusudiwa kupokea journal lines kwenye hatua inayofuata.
- `is_active`: active account hairuhusiwi kuwa chini ya inactive parent.
- `is_system`: roots tano zinalindwa dhidi ya kufutwa, kubadilishwa hierarchy, kind, normal balance au kuzimwa. Code na jina vinaweza kuhaririwa.
- `description`, `created_at`, `updated_at`: maelezo na timestamps.

Parent hawezi kuwa account yenyewe au descendant wake. Group yenye children haiwezi kubadilishwa kuwa posting account. Ili kusitisha group, sitisha watoto kwanza. Akaunti iliyopo haihamishwi kwenda classification tofauti. Mabadiliko yote ya chart hufanywa ndani ya transaction inayolock biashara ili kuzuia concurrent edits kutengeneza cycles.

Mwenye `manage_chart_of_accounts` anaweza kubadilisha code na kufuta akaunti kutoka Edit Account. Code lazima ibaki unique ndani ya biashara. Roots, group yenye children, na account inayozuiwa na foreign-key reference haziwezi kufutwa. Kitufe cha kufuta kina confirmation na form yake tofauti na form ya kuhariri. Kufuta biashara nzima kunafuata utaratibu uliopo wa database wa cascade. Initialization hufanywa kwa POST; ikirudiwa haiandiki upya chart iliyopo.

## Financial Years & Periods

URL ni `/tenant/accounting/years`. Models ni `AccountingFiscalYear`, `AccountingPeriod` na `AccountingCalendarEvent`.

- Mwaka una jina, tarehe ya kuanza na ya kuisha, na status ya `open` au `closed`.
- Miaka ya biashara moja haiwezi kuingiliana, hata ikiwa mwaka wa zamani umefungwa. Tarehe za mwisho zinahesabiwa ndani ya mwaka; mwaka unaofuata unaweza kuanza siku inayofuata.
- Mwaka unaweza kuwa na siku 1–366. Hii inaruhusu short year na leap year.
- Vipindi vinatengenezwa kwa calendar months. Mwezi wa kwanza au wa mwisho unaweza kuwa mfupi; coverage yote haina gaps. Kwa mwaka wa kawaida unaoanza tarehe 1, kuna vipindi 12. Mwaka wa tarehe za katikati ya mwezi unaweza kugusa miezi 13.
- Hakuna endpoints za kubadilisha tarehe au kufuta mwaka/vipindi baada ya kuundwa.
- Kufunga au kufungua tena kunahitaji sababu, na kuna historia yenye actor, muda, status ya kabla/baada na sababu.
- Mwaka unaweza kufungwa baada ya vipindi vyote kufungwa. Mwaka uliofungwa lazima ufunguliwe kabla ya kufungua kipindi tena. Kufungua mwaka hakufungui vipindi vyake automatically.
- Kurudia transition ileile hakutengenezi audit event ya ziada. Creation na transitions hutumia transaction na business-row lock kuzuia concurrent changes kugongana.
- Composite foreign keys zinazuia period au history kuunganishwa na mwaka wa biashara nyingine. Event history haina endpoints za kuhariri au kufuta.

Ruhusa za Enterprise ni `view_financial_periods`, `manage_financial_periods` (kuunda), `close_financial_periods` na `reopen_financial_periods`. Close/reopen hazipatikani kwa staff mwenye view au create permission pekee. Owner anatumia utaratibu uliopo wa owner permissions.

**Mipaka ya hatua hii:** period status haizuii bado `Sale`, `Expense`, `Purchase` au `Payment` za mfumo wa sasa. Journal posting ikijengwa lazima ihakiki period na year ziko open ndani ya transaction inayolock biashara hiyo hiyo. Hakuna period close inayofanya adjustments, balances au closing entries kwa sasa.

## Enterprise na ruhusa

Access hutumia plan ya latest subscription, sawa na sehemu ya “Your current plan”, badala ya kuamini jina la plan linalotumwa na client. Subscription lazima iwe active au trial ambayo haijaisha.

- Owner wa Enterprise ana access kupitia utaratibu uliopo wa owner permissions.
- `view_chart_of_accounts`: kuona chart.
- `manage_chart_of_accounts`: kuona, kuanzisha, kuongeza na kuhariri chart.
- Non-Enterprise huzuiwa kwenye server hata kama mtumiaji ana ruhusa hizi.

Migration ya permissions inaunganisha ruhusa hizi na Enterprise plans zilizopo. Staff anaweza kupewa ruhusa kupitia Users & Roles. Hakuna role mpya iliyoundwa.

## Kuanzisha kwenye database ya programu

Kutoka `webapplication_laravel`, endesha migrations hizi mbili pekee kwanza:

```bash
php artisan migrate --path=database/migrations/2026_10_27_100000_create_accounting_accounts_table.php
php artisan migrate --path=database/migrations/2026_10_27_100100_add_chart_of_accounts_permissions.php
php artisan migrate --path=database/migrations/2026_10_27_110000_create_accounting_calendar_tables.php
php artisan migrate --path=database/migrations/2026_10_27_110100_add_accounting_calendar_permissions.php
```

Kisha owner wa Enterprise afungue module na kubonyeza **Create starter accounts / Tengeneza akaunti za kuanzia**. Hakuna seeder inayobadilisha automatically akaunti za biashara zilizopo.

## Vipimo

`ChartOfAccountsTest` hukagua HTTP authorization, isolation ya biashara, uniqueness, initialization, forms/tree rendering, cycles, parent rules, root protection na foreign key. `AccountingAccessTest` hukagua plan ya subscription, expiry na tofauti na business plan ya zamani. Existing navigation na report permission tests huendeshwa kama regression checks.

Kwa SQLite driver iliyopo:

```bash
php artisan test --filter='ChartOfAccountsTest|AccountingAccessTest|SharedBusinessNavigationTest|ReportPermissionsTest'
```

Kwa MariaDB ya majaribio, `ACCOUNTING_TEST_SOCKET` lazima ielekee instance iliyotengwa yenye database `stockflow_accounting_test`, root bila password. Test husafisha tables za database hiyo kwa kila test; usielekeze socket hiyo kwenye instance yenye database halisi yenye jina hilo.

## Automatic purchase na supplier-payment journals

Kwa Enterprise, `PurchaseService` inaunganisha receipt na payment na ledger ndani ya transaction ileile ya manunuzi/stock/malipo. `PurchaseJournalService` hutumia accounting mappings zilizopo.

- Draft haipostiwi. Kuunda active purchase au kuactivate draft hutengeneza `purchase_receipt`: debit `inventory_asset` (Inventory control account), credit `accounts_payable`, kwa total ya invoice.
- Kila Payment hutengeneza `supplier_payment`: debit `accounts_payable`, credit `payment_cash`, `payment_bank` au `payment_mobile`. Cheque hutumia bank mapping.
- Receipt hutumia `purchase_date`; payment hutumia `paid_at`. Malipo ya mwezi mpya hayaandikwi nyuma kwenye mwezi wa invoice.
- Initial payment ya active purchase ina journal yake tofauti pia.
- `sync_key` ni `payables:purchase:{purchase_id}` au `payables:payment:{payment_id}`. Unique constraint ya business/sync_key inazuia journal ya chanzo kilekile kurudiwa.
- Closed period/year, invalid mapping au posting failure hurudisha nyuma malipo, purchase state na stock changes zilizofanywa kwenye transaction hiyo. Calendar inaweza kuundwa kwa date isiyokuwa na year, kwa utaratibu uliopo; period iliyofungwa haifunguliwi automatically.
- Enterprise payment haiwezi kuzidi actual unpaid balance hata kama `due_amount` ya zamani ina taarifa zisizolingana.
- Monthly summaries zinaexclude receipts zenye source journals. Payments zenye source journals zinatolewa kwenye paid amounts na payment-channel buckets za historical summaries, ili malipo yasihesabiwe mara mbili.
- Historical receipt iliyofunikwa na monthly summary hubaki humo; payment mpya ina journal yake kwenye payment date. Summaries za open period inayohusika zinarefresh transactionally; closed-period summaries hazibadilishwi.
- Payables huonyesha link ya journal mpya baada ya activation/payment, kwa mtumiaji mwenye ruhusa ya kuona journals.
- Source journals haziwezi kufanyiwa independent reversal na purchase yenye source entries haiwezi kufutwa kupitia purchase deletion workflow. Source correction/credit-note workflow itahitajika kwa marekebisho; haijajengwa kwenye hatua hii.
- Non-Enterprise workflow haiposti source journals hizi. Hakuna migration mpya inayohitajika kwa source keys: zinatumia journal tables na mappings zilizopo.

Tests: `PayableJournalPostingTest` hukagua receipt/initial payment, channels, posting dates, idempotent posting, mappings, overpayment, legacy coexistence, authorization, na transactional rollback ya draft, payments na stock side effects.

## Hatua zinazofuata

1. Currency ya ledger na sera za posting/closing adjustments. Fiscal years na period status zimejengwa.
2. Journal entries na journal lines: debit jumla = credit jumla, kutumia decimal amounts, business na branch validation, na posting accounts zilizo active pekee.
3. Draft → posted → reversal, immutable posted entries, audit trail na idempotency.
4. Opening balances na mapping za cash/bank, sales, inventory, purchases na expenses. Weka sera ya cutover kabla ya kuleta data ya zamani.
5. General Ledger, Trial Balance, Profit & Loss na Balance Sheet zinazotokana na posted entries.

Chart, calendar, journals, opening balances na reports zipo kwenye code. Source correction/credit notes na reconciliation ya balances za zamani zinahitaji hatua zao. Sales/expense synchronization iliyopo inabaki tofauti na source journals za purchase/payment zilizoelezwa hapo juu.


## Perpetual inventory correction — 27 Oktoba 2026

Stock receipts sasa zinadebit Inventory; `product_purchases` ni alias ya `inventory_asset`, si expense account. Sales sync inatumia FIFO COGS yote kutoka sale items. Reports/journal list/chart/mappings/opening-balance GET pages hazisync operational journals wala kuandika upya opening balances.

Explicit sync inatumia engine moja ya sales/purchases na payment channels. Original posted summaries zinabaki; mabadiliko yanapostiwa kama balanced adjustments zenye `sync-adjust:{sourceId}:{sequence}`. Effective source balances zinajumuisha adjustments hizo, hivyo sync inayorudiwa haiduplicate. Closed periods hazibadilishwi.

Historical expense receipts zinahitaji reconciliation kabla ya operational sync. Tumia:

```sh
php artisan accounting:reconcile-inventory BUSINESS_ID
```

Command hii ni dry-run ya read-only. Inaonyesha originals, correction lines, period status na hash ya mpango. Baada ya mpango kukaguliwa, mwenye ruhusa anaweza kupostiwa corrections kwa:

```sh
php artisan accounting:reconcile-inventory BUSINESS_ID --apply --actor=USER_ID --expected-hash=REVIEWED_HASH --reason='Approved perpetual inventory reconciliation'
```

Apply ni transaction moja: inahakiki tenant/permission, hash na open periods; huongeza journals za correction pekee. Plan iliyopitwa na mabadiliko inakataliwa. Opening capital na stock adjustment counterpart hazibadilishwi. Closed historical periods zinahitaji mpango tofauti wa correction date badala ya kufunguliwa automatically.
