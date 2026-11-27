<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\CreateFoodOrderRequest;
use App\Http\Requests\Tenant\UpdateFoodOrderStatusRequest;
use App\Models\FoodOrder;
use App\Models\Product;
use App\Models\Room;
use App\Services\FoodOrderService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FoodOrderController extends Controller
{
    public function __construct(protected FoodOrderService $foodOrderService)
    {
    }

    /**
     * Display listing of food orders for Kitchen & Reception with multi-tenant scoping.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $businessId = $user->business_id;
        $branchId = $request->get('branch_id') ?: (session('branch_id') ?: ($user->branch_id && !$user->isBusinessOwner() ? $user->branch_id : null));

        $query = FoodOrder::with([
            'room',
            'guest',
            'items.product',
            'items.recipe',
            'roomServiceRequest',
            'creator',
        ])
            ->where('business_id', $businessId);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('order_type')) {
            $query->where('order_type', $request->order_type);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_no', 'like', "%{$search}%")
                  ->orWhereHas('guest', fn($g) => $g->where('full_name', 'like', "%{$search}%"))
                  ->orWhereHas('room', fn($r) => $r->where('room_number', 'like', "%{$search}%"));
            });
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        // Sellable Food Products for order modal (Exclude raw ingredients)
        $products = Product::where('business_id', $businessId)
            ->where('status', 'active')
            ->where('is_service', false)
            ->where(function($q) {
                $q->whereNull('product_type')
                  ->orWhere('product_type', '!=', 'ingredient');
            })
            ->orderBy('name', 'asc')
            ->get();

        $rooms = Room::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->orderBy('room_number', 'asc')
            ->get();

        $guests = \App\Models\Guest::where('business_id', $businessId)
            ->orderBy('full_name', 'asc')
            ->get();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data'    => $orders,
            ]);
        }

        return view('tenant.hotel.food-orders.index', compact('orders', 'products', 'rooms', 'guests'));
    }

    /**
     * Store a newly created Food Order.
     */
    public function store(CreateFoodOrderRequest $request)
    {
        try {
            $user = Auth::user();
            $order = $this->foodOrderService->createOrder($request->validated(), $user);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Food Order #{$order->order_no} created successfully.",
                    'data'    => $order->load('items.product', 'room', 'guest'),
                ], 201);
            }

            return redirect()->back()->with('success', "Food Order #{$order->order_no} created successfully.");
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Display detailed view of a Food Order.
     */
    public function show(FoodOrder $foodOrder)
    {
        $user = Auth::user();
        if ($foodOrder->business_id !== $user->business_id) {
            abort(403, 'Unauthorized action.');
        }

        $foodOrder->load([
            'business',
            'branch',
            'room',
            'guest',
            'checkin.reservation',
            'items.product.recipes',
            'items.recipe.items.ingredientProduct',
            'roomServiceRequest',
            'creator',
            'acceptedBy',
            'preparedBy',
            'deliveredBy',
            'cancelledBy',
        ]);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'data'    => $foodOrder,
            ]);
        }

        return view('tenant.hotel.food-orders.show', compact('foodOrder'));
    }

    /**
     * Transition Food Order status.
     */
    public function updateStatus(UpdateFoodOrderStatusRequest $request, FoodOrder $foodOrder)
    {
        $user = Auth::user();
        if ($foodOrder->business_id !== $user->business_id) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $targetStatus = $request->status;

            $updatedOrder = match ($targetStatus) {
                FoodOrder::STATUS_ACCEPTED   => $this->foodOrderService->acceptOrder($foodOrder, $user),
                FoodOrder::STATUS_PREPARING  => $this->foodOrderService->startPreparation($foodOrder, $user),
                FoodOrder::STATUS_READY      => $this->foodOrderService->markReady($foodOrder, $user),
                FoodOrder::STATUS_DELIVERING => $this->foodOrderService->startDelivery($foodOrder, $user),
                FoodOrder::STATUS_DELIVERED, 'completed' => $this->foodOrderService->markDelivered($foodOrder, $user),
                FoodOrder::STATUS_CANCELLED  => $this->foodOrderService->cancelOrder($foodOrder, $request->cancel_reason ?? 'Cancelled by user', $user),
                default                      => throw new Exception("Invalid status transition."),
            };

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Order #{$updatedOrder->order_no} status updated to " . ucfirst($updatedOrder->status),
                    'data'    => $updatedOrder,
                ]);
            }

            return redirect()->back()->with('success', "Order #{$updatedOrder->order_no} status updated to " . ucfirst($updatedOrder->status));
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Post order charge to Guest Folio manually if required.
     */
    public function chargeFolio(FoodOrder $foodOrder)
    {
        $user = Auth::user();
        if ($foodOrder->business_id !== $user->business_id) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $success = $this->foodOrderService->chargeToGuestFolio($foodOrder, $user->id);

            if ($success) {
                return redirect()->back()->with('success', "Food Order #{$foodOrder->order_no} posted to Guest Folio.");
            }

            return redirect()->back()->with('error', "Could not find an open Guest Folio for this order.");
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cancel an order.
     */
    public function destroy(FoodOrder $foodOrder)
    {
        $user = Auth::user();
        if ($foodOrder->business_id !== $user->business_id) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $this->foodOrderService->cancelOrder($foodOrder, 'Cancelled from UI', $user);
            return redirect()->back()->with('success', "Food Order #{$foodOrder->order_no} cancelled successfully.");
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
