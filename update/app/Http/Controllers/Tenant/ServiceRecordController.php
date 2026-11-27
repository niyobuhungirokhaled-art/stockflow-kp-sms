<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ServiceRecordController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $business = auth()->user()->business;
        $query = \App\Models\ServiceRecord::where('service_records.business_id', $business->id)
            ->with(['service.category', 'customer', 'branch', 'user']);

        $currency = business_setting('currency', 'TZS');

        // Date Range Filtering
        if ($request->filled('start_date')) {
            $query->whereDate('service_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('service_date', '<=', $request->end_date);
        }

        if ($request->filled('month')) {
            $query->whereMonth('service_date', $request->month);
        }

        if ($request->filled('year')) {
            $query->whereYear('service_date', $request->year);
        }

        // Service & Category Filtering
        if ($request->filled('service_name')) {
            $query->whereHas('service', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->service_name . '%');
            });
        }

        if ($request->filled('category_id')) {
            $query->whereHas('service', function ($q) use ($request) {
                $q->where('service_category_id', $request->category_id);
            });
        }

        $records = $query->latest('service_date')->paginate(15)->withQueryString();
        $categories = \App\Models\ServiceCategory::where('business_id', $business->id)->get();

        return view('tenant.service-records.index', compact('records', 'categories', 'currency'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $business = auth()->user()->business;
        $branches = $business->branches;
        $services = \App\Models\Service::where('business_id', $business->id)->where('status', 1)->get();
        $customers = \App\Models\Customer::where('business_id', $business->id)->get();
        $selectedBranch = $request->get('branch_id');

        return view('tenant.service-records.create', compact('branches', 'services', 'customers', 'selectedBranch'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $business = auth()->user()->business;

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'nullable|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            'service_date' => 'required|date',
            'qty' => 'required|numeric|min:0.01',
            'unit_price' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_status' => 'required|in:pending,partial,paid',
            'note' => 'nullable|string',
        ]);

        $total = ($validated['qty'] * $validated['unit_price']) - ($validated['discount'] ?? 0) + ($validated['tax'] ?? 0);
        $due_amount = max(0, $total - $validated['paid_amount']);

        $validated['business_id'] = $business->id;
        $validated['user_id'] = auth()->id();
        $validated['total'] = $total;
        $validated['due_amount'] = $due_amount;
        $validated['record_no'] = 'SRV-' . strtoupper(\Illuminate\Support\Str::random(8));
        $validated['status'] = 'completed';

        \App\Models\ServiceRecord::create($validated);

        return redirect()->route('tenant.service-records.index')
            ->with('success', 'Service record added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(\App\Models\ServiceRecord $service_record)
    {
        $business = auth()->user()->business;
        abort_if($service_record->business_id !== $business->id, 403);

        $branches = $business->branches;
        $services = \App\Models\Service::where('business_id', $business->id)->where('status', 1)->get();
        $customers = \App\Models\Customer::where('business_id', $business->id)->get();

        return view('tenant.service-records.edit', compact('service_record', 'branches', 'services', 'customers'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, \App\Models\ServiceRecord $service_record)
    {
        $business = auth()->user()->business;
        abort_if($service_record->business_id !== $business->id, 403);

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'nullable|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            'service_date' => 'required|date',
            'qty' => 'required|numeric|min:0.01',
            'unit_price' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_status' => 'required|in:pending,partial,paid',
            'note' => 'nullable|string',
        ]);

        $total = ($validated['qty'] * $validated['unit_price']) - ($validated['discount'] ?? 0) + ($validated['tax'] ?? 0);
        $due_amount = max(0, $total - $validated['paid_amount']);

        $validated['total'] = $total;
        $validated['due_amount'] = $due_amount;

        $service_record->update($validated);

        return redirect()->route('tenant.service-records.index')
            ->with('success', 'Service record updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(\App\Models\ServiceRecord $service_record)
    {
        $business = auth()->user()->business;
        abort_if($service_record->business_id !== $business->id, 403);

        $service_record->delete();

        return redirect()->route('tenant.service-records.index')
            ->with('success', 'Service record deleted successfully.');
    }
}
