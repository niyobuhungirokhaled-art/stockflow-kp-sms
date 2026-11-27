<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\StockFlowKP\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    /**
     * Display a listing of the orders.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = $request->get('branch_id') ?: (session('branch_id') ?: ($user->isSeller() ? $user->branch_id : null));

        $orders = Order::with(['items.product', 'branch', 'user', 'table', 'sale'])
            ->where('business_id', $business->id)
            ->when($branchId, function ($query) use ($branchId) {
                return $query->where('branch_id', $branchId);
            })
            ->latest()
            ->paginate(15);

        return view('tenant.orders.index', compact('orders'));
    }

    /**
     * Get pending unread orders count and latest order for global real-time notifications.
     */
    public function unreadCount(Request $request)
    {
        $user = auth()->user();
        $business = $user?->business;
        if (!$business) {
            return response()->json(['unread_count' => 0, 'latest_order' => null]);
        }

        $branchId = $request->get('branch_id') ?: (session('branch_id') ?: ($user->isSeller() ? $user->branch_id : null));

        $query = Order::where('business_id', $business->id)
            ->where('status', 'pending')
            ->when($branchId, function ($query) use ($branchId) {
                return $query->where('branch_id', $branchId);
            });

        $count = (clone $query)->count();
        $latestOrder = (clone $query)->latest()->first();

        return response()->json([
            'unread_count' => $count,
            'latest_order' => $latestOrder ? [
                'id' => $latestOrder->id,
                'order_number' => $latestOrder->order_number,
                'customer_name' => $latestOrder->customer_name,
                'customer_phone' => $latestOrder->customer_phone,
                'total_amount' => $latestOrder->total_amount,
                'formatted_amount' => 'TZS ' . number_format($latestOrder->total_amount, 2),
                'status' => $latestOrder->status,
                'items_count' => $latestOrder->items()->count(),
                'created_at' => $latestOrder->created_at->toIso8601String(),
            ] : null,
        ]);
    }

    /**
     * Display a Kanban-style listing of the Bar/Table orders.
     */
    public function barOrders(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = $request->get('branch_id') ?: (session('branch_id') ?: ($user->isSeller() ? $user->branch_id : null));

        // Fetch only orders that have a table_id
        $orders = Order::with(['items.product', 'branch', 'user', 'table'])
            ->where('business_id', $business->id)
            ->whereNotNull('table_id')
            ->when($branchId, function ($query) use ($branchId) {
                return $query->where('branch_id', $branchId);
            })
            ->where(function ($query) {
                $query->whereIn('status', ['pending', 'processing'])
                      ->orWhere(function ($q) {
                          $q->where('status', 'completed')
                            ->where('payment_status', 'unpaid');
                      });
            })
            ->orderBy('created_at', 'asc')
            ->get();

        // Group by status/payment for the Kitchen Display System (KDS) board
        $pendingOrders = $orders->where('status', 'pending');
        $processingOrders = $orders->where('status', 'processing');
        $servedUnpaidOrders = $orders->where('status', 'completed')->where('payment_status', 'unpaid');

        return view('tenant.orders.bar', compact('pendingOrders', 'processingOrders', 'servedUnpaidOrders'));
    }

    /**
     * Update the specified order in storage.
     */
    public function update(Request $request, Order $order, SaleService $saleService)
    {
        // Security check
        if ($order->business_id !== auth()->user()->business_id) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'status' => 'required|in:pending,accepted,processing,out_for_delivery,ready_for_pickup,completed,cancelled',
            'payment_status' => 'required|in:unpaid,paid',
        ]);

        try {
            $oldPaymentStatus = $order->payment_status;

            $status = $request->status;
            $paymentStatus = $request->payment_status;

            if ($paymentStatus === 'paid' || $status === 'completed') {
                $status = 'completed';
                $paymentStatus = 'paid';
            }

            $order->update([
                'status' => $status,
                'payment_status' => $paymentStatus,
            ]);

            // Auto-convert to POS Sale if marked as paid/completed and hasn't been converted yet
            if (($paymentStatus === 'paid' || $status === 'completed') && is_null($order->sale_id)) {
                // Find or Create Customer
                $customerId = null;
                $phone = $order->customer_phone ?? ($order->user ? $order->user->phone : null);
                $name = $order->customer_name ?? ($order->user ? $order->user->name : 'External Customer');
                if ($phone) {
                    $customer = \App\Models\Customer::firstOrCreate(
                        ['phone' => $phone, 'business_id' => $order->business_id],
                        ['name' => $name]
                    );
                    $customerId = $customer->id;
                }

                $items = $order->items->map(function ($item) {
                    return [
                        'product_id' => $item->product_id,
                        'quantity' => (float)$item->quantity,
                        'price' => (float)$item->unit_price,
                    ];
                })->toArray();

                if (!empty($items)) {
                    $saleData = [
                        'branch_id' => $order->branch_id,
                        'customer_id' => $customerId,
                        'sale_date' => now()->toDateString(),
                        'discount' => 0,
                        'tax' => 0,
                        'paid_amount' => (float)$order->total_amount,
                        'payment_method' => 'online',
                        'sale_status' => 'completed',
                        'note' => "External Marketplace Order: {$order->order_number}\nCustomer: {$name}\nPhone: " . ($phone ?? 'N/A'),
                        'items' => $items,
                        'created_by' => auth()->id(),
                    ];

                    $sale = $saleService->create($saleData);
                    
                    $order->update(['sale_id' => $sale->id]);
                }
            }

            // Dispatch Realtime WebSocket Status Event
            try {
                event(new \App\Events\StorefrontOrderStatusUpdated($order->fresh()));
            } catch (\Exception $e) {
                Log::error("Failed to broadcast StorefrontOrderStatusUpdated event: " . $e->getMessage());
            }

            notify()->success('Order status updated successfully!', 'Success');
        } catch (\Exception $e) {
            Log::error("Failed to update order status: " . $e->getMessage());
            notify()->error('Failed to update order status: ' . $e->getMessage(), 'Error');
        }

        return redirect()->back();
    }

    /**
     * Generate an invoice PDF for an order.
     */
    public function generateInvoice(Order $order)
    {
        $business = auth()->user()->business;
        abort_if($order->business_id !== $business->id, 403);

        $order->load(['items.product', 'branch', 'user', 'table']);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('tenant.reports.exports.order_invoice_pdf', compact('order', 'business'));
        
        return $pdf->download('Invoice_' . $order->order_number . '.pdf');
    }
}
