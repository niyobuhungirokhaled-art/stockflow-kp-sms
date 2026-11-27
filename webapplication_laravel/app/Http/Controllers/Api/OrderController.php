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
        $user = $request->user();

        $counts = ['all' => 0, 'pending' => 0, 'processing' => 0, 'completed' => 0, 'cancelled' => 0];
        $revenue = ['total_sales' => 0, 'pending_amount' => 0, 'todays_revenue' => 0, 'orders_today' => 0];

        if ($user->business_id) {
            $baseQuery = Order::where('business_id', $user->business_id)
                ->when($user->isSeller(), function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                });

            // Get Counts
            $statusCounts = (clone $baseQuery)
                ->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
                ->toArray();
            
            $counts['all'] = array_sum($statusCounts);
            $counts['pending'] = $statusCounts['pending'] ?? 0;
            $counts['processing'] = $statusCounts['processing'] ?? 0;
            $counts['completed'] = $statusCounts['completed'] ?? 0;
            $counts['cancelled'] = $statusCounts['cancelled'] ?? 0;

            // Get Revenue
            $revenue['total_sales'] = (clone $baseQuery)->where('payment_status', 'paid')->where('status', '!=', 'cancelled')->sum('total_amount');
            $revenue['pending_amount'] = (clone $baseQuery)->where('payment_status', 'unpaid')->where('status', '!=', 'cancelled')->sum('total_amount');
            
            $today = now()->toDateString();
            $todayQuery = (clone $baseQuery)->whereDate('created_at', $today);
            $revenue['todays_revenue'] = (clone $todayQuery)->where('payment_status', 'paid')->where('status', '!=', 'cancelled')->sum('total_amount');
            $revenue['orders_today'] = (clone $todayQuery)->count();

            // Fetch Orders
            $orders = (clone $baseQuery)->with(['items.product', 'branch', 'user', 'table'])
                ->when($request->status, function ($query) use ($request) {
                    return $query->where('status', $request->status);
                })
                ->when($request->date, function ($query) use ($request) {
                    return $query->whereDate('created_at', $request->date);
                })
                ->when($request->has_table, function ($query) {
                    return $query->whereNotNull('table_id');
                })
                ->latest()
                ->paginate(20);
        } else {
            $orders = Order::where('user_id', $user->id)
                ->when($request->status, function ($query) use ($request) {
                    return $query->where('status', $request->status);
                })
                ->when($request->date, function ($query) use ($request) {
                    return $query->whereDate('created_at', $request->date);
                })
                ->with(['branch', 'business', 'table'])
                ->latest()
                ->paginate(20);
        }

        return response()->json([
            'status' => 'success',
            'counts' => $counts,
            'revenue' => $revenue,
            'data' => $orders
        ]);
    }

    /**
     * Get pending unread orders count for real-time mobile push & chime alerts.
     */
    public function unreadCount(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->business_id) {
            return response()->json(['status' => 'success', 'unread_count' => 0, 'latest_order' => null]);
        }

        $query = Order::where('business_id', $user->business_id)
            ->where('status', 'pending');

        if ($user->isSeller()) {
            $query->where('branch_id', $user->branch_id);
        }

        $count = (clone $query)->count();
        $latestOrder = (clone $query)->latest()->first();

        return response()->json([
            'status' => 'success',
            'unread_count' => $count,
            'latest_order' => $latestOrder ? [
                'id' => $latestOrder->id,
                'order_number' => $latestOrder->order_number,
                'customer_name' => $latestOrder->customer_name,
                'customer_phone' => $latestOrder->customer_phone,
                'total_amount' => $latestOrder->total_amount,
                'formatted_amount' => 'TZS ' . number_format($latestOrder->total_amount, 2),
                'status' => $latestOrder->status,
                'created_at' => $latestOrder->created_at->toIso8601String(),
            ] : null,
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
            'note' => 'nullable|string',
            'table_id' => 'nullable|exists:tables,id',
            'status' => 'nullable|string',
            'payment_status' => 'nullable|string',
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
                        'status' => $request->status ?? 'pending',
                        'payment_status' => $request->payment_status ?? 'unpaid',
                        'payment_method' => $request->payment_method,
                        'note' => $request->note,
                        'table_id' => $request->table_id,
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

                    // Auto-convert to POS Sale if created as paid (e.g. quick orders)
                    if ($order->payment_status === 'paid') {
                        $order->load('items');
                        $saleService = resolve(\App\Services\StockFlowKP\SaleService::class);
                        $items = $order->items->map(function ($item) {
                            return [
                                'product_id' => $item->product_id,
                                'quantity' => $item->quantity,
                                'price' => $item->unit_price,
                            ];
                        })->toArray();

                        $saleData = [
                            'branch_id' => $order->branch_id,
                            'customer_id' => null,
                            'sale_date' => now()->toDateString(),
                            'discount' => 0,
                            'tax' => 0,
                            'paid_amount' => $order->total_amount,
                            'payment_method' => $order->payment_method ?? 'cash',
                            'sale_status' => 'completed',
                            'note' => "Storefront Order: {$order->order_number}\nCustomer: " . ($order->customer_name ?? ($order->user ? $order->user->name : 'Guest')) . "\nPhone: " . ($order->customer_phone ?? ($order->user ? $order->user->phone : 'N/A')),
                            'items' => $items,
                        ];

                        $sale = $saleService->create($saleData);
                        $order->update(['sale_id' => $sale->id]);
                    }

                    $createdOrders[] = $order->load('items.product', 'branch', 'business', 'table');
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
        $user = $request->user();

        if ($user->business_id) {
            $order = Order::where('business_id', $user->business_id)
                ->when($user->isSeller(), function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                })
                ->with(['items.product', 'branch', 'business', 'user', 'table'])
                ->findOrFail($id);
        } else {
            $order = Order::where('user_id', $user->id)
                ->with(['items.product', 'branch', 'business', 'table'])
                ->findOrFail($id);
        }

        return response()->json([
            'status' => 'success',
            'data' => $order
        ]);
    }

    /**
     * Update the specified order in storage.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        if (!$user->business_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized action.'
            ], 403);
        }

        $order = Order::where('business_id', $user->business_id)
            ->when($user->isSeller(), function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|required|in:pending,processing,completed,cancelled',
            'payment_status' => 'sometimes|required|in:unpaid,paid,refunded',
            'table_id' => 'sometimes|nullable|exists:tables,id',
            'refund' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            return DB::transaction(function () use ($request, $order) {
                $oldPaymentStatus = $order->payment_status;

                $oldStatus = $order->status;
                $updateData = [];
                
                if ($request->has('status') && $request->status !== $oldStatus) {
                    $updateData['status'] = $request->status;
                }
                
                if ($request->has('payment_status') && $request->payment_status !== $oldPaymentStatus) {
                    $updateData['payment_status'] = $request->payment_status;
                }
                
                if ($request->has('table_id')) {
                    $updateData['table_id'] = $request->table_id;
                }

                // Handle Cancellation (Restore stock / Delete Sale)
                if (isset($updateData['status']) && $updateData['status'] === 'cancelled') {
                    if ($order->sale_id) {
                        try {
                            $saleService = resolve(\App\Services\StockFlowKP\SaleService::class);
                            $sale = \App\Models\Sale::find($order->sale_id);
                            if ($sale) {
                                $saleService->delete($sale);
                            }
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::error("Failed to void sale on order cancellation: " . $e->getMessage());
                        }
                        
                        $updateData['sale_id'] = null;
                        
                        // If it was paid, and user requests refund (or default true)
                        if ($oldPaymentStatus === 'paid' && $request->boolean('refund', true)) {
                            $updateData['payment_status'] = 'refunded';
                        }
                    }
                }

                $order->update($updateData);

                // Send SMS notification if status changed
                if (isset($updateData['status']) && $updateData['status'] !== $oldStatus) {
                    $newStatus = $updateData['status'];
                    $customerPhone = $order->customer_phone ?? ($order->user ? $order->user->phone : null);
                    $customerName = $order->customer_name ?? ($order->user ? $order->user->name : 'Customer');

                    if ($customerPhone) {
                        $message = "";
                        if ($newStatus === 'pending') {
                            $message = "Habari {$customerName}, oda yako {$order->order_number} imepokelewa (Pending).";
                        } elseif ($newStatus === 'completed') {
                            $message = "Habari {$customerName}, oda yako {$order->order_number} imekamilika (Completed) na ipo tayari.";
                        }

                        if (!empty($message)) {
                            \App\Services\MshastraSmsService::sendSms($customerPhone, $message);
                        }
                    }
                }

                // Auto-convert to POS Sale if marked as paid and hasn't been converted yet
                if ($order->payment_status === 'paid' && is_null($order->sale_id)) {
                    $saleService = resolve(\App\Services\StockFlowKP\SaleService::class);
                    $items = $order->items->map(function ($item) {
                        return [
                            'product_id' => $item->product_id,
                            'quantity' => $item->quantity,
                            'price' => $item->unit_price,
                        ];
                    })->toArray();

                    $saleData = [
                        'branch_id' => $order->branch_id,
                        'customer_id' => null,
                        'sale_date' => now()->toDateString(),
                        'discount' => 0,
                        'tax' => 0,
                        'paid_amount' => $order->total_amount,
                        'payment_method' => 'online', // Storefront default
                        'sale_status' => 'completed',
                        'note' => "Storefront Order: {$order->order_number}\nCustomer: " . ($order->customer_name ?? ($order->user ? $order->user->name : 'Guest')) . "\nPhone: " . ($order->customer_phone ?? ($order->user ? $order->user->phone : 'N/A')),
                        'items' => $items,
                    ];

                    $sale = $saleService->create($saleData);
                    
                    $order->update(['sale_id' => $sale->id]);
                }

                return response()->json([
                    'status' => 'success',
                    'message' => 'Order status updated successfully!',
                    'data' => $order->load('items.product', 'branch', 'user')
                ]);
            });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to update order status: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified order from storage.
     */
    public function destroy($id)
    {
        try {
            $order = Order::findOrFail($id);

            // Only allow deletion if the order is not processed/completed
            if (!in_array($order->status, ['pending', 'cancelled'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You can only delete pending or cancelled orders.'
                ], 403);
            }

            // Remove associated sale if exists (in case it was mistakenly created or we're cancelling and deleting at once)
            if ($order->sale_id) {
                try {
                    $saleService = resolve(\App\Services\StockFlowKP\SaleService::class);
                    $sale = \App\Models\Sale::find($order->sale_id);
                    if ($sale) {
                        $saleService->delete($sale);
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Failed to delete sale while deleting order: " . $e->getMessage());
                }
            }

            $order->items()->delete();
            $order->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Order deleted successfully!'
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to delete order: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete order: ' . $e->getMessage()
            ], 500);
        }
    }
}
