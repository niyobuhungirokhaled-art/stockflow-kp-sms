<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Service;
use App\Models\ServiceCategory;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $business = auth()->user()->business;
        $services = \App\Models\Service::where('business_id', $business->id)
            ->with(['branch', 'category'])
            ->paginate(10);

        return view('tenant.services.index', compact('services'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $business = auth()->user()->business;
        $branches = $business->branches;
        $categories = ServiceCategory::where('business_id', $business->id)->get();
        $selectedBranch = $request->get('branch_id');

        return view('tenant.services.create', compact('branches', 'categories', 'selectedBranch'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $business = auth()->user()->business;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'service_category_id' => 'required|exists:service_categories,id',
            'branch_id' => 'nullable|exists:branches,id',
            'price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'status' => 'boolean',
        ]);

        $validated['business_id'] = $business->id;
        $validated['slug'] = \Illuminate\Support\Str::slug($validated['name']) . '-' . \Illuminate\Support\Str::random(5);
        $validated['status'] = $request->has('status');
        $validated['created_by'] = auth()->id();

        Service::create($validated);

        return redirect()->route('tenant.services.index')
            ->with('success', 'Service created successfully.');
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
    public function edit(Service $service)
    {
        $business = auth()->user()->business;
        abort_if($service->business_id !== $business->id, 403);

        $branches = $business->branches;
        $categories = ServiceCategory::where('business_id', $business->id)->get();

        return view('tenant.services.edit', compact('service', 'branches', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Service $service)
    {
        $business = auth()->user()->business;
        abort_if($service->business_id !== $business->id, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'service_category_id' => 'required|exists:service_categories,id',
            'branch_id' => 'nullable|exists:branches,id',
            'price' => 'required|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'status' => 'boolean',
        ]);

        $validated['status'] = $request->has('status');

        $service->update($validated);

        return redirect()->route('tenant.services.index')
            ->with('success', 'Service updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Service $service)
    {
        $business = auth()->user()->business;
        abort_if($service->business_id !== $business->id, 403);

        $service->delete();

        return redirect()->route('tenant.services.index')
            ->with('success', 'Service deleted successfully.');
    }
}
