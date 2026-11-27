<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    /**
     * Display a listing of the customer's orders.
     */
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with(['branch', 'business'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $orders
        ]);
    }

    /**
     * Store a newly created order in storage.
     * This method handles multi-branch orders by splitting them into separate orders.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.branch_id' => 'required|exists:branches,id',
            'items.*.business_id' => 'required|exists:businesses,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string',
            'note' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            return DB::transaction(function () use ($request) {
                // Group items by branch_id
                $itemsByBranch = collect($request->items)->groupBy('branch_id');
                $createdOrders = [];

                foreach ($itemsByBranch as $branchId => $branchItems) {
                    $businessId = $branchItems->first()['business_id'];
                    $branchTotal = $branchItems->sum(function ($item) {
                        return $item['quantity'] * $item['unit_price'];
                    });

                    $order = Order::create([
                        'business_id' => $businessId,
                        'branch_id' => $branchId,
                        'user_id' => $request->user()->id,
                        'order_number' => 'ORD-' . strtoupper(Str::random(10)),
                        'total_amount' => $branchTotal,
                        'status' => 'pending',
                        'payment_status' => 'unpaid',
                        'payment_method' => $request->payment_method,
                        'note' => $request->note,
                    ]);

                    foreach ($branchItems as $item) {
                        OrderItem::create([
                            'order_id' => $order->id,
                            'product_id' => $item['product_id'],
                            'quantity' => $item['quantity'],
                            'unit_price' => $item['unit_price'],
                            'total_price' => $item['quantity'] * $item['unit_price'],
                        ]);
                    }

                    $createdOrders[] = $order->load('items.product', 'branch', 'business');
                }

                return response()->json([
                    'status' => 'success',
                    'message' => 'Orders placed successfully',
                    'data' => $createdOrders
                ], 201);
            });
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to place order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified order.
     */
    public function show(Request $request, $id)
    {
        $order = Order::where('user_id', $request->user()->id)
            ->with(['items.product', 'branch', 'business'])
            ->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $order
        ]);
    }
}
