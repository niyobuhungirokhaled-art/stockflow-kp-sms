<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\LaundryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaundryServiceController extends Controller
{
    public function index(Request $request)
    {
        $business = auth()->user()->business;
        $branchId = auth()->user()->branch_id;

        $query = LaundryService::forBusiness($business->id)
            ->forBranch($branchId);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('service_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('service_type')) {
            $query->where('service_type', $request->service_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $services = $query->orderBy('sort_order')->orderBy('name')->paginate(20)->withQueryString();

        return view('tenant.laundry.services.index', compact('services'));
    }

    public function store(Request $request)
    {
        $business = auth()->user()->business;
        $branchId = auth()->user()->branch_id;

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('laundry_services', 'code')->where('business_id', $business->id),
            ],
            'name' => 'required|string|max:255',
            'service_type' => [
                'required',
                'string',
                Rule::in([
                    LaundryService::TYPE_WASH,
                    LaundryService::TYPE_WASH_IRON,
                    LaundryService::TYPE_IRON_ONLY,
                    LaundryService::TYPE_DRY_CLEAN,
                ]),
            ],
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'express_price' => 'nullable|numeric|min:0',
            'turnaround_minutes' => 'nullable|integer|min:0|max:10080',
            'status' => 'required|string|in:active,inactive',
            'sort_order' => 'nullable|integer|min:0',
            'apply_to_all_branches' => 'nullable|boolean',
        ]);

        LaundryService::create([
            'business_id' => $business->id,
            'branch_id' => !empty($validated['apply_to_all_branches']) ? null : $branchId,
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'service_type' => $validated['service_type'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'express_price' => $validated['express_price'] ?? null,
            'turnaround_minutes' => $validated['turnaround_minutes'] ?? null,
            'status' => $validated['status'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', 'Laundry service created successfully.');
    }

    public function update(Request $request, LaundryService $service)
    {
        $business = auth()->user()->business;

        if ($service->business_id !== $business->id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('laundry_services', 'code')
                    ->where('business_id', $business->id)
                    ->ignore($service->id),
            ],
            'name' => 'required|string|max:255',
            'service_type' => [
                'required',
                'string',
                Rule::in([
                    LaundryService::TYPE_WASH,
                    LaundryService::TYPE_WASH_IRON,
                    LaundryService::TYPE_IRON_ONLY,
                    LaundryService::TYPE_DRY_CLEAN,
                ]),
            ],
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'express_price' => 'nullable|numeric|min:0',
            'turnaround_minutes' => 'nullable|integer|min:0|max:10080',
            'status' => 'required|string|in:active,inactive',
            'sort_order' => 'nullable|integer|min:0',
            'apply_to_all_branches' => 'nullable|boolean',
        ]);

        $service->update([
            'branch_id' => !empty($validated['apply_to_all_branches']) ? null : ($service->branch_id ?? auth()->user()->branch_id),
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'service_type' => $validated['service_type'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'express_price' => $validated['express_price'] ?? null,
            'turnaround_minutes' => $validated['turnaround_minutes'] ?? null,
            'status' => $validated['status'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', 'Laundry service updated successfully.');
    }

    public function destroy(LaundryService $service)
    {
        if ($service->business_id !== auth()->user()->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $service->delete();

        return redirect()->back()->with('success', 'Laundry service removed successfully.');
    }
}
