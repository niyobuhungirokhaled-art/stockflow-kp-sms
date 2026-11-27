<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Payment;
use App\Models\PurchaseItem;
use App\Models\SaleItemAllocation;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Services\Tenant\Accounting\SaleJournalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleService extends BaseService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function create(array $data): Sale
    {
        return app(StockOperationService::class)->sale((int) $this->businessId(), $data, fn () => $this->createSale($data));
    }

    private function createSale(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            app(SaleJournalService::class)->lockBusiness($this->user());

            $branchId   = $data['branch_id'] ?? $this->branchId();
            
            $businessId = $this->businessId();
            if ($branchId) {
                $branch = \App\Models\Branch::whereKey($branchId)
                    ->where('business_id', $businessId)
                    ->first();

                if (!$branch) {
                    throw ValidationException::withMessages([
                        'branch_id' => 'Invalid branch selected for this business.',
                    ]);
                }
            }

            if (!$branchId) {
                throw ValidationException::withMessages([
                    'branch_id' => 'Branch is required.',
                ]);
            }

            if (! empty($data['customer_id']) && ! \App\Models\Customer::where('business_id', $businessId)->whereKey($data['customer_id'])->exists()) {
                throw ValidationException::withMessages(['customer_id' => 'Invalid customer for this business.']);
            }

            if (empty($data['items']) || !is_array($data['items'])) {
                throw ValidationException::withMessages([
                    'items' => 'At least one sale item is required.',
                ]);
            }

            if (!empty($data['customer_id'])) {
                $customerExists = \App\Models\Customer::where('business_id', $businessId)
                    ->whereKey($data['customer_id'])
                    ->exists();
                if (!$customerExists) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Invalid customer selected for this business.',
                    ]);
                }
            }

            // =========================
            // 1. CALCULATE SUBTOTAL (Preload products & services in 2 batch queries)
            // =========================
            $subtotal = 0;
            $productIds = array_values(array_unique(array_filter(array_column($data['items'], 'product_id'))));
            $serviceIds = array_values(array_unique(array_filter(array_column($data['items'], 'service_id'))));

            $productsById = $productIds
                ? Product::query()
                    ->with(['unit', 'purchaseUnit'])
                    ->where('business_id', $businessId)
                    ->where(function ($q) use ($branchId) {
                        $q->where('branch_id', $branchId)
                          ->orWhereNull('branch_id')
                          ->orWhereExists(function ($sub) use ($branchId) {
                              $sub->select(DB::raw(1))
                                  ->from('product_stocks')
                                  ->whereColumn('product_stocks.product_id', 'products.id')
                                  ->where('product_stocks.branch_id', $branchId);
                          });
                    })
                    ->whereIn('id', $productIds)
                    ->get()
                    ->keyBy('id')
                : collect();

            $servicesById = $serviceIds
                ? \App\Models\Service::query()
                    ->where('business_id', $businessId)
                    ->where(function ($q) use ($branchId) {
                        $q->where('branch_id', $branchId)->orWhereNull('branch_id');
                    })
                    ->whereIn('id', $serviceIds)
                    ->get()
                    ->keyBy('id')
                : collect();

            foreach ($data['items'] as $index => $item) {
                $productId = $item['product_id'] ?? null;
                $serviceId = $item['service_id'] ?? null;
                $quantity  = (float) ($item['quantity'] ?? 0);
                $price     = (float) ($item['price'] ?? 0);

                if (!$productId && !$serviceId) {
                    throw ValidationException::withMessages([
                        "items.$index.product_id" => 'Product or Service is required.',
                    ]);
                }

                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => 'Quantity must be greater than zero.',
                    ]);
                }

                if ($price < 0) {
                    throw ValidationException::withMessages([
                        "items.$index.price" => 'Price cannot be negative.',
                    ]);
                }

                if ($productId) {
                    $quantityProduct = $productsById->get((int) $productId);

                    if (!$quantityProduct) {
                        throw ValidationException::withMessages([
                            "items.$index.product_id" => 'Invalid product for this branch.',
                        ]);
                    }
                    $item = app(SaleUnitService::class)->normalize($quantityProduct, $item, "items.$index");
                    $data['items'][$index] = $item;
                    $quantity = $item['quantity'];
                    $price = $item['price'];
                } else {
                    if (!$servicesById->has((int) $serviceId)) {
                        throw ValidationException::withMessages([
                            "items.$index.service_id" => 'Invalid service for this branch.',
                        ]);
                    }
                }

                $subtotal += $productId ? $item['subtotal'] : $quantity * $price;
            }

            // =========================
            // 2. CALCULATE TOTALS
            // =========================
            $saleStatus = $data['sale_status'] ?? 'completed';
            $isProforma = $saleStatus === 'proforma';
            $discount = (float) ($data['discount'] ?? 0);
            $taxRate  = (float) ($data['tax'] ?? 0);
            $additionalCharges = (float) ($data['additional_charges'] ?? 0);
            $roundOff          = (float) ($data['round_off'] ?? 0);
            $paid     = $isProforma ? 0 : (float) ($data['paid_amount'] ?? 0);

            if ($discount < 0 || $discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount' => 'Invalid discount.',
                ]);
            }

            if ($taxRate < 0) {
                throw ValidationException::withMessages([
                    'tax' => 'Invalid tax.',
                ]);
            }

            if ($paid < 0) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Invalid paid amount.',
                ]);
            }

            if ($additionalCharges < 0) {
                throw ValidationException::withMessages([
                    'additional_charges' => 'Additional charges cannot be negative.',
                ]);
            }

            $taxableAmount = $subtotal - $discount;
            $taxAmount     = round($taxableAmount * ($taxRate / 100), 2);
            $total         = round($taxableAmount + $taxAmount + $additionalCharges + $roundOff, 2);

            if ($total < 0) {
                throw ValidationException::withMessages([
                    'round_off' => 'Sale total cannot be negative.',
                ]);
            }

            if ($total < 0) {
                throw ValidationException::withMessages([
                    'round_off' => 'Sale total cannot be negative.',
                ]);
            }

            // Cap paid amount at total and calculate change
            $actualPaid = $paid;
            $changeAmount = 0;
            if ($paid > $total) {
                $actualPaid = $total;
                $changeAmount = $paid - $total;
            }

            $due = $total - $actualPaid;

            // =========================
            // 3. CREATE SALE
            // =========================
            $sale = Sale::create([
                'business_id'    => $businessId,
                'branch_id'      => $branchId,
                'customer_id'    => $data['customer_id'] ?? null,
                'service_request_id' => $data['service_request_id'] ?? null,
                'sale_no'        => $data['sale_no'] ?? ($isProforma ? $this->generateProformaNumber($businessId) : $this->generateSaleNumber($businessId)),
                'sale_date'      => $data['sale_date'] ?? now()->toDateString(),
                'subtotal'       => $subtotal,
                'discount'       => $discount,
                'tax'            => $taxAmount,
                'additional_charges' => $additionalCharges,
                'round_off'      => $roundOff,
                'total'          => $total,
                'paid_amount'    => $actualPaid,
                'due_amount'     => $due,
                'payment_status' => $isProforma ? 'proforma' : $this->resolvePaymentStatus($total, $actualPaid),
                'sale_status'    => $saleStatus,
                'note'           => $data['note'] ?? null,
                'created_by'     => $this->user()?->id ?? $data['created_by'] ?? null,
            ]);

            // =========================
            // 4. PROCESS ITEMS (FIFO)
            // =========================
            $allocationsToInsert = [];
            $now = now();
            foreach ($data['items'] as $item) {
                $productId = $item['product_id'] ?? null;
                $serviceId = $item['service_id'] ?? null;
                $quantity = (float) $item['quantity'];
                $price    = (float) $item['price'];
                $lineSubtotal = $productId ? $item['subtotal'] : $quantity * $price;

                if ($productId) {
                    $product = $productsById->get((int) $productId) ?? Product::query()
                        ->where('business_id', $businessId)
                        ->findOrFail($productId);

                    $stockResult = $this->consumeSaleItemStock($product, $sale, $item, $data, $isProforma);
                    $unitCost = (float) ($stockResult['unit_cost'] ?? 0);
                    $totalCost = (float) ($stockResult['total_cost'] ?? ($unitCost * $quantity));
                    $consumedBatches = $stockResult['consumed_batches'] ?? [];
                    $profit     = $lineSubtotal - $totalCost;

                    $saleItem = SaleItem::create([
                        'serial_numbers' => $stockResult['serial_numbers'] ?? ($product->track_serials ? array_map(fn ($entry) => $entry[0], app(SerialTrackingService::class)->entries($item['serial_numbers'] ?? null, 'serial_numbers')) : null),
                        'sale_id'       => $sale->id,
                        'product_id'    => $product->id,
                        'service_id'    => null,
                        'quantity'      => $quantity,
                        'price'         => $price,
                        'cost_price'    => $unitCost,
                        'total_cost'    => $totalCost,
                        'profit_amount' => $profit,
                        'subtotal'      => $lineSubtotal,
                        'input_unit_name' => $item['input_unit_name'],
                        'input_quantity' => $item['input_quantity'],
                        'input_price' => $item['input_price'],
                        'conversion_factor' => $item['conversion_factor'],
                    ]);

                    if (!empty($stockResult['serial_ids'])) {
                        \App\Models\ProductSerial::whereIn('id', $stockResult['serial_ids'])->update(['sale_item_id' => $saleItem->id]);
                    }
                    foreach ($consumedBatches as $batch) {
                        $allocationsToInsert[] = [
                            'sale_item_id' => $saleItem->id,
                            'purchase_item_id' => $batch['purchase_item_id'],
                            'quantity' => $batch['quantity'],
                            'unit_cost' => $batch['unit_cost'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                } else {
                    $service = $servicesById->get((int) $serviceId) ?? \App\Models\Service::query()
                        ->where('business_id', $businessId)
                        ->where(function($q) use ($branchId) {
                            $q->where('branch_id', $branchId)->orWhereNull('branch_id');
                        })
                        ->findOrFail($serviceId);

                    $unitCost  = (float) ($service->cost ?? 0);
                    $totalCost = $unitCost * $quantity;
                    $profit    = $lineSubtotal - $totalCost;

                    SaleItem::create([
                        'sale_id'       => $sale->id,
                        'product_id'    => null,
                        'service_id'    => $service->id,
                        'quantity'      => $quantity,
                        'price'         => $price,
                        'cost_price'    => $unitCost,
                        'total_cost'    => $totalCost,
                        'profit_amount' => $profit,
                        'subtotal'      => $lineSubtotal,
                    ]);
                }
            }

            if ($allocationsToInsert !== []) {
                \App\Models\SaleItemAllocation::insert($allocationsToInsert);
            }

            // =========================
            // 5. INITIAL PAYMENT
            // =========================
            if (!$isProforma && $paid > 0) {
                Payment::create([
                    'business_id'  => $businessId,
                    'branch_id'    => $branchId,
                    'payable_type' => Sale::class,
                    'payable_id'   => $sale->id,
                    'method'       => $data['payment_method'] ?? 'cash',
                    'amount'       => $actualPaid,
                    'paid_at'      => $sale->sale_date,
                    'reference'    => $sale->sale_no,
                    'note'         => 'Initial payment',
                    'received_by'  => $this->user()?->id ?? $data['created_by'] ?? null,
                ]);
            }

            app(SaleJournalService::class)->sale($this->user(), $sale);

            return $sale->load([
                'customer',
                'branch',
                'items.product',
                'creator',
                'payments',
            ]);
        });
    }

    protected function consumeSaleItemStock(Product $product, Sale $sale, array $item, array $data, bool $isProforma): array
    {
        if ($product->track_serials && !$isProforma) {
            return app(SerialTrackingService::class)->sell($product, $sale, $item, $this->stockService);
        }
        $material = $this->requestMaterialForSale($data, $item, $sale->business_id, $sale->branch_id);
        if ($isProforma || ($material && $material->stock_deducted)) {
            // Completion already consumed this material; retain its cost on the invoice.
            $unitCost = (float) (!$isProforma && $material ? $material->unit_cost : ($product->buy_price ?? 0));
            return [
                'unit_cost' => $unitCost,
                'total_cost' => $unitCost * (float) $item['quantity'],
                'consumed_batches' => [],
            ];
        }

        return $this->stockService->reduceStock(
            product: $product,
            quantity: (float) $item['quantity'],
            type: 'sale',
            referenceType: Sale::class,
            referenceId: $sale->id,
            note: 'Sale stock out',
            branchId: $sale->branch_id
        );
    }

    protected function requestMaterialForSale(array $data, array $item, int $businessId, int $branchId): ?object
    {
        if (empty($item['service_request_product_id'])) {
            return null;
        }

        // Resolve the persisted material, never trust an input flag to bypass stock checks.
        $material = DB::table('service_request_products as materials')
            ->join('service_requests as requests', 'requests.id', '=', 'materials.service_request_id')
            ->where('materials.id', $item['service_request_product_id'])
            ->where('materials.service_request_id', $data['service_request_id'] ?? 0)
            ->where('materials.product_id', $item['product_id'])
            ->where('materials.is_billable', true)
            ->where('materials.branch_id', $branchId)
            ->where('requests.business_id', $businessId)
            ->where('requests.branch_id', $branchId)
            ->select('materials.*')
            ->lockForUpdate()
            ->first();

        if (!$material || abs((float) $material->quantity - (float) $item['quantity']) > 0.0000001) {
            throw ValidationException::withMessages([
                'items' => 'Invalid service request material or quantity.',
            ]);
        }

        return $material;
    }

    // =========================
    // PAYMENT RECORD
    // =========================
    public function recordPayment(Sale $sale, array $data): Payment
    {
        return DB::transaction(function () use ($sale, $data) {
            $saleJournals = app(SaleJournalService::class);
            if ($saleJournals->enabled($this->user())) {
                $saleJournals->lockBusiness($this->user());
                $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            }
            if ($sale->sale_status === 'proforma' || $sale->payment_status === 'proforma') {
                throw ValidationException::withMessages([
                    'amount' => 'Convert this proforma to a real sale before recording payment.',
                ]);
            }

            $amount = (float) $data['amount'];

            if ($amount <= 0 || $amount > $sale->due_amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Invalid payment amount.',
                ]);
            }

            $payment = Payment::create([
                'business_id'  => $sale->business_id,
                'branch_id'    => $sale->branch_id,
                'payable_type' => Sale::class,
                'payable_id'   => $sale->id,
                'method'       => $data['method'] ?? 'cash',
                'amount'       => $amount,
                'paid_at'      => $data['paid_at'] ?? now(),
                'reference'    => $data['reference'] ?? null,
                'note'         => $data['note'] ?? 'Partial payment',
                'received_by'  => $this->user()?->id ?? $data['created_by'] ?? null,
            ]);

            $newPaid = $sale->paid_amount + $amount;
            $newDue  = $sale->total - $newPaid;

            $sale->update([
                'paid_amount'    => $newPaid,
                'due_amount'     => $newDue,
                'payment_status' => $this->resolvePaymentStatus((float) $sale->total, (float) $newPaid),
            ]);

            $depositAccountId = ! empty($data['deposit_account_id']) ? (int) $data['deposit_account_id'] : null;
            app(SaleJournalService::class)->payment($this->user(), $sale, $payment, $depositAccountId);

            return $payment;
        });
    }

    // =========================
    public function returnItems(
        Sale $sale,
        array $items,
        string $refundMethod,
        string $reason,
        ?string $note,
        ?int $returnedBy,
        array $returnUnits = []
    ): SaleReturn {
        return DB::transaction(function () use ($sale, $items, $refundMethod, $reason, $note, $returnedBy, $returnUnits) {
            app(SaleJournalService::class)->lockBusiness($this->user());
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->historical_import_id) {
                throw ValidationException::withMessages(['sale' => __('sale_import.historical_return')]);
            }
            if ($sale->sale_status === 'proforma' || $sale->payment_status === 'proforma') {
                throw ValidationException::withMessages([
                    'sale' => 'Proforma sales cannot be returned before conversion.',
                ]);
            }

            $returnLines = collect($items)
                ->filter(fn ($quantity) => (float) $quantity > 0)
                ->map(fn ($quantity, $saleItemId) => [
                    'sale_item_id' => (int) $saleItemId,
                    'quantity' => (float) $quantity,
                ])
                ->values();

            if ($returnLines->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Choose at least one item and quantity to return.',
                ]);
            }

            $previousReturnValue = (float) SaleReturn::query()
                ->where('sale_id', $sale->id)
                ->sum('return_value');
            $originalSaleTotal = (float) $sale->total + $previousReturnValue;
            $refundFactor = (float) $sale->subtotal > 0
                ? $originalSaleTotal / (float) $sale->subtotal
                : 1.0;

            $preparedLines = [];
            $returnValue = 0.0;

            foreach ($returnLines as $line) {
                $saleItem = SaleItem::query()
                    ->where('sale_id', $sale->id)
                    ->whereKey($line['sale_item_id'])
                    ->whereNotNull('product_id')
                    ->lockForUpdate()
                    ->first();

                if (!$saleItem || !$saleItem->product || !$saleItem->product->tracksInventory()) {
                    throw ValidationException::withMessages([
                        'items' => 'Only inventory-tracked products from this sale can be returned.',
                    ]);
                }

                Product::whereKey($saleItem->product_id)->lockForUpdate()->firstOrFail();

                $line['quantity'] = (new ReturnUnitService)->toBase(
                    $saleItem, $line['quantity'], $returnUnits[$saleItem->id] ?? 'base'
                );

                $alreadyReturned = (float) SaleReturnItem::query()
                    ->where('sale_item_id', $saleItem->id)
                    ->sum('quantity');
                $availableToReturn = max(0, (float) $saleItem->quantity - $alreadyReturned);

                if ($line['quantity'] > $availableToReturn) {
                    throw ValidationException::withMessages([
                        'items' => "Return quantity exceeds the remaining quantity for {$saleItem->product->name}.",
                    ]);
                }

                if ($saleItem->product->track_serials && !$saleItem->serial_numbers) {
                    throw ValidationException::withMessages(['items' => __('serial_tracking.legacy_sale_return')]);
                }
                if ($saleItem->product->track_serials && (float) $line['quantity'] !== $availableToReturn) {
                    throw ValidationException::withMessages(['items' => __('serial_tracking.full_return')]);
                }
                $baseValue = round($line['quantity'] * (float) $saleItem->price, 2);
                $lineReturnValue = round($baseValue * $refundFactor, 2);
                // Independently rounded lines must never refund more than the remaining invoice.
                // Otherwise the excess is incorrectly posted as a reduction of receivables.
                $lineReturnValue = min($lineReturnValue, max(0, round((float) $sale->total - $returnValue, 2)));
                $allocations = SaleItemAllocation::query()
                    ->where('sale_item_id', $saleItem->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                $remainingToAllocate = $line['quantity'];
                $lineAllocations = [];

                foreach ($allocations as $allocation) {
                    if ($remainingToAllocate <= 0) {
                        break;
                    }

                    $alreadyReturnedFromBatch = (float) SaleReturnItem::query()
                        ->where('sale_item_id', $saleItem->id)
                        ->where('purchase_item_id', $allocation->purchase_item_id)
                        ->sum('quantity');
                    $availableFromBatch = max(
                        0,
                        (float) $allocation->quantity - $alreadyReturnedFromBatch
                    );
                    $quantityFromBatch = min($availableFromBatch, $remainingToAllocate);

                    if ($quantityFromBatch <= 0) {
                        continue;
                    }

                    $purchaseItem = PurchaseItem::query()
                        ->inInventory()
                        ->whereKey($allocation->purchase_item_id)
                        ->where('product_id', $saleItem->product_id)
                        ->where('business_id', $sale->business_id)
                        ->where('branch_id', $sale->branch_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$purchaseItem) {
                        throw ValidationException::withMessages([
                            'items' => 'A purchase batch linked to this sale could not be found.',
                        ]);
                    }

                    $lineAllocations[] = [
                        'purchase_item' => $purchaseItem,
                        'quantity' => $quantityFromBatch,
                        'unit_cost' => (float) $allocation->unit_cost,
                    ];
                    $remainingToAllocate -= $quantityFromBatch;
                }

                if ($remainingToAllocate > 0) {
                    $lineAllocations[] = [
                        'purchase_item' => null,
                        'quantity' => $remainingToAllocate,
                        'unit_cost' => (float) $saleItem->cost_price,
                    ];
                }

                $preparedLines[] = [
                    'sale_item' => $saleItem,
                    'quantity' => $line['quantity'],
                    'unit_price' => (float) $saleItem->price,
                    'return_value' => $lineReturnValue,
                    'allocations' => $lineAllocations,
                ];
                $returnValue += $lineReturnValue;
            }

            $returnValue = round($returnValue, 2);
            $newSaleTotal = max(0, round((float) $sale->total - $returnValue, 2));
            $refundAmount = min(
                $returnValue,
                max(0, round((float) $sale->paid_amount - $newSaleTotal, 2))
            );
            $newPaidAmount = max(0, round((float) $sale->paid_amount - $refundAmount, 2));

            $saleReturn = SaleReturn::create([
                'business_id' => $sale->business_id,
                'branch_id' => $sale->branch_id,
                'sale_id' => $sale->id,
                'return_no' => 'RET-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(8)),
                'return_value' => $returnValue,
                'refund_amount' => $refundAmount,
                'refund_method' => $refundMethod,
                'reason' => $reason,
                'note' => $note,
                'returned_by' => $returnedBy,
            ]);

            foreach ($preparedLines as $line) {
                $stockQuantity = 0.0;
                $stockValue = 0.0;
                $restoredBatchQuantity = 0.0;
                $allocatedReturnValue = 0.0;

                foreach ($line['allocations'] as $index => $allocation) {
                    $purchaseItem = $allocation['purchase_item'];
                    if ($purchaseItem) {
                        // Several returned lines can share a batch; use its latest balance.
                        $purchaseItem = PurchaseItem::whereKey($purchaseItem->id)->lockForUpdate()->firstOrFail();
                        $restoredBatchQuantity += $allocation['quantity'];
                        $purchaseItem->remaining_qty =
                            (float) $purchaseItem->remaining_qty + $allocation['quantity'];
                        $purchaseItem->save();
                    }

                    $lineReturnValue = $index === array_key_last($line['allocations'])
                        ? round($line['return_value'] - $allocatedReturnValue, 2)
                        : round(
                            $line['return_value'] * $allocation['quantity'] / $line['quantity'],
                            2
                        );
                    $allocatedReturnValue += $lineReturnValue;
                    SaleReturnItem::create([
                        'sale_return_id' => $saleReturn->id,
                        'sale_item_id' => $line['sale_item']->id,
                        'purchase_item_id' => $purchaseItem?->id,
                        'quantity' => $allocation['quantity'],
                        'unit_price' => $line['unit_price'],
                        'unit_cost' => $allocation['unit_cost'],
                        'return_value' => $lineReturnValue,
                    ]);

                    $stockQuantity += $allocation['quantity'];
                    $stockValue += $allocation['quantity'] * $allocation['unit_cost'];
                }

                $this->stockService->addStock(
                    product: $line['sale_item']->product,
                    quantity: $stockQuantity,
                    cost: $stockQuantity > 0 ? $stockValue / $stockQuantity : 0,
                    type: 'return_in',
                    referenceType: SaleReturn::class,
                    referenceId: $saleReturn->id,
                    note: "Stock returned from sale #{$sale->sale_no}",
                    branchId: $sale->branch_id,
                    serialOperation: (bool) $line['sale_item']->product->track_serials,
                    restoredBatchQuantity: $restoredBatchQuantity
                );
            }

            foreach ($preparedLines as $line) {
                if ($line['sale_item']->product->track_serials) app(SerialTrackingService::class)->restoreSaleItem($line['sale_item']);
            }

            if ($refundAmount > 0) {
                Payment::create([
                    'business_id' => $sale->business_id,
                    'branch_id' => $sale->branch_id,
                    'payable_type' => Sale::class,
                    'payable_id' => $sale->id,
                    'method' => $refundMethod,
                    'amount' => -$refundAmount,
                    'paid_at' => now(),
                    'reference' => $saleReturn->return_no,
                    'note' => 'Refund for returned items on sale #' . $sale->sale_no,
                    'received_by' => $returnedBy,
                ]);
            }

            $sale->update([
                'total' => $newSaleTotal,
                'paid_amount' => $newPaidAmount,
                'due_amount' => max(0, round($newSaleTotal - $newPaidAmount, 2)),
                'payment_status' => $newSaleTotal <= 0 && $returnValue > 0
                    ? 'returned'
                    : $this->resolvePaymentStatus($newSaleTotal, $newPaidAmount),
            ]);

            app(SaleJournalService::class)->returned($this->user(), $sale, $saleReturn);

            return $saleReturn->load(['items.saleItem.product', 'returnedBy']);
        });
    }

    // =========================
    // DELETE SALE (SMART)
    // =========================
    public function delete(Sale $sale): bool
    {
        return DB::transaction(function () use ($sale) {
            app(SaleJournalService::class)->lockBusiness($this->user());
            // Reload under a lock: a stale model must never restore stock twice.
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->first();
            if (!$sale) {
                return true;
            }
            app(SaleJournalService::class)->deleting($this->user(), $sale);

            // 1. Reverse Stock for each item
            if ($sale->sale_status !== 'proforma' && !$sale->historical_import_id) {
                foreach ($sale->items as $item) {
                    if ($item->product) {
                        Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                        $restoredBatchQuantity = 0.0;
                        $allocations = SaleItemAllocation::query()
                            ->where('sale_item_id', $item->id)
                            ->get();

                        foreach ($allocations as $allocation) {
                            $alreadyReturnedFromBatch = (float) SaleReturnItem::query()
                                ->where('sale_item_id', $item->id)
                                ->where('purchase_item_id', $allocation->purchase_item_id)
                                ->sum('quantity');
                            $quantityToRestore = max(
                                0,
                                (float) $allocation->quantity - $alreadyReturnedFromBatch
                            );

                            if ($quantityToRestore <= 0) {
                                continue;
                            }

                            $purchaseItem = PurchaseItem::query()
                                ->inInventory()
                                ->whereKey($allocation->purchase_item_id)
                                ->where('product_id', $item->product_id)
                                ->where('business_id', $sale->business_id)
                                ->where('branch_id', $sale->branch_id)
                                ->lockForUpdate()
                                ->first();

                            if ($purchaseItem) {
                                $restoredBatchQuantity += $quantityToRestore;
                                $purchaseItem->remaining_qty =
                                    (float) $purchaseItem->remaining_qty +
                                    $quantityToRestore;
                                $purchaseItem->save();
                            }
                        }

                        $returnedQuantity = (float) SaleReturnItem::query()
                            ->where('sale_item_id', $item->id)
                            ->sum('quantity');
                        $quantityToRestore = max(0, (float) $item->quantity - $returnedQuantity);

                        if ($quantityToRestore <= 0) {
                            continue;
                        }

                        if ($item->product->track_serials && !$item->serial_numbers) {
                            throw ValidationException::withMessages(['sale' => __('serial_tracking.legacy_sale_return')]);
                        }
                        $this->stockService->addStock(
                            product: $item->product,
                            quantity: $quantityToRestore,
                            cost: (float)$item->cost_price,
                            type: 'return_in',
                            referenceType: Sale::class,
                            referenceId: $sale->id,
                            note: "Stock returned from deleted sale #{$sale->sale_no}",
                            branchId: $sale->branch_id,
                            serialOperation: (bool) $item->product->track_serials,
                            restoredBatchQuantity: $restoredBatchQuantity
                        );
                    }
                }
            }

            foreach ($sale->items as $item) {
                if ($item->product?->track_serials) app(SerialTrackingService::class)->restoreSaleItem($item);
            }

            // 2. Delete Associated Payments
            $sale->payments()->delete();

            // 3. Delete Sale Items
            $sale->items()->delete();

            // 4. Delete Sale
            return (bool)$sale->delete();
        });
    }

    /**
     * Convert a proforma invoice into a completed sale, including FIFO stock deduction and payment creation.
     */
    public function convertProformaToSale(Sale $sale, array $data = []): Sale
    {
        if ($sale->sale_status !== 'proforma' && $sale->payment_status !== 'proforma') {
            throw ValidationException::withMessages([
                'sale' => 'Kumbukumbu hii sio proforma invoice (This transaction is not a proforma invoice).'
            ]);
        }

        return DB::transaction(function () use ($sale, $data) {
            app(SaleJournalService::class)->lockBusiness($this->user());
            $sale = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->sale_status !== 'proforma' && $sale->payment_status !== 'proforma') {
                throw ValidationException::withMessages(['sale' => 'This proforma has already been converted.']);
            }
            $businessId = $sale->business_id;
            $branchId   = $sale->branch_id;
            
            $paymentMethod = $data['payment_method'] ?? 'cash';
            $paidInput     = isset($data['paid_amount']) ? (float) $data['paid_amount'] : (float) $sale->total;

            if ($paidInput < 0) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Invalid paid amount.',
                ]);
            }

            $total      = (float) $sale->total;
            $actualPaid = min($paidInput, $total);
            $due        = max(0.0, round($total - $actualPaid, 2));

            $paymentStatus = $this->resolvePaymentStatus($total, $actualPaid);
            $newSaleNo     = $this->generateSaleNumber($businessId);

            // 1. Process FIFO Stock reduction for product items
            foreach ($sale->items as $item) {
                if ($item->product_id) {
                    $product = Product::query()
                        ->where('business_id', $businessId)
                        ->findOrFail($item->product_id);

                    $quantity     = (float) $item->quantity;
                    $lineSubtotal = (float) $item->subtotal;

                    $stockResult = $this->consumeSaleItemStock($product, $sale, [
                        'quantity' => $quantity,
                        'serial_numbers' => $data['serial_numbers'][$item->id] ?? $item->serial_numbers,
                    ], [], false);
                    if ($product->track_serials) {
                        $item->serial_numbers = $stockResult['serial_numbers'];
                        \App\Models\ProductSerial::whereIn('id', $stockResult['serial_ids'])->update(['sale_item_id' => $item->id]);
                    }

                    $unitCost  = (float) ($stockResult['unit_cost'] ?? 0);
                    $totalCost = (float) ($stockResult['total_cost'] ?? ($unitCost * $quantity));
                    $profit    = $lineSubtotal - $totalCost;

                    $item->update([
                        'cost_price'    => $unitCost,
                        'total_cost'    => $totalCost,
                        'profit_amount' => $profit,
                    ]);

                    $consumedBatches = $stockResult['consumed_batches'] ?? [];
                    foreach ($consumedBatches as $batch) {
                        \App\Models\SaleItemAllocation::create([
                            'sale_item_id'     => $item->id,
                            'purchase_item_id' => $batch['purchase_item_id'],
                            'quantity'         => $batch['quantity'],
                            'unit_cost'        => $batch['unit_cost'],
                        ]);
                    }
                }
            }

            // 2. Update Sale Status & Numbers
            $sale->update([
                'sale_no'        => $newSaleNo,
                'sale_status'    => 'completed',
                'payment_status' => $paymentStatus,
                'paid_amount'    => $actualPaid,
                'due_amount'     => $due,
                'sale_date'      => $data['sale_date'] ?? now()->toDateString(),
            ]);

            // 3. Record Initial Payment
            if ($actualPaid > 0) {
                Payment::create([
                    'business_id'  => $businessId,
                    'branch_id'    => $branchId,
                    'payable_type' => Sale::class,
                    'payable_id'   => $sale->id,
                    'method'       => $paymentMethod,
                    'amount'       => $actualPaid,
                    'paid_at'      => $sale->sale_date,
                    'reference'    => $sale->sale_no,
                    'note'         => 'Proforma converted to Sale payment',
                    'received_by'  => $this->user()?->id ?? \Illuminate\Support\Facades\Auth::id(),
                ]);
            }

            app(SaleJournalService::class)->sale($this->user(), $sale);

            return $sale->load(['customer', 'branch', 'items.product', 'creator', 'payments']);
        });
    }

    protected function resolvePaymentStatus(float $total, float $paid): string
    {
        $total = round($total, 2);
        $paid  = round($paid, 2);

        if ($paid <= 0) return 'unpaid';
        if ($paid >= $total) return 'paid';
        return 'partial';
    }

    protected function generateSaleNumber(?int $businessId = null): string
    {
        $bid = $businessId ?? $this->businessId();
        $lastSale = Sale::where('business_id', $bid)
            ->where('sale_no', 'like', 'SAL-%')
            ->latest('id')
            ->first();

        $nextNumber = 1;
        if ($lastSale && preg_match('/SAL-(\d+)/', $lastSale->sale_no, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        }

        do {
            $saleNo = 'SAL-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
            $exists = Sale::where('business_id', $bid)->where('sale_no', $saleNo)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $saleNo;
    }

    protected function generateProformaNumber(?int $businessId = null): string
    {
        $bid = $businessId ?? $this->businessId();
        $lastSale = Sale::where('business_id', $bid)
            ->where('sale_no', 'like', 'PRF-%')
            ->latest('id')
            ->first();

        $nextNumber = 1;
        if ($lastSale && preg_match('/PRF-(\d+)/', $lastSale->sale_no, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        }

        do {
            $saleNo = 'PRF-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
            $exists = Sale::where('business_id', $bid)->where('sale_no', $saleNo)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $saleNo;
    }
}
