# Ukaguzi wa Financial Statements — 27 Oktoba 2026

Ukaguzi huu ulisoma database ya application ndani ya transaction ya `READ ONLY`, kisha kuifunga kwa rollback. Hakuna journal, mapping, purchase, stock au opening balance iliyobadilishwa. Ripoti ililinganishwa kwa kipindi cha 2026-01-01 hadi 2026-10-27, consolidated, business ID 64. Hii ni snapshot ya rekodi zilizokuwepo wakati wa ukaguzi, si uthibitisho wa nyaraka za nje za biashara.

## Jibu kuu

TZS 408,000 ya 5115 inatoka kwenye automatic purchase receipt journals. Katika snapshot hii haitoki kwenye monthly `sync:purchases:*`: manunuzi yote sita yana `payables:purchase:{id}`. Mapping iliyohifadhiwa haipo; default `product_purchases` hutumia 5115, account ya expense.

FIFO cost halisi iliyohifadhiwa kwenye sale items na allocations ni TZS 708,000. Kwa hiyo TZS 456,000 ya net profit inaendana na gharama hizo na operating expenses sifuri zilizo kwenye GL. TZS 864,000 haijaungwa mkono na data hii.

## Ushahidi wa purchase journals

| Purchase | Journal | Debit 5115 / Credit 2110 (TZS) |
| --- | --- | ---: |
| PUR-00001 | JE-0004 | 35,000 |
| PUR-00002 | JE-0007 | 8,000 |
| PUR-00003 | JE-0009 | 107,000 |
| PUR-00004 | JE-0011 | 8,000 |
| PUR-00005 | JE-0015 | 242,000 |
| PUR-00006 | JE-0017 | 8,000 |
| Jumla | | 408,000 |

Supplier payment journals zinadebit 2110 jumla ya 400,000 na kucredit Cash 158,000 pamoja na Bank 242,000. PUR-00006, purchase ID 843, bado ina unpaid amount ya 8,000. Hivyo GL payable `408,000 − 400,000 = 8,000` inalingana na purchase subledger.

## FIFO cost ya mauzo

| Sale ID | Sale item cost (TZS) |
| --- | ---: |
| 2073 | 8,000 |
| 2074 | 5,000 |
| 2075 | 305,000 |
| 2076 | 390,000 |
| Jumla | 708,000 |

Sale allocations za kila invoice zinaunga mkono gharama hizo. Sales revenue ni 1,164,000. Hivyo `1,164,000 − 708,000 = 456,000` kabla ya gharama zozote ambazo hazijaingizwa kwenye mfumo.

Auto-sync inatumia `max(0, FIFO COGS − purchases expense)`; hapa `708,000 − 408,000 = 300,000`. Ndiyo sababu JE-0013 ina Debit 5110 ya 300,000 tu, huku 5115 ikiwa na 408,000. Jumla ya gharama inaendana katika snapshot hii; classification na posting logic bado zinahitaji kurekebishwa. Formula hii inaweza kutoa gharama zisizo sahihi purchases zikizidi COGS au tarehe/branch filters zikibadilika.

## Inventory na opening capital

Stock iliyobaki:

- Product 3774: units 19 × 5,000 = 95,000.
- Product 3775: units 19 × 8,000 + unit 1 × 3,000 = 155,000.
- Jumla ya batches = 250,000; inalingana na product stocks na live valuation ya service.

Stock movements zinaonyesha opening stock 340,000 na `adjustment_add` ya units 70 × 3,000 = 210,000 (movement ID 6964, 2026-10-27). Hivyo stock bridge ni:

`340,000 + 210,000 + purchases 408,000 − FIFO COGS 708,000 = ending inventory 250,000`.

Adjustment ya 210,000 inahitaji maelezo ya biashara kuthibitisha counterpart yake: correction ya opening quantity, capital contribution au sababu nyingine. Kuonekana kwenye stock movements pekee hakuthibitishi kuwa yote ni opening capital ya 1 Januari.

Opening journal JE-0014 / OB-2026, dated 2026-01-01, ina:

| Account | Debit (TZS) | Credit (TZS) |
| --- | ---: | ---: |
| Cash | 70,000,000 | — |
| Bank | 13,000,000 | — |
| Mobile Money | 650,000 | — |
| Inventory | 550,000 | — |
| Owner Capital | — | 84,200,000 |

Hii inaeleza capital kwenye GL. Haithibitishi yenyewe uhalali wa opening cash/bank au tarehe ya correction. Auto-sync inaweza kuandika upya opening inventory na kuhesabu capital tena; kwa sasa inapata `250,000 + posted COGS 300,000 = 550,000`.

