<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ServiceCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ServiceCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $business = auth()->user()->business;
        $categories = ServiceCategory::where('business_id', $business->id)
            ->withCount(['services' => fn ($query) => $query->where('business_id', $business->id)])
            ->paginate(10);

        return view('tenant.service-categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('tenant.service-categories.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $business = auth()->user()->business;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'boolean',
        ]);

        $validated['business_id'] = $business->id;
        $validated['slug'] = \Illuminate\Support\Str::slug($validated['name']) . '-' . \Illuminate\Support\Str::random(5);
        $validated['status'] = $request->has('status');
        $validated['created_by'] = auth()->id();

        \App\Models\ServiceCategory::create($validated);

        return redirect()->route('tenant.service-categories.index')
            ->with('success', 'Service category created successfully.');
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
    public function edit(ServiceCategory $service_category)
    {
        $business = auth()->user()->business;
        abort_if($service_category->business_id !== $business->id, 403);

        return view('tenant.service-categories.edit', compact('service_category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ServiceCategory $service_category)
    {
        $business = auth()->user()->business;
        abort_if($service_category->business_id !== $business->id, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'boolean',
        ]);

        $validated['status'] = $request->has('status');

        $service_category->update($validated);

        return redirect()->route('tenant.service-categories.index')
            ->with('success', 'Service category updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ServiceCategory $service_category)
    {
        $business = auth()->user()->business;
        abort_if($service_category->business_id !== $business->id, 403);

        $imagePaths = DB::transaction(function () use ($service_category, $business) {
            $category = ServiceCategory::whereKey($service_category->id)->lockForUpdate()->firstOrFail();
            $services = $category->services()->lockForUpdate()->with('images')->get();
            // A malformed cross-business association must never delete another tenant's data.
            abort_if($services->contains(fn ($service) => (int) $service->business_id !== (int) $business->id), 409);

            $paths = $services->flatMap(fn ($service) => $service->images->pluck('image_path'))->filter()->values()->all();
            foreach ($services as $service) {
                $service->delete();
            }
            $category->delete();

            return $paths;
        });

        if ($imagePaths) {
            Storage::disk('public')->delete($imagePaths);
        }

        return redirect()->route('tenant.service-categories.index')
            ->with('success', 'Service category deleted successfully.');
    }
}
