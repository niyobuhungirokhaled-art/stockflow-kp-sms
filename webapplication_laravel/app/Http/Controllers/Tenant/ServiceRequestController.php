<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ServiceRequestController extends Controller
{
    /**
     * Display a listing of the resource.
     */
   public function index(Request $request)
{
    // Note: Consider moving Service::ensureCostColumns() to a proper database migration
    \App\Models\Service::ensureCostColumns();

    $filters = $request->validate([
        'start_date'      => 'nullable|date',
        'end_date'        => 'nullable|date|after_or_equal:start_date',
        'status'          => 'nullable|string|max:50',
        'priority'        => 'nullable|string|max:50',
        'customer_search' => 'nullable|string|max:150',
        'customer_id'     => 'nullable|integer|min:1',
    ]);

    $user = auth()->user();
    $business = $user->business;

    // 1. Resolve Branch efficiently via query instead of loading collection into memory
    $selectedBranch = session('branch_id')
        ?? $user->branch_id
        ?? $business->branches()->orderByDesc('is_main')->value('id');

    // 2. Build Base Query (without heavy eager loading yet)
    $query = ServiceRequest::where('business_id', $business->id)
        ->when($selectedBranch, fn ($q) => $q->where('branch_id', $selectedBranch))
        ->when($request->filled('start_date'), fn ($q) => $q->whereDate('requested_date', '>=', $filters['start_date']))
        ->when($request->filled('end_date'), fn ($q) => $q->whereDate('requested_date', '<=', $filters['end_date']))
        ->when($request->filled('status'), fn ($q) => $q->where('status', $filters['status']))
        ->when($request->filled('priority'), fn ($q) => $q->where('priority', $filters['priority']));

    // 3. Customer Filtering
    $customerSearch = trim($filters['customer_search'] ?? '');
    $selectedCustomer = null;

    if (!empty($filters['customer_id'])) {
        $selectedCustomer = \App\Models\Customer::where('business_id', $business->id)
            ->findOrFail($filters['customer_id']);
        $query->where('customer_id', $selectedCustomer->id);
    }

    if ($customerSearch !== '') {
        $query->whereHas('customer', function ($customerQuery) use ($customerSearch, $business) {
            $customerQuery->where('business_id', $business->id)
                ->where(function ($fields) use ($customerSearch) {
                    $fields->where('name', 'like', "%{$customerSearch}%")
                        ->orWhere('phone', 'like', "%{$customerSearch}%")
                        ->orWhere('email', 'like', "%{$customerSearch}%");
                });
        });
    }

    // 4. Calculate Payment Summary (only eager-load relationships needed by the cost accessors)
    $paymentSummary = null;
    if ($customerSearch !== '' || $selectedCustomer) {
        $paymentSummary = ['requests' => 0, 'billed' => 0.0, 'paid' => 0.0, 'due' => 0.0];

        (clone $query)
            ->with(['sales', 'service', 'products']) // Adjust to match what your cost accessors actually use
            ->chunkById(200, function ($matchingRequests) use (&$paymentSummary) {
                foreach ($matchingRequests as $matchingRequest) {
                    $salesTotal = $matchingRequest->total_sales_amount;
                    $paymentSummary['requests']++;
                    $paymentSummary['billed'] += $salesTotal > 0 ? $salesTotal : $matchingRequest->final_customer_cost;
                    $paymentSummary['paid'] += $matchingRequest->total_paid_amount;
                    $paymentSummary['due'] += $matchingRequest->total_due_amount;
                }
            });
    }

    // 5. Eager load all view relationships ONLY for the 15 paginated items
    $requests = $query
        ->with([
            'service', 'customer', 'branch', 'technicians', 'tools', 'products.unit', 'sales',
            'products.stocks' => fn ($stocks) => $stocks->where('business_id', $business->id),
        ])
        ->latest('requested_date')
        ->paginate(15)
        ->withQueryString();

    return view('tenant.service-requests.index', compact(
        'requests',
        'selectedBranch',
        'customerSearch',
        'selectedCustomer',
        'paymentSummary'
    ));
}

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        \App\Models\Service::ensureCostColumns();

        $business = auth()->user()->business;
        $branches = $business->branches;
        $selectedBranch = session('branch_id', auth()->user()->branch_id ?? ($branches->where('is_main', true)->first()->id ?? ($branches->first()->id ?? null)));
        $services = \App\Models\Service::where('business_id', $business->id)->where('status', 1)->get();
        $customers = \App\Models\Customer::where('business_id', $business->id)->get();
        $products = \App\Models\Product::where('business_id', $business->id)
            ->where('is_service', false)
            ->with(['unit', 'purchaseUnit'])
            ->withSum(['stocks as current_stock' => fn ($stocks) => $stocks
                ->where('business_id', $business->id)
                ->where('branch_id', $selectedBranch)], 'quantity')
            ->orderByDesc('current_stock')
            ->orderBy('name')
            ->get();
        $activeCheckIns = \App\Models\CheckIn::with(['guest', 'room'])
            ->where('business_id', $business->id)
            ->where('status', 'checked_in')
            ->get();
        return view('tenant.service-requests.create', compact('branches', 'services', 'customers', 'products', 'activeCheckIns', 'selectedBranch'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        \App\Models\Service::ensureCostColumns();

        $business = auth()->user()->business;

        // Normalize service_id & customer_id if passed as string 'null' or 'guest_X'
        if ($request->get('service_id') === 'null' || $request->get('service_id') === '') {
            $request->merge(['service_id' => null]);
        }

        if (is_string($request->get('customer_id')) && str_starts_with($request->get('customer_id'), 'guest_')) {
            $guestId = (int) str_replace('guest_', '', $request->get('customer_id'));
            $request->merge([
                'guest_id' => $guestId,
                'customer_id' => null,
            ]);
        }

        // If Guest ID is selected instead of customer, auto-find or create customer
        if ($request->filled('guest_id') && !$request->filled('customer_id')) {
            $guest = \App\Models\Guest::find($request->guest_id);
            if ($guest) {
                $customer = \App\Models\Customer::firstOrCreate(
                    ['business_id' => $business->id, 'phone' => $guest->phone ?? ('GUEST-' . $guest->id)],
                    ['name' => $guest->full_name, 'email' => $guest->email]
                );
                $request->merge(['customer_id' => $customer->id]);
            }
        }

        // Handle Food / Product selection
        if ($request->filled('product_id')) {
            $product = \App\Models\Product::find($request->product_id);
            if ($product) {
                $foodDesc = "Food/Item: " . $product->name;
                $sellingPrice = (float) ($product->sell_price ?? $product->price ?? 0);
                $request->merge([
                    'problem' => $request->filled('problem') ? ($foodDesc . " - " . $request->problem) : $foodDesc,
                ]);
                if (!$request->filled('service_price') || (float)$request->service_price == 0) {
                    $request->merge(['service_price' => $sellingPrice]);
                }
            }
        }

        // Fallback service if not specified
        if (!$request->filled('service_id')) {
            $defaultServiceName = $request->filled('product_id')
                ? 'Food & Room Service Order'
                : 'General Service';
            $defaultCategory = \App\Models\ServiceCategory::firstOrCreate(
                ['business_id' => $business->id, 'name' => 'General Services'],
                ['slug' => Str::slug('General Services') . '-' . $business->id]
            );
            $defaultService = \App\Models\Service::firstOrCreate(
                ['business_id' => $business->id, 'name' => $defaultServiceName],
                [
                    'service_category_id' => $defaultCategory->id,
                    'slug' => Str::slug($defaultServiceName) . '-' . $business->id,
                    'price' => 0,
                    'cost' => 0,
                    'status' => 1
                ]
            );
            $request->merge(['service_id' => $defaultService->id]);
        }

        $selectedService = $request->filled('service_id') ? \App\Models\Service::find($request->service_id) : null;

        if (!$request->filled('service_price') && $selectedService) {
            $request->merge([
                'service_price' => (float) ($selectedService->price ?? $selectedService->cost ?? 0),
            ]);
        }

        if (!$request->filled('labour_cost') && $selectedService) {
            $request->merge([
                'labour_cost' => (float) ($selectedService->cost ?? 0),
            ]);
        }

        if ($request->has('service_price') && $selectedService) {
            $basePrice = (float) ($selectedService->price ?? $selectedService->cost ?? 0);
            if ($basePrice > 0) {
                $calculatedMultiplier = round((float)$request->service_price / $basePrice, 4);
                $request->merge([
                    'complexity_multiplier' => $calculatedMultiplier
                ]);
            } else {
                $request->merge([
                    'complexity_multiplier' => 1.0
                ]);
            }
        } elseif (!$request->filled('complexity_multiplier')) {
            $request->merge(['complexity_multiplier' => 1.0]);
        }

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'nullable|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            'priority' => 'required|in:low,medium,high,urgent',
            'problem' => 'nullable|string',
            'status' => 'required|in:pending,in_progress,completed,cancelled',
            'requested_date' => 'required|date',
            'complexity_multiplier' => 'required|numeric|min:0',
            'service_price' => 'nullable|numeric|min:0',
            'labour_cost' => 'nullable|numeric|min:0',
            'technician_id' => 'nullable|exists:users,id',
            'external_materials' => 'nullable|array|max:100',
            'external_materials.*.name' => 'required|string|max:150',
            'external_materials.*.source' => 'required|in:external,customer',
            'external_materials.*.quantity' => 'required|numeric|min:0.01|max:1000000',
            'external_materials.*.unit_price' => 'required|numeric|min:0|max:1000000000',
            'items_used' => 'nullable|array',
            'items_used.*.product_id' => 'nullable|exists:products,id',
            'items_used.*.unit_id' => 'nullable|integer',
            'items_used.*.material_id' => 'nullable|integer',
            'items_used.*.quantity' => 'nullable|numeric|min:0.001',
            'items_used.*.unit_cost' => 'nullable|numeric|min:0',
            'items_used.*.unit_price' => 'nullable|numeric|min:0',
            'items_used.*.is_billable' => 'nullable',
        ]);

        $validated['business_id'] = $business->id;
        $validated['branch_id'] = session('branch_id', auth()->user()->branch_id ?? ($business->branches->where('is_main', true)->first()->id ?? ($business->branches->first()->id ?? null)));
        $validated['request_number'] = 'REQ-' . strtoupper(Str::random(8));

        $itemsUsed = $validated['items_used'] ?? [];
        unset($validated['items_used']);

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $itemsUsed, $request) {
            $serviceRequest = ServiceRequest::create($validated);

            if ($request->filled('technician_id')) {
                $serviceRequest->technicians()->sync([$request->technician_id]);
            }

            if (!empty($itemsUsed)) {
                $this->syncItemsUsed($serviceRequest, $itemsUsed);
                $serviceRequest->load('products');
            }

            if ($serviceRequest->status === 'completed') {
                $serviceRequest->createSaleFromRequest();
            }

            // Post to Guest Folio & Reduce Stock if status is completed
            $this->handleCompletionEvents($serviceRequest, $request->input('product_id'));

        });

        return redirect()->route('tenant.service-requests.index')
            ->with('success', 'Service request created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(ServiceRequest $service_request)
    {
        \App\Models\Service::ensureCostColumns();

        $business = auth()->user()->business;
        abort_if($service_request->business_id !== $business->id, 403);

        $service_request->load(['service', 'customer', 'branch', 'technicians', 'tools', 'products', 'sales.payments']);
        $service_request->load(['products.stocks' => fn ($query) => $query->where('branch_id', $service_request->branch_id)]);
        $canRecordLabourPayments = app(\App\Services\Tenant\ServiceRequestLabourPaymentService::class)
            ->canRecord(auth()->user(), $service_request);
        if ($canRecordLabourPayments) {
            $service_request->load(['labourPayments' => fn ($query) => $query->with('staff')->orderByDesc('expense_date')->orderByDesc('id')]);
        }
        return view('tenant.service-requests.show', compact('service_request', 'canRecordLabourPayments'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function unlock(ServiceRequest $service_request)
    {
        $service_request->unlockForOwner();

        return redirect()->route('tenant.service-requests.edit', $service_request)
            ->with('success', __('service_request_show.unlocked_notice'));
    }

    public function edit(ServiceRequest $service_request)
    {
        $business = auth()->user()->business;
        abort_if($service_request->business_id !== $business->id, 403);
        $service_request->ensureEditable(true);
        \App\Models\Service::ensureCostColumns();

        $service_request->load(['service', 'customer', 'branch', 'tools', 'products', 'sales']);
        $branches = $business->branches;
        $services = $business->services;
        $customers = $business->customers;
        $products = \App\Models\Product::where('business_id', $business->id)->where('is_service', false)->with(['unit', 'purchaseUnit'])->get();

        return view('tenant.service-requests.edit', compact('service_request', 'branches', 'services', 'customers', 'products'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ServiceRequest $service_request)
    {
        $business = auth()->user()->business;
        abort_if($service_request->business_id !== $business->id, 403);
        $service_request->ensureEditable(true);
        \App\Models\Service::ensureCostColumns();

        if ($request->has('service_price') && $request->filled('service_id')) {
            $service = \App\Models\Service::find($request->service_id);
            $basePrice = $service ? ($service->price ?? $service->cost ?? 0) : 0;
            if ($basePrice > 0) {
                $calculatedMultiplier = round((float)$request->service_price / $basePrice, 4);
                $request->merge([
                    'complexity_multiplier' => $calculatedMultiplier
                ]);
            } else {
                $request->merge([
                    'complexity_multiplier' => 1.0
                ]);
            }
        } elseif (!$request->filled('complexity_multiplier')) {
            $request->merge(['complexity_multiplier' => $service_request->complexity_multiplier ?? 1.0]);
        }

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'nullable|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            'priority' => 'required|in:low,medium,high,urgent',
            'problem' => 'nullable|string',
            'problem_description' => 'nullable|string',
            'diagnosis' => 'nullable|string',
            'customer_notes' => 'nullable|string',
            'internal_notes' => 'nullable|string',
            'technician_notes' => 'nullable|string',
            'status' => $service_request->isCompleted() ? 'required|in:completed' : 'required|in:pending,in_progress,completed,cancelled',
            'requested_date' => 'required|date',
            'tools' => 'nullable|array',
            'tools.*.id' => 'required|exists:branch_tools,id',
            'tools.*.return_condition' => 'nullable|string|in:good,damaged,lost',
            'tools.*.actual_quantity_used' => 'nullable|integer|min:0',
            'complexity_multiplier' => 'required|numeric|min:0',
            'service_price' => 'nullable|numeric|min:0',
            'labour_cost' => 'nullable|numeric|min:0',
            'external_materials' => 'nullable|array|max:100',
            'external_materials.*.name' => 'required|string|max:150',
            'external_materials.*.source' => 'required|in:external,customer',
            'external_materials.*.quantity' => 'required|numeric|min:0.01|max:1000000',
            'external_materials.*.unit_price' => 'required|numeric|min:0|max:1000000000',
            'items_used' => 'nullable|array',
            'items_used.*.product_id' => 'nullable|exists:products,id',
            'items_used.*.unit_id' => 'nullable|integer',
            'items_used.*.material_id' => 'nullable|integer',
            'items_used.*.quantity' => 'nullable|numeric|min:0.001',
            'items_used.*.unit_cost' => 'nullable|numeric|min:0',
            'items_used.*.unit_price' => 'nullable|numeric|min:0',
            'items_used.*.is_billable' => 'nullable',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => [\Illuminate\Validation\Rule::requiredIf((float) $request->input('paid_amount', 0) > 0), 'nullable', 'in:cash,bank_transfer,card,mobile_money,cheque,other'],
        ]);

        if ($request->boolean('external_materials_present') && $service_request->sales()->exists()) {
            $proposed = new ServiceRequest(['external_materials' => $validated['external_materials'] ?? []]);
            if ($proposed->external_materials !== ($service_request->external_materials ?? [])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'external_materials' => __('external_materials.locked'),
                ]);
            }
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($service_request, $validated, $request) {
                $service_request = $service_request->newQuery()->whereKey($service_request->id)->lockForUpdate()->firstOrFail();
                $service_request->ensureEditable(true);
                $service_request->update([
                    'service_id' => $validated['service_id'],
                    'branch_id' => $validated['branch_id'] ?? $service_request->branch_id,
                    'customer_id' => $validated['customer_id'] ?? null,
                    'priority' => $validated['priority'],
                    'problem' => $validated['problem'] ?? null,
                    'problem_description' => $validated['problem_description'] ?? null,
                    'diagnosis' => $validated['diagnosis'] ?? null,
                    'customer_notes' => $validated['customer_notes'] ?? null,
                    'internal_notes' => $validated['internal_notes'] ?? null,
                    'technician_notes' => $validated['technician_notes'] ?? null,
                    'status' => $validated['status'],
                    'requested_date' => $validated['requested_date'],
                    'complexity_multiplier' => $validated['complexity_multiplier'],
                    'service_price' => $validated['service_price'] ?? $service_request->service_price,
                    'labour_cost' => $validated['labour_cost'] ?? $service_request->labour_cost,
                    'external_materials' => $request->boolean('external_materials_present') ? ($validated['external_materials'] ?? []) : $service_request->external_materials,
                ]);

                if ($request->has('items_used')) {
                    $this->syncItemsUsed($service_request, $validated['items_used'] ?? []);
                    $service_request->load('products');
                }

                if ($service_request->status === 'completed') {
                    $service_request->createSaleFromRequest(
                        $validated['paid_amount'] ?? 0,
                        $validated['payment_method'] ?? 'cash'
                    );
                }

                if ($validated['status'] === 'completed' && !empty($validated['tools'])) {
                    $existingTools = $service_request->tools()->get()->keyBy('id');
                    $syncData = [];

                    foreach ($validated['tools'] as $toolData) {
                        $toolId = $toolData['id'];
                        if (!isset($existingTools[$toolId])) continue;
                        
                        $tool = $existingTools[$toolId];
                        $pivotData = [
                            'quantity_used' => $tool->pivot->quantity_used,
                            'is_returned' => $tool->pivot->is_returned,
                            'return_condition' => $tool->pivot->return_condition,
                        ];

                        if ($tool->isConsumable()) {
                            // Only adjust if not already returned
                            if (!$tool->pivot->is_returned && isset($toolData['actual_quantity_used'])) {
                                $actualQty = (int)$toolData['actual_quantity_used'];
                                $diff = $actualQty - $tool->pivot->quantity_used;
                                
                                if ($diff > 0) {
                                    if ($tool->stock_quantity < $diff) {
                                        throw \Illuminate\Validation\ValidationException::withMessages([
                                            'tools' => ["Not enough stock for consumable tool: {$tool->name}. Needs {$diff} more, but only {$tool->stock_quantity} available."]
                                        ]);
                                    }
                                    $tool->stock_movement_source = 'service_request';
                                    $tool->stock_movement_note = "Additional use in Service Request #{$service_request->request_number}";
                                    $tool->decrement('stock_quantity', $diff);
                                } elseif ($diff < 0) {
                                    $tool->stock_movement_source = 'service_request';
                                    $tool->stock_movement_note = "Returned unused in Service Request #{$service_request->request_number}";
                                    $tool->increment('stock_quantity', abs($diff));
                                }
                                
                                $pivotData['quantity_used'] = $actualQty;
                                $pivotData['is_returned'] = true;
                            }
                        } else {
                            // Non-consumable
                            if (!$tool->pivot->is_returned && isset($toolData['return_condition'])) {
                                $condition = $toolData['return_condition'];
                                $pivotData['return_condition'] = $condition;
                                $pivotData['is_returned'] = true;
                                
                                $tool->update(['condition' => $condition]);
                            }
                        }
                        
                        $syncData[$toolId] = $pivotData;
                    }

                    if (!empty($syncData)) {
                        $service_request->tools()->syncWithoutDetaching($syncData);
                    }
                }

                // Post to Guest Folio & Reduce Stock if status is completed
                $this->handleCompletionEvents($service_request, request('product_id'));
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        $service_request->lockAfterEditing();

        return redirect()->route('tenant.service-requests.index')
            ->with('success', 'Service request updated successfully.');
    }

    /**
     * Sync products/items used in a service request into service_request_products.
     */
    protected function syncItemsUsed(ServiceRequest $serviceRequest, array $itemsUsed): void
    {
        $existing = \Illuminate\Support\Facades\DB::table('service_request_products')
            ->where('service_request_id', $serviceRequest->id)->lockForUpdate()->get();
        $records = [];
        foreach ($itemsUsed as $index => $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            if (!$productId) continue;
            $product = \App\Models\Product::where('business_id', $serviceRequest->business_id)
                ->with(['unit', 'purchaseUnit'])->findOrFail($productId);
            $previous = isset($row['material_id']) ? $existing->firstWhere('id', (int) $row['material_id']) : null;
            if (!$previous) {
                $previous = $existing->first(fn ($old) => (int) $old->product_id === $productId
                    && (int) ($old->input_unit_id ?? $product->unit_id) === (int) ($row['unit_id'] ?? $product->unit_id));
            }
            $normalized = app(\App\Services\Tenant\ServiceRequestProductUnits::class)
                ->normalize($product, $row, "items_used.$index", $previous);
            if ($previous && $previous->stock_deducted && ((int) $previous->product_id !== $productId
                || abs((float) $previous->quantity - $normalized['quantity']) > 0.0000001)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "items_used.$index.quantity" => __('request_materials.deducted'),
                ]);
            }
            if ($previous) $existing = $existing->reject(fn ($old) => $old->id === $previous->id)->values();
            $records[] = array_merge($normalized, [
                'business_id' => $serviceRequest->business_id,
                'service_request_id' => $serviceRequest->id,
                'product_id' => $productId,
                'branch_id' => $serviceRequest->branch_id,
                'is_billable' => !empty($row['is_billable']),
                'usage_status' => 'used',
                'stock_deducted' => $previous ? (bool) $previous->stock_deducted : false,
                'stock_deducted_at' => $previous->stock_deducted_at ?? null,
                'used_at' => $previous->used_at ?? now(),
                'added_by' => $previous->added_by ?? auth()->id(),
                'created_at' => $previous->created_at ?? now(),
                'updated_at' => now(),
            ]);
        }
        if ($existing->contains(fn ($old) => (bool) $old->stock_deducted)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['items_used' => __('request_materials.deducted')]);
        }
        \Illuminate\Support\Facades\DB::table('service_request_products')->where('service_request_id', $serviceRequest->id)->delete();
        if ($records) \Illuminate\Support\Facades\DB::table('service_request_products')->insert($records);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ServiceRequest $service_request)
    {
        abort_unless(auth()->user()->isBusinessOwner(), 403);
        $business = auth()->user()->business;
        abort_if($service_request->business_id !== $business->id, 403);
        \Illuminate\Support\Facades\DB::transaction(function () use ($service_request) {
            $locked = $service_request->newQuery()->whereKey($service_request->id)->lockForUpdate()->firstOrFail();
            $locked->delete();
        });

        return redirect()->route('tenant.service-requests.index')
            ->with('success', 'Service request deleted successfully.');
    }

    /**
     * Get technicians and tools data for dispatching.
     */
    public function getDispatchData(ServiceRequest $service_request)
    {
        $business = auth()->user()->business;
        abort_if($service_request->business_id !== $business->id, 403);
        $service_request->ensureEditable();

        // Fetch technicians for the tenant business
        $technicians = \App\Models\User::where('business_id', $business->id)
            ->where('role', 'technician')
            ->where('status', 'active')
            ->get(['id', 'name', 'email']);

        // Fetch tools for the request's branch
        $tools = \App\Models\BranchTool::where('business_id', $business->id)
            ->where('branch_id', $service_request->branch_id)
            ->get(['id', 'name', 'code', 'type', 'stock_quantity', 'unit']);

        // Fetch currently assigned technicians
        $assignedTechnicians = $service_request->technicians()->pluck('users.id')->toArray();

        // Fetch currently assigned tools with pivot data
        $assignedTools = $service_request->tools()->get()->map(function($tool) {
            return [
                'branch_tool_id' => $tool->id,
                'quantity_used' => $tool->pivot->quantity_used,
            ];
        });

        return response()->json([
            'technicians' => $technicians,
            'tools' => $tools,
            'assigned_technicians' => $assignedTechnicians,
            'assigned_tools' => $assignedTools,
            'target_date' => $service_request->target_date ? $service_request->target_date->format('Y-m-d') : null,
        ]);
    }

    /**
     * Dispatch the service request by assigning technicians and tools.
     */
    public function dispatch(Request $request, ServiceRequest $service_request)
    {
        $business = auth()->user()->business;
        abort_if($service_request->business_id !== $business->id, 403);
        $service_request->ensureEditable();

        $validated = $request->validate([
            'target_date' => 'required|date|after_or_equal:today',
            'technicians' => 'required|array',
            'technicians.*' => 'exists:users,id',
            'tools' => 'nullable|array',
            'tools.*.branch_tool_id' => 'required|exists:branch_tools,id',
            'tools.*.quantity_used' => 'required|integer|min:1',
        ]);

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($service_request, $validated) {
                $service_request = $service_request->newQuery()->whereKey($service_request->id)->lockForUpdate()->firstOrFail();
                $service_request->ensureEditable();
                // 1. Sync technicians
                $service_request->technicians()->sync($validated['technicians']);

                // 2. Adjust stock for consumable tools and sync tools
                $newToolsData = [];
                $incomingTools = $validated['tools'] ?? [];
                
                // Get currently assigned tools to calculate stock differences
                $oldTools = $service_request->tools()->get()->keyBy('id');

                // Set of tool IDs to process for removals
                $processedToolIds = [];

                foreach ($incomingTools as $incomingTool) {
                    $toolId = $incomingTool['branch_tool_id'];
                    $newQty = (int)$incomingTool['quantity_used'];
                    $tool = \App\Models\BranchTool::findOrFail($toolId);

                    if ($tool->isConsumable()) {
                        $oldQty = isset($oldTools[$toolId]) ? (int)$oldTools[$toolId]->pivot->quantity_used : 0;
                        $diff = $newQty - $oldQty;

                        if ($diff > 0) {
                            // Check if enough stock is available
                            if ($tool->stock_quantity < $diff) {
                                throw \Illuminate\Validation\ValidationException::withMessages([
                                    'tools' => ["Not enough stock for tool: {$tool->name}. Available: {$tool->stock_quantity}"],
                                ]);
                            }
                            $tool->stock_movement_source = 'service_request';
                            $tool->stock_movement_note = "Allocated to Service Request #{$service_request->request_number}";
                            $tool->decrement('stock_quantity', $diff);
                        } elseif ($diff < 0) {
                            // Return excess stock
                            $tool->stock_movement_source = 'service_request';
                            $tool->stock_movement_note = "Returned from Service Request #{$service_request->request_number}";
                            $tool->increment('stock_quantity', abs($diff));
                        }
                    }

                    $newToolsData[$toolId] = [
                        'quantity_used' => $newQty,
                        'is_returned' => false,
                    ];
                    $processedToolIds[] = $toolId;
                }

                // Return stock for any consumable tool that was completely removed
                foreach ($oldTools as $oldToolId => $oldTool) {
                    if (!in_array($oldToolId, $processedToolIds) && $oldTool->isConsumable()) {
                        $oldQty = (int)$oldTool->pivot->quantity_used;
                        $oldTool->stock_movement_source = 'service_request';
                        $oldTool->stock_movement_note = "Returned/Unassigned from Service Request #{$service_request->request_number}";
                        $oldTool->increment('stock_quantity', $oldQty);
                    }
                }

                // Sync all tools in pivot table
                $service_request->tools()->sync($newToolsData);

                // 3. Update ServiceRequest status to 'in_progress' and set target_date
                $service_request->update([
                    'status' => 'in_progress',
                    'target_date' => $validated['target_date'],
                ]);
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => $e->errors(),
                ], 422);
            }
            throw $e;
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Service request dispatched/assigned successfully.',
            ]);
        }

        return redirect()->route('tenant.service-requests.index')
            ->with('success', 'Service request dispatched/assigned successfully.');
    }

    public function recordLabourPayment(Request $request, ServiceRequest $service_request)
    {
        $service = app(\App\Services\Tenant\ServiceRequestLabourPaymentService::class);
        abort_unless($service->canRecord(auth()->user(), $service_request), 403);
        $service_request->ensureEditable();
        $validated = $request->validate([
            'staff_id' => 'required|integer',
            'amount' => 'required|numeric|min:0.01|max:9999999999999.99|decimal:0,2',
            'expense_date' => 'required|date_format:Y-m-d',
            'note' => 'nullable|string|max:2000',
            'payment_token' => 'required|uuid',
        ]);
        $service->record(auth()->user(), $service_request, $validated);
        return redirect()->route('tenant.service-requests.show', $service_request)
            ->with('success', __('labour_payments.saved'));
    }

    public function updateMaterial(Request $request, ServiceRequest $service_request, int $material)
    {
        abort_if($service_request->business_id !== auth()->user()->business_id, 403);
        $service_request->ensureEditable();
        $validated = $request->validate([
            'quantity' => 'required|numeric|min:0|decimal:0,3',
            'buy_outside' => 'sometimes|boolean',
            'outside_price' => 'required|numeric|min:0|max:1000000000',
        ]);
        app(\App\Services\Tenant\ServiceRequestMaterialService::class)->update(
            $service_request, $material, (float) $validated['quantity'],
            $request->boolean('buy_outside'), (float) $validated['outside_price']
        );
        return redirect()->route('tenant.service-requests.show', $service_request)
            ->with('success', __('request_materials.saved'));
    }

    /**
     * Show the payment form for a completed service request.
     */
    public function showPaymentForm(ServiceRequest $service_request)
    {
        $business = auth()->user()->business;

        if ($service_request->business_id !== $business->id) {
            abort(403);
        }

        $accountingAccess = app(\App\Services\Tenant\Accounting\AccountingAccess::class);
        $isEnterprise = $accountingAccess->availableTo(auth()->user());

        return view('tenant.service-requests.payment', compact('service_request', 'isEnterprise'));
    }

    /**
     * Record payment for a completed service request.
     */
    public function recordPayment(Request $request, ServiceRequest $service_request)
    {
        $business = auth()->user()->business;

        if ($service_request->business_id !== $business->id) {
            abort(403);
        }

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => ['required', 'string', \Illuminate\Validation\Rule::in(
                app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo(auth()->user())
                    ? ['cash', 'bank_transfer', 'mobile_money']
                    : ['cash', 'bank_transfer', 'card', 'mobile_money', 'cheque', 'other']
            )],
        ]);

        $amount = (float) $request->input('amount');
        $method = $request->input('method');

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($amount, $method, $service_request) {
                ServiceRequest::query()->whereKey($service_request->id)->lockForUpdate()->firstOrFail();
                $sales = $service_request->sales()->where('due_amount', '>', 0)->orderBy('id')->lockForUpdate()->get();

                if ($sales->isEmpty() && $service_request->sales()->doesntExist()) {
                    $service_request->createSaleFromRequest();
                    $sales = $service_request->sales()->where('due_amount', '>', 0)->orderBy('id')->lockForUpdate()->get();
                }

                if ($sales->isEmpty()) {
                    throw new \RuntimeException('Hakuna deni lililobaki au mauzo hayajapatikana kwa kazi hii.');
                }

                $totalDue = $sales->sum('due_amount');
                if ($amount > $totalDue) {
                    throw new \RuntimeException('Kiasi cha malipo hakiwezi kuzidi deni lililobaki (' . number_format($totalDue, 2) . ').');
                }

                $remainingAmount = $amount;
                $saleService = app(\App\Services\StockFlowKP\SaleService::class);

                foreach ($sales as $sale) {
                    if ($remainingAmount <= 0) {
                        break;
                    }

                    $payAmount = min($remainingAmount, (float) $sale->due_amount);
                    if ($payAmount > 0) {
                        $saleService->recordPayment($sale, [
                            'amount' => $payAmount,
                            'method' => $method,
                            'paid_at' => now(),
                            'note' => 'Payment recorded via Service Request #' . $service_request->request_number,
                        ]);
                        $remainingAmount -= $payAmount;
                    }
                }
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['amount' => 'Imeshindwa kurekodi malipo: ' . $e->getMessage()]);
        }

        return redirect()->back()->with('success', 'Payment recorded successfully.');
    }

    /**
     * Generate an invoice PDF for a completed service request.
     */
    public function generateInvoice(ServiceRequest $service_request)
    {
        $business = auth()->user()->business;
        abort_if($service_request->business_id !== $business->id, 403);
        abort_if($service_request->status !== 'completed', 400, 'Only completed service requests can have an invoice.');

        $service_request->load(['customer', 'service', 'tools', 'technicians', 'branch', 'products']);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('tenant.reports.exports.service_request_invoice_pdf', compact('service_request', 'business'));
        
        return $pdf->download('Invoice_' . $service_request->request_number . '.pdf');
    }

    /**
     * Show the dedicated dispatch form page.
     */
    public function showDispatchForm(ServiceRequest $service_request)
    {
        $business = auth()->user()->business;
        abort_if($service_request->business_id !== $business->id, 403);
        $service_request->ensureEditable();

        $technicians = \App\Models\User::where('business_id', $business->id)
            ->where('role', 'technician')
            ->where('status', 'active')
            ->with(['assignedServiceRequests' => function($q) {
                $q->whereIn('status', ['pending', 'in_progress']);
            }])
            ->get();

        $tools = \App\Models\BranchTool::where('business_id', $business->id)
            ->where('branch_id', $service_request->branch_id)
            ->get();

        $assignedTechnicians = $service_request->technicians()->pluck('users.id')->toArray();
        $assignedTools = $service_request->tools()->get()->keyBy('id');

        return view('tenant.service-requests.dispatch', compact(
            'service_request',
            'technicians',
            'tools',
            'assignedTechnicians',
            'assignedTools'
        ));
    }

    /**
     * Handle Folio posting and stock reduction when a service/food request is completed.
     */
    protected function handleCompletionEvents(ServiceRequest $serviceRequest, ?int $selectedProductId = null)
    {
        if ($serviceRequest->status !== 'completed') {
            return;
        }

        $businessId = $serviceRequest->business_id;
        $branchId = $serviceRequest->branch_id;

        try {
            $folio = null;

            if ($serviceRequest->customer_id) {
                $customer = \App\Models\Customer::find($serviceRequest->customer_id);
                if ($customer) {
                    $folio = \App\Models\GuestFolio::where('business_id', $businessId)
                        ->where('status', \App\Models\GuestFolio::STATUS_OPEN)
                        ->whereHas('guest', function($gQ) use ($customer) {
                            $gQ->where('phone', $customer->phone)
                               ->orWhere('email', $customer->email)
                               ->orWhere('full_name', $customer->name);
                        })
                        ->first();
                }
            }

            if (!$folio && request()->filled('guest_id')) {
                $folio = \App\Models\GuestFolio::where('business_id', $businessId)
                    ->where('guest_id', request('guest_id'))
                    ->where('status', \App\Models\GuestFolio::STATUS_OPEN)
                    ->first();
            }

            if ($folio) {
                // Calculate Charge Amount accurately using product selling price or service price
                $chargeAmount = 0.0;

                if (request()->filled('service_price') && (float)request('service_price') > 0) {
                    $chargeAmount = (float) request('service_price');
                } elseif ($serviceRequest->total_sales_amount > 0) {
                    $chargeAmount = (float) $serviceRequest->total_sales_amount;
                } else {
                    $productId = $selectedProductId ?? request('product_id');
                    if ($productId) {
                        $prod = \App\Models\Product::find($productId);
                        if ($prod) {
                            $chargeAmount = (float) ($prod->sell_price ?? $prod->price ?? 0);
                        }
                    }

                    if ($chargeAmount <= 0 && $serviceRequest->relationLoaded('products') && $serviceRequest->products->isNotEmpty()) {
                        $chargeAmount = (float) $serviceRequest->products->sum(function($p) {
                            return ($p->pivot->unit_price ?? $p->sell_price ?? $p->price ?? 0) * ($p->pivot->quantity ?? 1);
                        });
                    }

                    if ($chargeAmount <= 0 && $serviceRequest->service) {
                        $basePrice = (float) ($serviceRequest->service->price ?? $serviceRequest->service->cost ?? 0);
                        $multiplier = (float) ($serviceRequest->complexity_multiplier ?? 1.0);
                        $chargeAmount = $basePrice * $multiplier;
                    }
                }

                $existingItem = \App\Models\GuestFolioItem::where('guest_folio_id', $folio->id)
                    ->where('source_type', get_class($serviceRequest))
                    ->where('source_id', $serviceRequest->id)
                    ->first();

                if ($existingItem) {
                    if ($existingItem->unit_price == 0 || $existingItem->total_amount == 0) {
                        $existingItem->update([
                            'unit_price' => $chargeAmount,
                            'total_amount' => $chargeAmount,
                        ]);
                        app(\App\Services\GuestFolioPostingService::class)->recalculateFolio($folio);
                    }
                } else {
                    $postingService = app(\App\Services\GuestFolioPostingService::class);
                    $postingService->postCharge($folio, [
                        'category' => \App\Models\GuestFolioItem::CATEGORY_ROOM_SERVICE,
                        'description' => "Food / Room Service (#{$serviceRequest->request_number}): " . ($serviceRequest->problem ?? $serviceRequest->service?->name ?? 'Order'),
                        'quantity' => 1,
                        'unit_price' => $chargeAmount,
                        'total_amount' => $chargeAmount,
                        'service_date' => now()->toDateString(),
                        'source_type' => get_class($serviceRequest),
                        'source_id' => $serviceRequest->id,
                    ], auth()->id());
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Folio posting error for ServiceRequest #{$serviceRequest->id}: " . $e->getMessage());
        }

        // 2. Reduce Food / Service Material Stock & Record StockMovement
        try {
            $productId = $selectedProductId ?? request('product_id');
            $productsToDeduct = collect();

            // Invoice creation updates material pivots after products may have been loaded.
            $serviceRequest->load('products');

            if ($productId && !$serviceRequest->products->contains('id', (int) $productId)) {
                $prod = \App\Models\Product::where('business_id', $businessId)->find($productId);
                if ($prod) {
                    $productsToDeduct->push(['product' => $prod, 'quantity' => 1, 'pivot_id' => null]);
                }
            }

            if ($serviceRequest->products->isNotEmpty()) {
                foreach ($serviceRequest->products as $p) {
                    if (!($p->pivot->stock_deducted ?? false)) {
                        $productsToDeduct->push([
                            'product' => $p,
                            'quantity' => $p->pivot->quantity ?? 1,
                            'pivot_id' => $p->pivot->id ?? null,
                        ]);
                    }
                }
            }

            if ($productsToDeduct->isEmpty() && $serviceRequest->products->isEmpty() && !empty($serviceRequest->problem)) {
                if (preg_match('/Food\/Item:\s*([^\-]+)/i', $serviceRequest->problem, $matches)) {
                    $pName = trim($matches[1]);
                    $prod = \App\Models\Product::where('business_id', $businessId)
                        ->where('name', $pName)
                        ->first();
                    if ($prod) {
                        $productsToDeduct->push(['product' => $prod, 'quantity' => 1, 'pivot_id' => null]);
                    }
                }
            }

            $stockService = app(\App\Services\StockFlowKP\StockService::class);

            foreach ($productsToDeduct as $item) {
                /** @var \App\Models\Product $product */
                $product = $item['product'];
                $qty = (float) $item['quantity'];
                $pivotId = $item['pivot_id'] ?? null;

                // Legacy food selections have no pivot flag; use their persisted movement.
                if (!$pivotId && \App\Models\StockMovement::where('business_id', $businessId)
                    ->where('branch_id', $branchId)->where('product_id', $product->id)
                    ->where('reference_type', get_class($serviceRequest))
                    ->where('reference_id', $serviceRequest->id)->where('type', 'sale')->exists()) {
                    continue;
                }

                if (!$product->track_inventory) {
                    $product->update(['track_inventory' => true]);
                }

                try {
                    $stockService->reduceStock(
                        product: $product,
                        quantity: $qty,
                        type: 'sale',
                        referenceType: get_class($serviceRequest),
                        referenceId: $serviceRequest->id,
                        note: "Stock deduction for Service Request #{$serviceRequest->request_number}",
                        branchId: $branchId
                    );

                    if ($pivotId) {
                        \Illuminate\Support\Facades\DB::table('service_request_products')
                            ->where('id', $pivotId)
                            ->update([
                                'stock_deducted' => true,
                                'stock_deducted_at' => now(),
                            ]);
                    }
                } catch (\Throwable $err) {
                    \Illuminate\Support\Facades\Log::warning("Stock reduction info for Product #{$product->id}: " . $err->getMessage());
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Stock reduction error for ServiceRequest #{$serviceRequest->id}: " . $e->getMessage());
        }
    }

    /**
     * Update status directly (e.g. from Kitchen Production UI).
     */
    public function updateStatus(Request $request, ServiceRequest $service_request)
    {
        $business = auth()->user()->business;
        abort_if($service_request->business_id !== $business->id, 403);
        $service_request->ensureEditable();

        $validated = $request->validate([
            'status' => 'required|in:pending,in_progress,completed,cancelled',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($service_request, $validated, $request) {
            $service_request = $service_request->newQuery()->whereKey($service_request->id)->lockForUpdate()->firstOrFail();
            $service_request->ensureEditable();
            $service_request->update([
                'status' => $validated['status'],
            ]);

            if ($validated['status'] === 'completed') {
                if ($service_request->sales()->doesntExist()) {
                    $service_request->createSaleFromRequest();
                }
                $this->handleCompletionEvents($service_request, $request->input('product_id'));
            }
        });

        return redirect()->back()->with('success', "Service Request #{$service_request->request_number} status updated to " . ucfirst(str_replace('_', ' ', $validated['status'])) . ".");
    }
}
