@php($inventoryAdjustment = (float) $assetRows->filter(fn ($row) => $row->account->code === '1190')->sum('amount'))
@if(abs($inventoryAdjustment) > 0.004)
    <p class="small p-3 mb-0" style="font-size: 11px;">
        {{ __('inventory_reconciliation.statement_note', ['amount' => number_format($inventoryAdjustment, 2).' '.$currency]) }}
    </p>
@endif

@if(($inventoryLedgerValue ?? null) !== null)
    <p class="small p-3 mb-0" style="font-size: 11px;">
        {{ __('inventory_reconciliation.current_inventory_note', [
            'ledger' => number_format($inventoryLedgerValue, 2).' '.$currency,
            'inventory' => number_format($inventoryPageValue, 2).' '.$currency,
            'difference' => number_format($inventoryValuationDifference, 2).' '.$currency,
        ]) }}
    </p>
@endif
