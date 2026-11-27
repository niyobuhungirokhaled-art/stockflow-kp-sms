<?php

namespace App\Services\Tenant\Accounting;

use App\Services\Tenant\Reports\InventoryValueService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InventoryLedgerAudit
{
    /** Read-only source reconciliation. Differences are evidence, never automatic opening amounts. */
    public function plan(int $businessId): array
    {
        abort_unless(DB::table('businesses')->where('id', $businessId)->exists(), 404);
        $date = now()->toDateString();
        $inventoryIds = DB::table('accounting_accounts')->where('business_id', $businessId)->where('code', '1150')->pluck('id');
        foreach (['accounting_account_mappings', 'accounting_branch_mappings'] as $table) {
            if (Schema::hasTable($table)) {
                $inventoryIds = $inventoryIds->merge(DB::table($table)->where('business_id', $businessId)
                    ->where('mapping_key', 'inventory_asset')->pluck('account_id'));
            }
        }
        $ledger = DB::table('accounting_journal_lines as l')
            ->join('accounting_journal_entries as e', fn ($join) => $join->on('e.id', '=', 'l.journal_entry_id')->on('e.business_id', '=', 'l.business_id'))
            ->where('e.business_id', $businessId)->where('e.status', 'posted')->whereDate('e.entry_date', '<=', $date)
            ->whereIn('l.account_id', $inventoryIds->unique())->groupBy('e.branch_id')
            ->selectRaw('e.branch_id, SUM(l.debit - l.credit) as balance')->get();
        $branches = DB::table('branches')->where('business_id', $businessId)->orderBy('id')->get();
        $values = [];
        foreach ($branches as $branch) {
            $products = InventoryValueService::branchProducts($businessId, $branch->id);
            $batches = InventoryValueService::activeBatchPrice($businessId, $branch->id);
            $fifo = round(InventoryValueService::total($products, $batches), 2);
            $book = round((float) $ledger->where('branch_id', $branch->id)->sum('balance'), 2);
            $values[] = ['branch_id' => $branch->id, 'name' => $branch->name, 'ledger' => $book, 'fifo_stock' => $fifo,
                'displayed_stock' => round(InventoryValueService::displayedTotal($products, $batches), 2),
                'difference' => round($fifo - $book, 2)];
        }
        $sources = [];
        $purchases = DB::table('purchases')->where('business_id', $businessId)->where('store_status', 'active')
            ->whereDate('purchase_date', '<=', $date)->orderBy('id')->get();
        $layerPrice = Schema::hasColumn('purchase_items', 'stock_buy_price') ? 'COALESCE(stock_buy_price, buy_price)' : 'buy_price';
        $layers = DB::table('purchase_items')->where('business_id', $businessId)
            ->groupBy('purchase_id')->selectRaw("purchase_id, SUM(quantity * {$layerPrice}) as original_cost, SUM(remaining_qty * {$layerPrice}) as remaining_cost")
            ->get()->keyBy('purchase_id');
        $postedKeys = DB::table('accounting_journal_entries')->where('business_id', $businessId)->where('status', 'posted')->pluck('sync_key')->all();
        foreach ($purchases as $purchase) {
            $layer = $layers->get($purchase->id);
            $difference = round((float) ($layer->original_cost ?? 0) - (float) $purchase->total, 2);
            $opening = str_starts_with((string) $purchase->purchase_no, 'OPEN-');
            $import = str_starts_with((string) $purchase->purchase_no, 'IMP-');
            $unpostedOpening = $opening && ! in_array('inventory:opening:'.$purchase->id, $postedKeys, true);
            if ($import || $unpostedOpening || abs($difference) > 0.005) {
                $sources[] = ['purchase_id' => $purchase->id, 'reference' => $purchase->purchase_no, 'branch_id' => $purchase->branch_id,
                    'date' => $purchase->purchase_date, 'header_total' => (float) $purchase->total,
                    'original_layer_cost' => round((float) ($layer->original_cost ?? 0), 2), 'cost_difference' => $difference,
                    'remaining_layer_cost' => round((float) ($layer->remaining_cost ?? 0), 2),
                    'review_import_classification' => $import, 'unposted_opening_stock' => $unpostedOpening];
            }
        }
        $movements = Schema::hasTable('stock_movements') ? DB::table('stock_movements')->where('business_id', $businessId)
            ->groupBy('branch_id', 'type')->selectRaw('branch_id, type, COUNT(*) as count, SUM(quantity) as quantity')
            ->orderBy('branch_id')->orderBy('type')->get()->all() : [];
        $result = ['business_id' => $businessId, 'as_of_date' => $date, 'read_only' => true, 'branches' => $values,
            'company_inventory_balance' => round((float) $ledger->whereNull('branch_id')->sum('balance'), 2),
            'sources_for_review' => $sources, 'stock_movement_summary' => $movements,
            'notes' => [
                'Current FIFO stock and displayed-price valuation may differ; use consistent valuation when comparing.',
                'Header/layer cost differences may include landed costs, discounts or historical edits; verify documents before correction.',
                'Confirm whether imports represent opening stock, purchased stock, or supplier credit before selecting offset accounts.',
                'Unposted opening stock may already be covered by a manual opening entry; never backfill blindly.',
                'A difference is not an instruction to adjust opening balances. Preserve posted sources and use reviewed balanced corrections.',
            ]];
        $result['hash'] = hash('sha256', json_encode($result, JSON_THROW_ON_ERROR));
        return $result;
    }
}
