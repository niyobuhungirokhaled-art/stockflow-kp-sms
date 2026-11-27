<?php

namespace App\Services\StockFlowKP;

use App\Models\{Expense, Product, ProductStock, PurchaseItem, StockMovement, User};
use App\Services\Tenant\Accounting\{AccountingBranchScope, ExpenseAccountingService};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockExpenseService
{
    public function products(User $actor)
    {
        return Product::where('business_id', $actor->business_id)->inventoryTracked()
            ->where('track_serials', false)->with(['unit', 'stocks' => fn ($query) => $query
                ->where('business_id', $actor->business_id)
                ->when(!$actor->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $actor->assignedBranchIds()))])
            ->orderBy('name')->get();
    }

    public function save(User $actor, array $data, ?Expense $expense = null): Expense
    {
        return DB::transaction(function () use ($actor, $data, $expense) {
            DB::table('businesses')->where('id', $actor->business_id)->lockForUpdate()->first();
            app(AccountingBranchScope::class)->authorize($actor, (int) $data['branch_id']);
            $data = app(\App\Services\Tenant\Accounting\DeferredExpenseService::class)->validate($actor, $data);
            $data = app(\App\Services\Tenant\Accounting\PrepaidExpenseService::class)->validate($actor, $data);
            $previous = null;
            if ($expense) {
                $expense = Expense::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($expense->id);
                if ($expense->reversed_at !== null) {
                    throw ValidationException::withMessages(['expense' => 'Reversed expense cannot be modified.']);
                }
                app(AccountingBranchScope::class)->authorize($actor, (int) $expense->branch_id);
                if ($expense->is_prepaid || ($data['is_prepaid'] ?? false)) {
                    throw ValidationException::withMessages(['expense' => __('prepaid.immutable')]);
                }
                app(\App\Services\Tenant\Accounting\DeferredExpenseService::class)->guardModification($expense);
                if ($data['pay_later'] ?? false) {
                    throw ValidationException::withMessages(['expense' => __('deferred_expense.immutable')]);
                }
                $previous = clone $expense;
            }
            $fromStock = ($data['expense_type'] ?? 'payment') === 'stock';
            // Preserve the original FIFO cost when only descriptive fields change.
            $sameStock = $previous && $previous->expense_type === 'stock' && $fromStock
                && (int) $previous->product_id === (int) $data['product_id']
                && (int) $previous->branch_id === (int) $data['branch_id']
                && abs((float) $previous->quantity - (float) $data['quantity']) < 0.0000001;
            if ($previous && !$sameStock) {
                $this->restore($previous);
            }
            $expense ??= new Expense(['business_id' => $actor->business_id, 'created_by' => $actor->id]);
            $expense->fill($data);
            if ($sameStock) {
                $expense->amount = $previous->amount;
                $expense->unit_cost = $previous->unit_cost;
                $expense->payment_account_id = null;
            } elseif ($fromStock) {
                $product = Product::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($data['product_id']);
                if (!$product->tracksInventory() || $product->track_serials) {
                    throw ValidationException::withMessages(['product_id' => __('messages.expense_stock_product_invalid')]);
                }
                $product->validateQuantity((float) $data['quantity']);
                // Save first so the stock movement has a stable expense reference.
                $expense->amount = 0;
                $expense->payment_account_id = null;
                $expense->save();
                $cost = app(StockService::class)->reduceStock($product, (float) $data['quantity'],
                    'internal_use', $expense->getMorphClass(), $expense->id, $data['title'], (int) $data['branch_id']);
                if (!is_finite($cost['total_cost']) || $cost['total_cost'] < 0 || $cost['total_cost'] > 9999999999999.99) {
                    throw ValidationException::withMessages(['quantity' => __('messages.expense_stock_cost_invalid')]);
                }
                $expense->amount = round($cost['total_cost'], 2);
                $expense->unit_cost = $cost['unit_cost'];
                $expense->stock_movement_id = StockMovement::where('reference_type', $expense->getMorphClass())
                    ->where('reference_id', $expense->id)->where('type', 'internal_use')->latest('id')->value('id');
            } else {
                $expense->expense_type = 'payment';
                $expense->product_id = $expense->quantity = $expense->unit_cost = $expense->stock_movement_id = null;
            }
            $expense->save();
            if ($previous) {
                app(ExpenseAccountingService::class)->refresh($actor, $previous);
            }
            app(ExpenseAccountingService::class)->refresh($actor, $expense);
            app(\App\Services\Tenant\Accounting\PrepaidExpenseService::class)->createSchedule($expense);
            if ($expense->is_prepaid) {
                app(\App\Services\Tenant\Accounting\PrepaidExpenseService::class)->recognize($actor, $expense->id);
            }

            return $expense->fresh();
        });
    }

    public function delete(User $actor, Expense $expense): void
    {
        DB::transaction(function () use ($actor, $expense) {
            DB::table('businesses')->where('id', $actor->business_id)->lockForUpdate()->first();
            $expense = Expense::where('business_id', $actor->business_id)->lockForUpdate()->findOrFail($expense->id);
            if ($expense->reversed_at !== null) {
                throw ValidationException::withMessages(['expense' => 'Reversed expense cannot be deleted.']);
            }
            app(AccountingBranchScope::class)->authorize($actor, (int) $expense->branch_id);
            if ($expense->is_prepaid) {
                throw ValidationException::withMessages(['expense' => __('prepaid.immutable')]);
            }
            app(\App\Services\Tenant\Accounting\DeferredExpenseService::class)->guardModification($expense);
            $this->restore($expense);
            $expense->delete();
            app(ExpenseAccountingService::class)->refresh($actor, $expense);
        });
    }

    public function restore(Expense $expense): void
    {
        if ($expense->expense_type !== 'stock') {
            return;
        }
        $movement = StockMovement::where('business_id', $expense->business_id)
            ->lockForUpdate()->findOrFail($expense->stock_movement_id);
        $product = Product::where('business_id', $expense->business_id)->lockForUpdate()->findOrFail($expense->product_id);
        // Lock physical stock before restoring the original purchase allocations.
        ProductStock::where('business_id', $expense->business_id)->where('branch_id', $expense->branch_id)
            ->where('product_id', $product->id)->lockForUpdate()->firstOrFail();
        $restored = 0;
        foreach ($movement->allocations()->orderBy('purchase_item_id')->get() as $allocation) {
            $batch = PurchaseItem::where('business_id', $expense->business_id)->where('branch_id', $expense->branch_id)
                ->where('product_id', $product->id)->inInventory()->lockForUpdate()->findOrFail($allocation->purchase_item_id);
            $batch->increment('remaining_qty', (float) $allocation->quantity);
            $restored += (float) $allocation->quantity;
        }
        app(StockService::class)->addStock($product, (float) $expense->quantity, (float) $expense->unit_cost,
            'return_in', $expense->getMorphClass(), $expense->id, __('messages.expense_stock_reversal'),
            (int) $expense->branch_id, restoredBatchQuantity: $restored);
    }
}
