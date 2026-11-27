<?php

return [
    'from_inventory_page' => 'From Inventory page',
    'opening_live_note' => 'Current stock value from Inventory page. Saved opening journal amount: :opening. Saving this form keeps that journal amount; current stock is not posted again.',
    'opening_credit_review' => 'The existing inventory opening balance is a credit and requires journal review before editing opening balances.',

    'current_inventory_note' => 'Inventory uses the current Inventory page value for the selected branches. Ledger: :ledger; Inventory page: :inventory; difference: :difference. No journal has been posted by this report. Historical reports retain ledger balances.',
    'stock_before_deactivation' => 'Record a sale, write-off or stock correction before deactivating this product. Stock quantities and remaining batches must be zero in every branch.',
    'statement_note' => 'Total assets include an inventory reconciliation adjustment of :amount, presented in this note rather than as a separate account row. Its journal details remain available in the General Ledger.',
    'title' => 'Reconcile Inventory',
    'intro' => 'Compare current stock value with the inventory ledger and post the difference for the selected branch.',
    'preview' => 'Preview balances',
    'stock_value' => 'Current Inventory Value',
    'ledger_value' => 'Inventory ledger balance',
    'difference' => 'Difference to post',
    'date' => 'Posting date',
    'counterpart' => 'The other side of this journal posts to 1190 — Inventory Corrections Pending Review. Existing balances in that account remain until their sources are reviewed.',
    'scope' => 'Uses all current stock shown in Inventory, including products marked Correct and Not Correct. This action updates the ledger only.',
    'reason' => 'Reason for reconciliation',
    'apply' => 'Post reconciliation',
    'aligned' => 'Inventory and the ledger already match. No additional journal is needed.',
    'closed' => 'An open accounting period for today is required before posting.',
    'saved' => 'Inventory reconciled. Journal :number was posted.',
    'empty' => 'Create an active branch before reconciling inventory.',
    'back' => 'Back to Financial Statements',
];