## Chanzo kwenye code

- `AccountingMappingService::MAPPING_DEFINITIONS['product_purchases']`: default 5115 expense.
- `PurchaseJournalService::receipt`: hutumia mapping hiyo kwa debit ya purchase; creditor ni accounts payable.
- `OpeningBalanceService::syncEnterprisePurchasesByPaymentMethod`: legacy purchase summaries pia hutumia mapping hiyo.
- `OpeningBalanceService::syncEnterpriseSalesByPaymentMethod`: hupunguza FIFO cost kwa purchase expense kabla ya kuandika 5110.
- `OpeningBalanceService::autoSyncFifoInventoryForBusiness`: huunda target ya opening inventory kutokana na live inventory na posted COGS, kisha inaweza kuita `saveOpeningBalances`.
- `AccountingJournalService::syncBranchOperations` ina njia tofauti ya purchase posting: Debit Inventory na full sales COGS. Inatumia scope keys zilezile za monthly summaries.
- `AccountingStatementController::statements`, `ledger` na `trialBalance`: huita auto-sync wakati ukurasa unasomwa. Kusoma report kunaweza kubadilisha journal data.
- `AccountingReportService::financialStatements`: inajumlisha GL; kubadili formula yake pekee hakutatengeneza purchase posting.

## Mpango wa marekebisho unaopendekezwa

1. Tengeneza posting policy moja kwa stock purchases: Debit Inventory, Credit Accounts Payable; supplier payments Debit Accounts Payable, Credit Cash/Bank/Mobile; sales Debit full FIFO COGS, Credit Inventory.
2. Ondoa upunguzaji wa purchases kutoka FIFO COGS na uunganishe njia mbili za sync. Report reads zisibadilishe opening balances au journal history.
3. Kagua opening inventory/capital na adjustment 210,000 kwa source evidence; thibitisha cutover date na balances kabla ya migration.
4. Tengeneza dry-run ya historical reclassification inayoorodhesha source journal IDs, amounts, branches na periods; posted records zisifutwe/kuandikwa upya kimya kimya. Closed periods zibaki zimefungwa.
5. Kwa snapshot hii, kuhamisha purchases 408,000 kwenda Inventory pamoja na kuongeza COGS iliyopungua kwa 408,000 kutaacha net inventory 250,000 na profit 456,000. Hili ni hesabu ya reconciliation tu; si journal iliyopostiwa, wala ruhusa ya kuthibitisha opening capital.
6. Thibitisha partial sales, purchases zinazozidi sales, supplier payments za mwezi mwingine, returns, stock adjustments, branch scopes, closed periods na idempotency kabla ya kuendesha migration halisi.

Hakuna marekebisho ya posting au migration yaliyotekelezwa katika ukaguzi huu.


## Hali ya utekelezaji wa code

Marekebisho ya posting policy yametekelezwa: stock receipts kwenda Inventory, full FIFO COGS, report reads bila posting, na immutable summary corrections. Command ya dry-run/apply ipo; original audit hapo juu inaeleza behavior ya kabla ya marekebisho.

Dry-run ya business 64 imeonyesha corrections 7: purchase reclassifications sita za jumla ya 408,000 na sales COGS adjustment moja ya 408,000. Expected ending Inventory 250,000, Accounts Payable 8,000, Net Profit 456,000; opening capital inabaki 84,200,000. Hizi bado ni expected figures za mpango, si uthibitisho wa posting halisi.

Mpango wa review umehifadhiwa kwenye `financial-statements-correction-plan-2026-10-27.json`. Kabla ya apply, tengeneza dry-run mpya na ulinganishe hash; data ikibadilika hash ya zamani haitakubaliwa. Hakuna historical journal correction iliyopostiwa kwenye application database wakati wa maandalizi haya.


Validation: regression suite ya accounting, calendar, chart, access permissions, purchase rendering na navigation imepita: **66 tests, 2,225 assertions** kwenye database ya majaribio iliyotenganishwa na application. Tests zinajumuisha purchases kuzidi sales, full FIFO COGS, read-only reports, immutable adjustments, repeated sync, stale plan hash, closed periods, branch filtering, historical reclassification, empty/returned source scopes, payment dates/channels na transaction rollback. Supporting classification ya stock adjustment 210,000 bado haijathibitishwa; imeachwa bila kubadilishwa.


## Posting iliyokubaliwa na mmiliki

