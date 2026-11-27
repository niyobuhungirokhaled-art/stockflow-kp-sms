<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Customer;
use App\Models\GuestFolio;
use App\Models\LaundryOrder;
use App\Models\LaundryService;
use App\Models\Room;
use App\Services\LaundryOrderService;
use Exception;
use Illuminate\Http\Request;

class LaundryOrderController extends Controller
{
    protected LaundryOrderService $laundryOrderService;

    public function __construct(LaundryOrderService $laundryOrderService)
    {
        $this->laundryOrderService = $laundryOrderService;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $businessId = $user->business_id;
        $branchId = $request->get('branch_id') ?: (session('branch_id') ?: ($user->branch_id && !$user->isBusinessOwner() ? $user->branch_id : null));

        $query = LaundryOrder::with(['guest', 'room', 'guestFolio', 'receiver', 'assignedStaff'])
            ->forBusiness($businessId)
            ->when($branchId, fn($q) => $q->forBranch($branchId));

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('guest', fn ($g) => $g->where('full_name', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
                    ->orWhereHas('room', fn ($r) => $r->where('room_number', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('billing_method')) {
            $query->where('billing_method', $request->billing_method);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('order_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('order_date', '<=', $request->date_to);
        }

        $orders = $query->latest('order_date')->paginate(15)->withQueryString();

        return view('tenant.laundry.orders.index', compact('orders'));
    }

    public function create()
    {
        $businessId = auth()->user()->business_id;
        $branchId = auth()->user()->branch_id;

        // Fetch available master services
        $services = LaundryService::forBusiness($businessId)
            ->forBranch($branchId)
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Fetch active check-ins & open folios for hotel integration
        $activeCheckIns = class_exists(CheckIn::class)
            ? CheckIn::with(['guest', 'room', 'folio'])
                ->where('business_id', $businessId)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->where('status', 'checked_in')
                ->get()
            : collect();

        $openFolios = class_exists(GuestFolio::class)
            ? GuestFolio::with(['guest', 'checkIn.room'])
                ->where('business_id', $businessId)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->where('status', GuestFolio::STATUS_OPEN)
                ->get()
            : collect();

        $guests = Customer::where('business_id', $businessId)->orderBy('name')->get();
        $rooms = Room::where('business_id', $businessId)->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->orderBy('room_number')->get();

        $suggestedOrderNumber = $this->laundryOrderService->generateOrderNumber($businessId);

        return view('tenant.laundry.orders.create', compact('services', 'activeCheckIns', 'openFolios', 'guests', 'rooms', 'suggestedOrderNumber'));
    }

    public function store(Request $request)
    {
        $businessId = auth()->user()->business_id;
        $branchId = auth()->user()->branch_id;

        $validated = $request->validate([
            'guest_id' => 'nullable|integer',
            'room_id' => 'nullable|integer',
            'check_in_id' => 'nullable|integer',
            'guest_folio_id' => 'nullable|integer',
            'source' => 'required|string',
            'priority' => 'required|string|in:normal,express',
            'billing_method' => 'required|string|in:folio,direct,complimentary',
            'order_date' => 'required|date',
            'expected_ready_at' => 'nullable|date',
            'guest_notes' => 'nullable|string|max:1000',
            'internal_notes' => 'nullable|string|max:1000',
            'special_instructions' => 'nullable|string|max:1000',
            'discount' => 'nullable|numeric|min:0',
            'express_charge' => 'nullable|numeric|min:0',
            'additional_charge' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'auto_post_folio' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.laundry_service_id' => 'nullable|integer',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.service_name' => 'nullable|string|max:255',
            'items.*.service_type' => 'nullable|string|max:50',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.condition_before' => 'nullable|string|max:100',
            'items.*.color' => 'nullable|string|max:50',
            'items.*.brand' => 'nullable|string|max:50',
            'items.*.stain_notes' => 'nullable|string|max:500',
            'items.*.damage_notes' => 'nullable|string|max:500',
            'items.*.special_instructions' => 'nullable|string|max:500',
        ]);

        $validated['business_id'] = $businessId;
        $validated['branch_id'] = $branchId;

        try {
            $order = $this->laundryOrderService->createOrder($validated, $validated['items'], auth()->user());
            return redirect()->route('tenant.laundry.orders.show', $order->id)
                ->with('success', "Laundry Order #{$order->order_number} created successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(LaundryOrder $order)
    {
        if ($order->business_id !== auth()->user()->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $order->load([
            'items.service',
            'statusHistories.changedBy',
            'guest',
            'room',
            'checkIn',
            'guestFolio',
            'guestFolioItem',
            'receiver',
            'assignedStaff',
            'readyBy',
            'deliveredBy',
            'cancelledBy',
        ]);

        return view('tenant.laundry.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, LaundryOrder $order)
    {
        if ($order->business_id !== auth()->user()->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'status' => 'required|string|in:pending,received,processing,washing,drying,ironing,ready,delivered',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $this->laundryOrderService->updateStatus($order, $validated['status'], $validated['notes'] ?? null, auth()->user());
            return redirect()->back()->with('success', "Order #{$order->order_number} status updated to " . strtoupper($validated['status']) . ".");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function postToFolio(LaundryOrder $order)
    {
        if ($order->business_id !== auth()->user()->business_id) {
            abort(403, 'Unauthorized access.');
        }

        try {
            $this->laundryOrderService->postToFolio($order, auth()->user());
            return redirect()->back()->with('success', "Laundry Order #{$order->order_number} successfully posted to Guest Folio.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function cancel(Request $request, LaundryOrder $order)
    {
        if ($order->business_id !== auth()->user()->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'cancel_reason' => 'required|string|max:500',
        ]);

        try {
            $this->laundryOrderService->cancelOrder($order, $validated['cancel_reason'], auth()->user());
            return redirect()->back()->with('success', "Laundry Order #{$order->order_number} has been cancelled.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
