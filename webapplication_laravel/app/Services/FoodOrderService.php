<?php

namespace App\Services;

use App\Events\FoodOrderAccepted;
use App\Events\FoodOrderCancelled;
use App\Events\FoodOrderCreated;
use App\Events\FoodOrderDelivered;
use App\Events\FoodOrderPreparationStarted;
use App\Events\FoodOrderReady;
use App\Models\CheckIn;
use App\Models\FoodOrder;
use App\Models\FoodOrderItem;
use App\Models\GuestFolio;
use App\Models\GuestFolioItem;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\StockFlowKP\StockService;
use App\Services\FinishedStockFifoService;
use DomainException;
use Exception;
use Illuminate\Support\Facades\DB;

class FoodOrderService
{
    public function __construct(
        protected GuestFolioPostingService $folioPostingService,
        protected StockService $stockService,
        protected FinishedStockFifoService $fifoFinishedService
    ) {}

    /**
     * Generates a tenant-scoped, concurrency-safe readable order number (FO-YYYYMMDD-XXXX).
     */
    public function generateOrderNo(int $businessId): string
    {
        $datePrefix = date('Ymd');
        $random = strtoupper(substr(md5(uniqid((string) rand(), true)), 0, 4));
        $orderNo = "FO-{$datePrefix}-{$random}";

        while (FoodOrder::where('business_id', $businessId)->where('order_no', $orderNo)->exists()) {
            $random = strtoupper(substr(md5(uniqid((string) rand(), true)), 0, 4));
            $orderNo = "FO-{$datePrefix}-{$random}";
        }

        return $orderNo;
    }

    /**
     * Create a new Food Order along with its items inside a DB transaction.
     */
    public function createOrder(array $data, ?User $user = null): FoodOrder
    {
        return DB::transaction(function () use ($data, $user) {
            $businessId = $user?->business_id ?? $data['business_id'] ?? null;
            $branchId = $user?->branch_id ?? $data['branch_id'] ?? null;

            if (!$businessId) {
                throw new DomainException("Business context is required to create a Food Order.");
            }

            $orderNo = $this->generateOrderNo($businessId);

            // Optional stay resolution
            $checkinId = $data['checkin_id'] ?? null;
            $reservationId = $data['reservation_id'] ?? null;
            $roomId = $data['room_id'] ?? null;
            $guestId = $data['guest_id'] ?? null;

            if ($checkinId) {
                $checkin = CheckIn::find($checkinId);
                if ($checkin) {
                    $reservationId = $reservationId ?? $checkin->reservation_id;
                    $roomId = $roomId ?? $checkin->room_id;
                    $guestId = $guestId ?? $checkin->guest_id;
                }
            }

            $chargedToRoom = filter_var($data['charged_to_room'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $order = FoodOrder::create([
                'business_id'             => $businessId,
                'branch_id'               => $branchId,
                'room_service_request_id' => $data['room_service_request_id'] ?? null,
                'reservation_id'          => $reservationId,
                'checkin_id'              => $checkinId,
                'room_id'                 => $roomId,
                'guest_id'                => $guestId,
                'order_no'                => $orderNo,
                'order_type'              => $data['order_type'] ?? FoodOrder::TYPE_ROOM_SERVICE,
                'status'                  => FoodOrder::STATUS_PENDING,
                'subtotal'                => 0.00,
                'tax_amount'              => 0.00,
                'service_charge'          => round((float)($data['service_charge'] ?? 0.00), 2),
                'discount_amount'         => round((float)($data['discount_amount'] ?? 0.00), 2),
                'total_amount'            => 0.00,
                'charged_to_room'         => $chargedToRoom,
                'guest_notes'             => $data['guest_notes'] ?? null,
                'kitchen_notes'           => $data['kitchen_notes'] ?? null,
                'created_by'              => $user?->id,
                'ordered_at'              => now(),
            ]);

            // Create Order Items if provided
            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $itemData) {
                    $this->addItemToOrder($order, $itemData);
                }
            }

            $order = $this->recalculateTotals($order);

            // Link to RoomServiceRequest if applicable
            if (!empty($data['room_service_request_id'])) {
                $serviceRequest = ServiceRequest::find($data['room_service_request_id']);
                if ($serviceRequest) {
                    $serviceRequest->update(['food_order_id' => $order->id]);
                }
            }

            event(new FoodOrderCreated($order));

            return $order;
        });
    }

