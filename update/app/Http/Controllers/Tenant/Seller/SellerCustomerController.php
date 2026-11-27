<?php

namespace App\Http\Controllers\Tenant\Seller;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;

class SellerCustomerController extends Controller
{

    public function index(Request $request)
    {
        $business = auth()->user()->business;
        $query = Customer::where('business_id', $business->id);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        $customers = $query->latest()->paginate(15);
        $totalCustomers = Customer::where('business_id', $business->id)->count();
        $branches = $business->branches;

        return view('seller.customers.index', compact('customers', 'totalCustomers', 'branches'));
    }


    public function create()
    {
        $branches = auth()->user()->business->branches;
        return view('seller.customers.create', compact('branches'));
    }


    public function store(Request $request)
    {
        $business = auth()->user()->business;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'branch_id' => 'required|exists:branches,id',
            'status' => 'required|in:active,inactive',
        ]);

        $validated['business_id'] = $business->id;

        Customer::create($validated);

        return redirect()->route('seller.customers.index')
            ->with('success', 'Customer added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Customer $customer)
    {
        abort_if($customer->business_id !== auth()->user()->business_id, 403);
        return view('seller.customers.show', compact('customer'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Customer $customer)
    {
        $user = auth()->user();
        abort_if($customer->business_id !== $user->business_id, 403);
        $branches = $user->business->branches;
        return view('seller.customers.edit', compact('customer', 'branches'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Customer $customer)
    {
        abort_if($customer->business_id !== auth()->user()->business_id, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'branch_id' => 'required|exists:branches,id',
            'status' => 'required|in:active,inactive',
        ]);

        $customer->update($validated);

        return redirect()->route('seller.customers.index')
            ->with('success', 'Customer updated successfully.');
    }
}
