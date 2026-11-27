<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupplierController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_suppliers')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $suppliers = Supplier::where('business_id', $business->id)
            ->orderBy('name')
            ->paginate(15);

        return view('tenant.suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_suppliers')) {
            abort(403, 'Unauthorized access.');
        }
        return view('tenant.suppliers.create');
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_suppliers')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ]);

        $validated['business_id'] = $business->id;

        $supplier = Supplier::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'supplier' => $supplier->only(['id', 'name']),
            ], 201);
        }

        return redirect()->route('tenant.suppliers.index')
            ->with('success', __('messages.supplier_created_successfully'));
    }

    public function edit(Supplier $supplier)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_suppliers')) {
            abort(403, 'Unauthorized access.');
        }
        $this->authorizeBusiness($supplier);
        return view('tenant.suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_suppliers')) {
            abort(403, 'Unauthorized access.');
        }
        $this->authorizeBusiness($supplier);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ]);

        $supplier->update($validated);

        return redirect()->route('tenant.suppliers.index')
            ->with('success', __('messages.supplier_updated_successfully'));
    }

    public function destroy(Supplier $supplier)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_suppliers')) {
            abort(403, 'Unauthorized access.');
        }
        $this->authorizeBusiness($supplier);

        // Check if supplier has purchases
        if ($supplier->purchases()->count() > 0) {
            return redirect()->back()
                ->with('error', __('messages.cannot_delete_supplier'));
        }

        $supplier->delete();

        return redirect()->route('tenant.suppliers.index')
            ->with('success', __('messages.supplier_deleted_successfully'));
    }

    public function products(Supplier $supplier)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_suppliers')) {
            abort(403, 'Unauthorized access.');
        }
        $this->authorizeBusiness($supplier);

        $products = \App\Models\Product::whereHas('purchaseItems', function ($query) use ($supplier) {
            $query->whereHas('purchase', function ($q) use ($supplier) {
                $q->where('supplier_id', $supplier->id);
            });
        })->with(['category', 'unit'])->paginate(15);

        return view('tenant.suppliers.products', compact('supplier', 'products'));
    }

    protected function authorizeBusiness(Supplier $supplier)
    {
        if ($supplier->business_id !== Auth::user()->business_id) {
            abort(403, 'Unauthorized action.');
        }
    }
}