    /**
     * Add an item to a Food Order.
     */
    protected function addItemToOrder(FoodOrder $order, array $itemData): FoodOrderItem
    {
        $productId = $itemData['product_id'];
        $product = Product::where('business_id', $order->business_id)->findOrFail($productId);

        $quantity = max(0.01, (float)($itemData['quantity'] ?? 1.00));
        $unitPrice = isset($itemData['unit_price'])
            ? (float)$itemData['unit_price']
            : (float)($product->sell_price ?? $product->buy_price ?? 0.00);

        $discount = (float)($itemData['discount_amount'] ?? 0.00);
        $tax = (float)($itemData['tax_amount'] ?? 0.00);
        $total = round(($quantity * $unitPrice) - $discount + $tax, 2);

        // Fetch active recipe if present
        $recipeId = $itemData['product_recipe_id'] ?? null;
        if (!$recipeId) {
            $recipe = ProductRecipe::where('product_id', $product->id)->where('is_active', true)->first();
            $recipeId = $recipe?->id;
        }

        return FoodOrderItem::create([
            'food_order_id'     => $order->id,
            'product_id'        => $product->id,
            'product_recipe_id' => $recipeId,
            'quantity'          => $quantity,
            'unit_price'        => $unitPrice,
            'discount_amount'   => $discount,
            'tax_amount'        => $tax,
            'total_amount'      => $total,
            'status'            => FoodOrderItem::STATUS_PENDING,
            'notes'             => $itemData['notes'] ?? null,
        ]);
    }

    /**
     * Recalculate parent Food Order totals from order items.
     */
    public function recalculateTotals(FoodOrder $order): FoodOrder
    {
        $items = $order->items()->where('status', '!=', FoodOrderItem::STATUS_CANCELLED)->get();

        $subtotal = $items->sum(fn($item) => $item->quantity * $item->unit_price);
        $discountAmount = $items->sum('discount_amount') + (float)$order->discount_amount;
        $taxAmount = $items->sum('tax_amount');
        $serviceCharge = (float)$order->service_charge;

        $totalAmount = max(0.00, round(($subtotal - $discountAmount) + $taxAmount + $serviceCharge, 2));

        $order->update([
            'subtotal'        => round($subtotal, 2),
            'discount_amount' => round($discountAmount, 2),
            'tax_amount'      => round($taxAmount, 2),
            'total_amount'    => $totalAmount,
        ]);

        return $order->refresh();
    }

