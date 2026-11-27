# Kutumia marekebisho ya inventory accounting kwa biashara nyingine

Marekebisho ya code ni ya jumla: stock receipts zinatumia mapped Inventory account, supplier payments zinapunguza payable, na explicit sales sync hutumia full FIFO COGS. Historical data ya kila biashara inahitaji ukaguzi wake. Corrections za business 64 hazipaswi kunakiliwa kwenye biashara nyingine.

## Business 64

Posting iliyoidhinishwa imekamilika: JE-0018–JE-0024. Verification: Inventory 250,000; payable 8,000; COGS 708,000; purchase expense net 0; profit 456,000. Original journals, opening balances na data ya biashara nyingine zimebaki sawa.

## Biashara mpya au isiyo na historical purchase expense

Tumia code iliyorekebishwa na weka Purchases/Inventory mappings kwenye control account moja. Posting ya stock receipts huongeza Inventory. Opening balances ziingizwe kwa taarifa za tarehe ya kuanza; usitumie current inventory kuandika upya opening capital.

Mauzo na business expenses hupelekwa kwenye GL kwa **Journal Entries → Sync operations**, ukichagua kipindi na branch zinazohusika. Kufungua/refresh report hakusync transactions. Hakikisha sync imefanywa kwa kipindi cha report kabla ya kuitumia. Stock purchases na supplier payments mpya zinatengeneza source journals ndani ya transaction zao.

## Biashara zenye historical purchase expense

1. Hakikisha database backup ya kawaida ipo na code mpya imewekwa. Tambua business ID na user ID mwenye ruhusa za journal za biashara hiyo.
2. Tengeneza dry-run kwa biashara hiyo pekee:

   ```sh
   php artisan accounting:reconcile-inventory BUSINESS_ID
   ```

3. Linganisha plan na purchases, supplier payments, FIFO allocations na opening balances za biashara hiyo. Hifadhi plan/hash. Command haitabuni historical inventory journal ambayo haipo; haihakiki nyaraka za nje au sababu ya stock adjustments.
4. Baada ya mwenye biashara/mhasibu kuidhinisha amounts za plan hiyo, posti kwa hash yake na actor wake:

   ```sh
   php artisan accounting:reconcile-inventory BUSINESS_ID --apply --actor=USER_ID --expected-hash=HASH_FROM_THIS_PLAN --reason='Approved inventory reconciliation'
   ```

5. Hakiki COGS, Inventory, payable, equity na original journal history. Rudia dry-run: plan inapaswa kuwa empty. Kisha endelea na Sync operations kwa data mpya. Apply ya plan iliyobadilika itakataliwa; original journals hazifutwi.

Usitumie hash, actor au amounts za business 64 kwa biashara nyingine. Command inafunga transaction kwa business husika na inahitaji actor wa business hiyo mwenye accounting permission. Closed source periods zinazuia apply yote: accountant aandae correction-date plan ya open period; command haifungui vipindi automatically. Historical expense receipts zisizorekebishwa huzuia operational sync ili kuepuka kuchanganya purchase expense na full COGS.

Report kubalance haihakikishi uhalali wa opening capital, stock adjustment counterpart au transactions ambazo hazijaingizwa. Hizo zinahitaji supporting records za biashara husika.
