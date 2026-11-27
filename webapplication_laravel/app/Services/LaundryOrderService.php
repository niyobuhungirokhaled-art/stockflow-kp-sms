<?php

namespace App\Services;

use App\Models\GuestFolio;
use App\Models\GuestFolioItem;
use App\Models\LaundryOrder;
use App\Models\LaundryOrderItem;
use App\Models\LaundryOrderStatusHistory;
use App\Models\LaundryService;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LaundryOrderService
{
    protected GuestFolioPostingService $folioPostingService;

    public function __construct(GuestFolioPostingService $folioPostingService)
    {
        $this->folioPostingService = $folioPostingService;
    }

    /**
     * Generate a unique order number for the business (LAU-YYYYMMDD-XXXXX).
     */
    public function generateOrderNumber(int $businessId): string
    {
        $today = Carbon::now()->format('Ymd');
        $prefix = "LAU-{$today}-";

        return DB::transaction(function () use ($businessId, $prefix) {
            $latestOrder = LaundryOrder::where('business_id', $businessId)
                ->where('order_number', 'like', "{$prefix}%")
                ->orderBy('id', 'desc')
                ->lockForUpdate()
                ->first();

            $sequence = 1;
            if ($latestOrder) {
                $parts = explode('-', $latestOrder->order_number);
                $lastNum = (int) end($parts);
                $sequence = $lastNum + 1;
            }

            return $prefix . str_pad((string)$sequence, 5, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Create a new LaundryOrder with snapshot items and financial calculations.
     */
    public function createOrder(array $data, array $itemsData, ?User $creator = null): LaundryOrder
    {
        return DB::transaction(function () use ($data, $itemsData, $creator) {
            $businessId = $data['business_id'];
            $branchId = $data['branch_id'] ?? null;
            $userId = $creator?->id ?? auth()->id();

            // Order Number Generation
            $orderNumber = $data['order_number'] ?? $this->generateOrderNumber($businessId);

            // Create LaundryOrder base record
            $order = LaundryOrder::create([
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'order_number' => $orderNumber,
                'guest_id' => $data['guest_id'] ?? null,
                'room_id' => $data['room_id'] ?? null,
                'check_in_id' => $data['check_in_id'] ?? null,
                'guest_folio_id' => $data['guest_folio_id'] ?? null,
                'source' => $data['source'] ?? LaundryOrder::SOURCE_RECEPTION,
                'priority' => $data['priority'] ?? LaundryOrder::PRIORITY_NORMAL,
                'status' => LaundryOrder::STATUS_PENDING,
                'order_date' => $data['order_date'] ?? now(),
                'received_at' => now(),
                'expected_ready_at' => $data['expected_ready_at'] ?? null,
                'billing_method' => $data['billing_method'] ?? LaundryOrder::BILLING_FOLIO,
                'guest_notes' => $data['guest_notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'special_instructions' => $data['special_instructions'] ?? null,
                'received_by' => $userId,
                'created_by' => $userId,
                'discount' => round((float)($data['discount'] ?? 0), 2),
                'express_charge' => round((float)($data['express_charge'] ?? 0), 2),
                'additional_charge' => round((float)($data['additional_charge'] ?? 0), 2),
                'tax' => round((float)($data['tax'] ?? 0), 2),
            ]);

            $subtotal = 0.00;

            // Process order items with price snapshotting
            foreach ($itemsData as $itemInput) {
                $serviceId = $itemInput['laundry_service_id'] ?? null;
                $service = $serviceId ? LaundryService::find($serviceId) : null;

                $itemName = $itemInput['item_name'] ?? ($service?->name ?? 'Laundry Item');
                $serviceName = $itemInput['service_name'] ?? ($service?->name ?? null);
                $serviceType = $itemInput['service_type'] ?? ($service?->service_type ?? null);

                $quantity = max(1, (int)($itemInput['quantity'] ?? 1));

                // Determine unit price (express vs normal price snapshot if applicable)
                $unitPrice = isset($itemInput['unit_price']) && $itemInput['unit_price'] !== ''
                    ? (float)$itemInput['unit_price']
                    : ($order->isExpress() && $service?->express_price !== null ? (float)$service->express_price : (float)($service?->price ?? 0.00));

                $itemSubtotal = round($quantity * $unitPrice, 2);
                $subtotal += $itemSubtotal;

                LaundryOrderItem::create([
                    'laundry_order_id' => $order->id,
                    'laundry_service_id' => $serviceId,
                    'item_name' => $itemName,
                    'service_name' => $serviceName,
                    'service_type' => $serviceType,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $itemSubtotal,
                    'condition_before' => $itemInput['condition_before'] ?? null,
                    'color' => $itemInput['color'] ?? null,
                    'brand' => $itemInput['brand'] ?? null,
                    'stain_notes' => $itemInput['stain_notes'] ?? null,
                    'damage_notes' => $itemInput['damage_notes'] ?? null,
                    'special_instructions' => $itemInput['special_instructions'] ?? null,
                    'status' => LaundryOrderItem::STATUS_PENDING,
                ]);
            }

            // Calculate Order Financial Totals
            $expressCharge = $order->express_charge;
            if ($order->isExpress() && $expressCharge <= 0.00) {
                // Default 25% express charge if express selected and not manually specified
                $expressCharge = round($subtotal * 0.25, 2);
            }

            $discount = $order->discount;
            $additionalCharge = $order->additional_charge;
            $tax = $order->tax;

            $total = round(($subtotal - $discount) + $expressCharge + $additionalCharge + $tax, 2);

            $order->update([
                'subtotal' => $subtotal,
                'express_charge' => $expressCharge,
                'total' => max(0.00, $total),
            ]);

            // Create initial status history entry
            LaundryOrderStatusHistory::create([
                'laundry_order_id' => $order->id,
                'from_status' => null,
                'to_status' => LaundryOrder::STATUS_PENDING,
                'notes' => 'Laundry order created',
                'changed_by' => $userId,
                'changed_at' => now(),
            ]);

            // Auto-post to Folio if requested upon creation
            if (!empty($data['auto_post_folio']) && $order->canPostToFolio()) {
                $this->postToFolio($order, $creator);
            }

            return $order->fresh(['items', 'statusHistories', 'guest', 'room', 'guestFolio']);
        });
    }

    /**
     * Progress order status through lifecycle and log history.
     */
    public function updateStatus(LaundryOrder $order, string $newStatus, ?string $notes = null, ?User $user = null): LaundryOrder
    {
        return DB::transaction(function () use ($order, $newStatus, $notes, $user) {
            $currentStatus = $order->status;

            if ($currentStatus === $newStatus) {
                return $order;
            }

            if ($order->isCancelled()) {
                throw new DomainException("Cannot update status of a cancelled Laundry Order #{$order->order_number}.");
            }

            $userId = $user?->id ?? auth()->id();
            $updateData = ['status' => $newStatus];

            // Correcting a completed order back to an earlier stage reopens its items.
            if (in_array($currentStatus, [LaundryOrder::STATUS_READY, LaundryOrder::STATUS_DELIVERED], true)
                && !in_array($newStatus, [LaundryOrder::STATUS_READY, LaundryOrder::STATUS_DELIVERED], true)) {
                $order->items()->where('status', LaundryOrderItem::STATUS_COMPLETED)->update([
                    'status' => in_array($newStatus, [LaundryOrder::STATUS_PENDING, LaundryOrder::STATUS_RECEIVED], true)
                        ? LaundryOrderItem::STATUS_PENDING : LaundryOrderItem::STATUS_PROCESSING,
                    'completed_at' => null,
                ]);
                $updateData['ready_at'] = null;
                $updateData['ready_by'] = null;
            }
            if ($currentStatus === LaundryOrder::STATUS_DELIVERED && $newStatus !== LaundryOrder::STATUS_DELIVERED) {
                $updateData['delivered_at'] = null;
                $updateData['delivered_by'] = null;
            }

            // Set milestone timestamps and staff assignments based on state transition
            switch ($newStatus) {
                case LaundryOrder::STATUS_RECEIVED:
                    $updateData['received_at'] = $order->received_at ?? now();
                    if (!$order->received_by) $updateData['received_by'] = $userId;
                    break;

                case LaundryOrder::STATUS_PROCESSING:
                case LaundryOrder::STATUS_WASHING:
                case LaundryOrder::STATUS_DRYING:
                case LaundryOrder::STATUS_IRONING:
                    if (!$order->processing_started_at) {
                        $updateData['processing_started_at'] = now();
                    }
                    if (!$order->assigned_to) {
                        $updateData['assigned_to'] = $userId;
                    }
                    break;

                case LaundryOrder::STATUS_READY:
                case LaundryOrder::STATUS_DELIVERED:
                    $updateData['ready_at'] = $order->ready_at ?? now();
                    $updateData['ready_by'] = $order->ready_by ?? $userId;
                    // Ready or delivered orders have no outstanding laundry items.
                    $order->items()->where('status', '!=', LaundryOrderItem::STATUS_COMPLETED)->update([
                        'status' => LaundryOrderItem::STATUS_COMPLETED,
                        'completed_at' => now(),
                    ]);
                    if ($newStatus === LaundryOrder::STATUS_DELIVERED) {
                        $updateData['delivered_at'] = now();
                        $updateData['delivered_by'] = $userId;
                    }
                    break;
            }

            $order->update($updateData);

            LaundryOrderStatusHistory::create([
                'laundry_order_id' => $order->id,
                'from_status' => $currentStatus,
                'to_status' => $newStatus,
                'notes' => $notes,
                'changed_by' => $userId,
                'changed_at' => now(),
            ]);

            return $order->fresh();
        });
    }

    /**
     * Cancel a LaundryOrder.
     */
    public function cancelOrder(LaundryOrder $order, string $reason, ?User $user = null): LaundryOrder
    {
        return DB::transaction(function () use ($order, $reason, $user) {
            if (!$order->canBeCancelled()) {
                throw new DomainException("Laundry Order #{$order->order_number} cannot be cancelled as it is already {$order->status}.");
            }

            $oldStatus = $order->status;
            $userId = $user?->id ?? auth()->id();

            $order->update([
                'status' => LaundryOrder::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancel_reason' => $reason,
            ]);

            LaundryOrderStatusHistory::create([
                'laundry_order_id' => $order->id,
                'from_status' => $oldStatus,
                'to_status' => LaundryOrder::STATUS_CANCELLED,
                'notes' => "Cancelled: " . $reason,
                'changed_by' => $userId,
                'changed_at' => now(),
            ]);

            return $order->fresh();
        });
    }

    /**
     * Post LaundryOrder total charge to GuestFolio.
     */
    public function postToFolio(LaundryOrder $order, ?User $user = null): LaundryOrder
    {
        return DB::transaction(function () use ($order, $user) {
            $lockedOrder = LaundryOrder::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if (!$lockedOrder->canPostToFolio()) {
                throw new DomainException("Laundry Order #{$lockedOrder->order_number} cannot be posted to Guest Folio.");
            }

            $folio = GuestFolio::where('id', $lockedOrder->guest_folio_id)->lockForUpdate()->first();
            if (!$folio || $folio->status !== GuestFolio::STATUS_OPEN) {
                throw new DomainException("Active open Guest Folio not found for Laundry Order #{$lockedOrder->order_number}.");
            }

            $userId = $user?->id ?? auth()->id();

            // Post Charge entry to Guest Folio
            $folioItem = $this->folioPostingService->postCharge($folio, [
                'category' => GuestFolioItem::CATEGORY_LAUNDRY,
                'description' => "Laundry Order - {$lockedOrder->order_number}",
                'quantity' => 1,
                'unit_price' => $lockedOrder->total,
                'total_amount' => $lockedOrder->total,
                'room_id' => $lockedOrder->room_id,
                'posting_key' => "LAUNDRY_ORDER_{$lockedOrder->id}",
                'source_type' => LaundryOrder::class,
                'source_id' => $lockedOrder->id,
            ], $userId);

            $lockedOrder->update([
                'posted_to_folio' => true,
                'posted_to_folio_at' => now(),
                'guest_folio_item_id' => $folioItem->id,
            ]);

            return $lockedOrder->fresh();
        });
    }
}