    /**
     * Accept a pending order.
     */
    public function acceptOrder(FoodOrder $order, ?User $user = null): FoodOrder
    {
        return DB::transaction(function () use ($order, $user) {
            $order = FoodOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== FoodOrder::STATUS_PENDING) {
                throw new DomainException("Cannot accept an order with status '{$order->status}'.");
            }

            $order->update([
                'status'      => FoodOrder::STATUS_ACCEPTED,
                'accepted_by' => $user?->id,
                'accepted_at' => now(),
            ]);

            if ($order->roomServiceRequest) {
                $order->roomServiceRequest->update(['status' => 'accepted']);
            }

            event(new FoodOrderAccepted($order));
            event(new \App\Events\FoodOrderStatusUpdated($order));

            return $order;
        });
    }

    /**
     * Start order preparation.
     */
    public function startPreparation(FoodOrder $order, ?User $user = null): FoodOrder
    {
        return DB::transaction(function () use ($order, $user) {
            $order = FoodOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if (!in_array($order->status, [FoodOrder::STATUS_PENDING, FoodOrder::STATUS_ACCEPTED])) {
                throw new DomainException("Cannot start preparation for an order with status '{$order->status}'.");
            }

            $order->update([
                'status'       => FoodOrder::STATUS_PREPARING,
                'prepared_by'  => $user?->id,
                'preparing_at' => $order->preparing_at ?? now(),
                'accepted_at'  => $order->accepted_at ?? now(),
                'accepted_by'  => $order->accepted_by ?? $user?->id,
            ]);

            $order->items()->where('status', FoodOrderItem::STATUS_PENDING)->update([
                'status' => FoodOrderItem::STATUS_PREPARING,
            ]);

            if ($order->roomServiceRequest) {
                $order->roomServiceRequest->update(['status' => 'preparing']);
            }

            event(new FoodOrderPreparationStarted($order));
            event(new \App\Events\FoodOrderStatusUpdated($order));

            return $order;
        });
    }

    /**
     * Mark order ready for delivery/pickup.
     */
    public function markReady(FoodOrder $order, ?User $user = null): FoodOrder
    {
        return DB::transaction(function () use ($order, $user) {
            $order = FoodOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== FoodOrder::STATUS_PREPARING) {
                throw new DomainException("Cannot mark ready an order with status '{$order->status}'.");
            }

            $order->update([
                'status'   => FoodOrder::STATUS_READY,
                'ready_at' => now(),
            ]);

            $order->items()->where('status', FoodOrderItem::STATUS_PREPARING)->update([
                'status' => FoodOrderItem::STATUS_READY,
            ]);

            if ($order->roomServiceRequest) {
                $order->roomServiceRequest->update(['status' => 'in_progress']);
            }

            event(new FoodOrderReady($order));
            event(new \App\Events\FoodOrderStatusUpdated($order));

            return $order;
        });
    }

    /**
     * Start delivery.
     */
    public function startDelivery(FoodOrder $order, ?User $user = null): FoodOrder
    {
        return DB::transaction(function () use ($order, $user) {
            $order = FoodOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== FoodOrder::STATUS_READY) {
                throw new DomainException("Cannot start delivery for an order with status '{$order->status}'.");
            }

            $order->update([
                'status'        => FoodOrder::STATUS_DELIVERING,
                'delivering_at' => now(),
                'delivered_by'  => $user?->id,
            ]);

            if ($order->roomServiceRequest) {
                $order->roomServiceRequest->update(['status' => 'delivering']);
            }

            event(new \App\Events\FoodOrderStatusUpdated($order));

            return $order;
        });
    }

    /**
     * Mark order as delivered, consume finished product yield from production batches using FIFO,
     * calculate exact COGS & gross profit per item, and post to Guest Folio if applicable.
     */
    public function markDelivered(FoodOrder $order, ?User $user = null): FoodOrder
    {
        return DB::transaction(function () use ($order, $user) {
            $order = FoodOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();

            // IDEMPOTENCY GUARD: If already delivered, return order without double deductions
            if ($order->status === FoodOrder::STATUS_DELIVERED) {
                return $order->fresh([
                    'items.product',
                    'items.productionBatch',
                    'room',
                    'guest',
                ]);
            }

            if ($order->status === FoodOrder::STATUS_CANCELLED) {
                throw new DomainException("Cannot deliver a cancelled order.");
            }

            // Consume finished products from production batches & calculate COGS / Gross Profit
            foreach ($order->items as $item) {
                if ($item->status === FoodOrderItem::STATUS_CANCELLED) {
                    continue;
                }
                $this->consumeFinishedProduct($item, $order, $user);
            }

            // Recalculate parent order totals for food cost & gross profit
            $totalFoodCost = (float) $order->items()->where('status', '!=', FoodOrderItem::STATUS_CANCELLED)->sum('total_cost');
            $grossProfit = round((float)$order->total_amount - $totalFoodCost, 2);

            $order->update([
                'status'          => FoodOrder::STATUS_DELIVERED,
                'total_food_cost' => round($totalFoodCost, 2),
                'gross_profit'    => $grossProfit,
                'delivered_by'    => $user?->id ?? $order->delivered_by,
                'delivered_at'    => now(),
            ]);

            $order->items()->where('status', '!=', FoodOrderItem::STATUS_CANCELLED)->update([
                'status' => FoodOrderItem::STATUS_SERVED,
            ]);

            // Post to Guest Folio if applicable & requested
            if ($order->charged_to_room || $order->order_type === FoodOrder::TYPE_ROOM_SERVICE) {
                $this->chargeToGuestFolio($order, $user?->id);
            }

            // Sync linked ServiceRequest if applicable
            if ($order->roomServiceRequest) {
                $order->roomServiceRequest->update([
                    'status'       => 'completed',
                    'completed_at' => now(),
                ]);
            }

            event(new FoodOrderDelivered($order));
            event(new \App\Events\FoodOrderStatusUpdated($order));

            return $order->fresh([
                'items.product',
                'items.productionBatch',
                'room',
                'guest',
            ]);
        });
    }

    /**
     * Cancel a Food Order with a reason.
     */
    public function cancelOrder(FoodOrder $order, string $reason, ?User $user = null): FoodOrder
    {
        return DB::transaction(function () use ($order, $reason, $user) {
            $order = FoodOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if (in_array($order->status, [FoodOrder::STATUS_DELIVERED, FoodOrder::STATUS_CANCELLED])) {
                throw new DomainException("Cannot cancel an order that is already {$order->status}.");
            }

            $order->update([
                'status'       => FoodOrder::STATUS_CANCELLED,
                'cancel_reason'=> $reason,
                'cancelled_by' => $user?->id,
                'cancelled_at' => now(),
            ]);

            $order->items()->update([
                'status' => FoodOrderItem::STATUS_CANCELLED,
            ]);

            // Sync linked ServiceRequest if applicable
            if ($order->roomServiceRequest) {
                $order->roomServiceRequest->update([
                    'status' => 'cancelled',
                ]);
            }

            event(new FoodOrderCancelled($order, $reason));

            return $order;
        });
    }

    /**
     * Consumes finished product from completed KitchenProductionBatches using FIFO,
     * decrements batch->remaining_yield_qty (WITHOUT mutating historical production cost),
     * calculates item unit_cost, total_cost, gross_profit, logs allocations, and updates StockMovement.
     */
    protected function consumeFinishedProduct(
        FoodOrderItem $item,
        FoodOrder $order,
        ?User $user = null
    ): void {
        $product = $item->product;

        if (!$product) {
            return;
        }

        if (!$product->track_inventory) {
            $product->update(['track_inventory' => true]);
        }

        // Delegate finished stock consumption to FinishedStockFifoService
        $fifoResult = $this->fifoFinishedService->consumeFinishedStock(
            product: $product,
            requestedQty: (float) $item->quantity,
            businessId: $order->business_id,
            branchId: $order->branch_id
        );

        $totalCost = round((float) $fifoResult['total_cost'], 2);
        $unitCost = (float) $item->quantity > 0 ? round($totalCost / (float) $item->quantity, 2) : 0.00;
        $grossProfit = round((float) $item->total_amount - $totalCost, 2);

        // Update item cost snapshot & batch reference
        $item->update([
            'production_batch_id' => $fifoResult['primary_batch_id'],
            'unit_cost'           => $unitCost,
            'total_cost'          => $totalCost,
            'gross_profit'        => $grossProfit,
        ]);

        // Persist allocation records in food_order_item_cost_allocations table
        foreach ($fifoResult['allocations'] as $alloc) {
            \App\Models\FoodOrderItemCostAllocation::create([
                'food_order_item_id'  => $item->id,
                'production_batch_id' => $alloc['production_batch_id'],
                'quantity'            => $alloc['quantity'],
                'unit_cost'           => $alloc['unit_cost'],
                'total_cost'          => $alloc['total_cost'],
            ]);
        }

        // Reduce ProductStock via StockService & log StockMovement
        try {
            $this->stockService->reduceStock(
                product: $product,
                quantity: (float)$item->quantity,
                type: 'food_order_sale',
                referenceType: get_class($order),
                referenceId: $order->id,
                note: "Food Order #{$order->order_no} delivery deduction",
                branchId: $order->branch_id,
                overrideUnitCost: $unitCost,
                overrideTotalCost: $totalCost
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Stock Service reduction info for FoodOrder #{$order->id} Item #{$item->id}: " . $e->getMessage());
        }
    }

    /**
     * Post charge to Guest Folio safely and idempotently.
     */
    public function chargeToGuestFolio(FoodOrder $order, ?int $postedBy = null): bool
    {
        return DB::transaction(function () use ($order, $postedBy) {
            $lockedOrder = FoodOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();

            // Idempotency check: if already posted, do not double charge
            if ($lockedOrder->folio_posted_at !== null) {
                return true;
            }

            // Locate active GuestFolio
            $folio = null;

            if ($lockedOrder->checkin_id) {
                $folio = GuestFolio::where('check_in_id', $lockedOrder->checkin_id)->where('status', GuestFolio::STATUS_OPEN)->first();
            }

            if (!$folio && $lockedOrder->reservation_id) {
                $folio = GuestFolio::where('reservation_id', $lockedOrder->reservation_id)->where('status', GuestFolio::STATUS_OPEN)->first();
            }

            if (!$folio && $lockedOrder->guest_id) {
                $folio = GuestFolio::where('guest_id', $lockedOrder->guest_id)->where('status', GuestFolio::STATUS_OPEN)->first();
            }

            if (!$folio && $lockedOrder->room_id) {
                $folio = GuestFolio::whereHas('checkIn', function($q) use ($lockedOrder) {
                    $q->where('room_id', $lockedOrder->room_id)->where('status', 'checked_in');
                })->where('status', GuestFolio::STATUS_OPEN)->first();
            }

            if (!$folio) {
                \Illuminate\Support\Facades\Log::warning("No open GuestFolio found for FoodOrder #{$lockedOrder->order_no}.");
                return false;
            }

            $itemsSummary = $lockedOrder->items->map(function ($item) {
                $productName = $item->product?->name ?? 'Food Item';
                $qty = (float)$item->quantity == (int)$item->quantity ? (int)$item->quantity : $item->quantity;
                return "{$qty}x {$productName}";
            })->join(', ');

            $this->folioPostingService->postCharge($folio, [
                'posting_key'   => $postingKey,
                'category'      => GuestFolioItem::CATEGORY_FOOD_BEVERAGE,
                'description'   => "Food Order #{$lockedOrder->order_no}",
                'quantity'      => 1,
                'unit_price'    => $lockedOrder->total_amount,
                'total_amount'  => $lockedOrder->total_amount,
                'source_type'   => get_class($lockedOrder),
                'source_id'     => $lockedOrder->id,
                'reference_type'=> get_class($lockedOrder),
                'reference_id'  => $lockedOrder->id,
                'metadata'      => [
                    'items_summary' => $itemsSummary,
                ],
            ], $postedBy);

            $lockedOrder->update([
                'charged_to_room' => true,
                'folio_posted_at' => now(),
            ]);

            return true;
        });
    }
}
