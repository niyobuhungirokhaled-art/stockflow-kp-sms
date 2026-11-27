<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\PurchaseJournalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService extends BaseService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function create(array $data): Purchase
    {
        app(AccountingAccess::class)->authorizePurchaseDecision($this->user(), $data['store_status'] ?? 'active');
        return DB::transaction(function () use ($data) {
            app(PurchaseJournalService::class)->lockBusiness($this->user());
            $branchId = $data['branch_id'] ?? $this->branchId();
            $businessId = $this->businessId();

            if (!$branchId) {
                throw ValidationException::withMessages([
                    'branch_id' => 'Branch is required.',
                ]);
            }

            if (empty($data['items']) || !is_array($data['items'])) {
                throw ValidationException::withMessages([
                    'items' => 'At least one purchase item is required.',
                ]);
            }

            $data['items'] = $this->normalizeItems($data['items'], $businessId);
            $subtotal = array_sum(array_column($data['items'], 'subtotal'));

            $discount = (float) ($data['discount'] ?? 0);
            $taxRate = (float) ($data['tax'] ?? 0);
            // Enterprise receipts create supplier debt; Finance records the payment separately.
            $paid = app(AccountingAccess::class)->availableTo($this->user())
                ? 0.0 : (float) ($data['paid_amount'] ?? 0);

            if ($discount < 0) {
                throw ValidationException::withMessages([
                    'discount' => 'Discount cannot be negative.',
                ]);
            }

            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount' => 'Discount cannot be greater than subtotal.',
                ]);
            }

            if ($taxRate < 0) {
                throw ValidationException::withMessages([
                    'tax' => 'Tax cannot be negative.',
                ]);
            }

            if ($paid < 0) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Paid amount cannot be negative.',
                ]);
            }

            $taxableAmount = $subtotal - $discount;
            $taxAmount = round($taxableAmount * ($taxRate / 100), 2);
            $total = round($taxableAmount + $taxAmount, 2);

            // Cap paid amount at total
            $actualPaid = round(min($paid, $total), 2);
            $due = max(0, round($total - $actualPaid, 2));

            $storeStatus = $data['store_status'] ?? 'active';

            $purchase = Purchase::create([
                'business_id'   => $businessId,
                'branch_id'     => $branchId,
                'supplier_id'   => $data['supplier_id'] ?? null,
                'purchase_no'   => $data['purchase_no'] ?? $this->generatePurchaseNumber(),
                'purchase_date' => $data['purchase_date'] ?? now()->toDateString(),
                'subtotal'      => $subtotal,
                'discount'      => $discount,
                'tax'           => $taxAmount,
                'total'         => $total,
                'paid_amount'   => $storeStatus === 'active' ? $actualPaid : $actualPaid,
                'due_amount'    => $storeStatus === 'active' ? $due : $due,
                'status'        => $this->resolveStatus($total, $actualPaid),
                'store_status'  => $storeStatus,
                'note'          => $data['note'] ?? null,
                'created_by'    => $this->user()->id,
                'due_date'      => $data['due_date'] ?? ($data['purchase_date'] ? \Carbon\Carbon::parse($data['purchase_date'])->addDays(30)->toDateString() : now()->addDays(30)->toDateString()),
            ]);

            $preExistingBatchDiscrepancy = [];
            if ($storeStatus === 'active') {
                foreach (collect($data['items'])->pluck('product_id')->unique() as $productId) {
                    $existingStock = $this->stockService->getOrCreateStock((int) $productId, $branchId, $businessId);
                    try {
                        $this->stockService->assertBatchBalance($existingStock);
                        $preExistingBatchDiscrepancy[(int) $productId] = false;
                    } catch (ValidationException) {
                        $preExistingBatchDiscrepancy[(int) $productId] = true;
                    }
                }
            }

            foreach ($data['items'] as $item) {
                $product = Product::query()
                    ->where('business_id', $businessId)
                    ->findOrFail($item['product_id']);

                if ($product->is_service) {
                    $product->update(['is_service' => 0]);
                    $product->refresh();
                }

                $quantity = (float) $item['quantity'];
                $buyPrice = (float) $item['buy_price'];
                $lineSubtotal = $item['subtotal'];


                $purchaseItem = PurchaseItem::create([
                    'purchase_id'   => $purchase->id,
                    'product_id'    => $product->id,
                    'business_id'   => $businessId,
                    'branch_id'     => $branchId,
                    'quantity'      => $quantity,
                    'remaining_qty' => $quantity,
                    'buy_price'     => $buyPrice,
                    'subtotal'      => $lineSubtotal,
                    'input_unit_id' => $item['input_unit_id'],
                    'input_quantity' => $item['input_quantity'],
                    'input_buy_price' => $item['input_buy_price'],
                    'conversion_factor' => $item['conversion_factor'],
                    'serial_entries' => $item['serial_entries'] ?? null,
                ]);

                if ($storeStatus === 'active') {
                    app(SerialTrackingService::class)->receive($purchaseItem);
                    $this->stockService->addStock(
                        product: $product,
                        quantity: $quantity,
                        cost: $buyPrice,
                        type: 'purchase',
                        referenceType: Purchase::class,
                        referenceId: $purchase->id,
                        note: 'Purchase stock in',
                        branchId: $purchase->branch_id,
                        serialOperation: (bool) $product->track_serials
                    );
                }
            }

            if ($storeStatus === 'active') {
                foreach ($purchase->items->unique('product_id') as $received) {
                    if ($received->product->tracksInventory()) {
                        $stock = $this->stockService->getOrCreateStock($received->product_id, $purchase->branch_id, $businessId);
                        if (empty($preExistingBatchDiscrepancy[(int) $received->product_id])) {
                            $this->stockService->assertBatchBalance($stock);
                        } else {
                            \Illuminate\Support\Facades\Log::warning('Purchase continuing with an existing stock batch discrepancy.', [
                                'business_id' => $businessId,
                                'branch_id' => $purchase->branch_id,
                                'product_id' => $received->product_id,
                                'purchase_id' => $purchase->id,
                            ]);
                        }
                    }
                }
            }

            // Create initial payment record if any (ONLY if not a draft)
            if ($storeStatus === 'active' && $actualPaid > 0) {
                \App\Models\Payment::create([
                    'business_id'  => $businessId,
                    'branch_id'    => $branchId,
                    'payable_type' => Purchase::class,
                    'payable_id'   => $purchase->id,
                    'method'       => $data['payment_method'] ?? 'cash',
                    'amount'       => $actualPaid,
                    'paid_at'      => $purchase->purchase_date,
                    'reference'    => $purchase->purchase_no,
                    'note'         => 'Initial payment',
                    'received_by'  => $this->user()->id,
                ]);
            }

            app(PurchaseJournalService::class)->receipt($this->user(), $purchase, true);
            app(PurchaseJournalService::class)->initialPayments($this->user(), $purchase);

            return $purchase->load([
                'supplier',
                'branch',
                'items.product',
                'creator',
                'payments',
            ]);
        });
    }

    public function update(Purchase $purchase, array $data)
    {
        app(AccountingAccess::class)->authorizePurchaseDecision($this->user(), $data['store_status'] ?? 'draft');
        return DB::transaction(function () use ($purchase, $data) {
            app(PurchaseJournalService::class)->lockBusiness($this->user());
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->store_status !== 'draft') {
                throw ValidationException::withMessages(['purchase' => 'Only draft purchases can be edited.']);
            }
            $data['items'] = $this->normalizeItems($data['items'], $purchase->business_id);
            // Recalculate totals
            $subtotal = 0;
            $items = collect($data['items']);
            foreach ($items as $item) {
                $subtotal += $item['subtotal'];
            }
            $discount = isset($data['discount']) ? floatval($data['discount']) : 0;
            $taxRate = isset($data['tax']) ? floatval($data['tax']) : 0;
            
            $afterDiscount = max(0, $subtotal - $discount);
            $taxAmount = ($afterDiscount * $taxRate) / 100;
            $total = $afterDiscount + $taxAmount;
            
            $paidAmount = app(AccountingAccess::class)->availableTo($this->user())
                ? 0.0 : (float) ($data['paid_amount'] ?? 0);
            $actualPaid = round(min($paidAmount, $total), 2);
            $due = max(0, round($total - $actualPaid, 2));
            
            $status = $this->resolveStatus((float) $total, (float) $actualPaid);

            $storeStatus = $data['store_status'] ?? 'draft';

            // Update main purchase
            $purchase->update([
                'supplier_id'   => $data['supplier_id'],
                'purchase_date' => $data['purchase_date'],
                'due_date'      => $data['due_date'] ?? null,
                'purchase_no'   => $data['purchase_no'] ?? $purchase->purchase_no,
                'note'          => $data['note'] ?? null,
                'subtotal'      => $subtotal,
                'tax'           => $taxAmount,
                'discount'      => $discount,
                'total'         => $total,
                'paid_amount'   => $actualPaid,
                'due_amount'    => $due,
                'status'        => $storeStatus === 'active' ? $status : 'unpaid',
                'store_status'  => 'draft',
            ]);

            // Clear existing items
            $purchase->items()->delete();

            // Re-create items
            foreach ($items as $itemData) {
                $product = Product::where('business_id', $purchase->business_id)->findOrFail($itemData['product_id']);
                $quantity = floatval($itemData['quantity']);
                $buyPrice = floatval($itemData['buy_price']);
                $lineSubtotal = $itemData['subtotal'];

                $purchase->items()->create([
                    'business_id'   => $purchase->business_id,
                    'branch_id'     => $purchase->branch_id,
                    'product_id'    => $product->id,
                    'quantity'      => $quantity,
                    'remaining_qty' => $quantity,
                    'buy_price'     => $buyPrice,
                    'subtotal'      => $lineSubtotal,
                    'input_unit_id' => $itemData['input_unit_id'],
                    'input_quantity' => $itemData['input_quantity'],
                    'input_buy_price' => $itemData['input_buy_price'],
                    'conversion_factor' => $itemData['conversion_factor'],
                    'serial_entries' => $itemData['serial_entries'] ?? null,
                ]);
            }

            // If it's being converted to active right now, run activation logic
            if ($storeStatus === 'active') {
                // activatePurchase will handle stock injections and create initial payment
                $purchase = $this->activatePurchase($purchase, $data['payment_method'] ?? 'cash');
            }

            $review = $purchase->correction_review;
            if (($review['status'] ?? null) === 'returned') {
                $review['status'] = 'corrected';
                $review['corrected_at'] = now()->toIso8601String();
                $review['corrected_by_id'] = (int) $this->user()->id;
                $review['corrected_by_name'] = $this->user()->name;
                $purchase->forceFill(['correction_review' => $review])->save();

                $reviewer = \App\Models\User::where('business_id', $purchase->business_id)
                    ->find($review['requested_by_id']);
                if ($reviewer) {
                    $notification = new \App\Notifications\PurchaseCorrectionSubmitted($purchase, $this->user()->name);
                    $reviewer->notifyNow($notification, ['database']);
                    if (filled($reviewer->email)) {
                        DB::afterCommit(function () use ($reviewer, $notification) {
                            try {
                                $reviewer->notifyNow($notification, ['mail']);
                            } catch (\Throwable $e) {
                                report($e);
                            }
                        });
                    }
                }
            }

            $creator = $purchase->creator()->where('business_id', $purchase->business_id)->first();
            $creator?->unreadNotifications()
                ->where('type', \App\Notifications\PurchaseCorrectionRequested::class)
                ->where('data->purchase_id', $purchase->id)
                ->update(['read_at' => now()]);

            return $purchase->load([
                'supplier',
                'branch',
                'items.product',
            ]);
        });
    }

    public function activatePurchase(Purchase $purchase, string $paymentMethod = 'cash', array $journalOptions = [])
    {
        app(AccountingAccess::class)->authorizePurchaseDecision($this->user(), 'active');
        return DB::transaction(function () use ($purchase, $paymentMethod, $journalOptions) {
            $receiptDebitId = isset($journalOptions['receipt_debit_account_id']) ? (int) $journalOptions['receipt_debit_account_id'] : null;
            $receiptCreditId = isset($journalOptions['receipt_credit_account_id']) ? (int) $journalOptions['receipt_credit_account_id'] : null;

            app(PurchaseJournalService::class)->lockBusiness($this->user());
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->store_status === 'active') {
                app(PurchaseJournalService::class)->receipt($this->user(), $purchase, false, $receiptDebitId, $receiptCreditId);
                return $purchase;
            }

            $preExistingBatchDiscrepancy = [];
            foreach ($purchase->items->unique('product_id') as $received) {
                if ($received->product->tracksInventory()) {
                    $existingStock = $this->stockService->getOrCreateStock($received->product_id, $purchase->branch_id, $purchase->business_id);
                    try {
                        $this->stockService->assertBatchBalance($existingStock);
                        $preExistingBatchDiscrepancy[(int) $received->product_id] = false;
                    } catch (ValidationException) {
                        $preExistingBatchDiscrepancy[(int) $received->product_id] = true;
                    }
                }
            }

            // All receipt batches become physical inventory in this same transaction.
            $purchase->update(['store_status' => 'active']);

            // Add stock for all items
            foreach ($purchase->items as $item) {
                app(SerialTrackingService::class)->receive($item);
                $this->stockService->addStock(
                    product: $item->product,
                    quantity: $item->quantity,
                    cost: $item->buy_price,
                    type: 'purchase',
                    referenceType: Purchase::class,
                    referenceId: $purchase->id,
                    note: 'Purchase stock in from proposal',
                    branchId: $purchase->branch_id,
                    serialOperation: (bool) $item->product->track_serials
                );
            }

            foreach ($purchase->items->unique('product_id') as $received) {
                if ($received->product->tracksInventory()) {
                    $stock = $this->stockService->getOrCreateStock($received->product_id, $purchase->branch_id, $purchase->business_id);
                    if (empty($preExistingBatchDiscrepancy[(int) $received->product_id])) {
                        $this->stockService->assertBatchBalance($stock);
                    } else {
                        \Illuminate\Support\Facades\Log::warning('Activated purchase continuing with an existing stock batch discrepancy.', [
                            'business_id' => $purchase->business_id,
                            'branch_id' => $purchase->branch_id,
                            'product_id' => $received->product_id,
                            'purchase_id' => $purchase->id,
                        ]);
                    }
                }
            }

            $total = round((float) $purchase->total, 2);
            $actualPaid = app(AccountingAccess::class)->availableTo($this->user())
                ? 0.0 : round(min(max(0, (float) $purchase->paid_amount), $total), 2);
            $due = max(0, round($total - $actualPaid, 2));

            // Create initial payment if paid_amount > 0
            if ($actualPaid > 0) {
                \App\Models\Payment::create([
                    'business_id'  => $purchase->business_id,
                    'branch_id'    => $purchase->branch_id,
                    'payable_type' => Purchase::class,
                    'payable_id'   => $purchase->id,
                    'method'       => $paymentMethod,
                    'amount'       => $actualPaid,
                    'paid_at'      => now(),
                    'reference'    => $purchase->purchase_no,
                    'note'         => 'Payment upon activation',
                    'received_by'  => $this->user()->id,
                ]);
            }

            $purchase->paid_amount = $actualPaid;
            $purchase->due_amount = $due;
            $purchase->status = $this->resolveStatus($total, $actualPaid);
            $purchase->store_status = 'active';
            $purchase->save();

            app(PurchaseJournalService::class)->receipt($this->user(), $purchase, true, $receiptDebitId, $receiptCreditId);
            app(PurchaseJournalService::class)->initialPayments($this->user(), $purchase);

            return $purchase;
        });
    }

    public function recordPayment(Purchase $purchase, array $data): \App\Models\Payment
    {
        return DB::transaction(function () use ($purchase, $data) {
            $debitAccountId = isset($data['debit_account_id']) && $data['debit_account_id'] !== '' ? (int) $data['debit_account_id'] : null;
            $creditAccountId = isset($data['credit_account_id']) && $data['credit_account_id'] !== '' ? (int) $data['credit_account_id'] : null;

            app(PurchaseJournalService::class)->lockBusiness($this->user());
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            $amount = round((float) $data['amount'], 2);
            $total = round((float) $purchase->total, 2);

            // Calculate actual paid from existing payment records or purchase paid_amount
            $recordedPaymentsSum = round((float) $purchase->payments()->sum('amount'), 2);
            $currentPaid = $recordedPaymentsSum > 0
                ? min($total, $recordedPaymentsSum)
                : min($total, max(0, round((float) $purchase->paid_amount, 2)));

            // If paid_amount was already set to total (e.g., stale due_amount in DB without a matching Payment row, or already paid),
            // check if the user is recording the payment that settles the purchase
            $effectiveDue = max(0, round($total - $currentPaid, 2));

            if (app(PurchaseJournalService::class)->enabled($this->user()) && ($amount <= 0 || $amount > $effectiveDue)) {
                throw ValidationException::withMessages(['amount' => __('accounting.payables_payment_exceeds_actual_due')]);
            }

            // Special case: if DB had paid_amount >= total AND due_amount > 0 (corrupted state like PUR-00311),
            // allow recording/reconciling the payment so due_amount becomes 0 and status becomes 'paid'
            if ($effectiveDue <= 0 && (float) $purchase->due_amount > 0) {
                $staleDue = round((float) $purchase->due_amount, 2);
                if ($amount <= 0 || $amount > $staleDue) {
                    throw ValidationException::withMessages([
                        'amount' => 'Invalid payment amount.',
                    ]);
                }

                // If there are no payment records yet, create the payment record for this amount
                $existingPayment = $purchase->payments()->latest('id')->first();
                if (!$existingPayment) {
                    $existingPayment = \App\Models\Payment::create([
                        'business_id'  => $purchase->business_id,
                        'branch_id'    => $purchase->branch_id,
                        'payable_type' => Purchase::class,
                        'payable_id'   => $purchase->id,
                        'method'       => $data['method'] ?? 'cash',
                        'amount'       => $amount,
                        'paid_at'      => $data['paid_at'] ?? now(),
                        'reference'    => $data['reference'] ?? null,
                        'note'         => $data['note'] ?? 'Payment recorded',
                        'received_by'  => $this->user()->id,
                    ]);
                }

                $newDue = max(0, round($staleDue - $amount, 2));
                $newPaid = max(0, round($total - $newDue, 2));

                $purchase->update([
                    'paid_amount' => $newPaid,
                    'due_amount'  => $newDue,
                    'status'      => $this->resolveStatus($total, $newPaid),
                ]);

                app(PurchaseJournalService::class)->payment($this->user(), $purchase, $existingPayment, $debitAccountId, $creditAccountId, $data['funding_scope'] ?? null, $data['funding_branch_id'] ?? null);

                return $existingPayment;
            }

            $maxAllowed = max($effectiveDue, round((float) $purchase->due_amount, 2));
            if ($amount <= 0 || $amount > $maxAllowed) {
                throw ValidationException::withMessages([
                    'amount' => 'Invalid payment amount.',
                ]);
            }

            $payment = \App\Models\Payment::create([
                'business_id'  => $purchase->business_id,
                'branch_id'    => $purchase->branch_id,
                'payable_type' => Purchase::class,
                'payable_id'   => $purchase->id,
                'method'       => $data['method'] ?? 'cash',
                'amount'       => $amount,
                'paid_at'      => $data['paid_at'] ?? now(),
                'reference'    => $data['reference'] ?? null,
                'note'         => $data['note'] ?? 'Partial payment',
                'received_by'  => $this->user()->id,
            ]);

            $newPaid = min($total, round($currentPaid + $amount, 2));
            $newDue  = max(0, round($total - $newPaid, 2));

            $purchase->update([
                'paid_amount' => $newPaid,
                'due_amount'  => $newDue,
                'status'      => $this->resolveStatus($total, $newPaid),
            ]);

            app(PurchaseJournalService::class)->payment($this->user(), $purchase, $payment, $debitAccountId, $creditAccountId, $data['funding_scope'] ?? null, $data['funding_branch_id'] ?? null);

            return $payment;
        });
    }

    public function reconcileBusinessPurchases(int $businessId, ?int $branchId = null): void
    {
        $query = Purchase::query()
            ->where('business_id', $businessId)
            ->where(function ($q) {
                $q->whereRaw('ROUND(GREATEST(0, total - paid_amount), 2) != ROUND(due_amount, 2)')
                  ->orWhere(function ($sub) {
                      $sub->whereRaw('ROUND(paid_amount, 2) >= ROUND(total, 2)')
                          ->where(function ($s) {
                              $s->where('due_amount', '>', 0)
                                ->orWhere('status', '!=', 'paid');
                          });
                  })
                  ->orWhere(function ($sub) {
                      $sub->where('due_amount', '<=', 0)
                          ->where('total', '>', 0)
                          ->where('store_status', 'active')
                          ->where('status', '!=', 'paid');
                  });
            });

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $purchases = $query->get();
        foreach ($purchases as $purchase) {
            $total = round((float) $purchase->total, 2);
            $paid = min($total, max(0, round((float) $purchase->paid_amount, 2)));
            $due = max(0, round($total - $paid, 2));
            $status = $this->resolveStatus($total, $paid);

            $purchase->update([
                'paid_amount' => $paid,
                'due_amount'  => $due,
                'status'      => $status,
            ]);
        }
    }

    private function normalizeItems(array $items, int $businessId): array
    {
        if (!$items) {
            throw ValidationException::withMessages(['items' => 'At least one purchase item is required.']);
        }
        $normalizer = app(PurchaseUnitService::class);
        foreach ($items as $index => $item) {
            $product = Product::where('business_id', $businessId)->find($item['product_id'] ?? null);
            if (!$product) {
                throw ValidationException::withMessages(["items.$index.product_id" => 'Selected product is invalid.']);
            }
            $items[$index] = $normalizer->normalize($product, $item, "items.$index");
            if ($product->track_serials) {
                $items[$index]['serial_entries'] = app(SerialTrackingService::class)->entries($item['serial_entries'] ?? null, "items.$index.serial_entries");
            }
        }
        return $items;
    }

    protected function resolveStatus(float $total, float $paid): string
    {
        $total = round($total, 2);
        $paid  = round($paid, 2);

        if ($paid <= 0) {
            return 'unpaid';
        }

        if ($paid >= $total) {
            return 'paid';
        }

        return 'partial';
    }

    protected function generatePurchaseNumber(): string
    {
        $lastPurchase = Purchase::where('business_id', $this->businessId())
            ->where('purchase_no', 'like', 'PUR-%')
            ->latest('id')
            ->first();

        $nextNumber = 1;
        if ($lastPurchase && preg_match('/PUR-(\d+)/', $lastPurchase->purchase_no, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        }

        do {
            $purchaseNo = 'PUR-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
            $exists = Purchase::where('business_id', $this->businessId())
                ->where('purchase_no', $purchaseNo)
                ->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $purchaseNo;
    }
}
