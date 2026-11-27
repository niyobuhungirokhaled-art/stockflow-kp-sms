<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService extends BaseService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function create(array $data): Purchase
    {
        return DB::transaction(function () use ($data) {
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

            $subtotal = 0;

            foreach ($data['items'] as $index => $item) {
                $productId = $item['product_id'] ?? null;
                $quantity = (float) ($item['quantity'] ?? 0);
                $buyPrice = (float) ($item['buy_price'] ?? 0);

                if (!$productId) {
                    throw ValidationException::withMessages([
                        "items.$index.product_id" => 'Product is required.',
                    ]);
                }

                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        "items.$index.quantity" => 'Quantity must be greater than zero.',
                    ]);
                }

                if ($buyPrice < 0) {
                    throw ValidationException::withMessages([
                        "items.$index.buy_price" => 'Buy price cannot be negative.',
                    ]);
                }

                $productExists = Product::query()
                    ->where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->whereKey($productId)
                    ->exists();

                if (!$productExists) {
                    throw ValidationException::withMessages([
                        "items.$index.product_id" => 'Selected product is invalid for this branch.',
                    ]);
                }

                $subtotal += $quantity * $buyPrice;
            }

            $discount = (float) ($data['discount'] ?? 0);
            $taxRate = (float) ($data['tax'] ?? 0);
            $paid = (float) ($data['paid_amount'] ?? 0);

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
            $actualPaid = min($paid, $total);
            $due = $total - $actualPaid;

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
                'paid_amount'   => $actualPaid,
                'due_amount'    => $due,
                'status'        => $data['status'] ?? $this->resolveStatus($total, $actualPaid),
                'note'          => $data['note'] ?? null,
                'created_by'    => $this->user()->id,
            ]);

            foreach ($data['items'] as $item) {
                $product = Product::query()
                    ->where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->findOrFail($item['product_id']);

                $quantity = (float) $item['quantity'];
                $buyPrice = (float) $item['buy_price'];
                $lineSubtotal = $quantity * $buyPrice;


                PurchaseItem::create([
                    'purchase_id'   => $purchase->id,
                    'product_id'    => $product->id,
                    'business_id'   => $businessId,
                    'branch_id'     => $branchId,
                    'quantity'      => $quantity,
                    'remaining_qty' => $quantity,
                    'buy_price'     => $buyPrice,
                    'subtotal'      => $lineSubtotal,
                ]);

                $this->stockService->addStock(
                    product: $product,
                    quantity: $quantity,
                    cost: $buyPrice,
                    type: 'purchase',
                    referenceType: Purchase::class,
                    referenceId: $purchase->id,
                    note: 'Purchase stock in',
                    branchId: $purchase->branch_id
                );
            }

            // Create initial payment record if any
            if ($actualPaid > 0) {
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

            return $purchase->load([
                'supplier',
                'branch',
                'items.product',
                'creator',
                'payments',
            ]);
        });
    }

    public function recordPayment(Purchase $purchase, array $data): \App\Models\Payment
    {
        return DB::transaction(function () use ($purchase, $data) {
            $amount = (float) $data['amount'];

            if ($amount <= 0 || $amount > $purchase->due_amount) {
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

            $newPaid = $purchase->paid_amount + $amount;
            $newDue  = $purchase->total - $newPaid;

            $purchase->update([
                'paid_amount' => $newPaid,
                'due_amount'  => $newDue,
                'status'      => $this->resolveStatus((float) $purchase->total, (float) $newPaid),
            ]);

            return $payment;
        });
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
            ->latest('id')
            ->first();

        $nextNumber = 1;
        if ($lastPurchase && preg_match('/PUR-(\d+)/', $lastPurchase->purchase_no, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        }

        return 'PUR-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }
}
