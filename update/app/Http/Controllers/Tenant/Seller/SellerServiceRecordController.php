<?php

namespace App\Http\Controllers\Tenant\Seller;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ServiceRecord;
use App\Models\Service;
use App\Models\Customer;
use Illuminate\Support\Str;

class SellerServiceRecordController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth()->user();
        $business = $user->business;

        $query = ServiceRecord::where('business_id', $business->id)
            ->with(['service', 'customer', 'branch']);

        if ($user->isSeller()) {
            $query->where('user_id', $user->id);
        }

        $records = $query->latest()->paginate(10);

        return view('seller.service-records.index', compact('records'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branches = $business->branches;
        $services = Service::where('business_id', $business->id)->where('status', 1)->get();
        $customers = Customer::where('business_id', $business->id)->get();
        $selectedBranch = $user->branch_id ?? $request->get('branch_id');

        return view('seller.service-records.create', compact('branches', 'services', 'customers', 'selectedBranch'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'branch_id' => 'required|exists:branches,id',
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
        $validated['user_id'] = $user->id;
        $validated['total'] = $total;
        $validated['due_amount'] = $due_amount;
        $validated['record_no'] = 'SRV-' . strtoupper(Str::random(8));
        $validated['status'] = 'completed';

        ServiceRecord::create($validated);

        return redirect()->route('seller.service-records.index')
            ->with('success', 'Service record added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(ServiceRecord $service_record)
    {
        $user = auth()->user();
        abort_if($service_record->business_id !== $user->business_id, 403);
        if ($user->isSeller()) {
            abort_if($service_record->user_id !== $user->id, 403);
        }

        $service_record->load(['service', 'customer', 'branch']);
        return view('seller.service-records.show', compact('service_record'));
    }
}
