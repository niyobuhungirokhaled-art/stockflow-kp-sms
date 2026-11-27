# Ufadhili wa supplier payments kwa branch

Biashara inatumia Chart of Accounts moja. Branch ya purchase inaonyesha stock na deni la supplier; account iliyolipa na chanzo cha fedha huchaguliwa tofauti kwenye Supplier Payments.

- **Purchase branch paid:** payment journal inabaki kwenye branch ya purchase.
- **Company paid for this branch:** owner anathibitisha kampuni imelipia branch. Journal ya awali inahifadhiwa, kisha journals mbili zinaongezwa kwenye tarehe ya malipo:

| Scope | Debit | Credit |
| --- | --- | --- |
| Branch | Account iliyolipa | 1170 Head Office / Branch Current Account |
| Company, bila branch | 1170 Head Office / Branch Current Account | Account iliyolipa |

Hivyo bank iliyopunguzwa kwenye original branch payment inaondolewa kwenye branch na kuonekana kwa kampuni. Supplier payable haipostiwi tena. Code 1170 huundwa inapohitajika, ikiwa code hiyo haijatumika kwa account nyingine. Account hii haiwezi kutumiwa kama cash/bank mapping.

Kwenye branch balance sheet, credit balance ya internal current account huonyeshwa kama liability; debit balance huonyeshwa kama asset. Kwenye ripoti ya business nzima, debit na credit za paired journals zinafutana. General Ledger na Trial Balance zinabaki zikionyesha journal halisi; hakuna synthetic bank balances zinazoongezwa wakati wa kusoma ripoti.

`payments.funding_scope` na `funding_account_id` huhifadhi uamuzi. Null inaonyesha ownership ya malipo ya zamani haijathibitishwa. Kubadilisha responsible branch ya account hakuhamishi uamuzi wa malipo yaliyokwishaainishwa.

Owner anaweza kufungua **Review funding source** kwenye Supplier Payments kwa malipo ya zamani yenye posted source journal. GET haisajili journal. POST inathibitisha branch au company funding, inatumia account ya original journal, na hailipi supplier tena. Uamuzi hauwezi kubadilishwa kupitia form hii. Closed period/year inazuia allocation; hakuna journal inayofutwa au kuandikwa upya.

Migration ya fields mpya pekee:

```sh
php artisan migrate --path=database/migrations/2026_10_29_120000_add_supplier_payment_funding_source.php
```

Hakuna historical payment inayobadilishwa automatically na migration. Historical monthly summaries bila individual source journals hazina review link; zinahitaji reconciliation tofauti. Company funding kwa sales/expenses haijaongezwa kwenye workflow hii.


## Hybrid branch access (29 Oktoba 2026)

`cash_bank_accounts.owner_branch_id` hutambua mwenye fedha; null inamaanisha kampuni. `branch_id` ya zamani inabaki responsible branch na haisogezi miamala. Owner huchagua `allowed_branch_ids` kutoka branches za business yake, zinazohifadhiwa kwenye `cash_bank_account_branches`. `sharing_configured=false` hutunza ownership/access ya legacy registrations kama haijathibitishwa; migration haitoi ruhusa kwa branches zote automatically.

Supplier Payments sasa hupokea `credit_account_id` tu kwa uchaguzi wa chanzo. Backend hutambua payment method, funding scope na `funding_branch_id`, na hupuuza funding/method overrides za client. Branch isiyoruhusiwa haiwezi kutumia account hata ikituma ID moja kwa moja. Staff mwenye ruhusa ya finance anaweza kulipa kutoka shared account iliyoruhusiwa kwa branch ya purchase bila kupewa ruhusa za kuona reports za branches nyingine.

Company-owned shared accounts hutumia paired allocations zilizoelezwa juu. Account inayomilikiwa na branch nyingine ikiruhusiwa kwa purchase branch, counterpart journal huwekwa kwa branch inayomiliki fedha badala ya company scope. `funding_scope=other_branch` na `payments.funding_branch_id` huhifadhi uamuzi huo. Mabadiliko ya settings baadaye yanaathiri malipo mapya pekee.

Cash lazima iwe ya branch moja na iruhusiwe kwa branch hiyo tu. Owner anaweza kutumia **Create branch cash account** kwenye Cash & Bank kuunda GL account na registration tofauti, bila journal au opening balance. Kurudia action hutumia cash account hai iliyopo kwa branch hiyo. Hii hainakili cash ya zamani; opening balances au transfers zinahitaji kuhakikiwa.

Apply migration ya access baada ya migration ya funding source:

```sh
php artisan migrate --path=database/migrations/2026_10_29_130000_add_cash_bank_branch_access.php
```

Mipaka ya hatua hii: selection na automatic allocations zimeunganishwa kwenye Supplier Payments pekee. Sales, expenses, transfers na reconciliation zinaendelea na workflows zake zilizopo; kutumia shared account hakubadilishi stock au ruhusa za kusoma data.


## Simple Branch Mapping

URL: `/tenant/accounting/cash-bank/mapping`, pia inapatikana kupitia kitufe cha **Simple Branch Mapping** kwenye Cash & Bank na Supplier Payments. Owner anaweza kuwasha Cash ya branch kwa click moja. Kwa bank/wallet, anachagua account iliyopo, mwenye fedha, na branches zinazoruhusiwa, kisha Save mapping. Account type, ledger link na registration details zinahifadhiwa na mfumo bila kuhitaji form ya bank details. Hakuna journal au opening balance inayotengenezwa kwa kuhifadhi mapping.

## Chart of Accounts branch switch

`/tenant/accounting/accounts` ina uchaguzi wa branch juu ya account tree. Kuchagua branch kunahifadhi branch context kwenye session na kuonyesha posted balances za branch hiyo pekee. Owner anaweza kuchagua All branches, inayojumuisha company-level entries. Staff huona assigned branches pekee; kuchagua All branches hakuwapi company balances. Chart na account codes hubaki za business nzima; switching haisajili au kunakili journal yoyote.

Chart of Accounts pia ina option ya **Shared accounts** kwa owner ikiwa account imepangiwa branches zaidi ya moja. View hii inaonyesha shared ledgers na makundi yake tu, pamoja na majina ya branches zinazoshiriki. Salio kamili la kila account linahesabiwa mara moja; group totals zinajumuisha shared accounts zinazoonekana pekee. Staff hawapati company-wide shared balances kupitia option hii.

## Cash & Bank simplified view

Main page ina balance summary na compact account list. Transfer inaonekana moja kwa moja; account settings, ledger na reconciliation zipo chini ya More kwa account husika. Date/type/branch filters, branch breakdown na recent activity ni expandable sections; filters zilizotumika zinabaki wazi. Branch selector haionekani ikiwa mtumiaji ana branch moja pekee. Cash creation na branch mapping vinafanyika kupitia Account & branch setup. View hii haitengenezi journal wala kubadilisha balance/permission calculations.