Baada ya mmiliki kutoa ruhusa, mpango wenye hash `ce5fb74f0aacbb92c5092ead1203a3afe64adfb335d0dd49f1c6b72d705e70a1` ulihakikiwa tena na haukuwa umebadilika. Corrections 7 zimeposti kwenye business 64 kama **JE-0018 hadi JE-0024**, kwa user ID 99 (business owner). Original journals zote na lines zake zimehakikiwa kuwa hazijabadilishwa; hii inajumuisha opening balances. Hashes za journals na lines za biashara nyingine zimelinganishwa kabla/baada na zimebaki sawa.

Verification ya report baada ya posting: 5110 = **708,000**, 5115 net = **0**, Inventory = **250,000**, Accounts Payable = **8,000**, Owner Capital = **84,200,000**, Net Profit = **456,000**, Assets = **84,664,000**, Liabilities + Equity = **84,664,000**. Dry-run mpya haina corrections zinazobaki. Matokeo ya uthibitisho yako kwenye `financial-statements-correction-result-2026-10-27.json`.

Snapshot ya originals kabla ya posting imehifadhiwa ndani ya `/tmp/stockflow-correction-before-2026-10-27.json` yenye ruhusa 0600; ni snapshot ya journals za biashara hii kwa verification, si backup kamili ya database wala hifadhi ya kudumu.


## Inventory page valuation iliyorekebishwa

Inventory page ilikuwa inaonyesha 155,000 kwa sababu `InventoryValueService::total` ilizidisha stock yote kwa bei ya batch ya mwisho: SCHOOL SHOES 19 × 5,000 = 95,000; VIATU VYA KIKE 20 × 3,000 = 60,000. Hii ilikuwa latest-price valuation tofauti na remaining FIFO layers.

Shared valuation service sasa inajumlisha `remaining_qty × COALESCE(stock_buy_price, buy_price)` kwa kila active batch, ikihifadhi product/branch/search/category scopes. Product-price fallback hutumika tu kama hakuna active batch iliyobaki. Latest batch unit price kwenye product row imeachwa kama unit-price display; si thamani ya layers zote.

Read-only verification ya branch 76: SCHOOL SHOES 95,000; VIATU VYA KIKE 155,000; inventory header na live-search total zote **250,000**, zinalingana na Inventory kwenye GL. Hakuna stock au journal records zilizobadilishwa kwa fix hii. Tests 11 za valuation/live-search zimepita (assertions 31), zikijumuisha multiple batches, draft exclusion, branch/tenant isolation, filters, stock price overrides na zero cost.


## Ufafanuzi wa mmiliki: Inventory screen itumie displayed buying price

Baada ya ufafanuzi wa mmiliki, Inventory screen na live search sasa zinatumia `InventoryValueService::displayedTotal`: available stock × buying price inayoonyeshwa kwenye row. Kwa branch 76: SCHOOL SHOES 19 × 5,000 = 95,000; VIATU VYA KIKE 20 × 3,000 = 60,000; **screen total = 155,000**.

`InventoryValueService::total` bado hutumia remaining FIFO layers kwa valuation ya kihasibu; thamani hiyo inabaki **250,000**. Tofauti ya 95,000 hapa ni basis ya valuation, si stock au journal mpya. Hakuna journal entries zilizobadilishwa kwa mabadiliko haya ya display. Read-only verification imethibitisha screen total na live-search total 155,000 huku FIFO value ikiwa 250,000.


## Trial Balance: FIFO na opening balances

Kwa maelekezo ya mmiliki, Trial Balance inaendelea kutumia posted GL inventory (FIFO), si display value ya ukurasa wa Inventory. Period filter sasa hutumia cumulative posted balances hadi period end, ikijumuisha opening entries za tarehe za nyuma; haichuji opening entries kwa period start.

Read-only verification ya business 64, consolidated: kwa as-of 2026-10-27 na October period ID 10, Inventory Debit = **250,000**, Credit = **0**, Trial Balance balanced na difference **0**. Hakuna journal/stock data iliyobadilishwa. Inventory screen display inaendelea kuwa **155,000** kwa bei zinazoonekana kwenye rows.


## Maelekezo ya mwisho: Inventory screen itumie FIFO

Mmiliki ameagiza Inventory page itumie FIFO. Controller na live search sasa zinatumia `InventoryValueService::total`, zenye jumla ya gharama za batches zote zilizobaki. Kwa branch 76, Inventory screen na Trial Balance zinalingana kwa **250,000 TZS**. Hii inachukua nafasi ya maelekezo ya awali ya screen kuonyesha 155,000 kwa latest displayed buying price. Hakuna stock au journal data inayobadilishwa na mabadiliko haya.
