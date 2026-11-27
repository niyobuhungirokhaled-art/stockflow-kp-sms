<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Services\StockFlowKP\BatchPriceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatchPriceController extends Controller
{
    public function update(Request $request, int $batch, BatchPriceService $service)
    {
        $user = $request->user();
        abort_unless($user->isBusinessOwner() || $user->hasPermission('manage_purchases'), 403);
        $data = $request->validate([
            'buy_price' => ['required', 'numeric', 'min:0', 'max:999999999999.999999', 'decimal:0,6'],
            'expected_buy_price' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'expected_sell_price' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:1000', 'regex:/\S/u'],
        ]);
        // A staff member must have an assigned branch to change its batches.
        abort_unless($user->isBusinessOwner() || $user->branch_id, 403);
        $query = PurchaseItem::where('business_id', $user->business_id);
        if (!$user->isBusinessOwner()) {
            $query->where('branch_id', $user->branch_id);
        }
        $target = $query->findOrFail($batch);
        DB::transaction(function () use ($target, $user, $data, $service) {
            // Share the web revaluation logic: keep invoice prices and sold costs intact.
            $service->update($target->id, (int) $user->business_id, (int) $target->branch_id,
                (int) $user->id, [
                    'new_price' => $data['buy_price'],
                    'expected_price' => $data['expected_buy_price'],
                    'reason' => $data['reason'],
                ]);
            $product = Product::where('business_id', $user->business_id)
                ->lockForUpdate()->findOrFail($target->product_id);
            if (number_format((float) $product->sell_price, 2, '.', '') !==
                number_format((float) $data['expected_sell_price'], 2, '.', '')) {
                throw ValidationException::withMessages([
                    'sell_price' => 'Selling price changed. Refresh purchases and try again.',
                ]);
            }
            if (number_format((float) $product->sell_price, 2, '.', '') !==
                number_format((float) $data['sell_price'], 2, '.', '')) {
                abort_unless($user->isBusinessOwner() || $user->hasPermission('manage_inventory')
                    || $user->hasPermission('edit_products') || $user->isManager(), 403);
                $product->sell_price = $data['sell_price'];
                $product->save();
            }
        });

        return response()->json(['success' => true, 'message' => 'Prices updated successfully.']);
    }
}
