<?php

namespace App\Services\StockFlowKP;

use App\Models\{Business, Product, ProductSerial, ProductSerialIdentifier, PurchaseItem, Sale, SaleItem};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SerialTrackingService
{
    public function productSettings(Business $business, array $data, ?Product $product = null): array
    {
        $enabled = (bool) ($data['track_serials'] ?? $product?->track_serials ?? false);
        if ($enabled && !$product?->track_serials && !$business->supportsSerialTracking()) {
            $this->fail('track_serials', 'electronics_only');
        }
        if ($product && $enabled !== (bool) $product->track_serials) {
            if ($product->serials()->exists() || $product->stocks()->where('quantity', '!=', 0)->exists()
                || $product->purchaseItems()->whereHas('purchase', fn ($q) => $q->where('store_status', 'draft'))->exists()) {
                $this->fail('track_serials', 'existing_stock');
            }
        }
        if ($enabled) {
            if (!empty($data['is_service'])) $this->fail('track_serials', 'physical_only');
            $data['allows_decimal'] = false;
            $data['track_inventory'] = true;
        }
        $data['track_serials'] = $enabled;
        return $data;
    }

    public function updatePurchaseDevice(\App\Models\Purchase $purchase, ProductSerial $device, string $input): void
    {
        $entries = $this->entries($input, 'identifiers');
        if (count($entries) !== 1) $this->fail('identifiers', 'invalid_entries');
        DB::transaction(function () use ($purchase, $device, $entries) {
            Product::whereKey($device->product_id)->lockForUpdate()->firstOrFail();
            $batch = PurchaseItem::where('id', $device->purchase_item_id)
                ->where('purchase_id', $purchase->id)->where('business_id', $purchase->business_id)
                ->where('branch_id', $purchase->branch_id)->lockForUpdate()->firstOrFail();
            $current = ProductSerial::whereKey($device->id)->where('purchase_item_id', $batch->id)
                ->where('business_id', $purchase->business_id)->where('branch_id', $purchase->branch_id)
                ->lockForUpdate()->firstOrFail();
            if ($current->status !== 'in_stock' || $current->sale_item_id !== null) {
                $this->fail('identifiers', 'edit_in_stock_only');
            }
            if (ProductSerialIdentifier::where('business_id', $purchase->business_id)
                ->where('product_serial_id', '!=', $current->id)->whereIn('identifier', $entries[0])->exists()) {
                $this->fail('identifiers', 'duplicate');
            }
            $current->identifiers()->delete();
            foreach ($entries[0] as $identifier) {
                try {
                    $current->identifiers()->create(['business_id' => $purchase->business_id, 'identifier' => $identifier]);
                } catch (\Illuminate\Database\QueryException $error) {
                    if (($error->errorInfo[1] ?? null) === 1062) $this->fail('identifiers', 'duplicate');
                    throw $error;
                }
            }
            $batch->update(['serial_entries' => $batch->serials()->with('identifiers')->orderBy('id')->get()
                ->map(fn ($serial) => $serial->identifiers->pluck('identifier')->all())->all()]);
        });
    }

    /** One device per line; its IMEIs, serials or other unique IDs are comma-separated. */
    public function entries(string|array|null $input, string $field = 'serial_entries'): array
    {
        $lines = is_array($input) ? $input : preg_split('/\r\n|\r|\n/', trim($input ?? ''));
        $entries = [];
        $seen = [];
        foreach ($lines as $line) {
            if ($line === '' || $line === null) continue;
            $values = is_array($line) ? $line : explode(',', $line);
            if (count($values) < 1 || count($values) > 10) $this->fail($field, 'invalid_entries');
            $device = [];
            foreach ($values as $value) {
                if (!is_string($value)) $this->fail($field, 'invalid_entries');
                $value = strtoupper(trim($value));
                if ($value === '' || strlen($value) > 100 || preg_match('/[\s,]/', $value)) $this->fail($field, 'invalid_entries');
                if (isset($seen[$value])) $this->fail($field, 'duplicate');
                $seen[$value] = true;
                $device[] = $value;
            }
            $entries[] = $device;
        }
        if (count($entries) > 10000) $this->fail($field, 'invalid_entries');
        return $entries;
    }

    public function deviceEntries(array $devices, string $field = 'serial_entries'): array
    {
        $entries = [];
        foreach ($devices as $device) {
            $primary = trim((string) ($device['identifier'] ?? ''));
            if ($primary === '') $this->fail($field, 'invalid_entries');
            $additional = trim((string) ($device['additional_identifiers'] ?? ''));
            $entries[] = array_merge([$primary], $additional === '' ? [] : explode(',', $additional));
        }
        return $this->entries($entries, $field);
    }

    public function addToPurchaseBatch(Product $product, int $branchId, int $batchId, ?int $purchaseId, float $quantity, float $cost, ?string $input, ?string $note, StockService $stock): void
    {
        $entries = $this->entries($input);
        $this->requireCount($quantity, count($entries), 'serial_entries');
        DB::transaction(function () use ($product, $branchId, $batchId, $purchaseId, $quantity, $cost, $entries, $note, $stock) {
            Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $batch = PurchaseItem::whereKey($batchId)->where('business_id', $product->business_id)
                ->where('product_id', $product->id)->where('branch_id', $branchId)
                ->when($purchaseId, fn ($q) => $q->where('purchase_id', $purchaseId))
                ->whereHas('purchase', fn ($q) => $q->where('business_id', $product->business_id)->where('branch_id', $branchId)->where('store_status', 'active'))
                ->lockForUpdate()->first();
            if (!$batch) {
                throw ValidationException::withMessages(['purchase_item_id' => 'Select an active purchase batch for this product and branch.']);
            }
            if (abs($cost - (float) $batch->effective_buy_price) > 0.000001) {
                throw ValidationException::withMessages(['buy_price' => 'Use a new purchase when receiving devices at a different buying price.']);
            }
            $this->registerDevices($batch, $entries);
            $stock->addStock(
                product: $product, quantity: $quantity, cost: $cost, type: 'adjustment_add',
                referenceType: \App\Models\Purchase::class, referenceId: $batch->purchase_id,
                note: $note, branchId: $branchId, purchaseItemId: $batch->id, serialOperation: true
            );
            $batch->refresh()->update(['serial_entries' => $batch->serials()->with('identifiers')->orderBy('id')->get()
                ->map(fn ($serial) => $serial->identifiers->pluck('identifier')->all())->all()]);
        });
    }

    public function receive(PurchaseItem $item): void
    {
        if (!$item->product->track_serials) return;
        Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
        $entries = $this->entries($item->serial_entries);
        $this->requireCount((float) $item->quantity, count($entries), 'serial_entries');
        if (ProductSerial::where('purchase_item_id', $item->id)->exists()) {
            $this->fail('serial_entries', 'already_received');
        }
        $this->registerDevices($item, $entries);
    }

    private function registerDevices(PurchaseItem $item, array $entries): void
    {
        $identifiers = array_merge([], ...$entries);
        if (ProductSerialIdentifier::where('business_id', $item->business_id)->whereIn('identifier', $identifiers)->exists()) {
            $this->fail('serial_entries', 'duplicate');
        }
        foreach ($entries as $device) {
            $serial = ProductSerial::create([
                'business_id' => $item->business_id, 'branch_id' => $item->branch_id,
                'product_id' => $item->product_id, 'purchase_item_id' => $item->id, 'status' => 'in_stock',
            ]);
            foreach ($device as $identifier) {
                try {
                    $serial->identifiers()->create(['business_id' => $item->business_id, 'identifier' => $identifier]);
                } catch (\Illuminate\Database\QueryException $e) {
                    if (($e->errorInfo[1] ?? null) === 1062) $this->fail('serial_entries', 'duplicate');
                    throw $e;
                }
            }
        }
    }

    /** Attach identifiers to remaining existing batches without adding or repricing stock. */
    public function onboardExistingStock(Business $business, Product $product, array $submittedBatches): void
    {
        if (!$business->supportsSerialTracking()) $this->fail('serial_entries', 'electronics_only');
        DB::transaction(function () use ($business, $product, $submittedBatches) {
            $product = Product::where('business_id', $business->id)->whereKey($product->id)->lockForUpdate()->firstOrFail();
            if ($product->track_serials || $product->serials()->exists()) $this->fail('serial_entries', 'already_tracking');
            if (!$product->tracksInventory()) $this->fail('serial_entries', 'physical_only');
            $stocks = $product->stocks()->where('business_id', $business->id)->orderBy('id')->lockForUpdate()->get();
            $allBatches = $product->purchaseItems()->where('business_id', $business->id)
                ->orderBy('id')->lockForUpdate()->with('purchase')->get();
            if ($allBatches->contains(fn ($batch) => $batch->purchase?->store_status === 'draft')) {
                $this->fail('serial_entries', 'finish_drafts');
            }
            if (\App\Models\StockTransferItem::where('product_id', $product->id)
                ->whereHas('transfer', fn ($q) => $q->where('business_id', $business->id)->whereNotIn('status', ['completed', 'cancelled']))->exists()) {
                $this->fail('serial_entries', 'finish_transfers');
            }
            $batches = $allBatches->filter(fn ($batch) => (float) $batch->remaining_qty > 0
                && (!$batch->purchase_id || $batch->purchase?->store_status === 'active'));
            $expectedIds = $batches->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            foreach (array_keys($submittedBatches) as $id) {
                if (!ctype_digit((string) $id) || (string) (int) $id !== (string) $id) $this->fail('serial_entries', 'batches_changed');
            }
            $submittedIds = array_map('intval', array_keys($submittedBatches));
            sort($submittedIds);
            if (!$expectedIds || $expectedIds !== $submittedIds) $this->fail('serial_entries', 'batches_changed');
            $stockByBranch = $stocks->groupBy('branch_id')->map(fn ($rows) => (float) $rows->sum('quantity'));
            $batchByBranch = $batches->groupBy('branch_id')->map(fn ($rows) => (float) $rows->sum('remaining_qty'));
            foreach ($stocks as $stock) {
                if ((float) $stock->quantity < 0 || (float) $stock->quantity !== floor((float) $stock->quantity)
                    || (float) ($stock->reserved_quantity ?? 0) > 0) $this->fail('serial_entries', 'stock_mismatch');
            }
            foreach ($stockByBranch->keys()->merge($batchByBranch->keys())->unique() as $branchId) {
                if (abs(($stockByBranch[$branchId] ?? 0) - ($batchByBranch[$branchId] ?? 0)) > 0.0000001) {
                    $this->fail('serial_entries', 'stock_mismatch');
                }
            }
            foreach ($batches as $batch) {
                $input = $submittedBatches[$batch->id];
                if (!isset($input['expected_quantity']) || abs((float) $input['expected_quantity'] - (float) $batch->remaining_qty) > 0.0000001) {
                    $this->fail("batches.{$batch->id}.serial_entries", 'batches_changed');
                }
                $entries = isset($input['devices'])
                    ? $this->deviceEntries($input['devices'], "batches.{$batch->id}.devices")
                    : $this->entries($input['serial_entries'] ?? null, "batches.{$batch->id}.serial_entries");
                $this->requireCount((float) $batch->remaining_qty, count($entries), "batches.{$batch->id}.serial_entries");
                $this->registerDevices($batch, $entries);
                $batch->update(['serial_entries' => $entries]);
            }
            $product->update(['track_serials' => true, 'allows_decimal' => false, 'track_inventory' => true]);
        });
    }

    public function sell(Product $product, Sale $sale, array $item, StockService $stock): array
    {
        Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
        $entries = $this->entries($item['serial_numbers'] ?? null, 'serial_numbers');
        // Accept either IMEI of each device, but only one entry per device.
        $identifiers = array_map(fn ($entry) => $entry[0], $entries);
        $this->requireCount((float) $item['quantity'], count($identifiers), 'serial_numbers');
        $serials = ProductSerial::where('business_id', $sale->business_id)
            ->where('branch_id', $sale->branch_id)->where('product_id', $product->id)
            ->where('status', 'in_stock')
            ->whereHas('identifiers', fn ($q) => $q->whereIn('identifier', $identifiers))
            ->orderBy('id')->lockForUpdate()->with('identifiers')->get();
        if ($serials->count() !== count($identifiers)) $this->fail('serial_numbers', 'unavailable');
        $totalCost = 0.0;
        $batches = [];
        foreach ($serials->groupBy('purchase_item_id') as $batchId => $units) {
            $result = $stock->reduceStock(
                product: $product, quantity: $units->count(), type: 'sale', referenceType: Sale::class,
                referenceId: $sale->id, note: 'Serialized device sale', branchId: $sale->branch_id,
                purchaseItemId: (int) $batchId, serialOperation: true
            );
            $totalCost += $result['total_cost'];
            $batches = array_merge($batches, $result['consumed_batches']);
        }
        ProductSerial::whereIn('id', $serials->modelKeys())->update(['status' => 'sold', 'updated_at' => now()]);
        return [
            'unit_cost' => $totalCost / count($identifiers), 'total_cost' => $totalCost,
            'consumed_batches' => $batches, 'serial_ids' => $serials->modelKeys(),
            'serial_numbers' => $serials->map(fn ($unit) => $unit->identifiers->pluck('identifier')->join(' / '))->all(),
        ];
    }

    public function restoreSaleItem(SaleItem $item): void
    {
        ProductSerial::where('sale_item_id', $item->id)->where('status', 'sold')
            ->update(['status' => 'in_stock', 'sale_item_id' => null, 'updated_at' => now()]);
    }

    public function requireCount(float $quantity, int $count, string $field): void
    {
        if (!is_finite($quantity) || $quantity <= 0 || $quantity !== floor($quantity) || $count !== (int) $quantity) {
            $this->fail($field, 'quantity_mismatch');
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => __('serial_tracking.' . $message)]);
    }
}
