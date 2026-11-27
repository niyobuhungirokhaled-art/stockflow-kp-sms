<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $business = Auth::user()->business;
        $query = Customer::with('branch')->where('business_id', $business->id);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $customers = $query->orderBy('name')->paginate(15);
        $totalCustomers = Customer::where('business_id', $business->id)->count();
        $branches = $business->branches()->where('status', 'active')->get();

        return view('tenant.customers.index', compact('customers', 'totalCustomers', 'branches'));
    }

    public function create()
    {
        $business = Auth::user()->business;
        $branches = $business->branches()->where('status', 'active')->get();
        return view('tenant.customers.create', compact('branches'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        $validated['business_id'] = Auth::user()->business_id;

        Customer::create($validated);

        return redirect()->route('tenant.customers.index')
            ->with('success', __('messages.customer_created_successfully'));
    }

    public function edit(Customer $customer)
    {
        $this->authorizeBusiness($customer);
        $business = Auth::user()->business;
        $branches = $business->branches()->where('status', 'active')->get();
        return view('tenant.customers.edit', compact('customer', 'branches'));
    }

    public function update(Request $request, Customer $customer)
    {
        $this->authorizeBusiness($customer);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        $customer->update($validated);

        return redirect()->route('tenant.customers.index')
            ->with('success', __('messages.customer_updated_successfully'));
    }

    public function destroy(Customer $customer)
    {
        $this->authorizeBusiness($customer);

        // Check if customer has sales
        if ($customer->sales()->count() > 0) {
            return redirect()->back()
                ->with('error', 'Cannot delete customer with existing sale records.');
        }

        $customer->delete();

        return redirect()->route('tenant.customers.index')
            ->with('success', __('messages.customer_deleted_successfully'));
    }

    protected function authorizeBusiness(Customer $customer)
    {
        if ($customer->business_id !== Auth::user()->business_id) {
            abort(403, 'Unauthorized action.');
        }
    }
}
