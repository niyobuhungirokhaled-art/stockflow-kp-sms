<?php
return [
    'title' => 'Set Initial Cash Balance',
    'intro' => 'Enter the cash physically counted today for the selected branch. This one-time setup posts the difference from the ledger balance.',
    'ledger' => 'Current ledger balance', 'actual' => 'Actual cash counted', 'difference' => 'Adjustment to post',
    'offset' => 'Account for the other side of the adjustment', 'choose' => 'Select an account',
    'reason' => 'Reason and source of the difference', 'save' => 'Confirm initial cash balance',
    'completed' => 'Initial cash has already been configured for this branch and account. Use normal reconciliation for later corrections.',
    'saved' => 'Initial cash balance saved. Future transactions continue to update the ledger normally.',
    'stale' => 'The cash ledger changed. Refresh the preview before confirming.',
    'journal' => 'Initial cash balance setup',
    'hint' => 'The setup difference posts to opening equity (Initial Balance Adjustments), without affecting current profit or expenses. Historical source reconciliation remains necessary. Sales Collected is not automatically treated as physical cash.',
    'date' => 'Setup date', 'preview' => 'View branch', 'empty' => 'An active branch is required.',
];
