<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\CheckIn;
use App\Models\ServiceRequest;
use App\Models\Business;
use App\Models\Branch;
use App\Services\ConversationService;
use App\Services\ChatMessageService;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GuestRoomServiceController extends Controller
{
    /**
     * GET /api/guest/room-details/{roomId}
     */
    public function getRoomDetails(Request $request, $roomId)
    {
        $branchId = $request->query('branch_id');

        $roomQuery = Room::with(['business', 'branch', 'roomType', 'guestInformation', 'documents']);

        if (is_numeric($roomId)) {
            $roomQuery->where('id', $roomId);
        } else {
            $roomQuery->where('room_number', $roomId);
        }

        if ($branchId) {
            $roomQuery->where('branch_id', $branchId);
        }

        $room = $roomQuery->first();

        if (!$room) {
            // Fallback room object if database room not created yet
            $business = Business::first();
            $branch = Branch::first();

            return response()->json([
                'success' => true,
                'room' => [
                    'id' => is_numeric($roomId) ? (int)$roomId : 101,
                    'room_number' => (string)$roomId,
                    'room_type' => 'Standard Deluxe',
                    'status' => 'Occupied',
                    'business_id' => $business ? $business->id : 1,
                    'branch_id' => $branch ? $branch->id : 1,
                    'business_name' => $business ? $business->name : 'StockFlow Hotel',
                    'branch_name' => $branch ? $branch->name : 'Main Branch',
                    'guest_name' => 'Guest',
                    'guest_phone' => '',
                    'assigned_to' => 'Reception Desk',
                    'est_time' => '15-20 min',
                    'room_image' => 'https://images.unsplash.com/photo-1618773928121-c32242e63f39?q=80&w=1200&auto=format&fit=crop',
                ],
                'recent_requests' => [],
            ]);
        }

        $activeCheckIn = CheckIn::with(['guest', 'reservation'])
            ->where('room_id', $room->id)
            ->where('status', 'checked_in')
            ->latest()
            ->first();

        $guestName = $activeCheckIn?->guest?->full_name ?? 'Guest';
        $guestPhone = $activeCheckIn?->guest?->phone ?? '';

        // CHECKOUT RESET & GUEST ISOLATION:
        // Only return requests for the current active checkin stay!
        if ($activeCheckIn) {
            $recentRequestsQuery = ServiceRequest::where('business_id', $room->business_id)
                ->where('branch_id', $room->branch_id)
                ->where('created_at', '>=', $activeCheckIn->created_at);
        } else {
            // Room is checked out or vacant: Return empty requests!
            $recentRequestsQuery = ServiceRequest::whereRaw('1 = 0');
        }

        $recentRequests = $recentRequestsQuery->latest()
            ->take(10)
            ->get()
            ->map(function ($req) {
                $foodOrder = \App\Models\FoodOrder::where('room_service_request_id', $req->id)->first();
                $effectiveStatus = $foodOrder ? $foodOrder->status : ($req->status ?? 'pending');

                return [
                    'id' => $req->id,
                    'request_number' => $req->request_number ?? ($foodOrder?->order_no ?? (string) $req->id),
                    'service_type' => 'room_service',
                    'service_title' => $req->problem ?? 'Room Service Request',
                    'request_details' => $req->customer_notes ?? $req->problem_description ?? 'Service requested',
                    'status' => $effectiveStatus,
                    'status_label' => ucfirst($effectiveStatus),
                    'notes' => $req->internal_notes ?? $req->technician_notes ?? '',
                    'created_at' => $req->created_at ? $req->created_at->toIso8601String() : now()->toIso8601String(),
                ];
            });

        // Fetch active sellable food/beverage products for room service
        $foodMenu = \App\Models\Product::with('category')
            ->where('business_id', $room->business_id)
            ->where('status', 'active')
            ->where('is_service', false)
            ->where(function($q) {
                $q->whereNull('product_type')
                  ->orWhere('product_type', '!=', 'ingredient');
            })
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($prod) {
                $catName = strtolower($prod->category?->name ?? 'mains');
                $cat = 'mains';
                if (str_contains($catName, 'break')) $cat = 'breakfast';
                else if (str_contains($catName, 'drink') || str_contains($catName, 'bev') || str_contains($catName, 'juic') || str_contains($catName, 'coff') || str_contains($catName, 'wat') || str_contains($catName, 'soda')) $cat = 'drinks';
                else if (str_contains($catName, 'snack') || str_contains($catName, 'des') || str_contains($catName, 'fries') || str_contains($catName, 'side')) $cat = 'snacks';

                $imageUrl = null;
                if (!empty($prod->image)) {
                    $imageUrl = str_starts_with($prod->image, 'http') ? $prod->image : asset('storage/' . ltrim($prod->image, '/'));
                } elseif (!empty($prod->photo)) {
                    $imageUrl = str_starts_with($prod->photo, 'http') ? $prod->photo : asset('storage/' . ltrim($prod->photo, '/'));
                }

                return [
                    'id' => (string) $prod->id,
                    'category' => $cat,
                    'title' => $prod->name,
                    'detail' => ($prod->description ? $prod->description . ' - ' : '') . 'Price: TSh ' . number_format($prod->sell_price, 0),
                    'price' => (float)$prod->sell_price,
                    'price_formatted' => 'TSh ' . number_format($prod->sell_price, 0),
                    'formatted_price' => 'TSh ' . number_format($prod->sell_price, 0),
                    'image_url' => $imageUrl,
                    'icon' => $cat === 'breakfast' ? '🍳' : ($cat === 'drinks' ? '🥤' : ($cat === 'snacks' ? '🍟' : '🍔')),
                ];
            });

        return response()->json([
            'success' => true,
            'room' => [
                'id' => $room->id,
                'room_number' => $room->room_number ?? $room->name ?? (string)$room->id,
                'room_type' => $room->roomType?->name ?? 'Standard Room',
                'status' => $room->status ?? 'Occupied',
                'is_checked_in' => (bool)$activeCheckIn,
                'is_occupied' => (bool)$activeCheckIn,
                'business_id' => $room->business_id,
                'branch_id' => $room->branch_id,
                'business_name' => $room->business?->name ?? 'StockFlow Hotel',
                'branch_name' => $room->branch?->name ?? 'Main Branch',
                'guest_name' => $guestName,
                'guest_phone' => $guestPhone,
                'assigned_to' => 'Reception Desk',
                'est_time' => '15-20 min',
                'room_image' => (!empty($room->image) ? (str_starts_with($room->image, 'http') ? $room->image : asset('storage/' . ltrim($room->image, '/'))) : (!empty($room->roomType?->image) ? (str_starts_with($room->roomType->image, 'http') ? $room->roomType->image : asset('storage/' . ltrim($room->roomType->image, '/'))) : null)),
                'reservation' => $activeCheckIn?->reservation ? [
                    'check_in_date' => $activeCheckIn->reservation->check_in_date,
                    'check_out_date' => $activeCheckIn->reservation->check_out_date,
                ] : null,
            ],
            'recent_requests' => $recentRequests,
            'food_menu' => $foodMenu,
        ]);
    }

    /**
     * POST /api/guest/room/{roomId}/request
     */
    public function createRoomRequest(Request $request, $roomId)
    {
        $validated = $request->validate([
            'service_type' => 'nullable|string',
            'service_title' => 'nullable|string',
            'request_details' => 'required|string',
            'guest_name' => 'nullable|string',
            'guest_phone' => 'nullable|string',
            'priority' => 'nullable|string',
            'branch_id' => 'nullable|integer',
            'quantity' => 'nullable|integer',
        ]);

        $room = Room::where('id', $roomId)->orWhere('room_number', $roomId)->first();
        $businessId = $room ? $room->business_id : (Business::value('id') ?? 1);
        $branchId = $room ? $room->branch_id : ($validated['branch_id'] ?? Branch::value('id') ?? 1);

        $activeCheckIn = $room ? CheckIn::where('room_id', $room->id)->where('status', 'checked_in')->latest()->first() : null;

        $requestNo = 'SR-' . strtoupper(Str::random(6));

        $service = \App\Models\Service::where('business_id', $businessId)->first();
        if (!$service) {
            $service = \App\Models\Service::create([
                'business_id' => $businessId,
                'branch_id' => $branchId,
                'name' => 'Room Service Assistance',
                'price' => 0,
                'status' => 'active',
            ]);
        }

        $serviceReq = ServiceRequest::create([
            'business_id' => $businessId,
            'branch_id' => $branchId,
            'service_id' => $service->id,
            'request_number' => $requestNo,
            'requested_date' => now(),
            'status' => 'pending',
            'priority' => $validated['priority'] ?? 'normal',
            'problem' => $validated['service_title'] ?? 'Room Service Request',
            'problem_description' => $validated['request_details'],
            'customer_notes' => "Guest: " . ($validated['guest_name'] ?? 'Guest') . " - " . $validated['request_details'],
        ]);

        // AUTOMATICALLY CREATE FOOD ORDER SO IT SHOWS UP ON THE FOOD ORDERS DASHBOARD & KITCHEN SYSTEM!
        $isFoodOrder = ($validated['service_type'] ?? '') === 'food_drink' || 
            str_contains(strtolower($validated['service_title'] ?? ''), 'food') || 
            str_contains(strtolower($validated['service_title'] ?? ''), 'break') ||
            str_contains(strtolower($validated['service_title'] ?? ''), 'burg') ||
            str_contains(strtolower($validated['service_title'] ?? ''), 'pizz') ||
            str_contains(strtolower($validated['service_title'] ?? ''), 'drink') ||
            str_contains(strtolower($validated['service_title'] ?? ''), 'juic') ||
            str_contains(strtolower($validated['service_title'] ?? ''), 'cake');

        if ($isFoodOrder) {
            try {
                $title = $validated['service_title'] ?? 'Room Service Food';
                $product = \App\Models\Product::where('business_id', $businessId)
                    ->where(function($q) use ($title) {
                        $q->where('name', 'like', "%{$title}%")
                          ->orWhere('name', 'like', explode(' ', $title)[0] . '%');
                    })
                    ->first();

                $unitPrice = $product ? (float)$product->sell_price : 0;
                if ($unitPrice == 0 && preg_match('/Price:\s*(?:TZS|TSh)?\s*([0-9,]+)/i', $validated['request_details'], $matches)) {
                    $unitPrice = (float) str_replace(',', '', $matches[1]);
                }
                if ($unitPrice == 0) {
                    $unitPrice = 15000; // Fallback default
                }

                $qty = max(1, (int)($validated['quantity'] ?? 1));
                $subtotal = $unitPrice * $qty;

                $orderNo = 'FO-' . date('Ymd') . '-' . strtoupper(Str::random(4));

                $foodOrder = \App\Models\FoodOrder::create([
                    'business_id'             => $businessId,
                    'branch_id'               => $branchId,
                    'room_service_request_id' => $serviceReq->id,
                    'checkin_id'              => $activeCheckIn?->id,
                    'reservation_id'          => $activeCheckIn?->reservation_id,
                    'room_id'                 => $room?->id,
                    'guest_id'                => $activeCheckIn?->guest_id,
                    'order_no'                => $orderNo,
                    'order_type'              => \App\Models\FoodOrder::TYPE_ROOM_SERVICE,
                    'status'                  => \App\Models\FoodOrder::STATUS_PENDING,
                    'subtotal'                => $subtotal,
                    'tax_amount'              => 0,
                    'service_charge'          => 0,
                    'discount_amount'         => 0,
                    'total_amount'            => $subtotal,
                    'charged_to_room'         => true,
                    'guest_notes'             => "Room " . ($room?->room_number ?? 'Guest') . " Order: " . $title,
                    'ordered_at'              => now(),
                ]);

                $fallbackProduct = \App\Models\Product::where('business_id', $businessId)->first();
                $productId = $product ? $product->id : ($fallbackProduct ? $fallbackProduct->id : 1);

                \App\Models\FoodOrderItem::create([
                    'food_order_id' => $foodOrder->id,
                    'product_id'    => $productId,
                    'quantity'      => $qty,
                    'unit_price'    => $unitPrice,
                    'total_amount'  => $subtotal,
                    'status'        => 'pending',
                ]);

                if (class_exists('\App\Events\FoodOrderCreated')) {
                    event(new \App\Events\FoodOrderCreated($foodOrder));
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("Auto FoodOrder creation warning: " . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'request' => [
                'id' => $serviceReq->id,
                'request_number' => $requestNo,
                'service_type' => $validated['service_type'] ?? 'room_service',
                'service_title' => $validated['service_title'] ?? 'Room Service Request',
                'request_details' => $validated['request_details'],
                'status' => 'pending',
                'status_label' => 'Pending',
                'notes' => '',
                'created_at' => now()->toIso8601String(),
            ]
        ], 201);
    }
}
