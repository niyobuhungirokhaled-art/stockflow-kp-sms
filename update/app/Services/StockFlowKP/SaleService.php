<?php

namespace App\Services\StockFlowKP;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService extends BaseService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function create(array $data): Sale
    {
        return DB::transaction(function () use ($data) {

            $branchId   = $data['branch_id'] ?? $this->branchId();
            
            $businessId = null;
            if ($branchId) {
                $branch = \App\Models\Branch::find($branchId);
                if ($branch) {
                    $businessId = $branch->business_id;
                }
            }
            if (!$businessId) {
                $businessId = $this->businessId();
            }

            if (!$branchId) {
                throw ValidationException::withMessages([
                    'branch_id' => 'Branch is required.',
                ]);
            }

            if (empty($data['items']) || !is_array($data['items'])) {
                throw ValidationException::withMessages([
                    'items' => 'At least one sale item is required.',
                ]);
            }

            // =========================
            // 1. CALCULATE SUBTOTAL
            // =========================
            $subtotal = 0;

            foreach ($data['items'] as $index => $item) {
                $productId = $item['product_id'] ?? null;
                $quantity  = (float) ($item['quantity'] ?? 0);
                $price     = (float) ($item['price'] ?? 0);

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

                if ($price < 0) {
                    throw ValidationException::withMessages([
                        "items.$index.price" => 'Price cannot be negative.',
                    ]);
                }

                $productExists = Product::query()
                    ->where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->whereKey($productId)
                    ->exists();

                if (!$productExists) {
                    throw ValidationException::withMessages([
                        "items.$index.product_id" => 'Invalid product for this branch.',
                    ]);
                }

                $subtotal += $quantity * $price;
            }

            // =========================
            // 2. CALCULATE TOTALS
            // =========================
            $discount = (float) ($data['discount'] ?? 0);
            $taxRate  = (float) ($data['tax'] ?? 0);
            $paid     = (float) ($data['paid_amount'] ?? 0);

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

            $taxableAmount = $subtotal - $discount;
            $taxAmount     = round($taxableAmount * ($taxRate / 100), 2);
            $total         = round($taxableAmount + $taxAmount, 2);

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
                'sale_no'        => $data['sale_no'] ?? $this->generateSaleNumber(),
                'sale_date'      => $data['sale_date'] ?? now()->toDateString(),
                'subtotal'       => $subtotal,
                'discount'       => $discount,
                'tax'            => $taxAmount,
                'total'          => $total,
                'paid_amount'    => $actualPaid,
                'due_amount'     => $due,
                'payment_status' => $this->resolvePaymentStatus($total, $actualPaid),
                'sale_status'    => $data['sale_status'] ?? 'completed',
                'note'           => $data['note'] ?? null,
                'created_by'     => $this->user()->id,
            ]);

            // =========================
            // 4. PROCESS ITEMS (FIFO)
            // =========================
            foreach ($data['items'] as $item) {

                $product = Product::query()
                    ->where('business_id', $businessId)
                    ->where('branch_id', $branchId)
                    ->findOrFail($item['product_id']);

                $quantity = (float) $item['quantity'];
                $price    = (float) $item['price'];
                $lineSubtotal = $quantity * $price;

                // 🔥 FIFO STOCK REDUCTION
                $stockResult = $this->stockService->reduceStock(
                    product: $product,
                    quantity: $quantity,
                    type: 'sale',
                    referenceType: Sale::class,
                    referenceId: $sale->id,
                    note: 'Sale stock out',
                    branchId: $sale->branch_id
                );

                $unitCost   = (float) ($stockResult['unit_cost'] ?? 0);
                $totalCost  = (float) ($stockResult['total_cost'] ?? ($unitCost * $quantity));
                $profit     = $lineSubtotal - $totalCost;

                SaleItem::create([
                    'sale_id'       => $sale->id,
                    'product_id'    => $product->id,
                    'quantity'      => $quantity,
                    'price'         => $price,
                    'cost_price'    => $unitCost,
                    'total_cost'    => $totalCost,
                    'profit_amount' => $profit,
                    'subtotal'      => $lineSubtotal,
                ]);
            }

            // =========================
            // 5. INITIAL PAYMENT
            // =========================
            if ($paid > 0) {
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
                    'received_by'  => $this->user()->id,
                ]);
            }

            return $sale->load([
                'customer',
                'branch',
                'items.product',
                'creator',
                'payments',
            ]);
        });
    }

    // =========================
    // PAYMENT RECORD
    // =========================
    public function recordPayment(Sale $sale, array $data): Payment
    {
        return DB::transaction(function () use ($sale, $data) {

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
                'received_by'  => $this->user()->id,
            ]);

            $newPaid = $sale->paid_amount + $amount;
            $newDue  = $sale->total - $newPaid;

            $sale->update([
                'paid_amount'    => $newPaid,
                'due_amount'     => $newDue,
                'payment_status' => $this->resolvePaymentStatus((float) $sale->total, (float) $newPaid),
            ]);

            return $payment;
        });
    }

    // =========================
    // =========================
    // DELETE SALE (SMART)
    // =========================
    public function delete(Sale $sale): bool
    {
        return DB::transaction(function () use ($sale) {
            // 1. Reverse Stock for each item
            foreach ($sale->items as $item) {
                if ($item->product) {
                    $this->stockService->addStock(
                        product: $item->product,
                        quantity: (float)$item->quantity,
                        cost: (float)$item->cost_price,
                        type: 'sale_return',
                        referenceType: Sale::class,
                        referenceId: $sale->id,
                        note: "Stock returned from deleted sale #{$sale->sale_no}",
                        branchId: $sale->branch_id
                    );
                }
            }

            // 2. Delete Associated Payments
            $sale->payments()->delete();

            // 3. Delete Sale Items
            $sale->items()->delete();

            // 4. Delete Sale
            return (bool)$sale->delete();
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

    protected function generateSaleNumber(): string
    {
        $lastSale = Sale::where('business_id', $this->businessId())
            ->latest('id')
            ->first();

        $nextNumber = 1;
        if ($lastSale && preg_match('/SAL-(\d+)/', $lastSale->sale_no, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        }

        return 'SAL-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }
}
