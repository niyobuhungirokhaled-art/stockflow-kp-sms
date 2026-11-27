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

        $selectedBranchId = $request->has('branch_id') ? $request->branch_id : session('branch_id');
        if ($selectedBranchId) {
            $query->where('service_records.branch_id', $selectedBranchId);
        } elseif (auth()->user()->branch_id && !auth()->user()->isBusinessOwner()) {
            $query->where('service_records.branch_id', auth()->user()->branch_id);
        }

        $currency = business_setting('currency', 'TZS');

        // Date Range Filtering
        if ($request->filled('start_date')) {
            $query->whereDate('started_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('started_at', '<=', $request->end_date);
        }

        if ($request->filled('month')) {
            $query->whereMonth('started_at', $request->month);
        }

        if ($request->filled('year')) {
            $query->whereYear('started_at', $request->year);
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

        $records = $query->latest('started_at')->paginate(15)->withQueryString();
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
        
        // Load pending and in-progress service requests
        $serviceRequests = \App\Models\ServiceRequest::where('business_id', $business->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->get();

        $selectedBranch = $request->get('branch_id');
        $selectedRequest = null;
        if ($request->filled('service_request_id')) {
            $selectedRequest = \App\Models\ServiceRequest::where('business_id', $business->id)
                ->find($request->service_request_id);
            if ($selectedRequest) {
                $selectedBranch = $selectedRequest->branch_id;
            }
        }

        return view('tenant.service-records.create', compact('branches', 'services', 'customers', 'selectedBranch', 'serviceRequests', 'selectedRequest'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $business = auth()->user()->business;

        $validated = $request->validate([
            'service_request_id' => 'required|exists:service_requests,id',
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'nullable|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            
            // Technical Fields
            'started_at' => 'required|date',
            'completed_at' => 'required|date',
            'before_condition' => 'nullable|string',
            'work_done' => 'required|string',
            'findings' => 'nullable|string',
            'recommendations' => 'nullable|string',
            'after_condition' => 'nullable|string',
            'next_service_date' => 'nullable|date',
            'note' => 'nullable|string',
        ]);

        $validated['business_id'] = $business->id;
        $validated['user_id'] = auth()->id();
        $validated['technician_id'] = auth()->id(); // Assign current user as technician filling it
        $validated['record_no'] = 'SRV-' . strtoupper(\Illuminate\Support\Str::random(8));
        $validated['status'] = 'completed';

        // Calculate actual duration in minutes
        $start = \Carbon\Carbon::parse($validated['started_at']);
        $end = \Carbon\Carbon::parse($validated['completed_at']);
        $validated['actual_duration'] = $start->diffInMinutes($end);

        $serviceRecord = \App\Models\ServiceRecord::create($validated);

        if ($serviceRecord->service_request_id) {
            $req = \App\Models\ServiceRequest::find($serviceRecord->service_request_id);
            if ($req) {
                $req->update([
                    'status' => 'completed',
                    'diagnosis' => $validated['findings'] ?? $req->diagnosis,
                    'technician_notes' => $validated['note'] ?? $req->technician_notes,
                ]);
                $req->createSaleFromRequest();
            }
        }

        return redirect()->route('tenant.service-records.index')
            ->with('success', 'Service record added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(\App\Models\ServiceRecord $service_record)
    {
        $business = auth()->user()->business;
        abort_if($service_record->business_id !== $business->id, 403);
        
        $service_record->load(['service.category', 'customer', 'branch', 'user', 'technician', 'verifier']);

        return view('tenant.service-records.show', compact('service_record'));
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
        
        $serviceRequests = \App\Models\ServiceRequest::where('business_id', $business->id)
            ->where(function($q) use ($service_record) {
                $q->whereIn('status', ['pending', 'in_progress'])
                  ->orWhere('id', $service_record->service_request_id);
            })
            ->get();

        return view('tenant.service-records.edit', compact('service_record', 'branches', 'services', 'customers', 'serviceRequests'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, \App\Models\ServiceRecord $service_record)
    {
        $business = auth()->user()->business;
        abort_if($service_record->business_id !== $business->id, 403);

        $validated = $request->validate([
            'service_request_id' => 'required|exists:service_requests,id',
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'nullable|exists:branches,id',
            'customer_id' => 'nullable|exists:customers,id',
            
            // Technical Fields
            'started_at' => 'required|date',
            'completed_at' => 'required|date',
            'before_condition' => 'nullable|string',
            'work_done' => 'required|string',
            'findings' => 'nullable|string',
            'recommendations' => 'nullable|string',
            'after_condition' => 'nullable|string',
            'next_service_date' => 'nullable|date',
            'note' => 'nullable|string',
        ]);

        // Calculate actual duration in minutes
        $start = \Carbon\Carbon::parse($validated['started_at']);
        $end = \Carbon\Carbon::parse($validated['completed_at']);
        $validated['actual_duration'] = $start->diffInMinutes($end);

        $old_request_id = $service_record->service_request_id;

        $service_record->update($validated);

        if ($service_record->service_request_id) {
            $req = \App\Models\ServiceRequest::find($service_record->service_request_id);
            if ($req) {
                $req->update([
                    'status' => 'completed',
                    'diagnosis' => $validated['findings'] ?? $req->diagnosis,
                    'technician_notes' => $validated['note'] ?? $req->technician_notes,
                ]);
                $req->createSaleFromRequest();
            }
        }

        if ($old_request_id && $old_request_id != $service_record->service_request_id) {
            \App\Models\ServiceRequest::where('id', $old_request_id)
                ->update(['status' => 'pending']);
        }

        return redirect()->route('tenant.service-records.index')
            ->with('success', 'Service record updated successfully.');
    }

    /**
     * Export the service record as a PDF.
     */
    public function exportPdf(\App\Models\ServiceRecord $service_record)
    {
        $business = auth()->user()->business;
        abort_if($service_record->business_id !== $business->id, 403);
        
        $service_record->load(['service.category', 'customer', 'branch', 'user', 'technician', 'verifier']);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('tenant.service-records.pdf', compact('service_record', 'business'));
        
        return $pdf->stream('Service_Record_' . $service_record->record_no . '.pdf');
    }

    /**
     * Verify the specified service record.
     */
    public function verify(\App\Models\ServiceRecord $service_record)
    {
        $business = auth()->user()->business;
        abort_if($service_record->business_id !== $business->id, 403);

        $service_record->markAsVerified(auth()->id());

        return redirect()->back()
            ->with('success', 'Service record verified successfully.');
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
