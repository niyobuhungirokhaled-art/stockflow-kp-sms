<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceImage;
use Illuminate\Support\Facades\Storage;
use App\Exports\Tenant\ServiceListExport;
use App\Exports\Tenant\ServiceTemplateExport;
use App\Imports\Tenant\ServiceImport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        Service::ensureCostColumns();
        $business = auth()->user()->business;
        $branches = $business->branches;
        $services = \App\Models\Service::where('business_id', $business->id)
            ->with(['branch', 'category'])
            ->orderBy(ServiceCategory::select('name')
                ->whereColumn('service_categories.id', 'services.service_category_id')
                ->where('service_categories.business_id', $business->id)
                ->limit(1))
            ->orderBy('service_category_id')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10);

        return view('tenant.services.index', compact('services', 'branches'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        Service::ensureCostColumns();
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
        Service::ensureCostColumns();
        $business = auth()->user()->business;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'service_category_id' => 'required|exists:service_categories,id',
            'branch_id' => 'nullable|exists:branches,id',
            'price' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'duration' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'status' => 'boolean',
            'is_online_visible' => 'boolean',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'images' => 'nullable|array',
        ]);

        $validated['price'] = (float) ($validated['price'] ?? $validated['cost'] ?? 0);
        $validated['cost'] = (float) ($validated['cost'] ?? 0);
        $validated['business_id'] = $business->id;
        $validated['slug'] = \Illuminate\Support\Str::slug($validated['name']) . '-' . \Illuminate\Support\Str::random(5);
        $validated['status'] = $request->has('status');
        $validated['is_online_visible'] = $request->has('is_online_visible');
        $validated['created_by'] = auth()->id();

        // Extract images from validated data before creating service
        $images = $request->file('images') ?? [];
        unset($validated['images']);

        $service = Service::create($validated);

        if ($request->hasFile('images')) {
            foreach ($images as $index => $image) {
                if ($image->isValid()) {
                    $path = $image->store('businesses/services', 'public');
                    ServiceImage::create([
                        'service_id' => $service->id,
                        'image_path' => $path,
                        'is_primary' => $index === 0, // First image is primary
                    ]);
                }
            }
        }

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
        Service::ensureCostColumns();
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
        Service::ensureCostColumns();
        $business = auth()->user()->business;
        abort_if($service->business_id !== $business->id, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'service_category_id' => 'required|exists:service_categories,id',
            'branch_id' => 'nullable|exists:branches,id',
            'price' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'duration' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'status' => 'boolean',
            'is_online_visible' => 'boolean',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'images' => 'nullable|array',
        ]);

        $validated['price'] = (float) ($validated['price'] ?? $validated['cost'] ?? 0);
        $validated['cost'] = (float) ($validated['cost'] ?? 0);
        $validated['status'] = $request->has('status');
        $validated['is_online_visible'] = $request->has('is_online_visible');

        // Extract images from validated data
        $images = $request->file('images') ?? [];
        unset($validated['images']);

        $service->update($validated);

        if ($request->hasFile('images')) {
            $hasPrimary = $service->images()->where('is_primary', true)->exists();
            
            foreach ($images as $index => $image) {
                if ($image->isValid()) {
                    $path = $image->store('businesses/services', 'public');
                    ServiceImage::create([
                        'service_id' => $service->id,
                        'image_path' => $path,
                        'is_primary' => !$hasPrimary && $index === 0, 
                    ]);
                    $hasPrimary = true;
                }
            }
        }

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

        foreach ($service->images as $image) {
            Storage::disk('public')->delete($image->image_path);
        }

        $service->delete();

        return redirect()->route('tenant.services.index')
            ->with('success', 'Service deleted successfully.');
    }

    public function exportExcel()
    {
        $business = auth()->user()->business;
        $services = Service::where('business_id', $business->id)->with(['branch', 'category'])->get();
        return Excel::download(new ServiceListExport($services), 'services_' . date('Ymd_His') . '.xlsx');
    }

    public function exportPdf()
    {
        $business = auth()->user()->business;
        $services = Service::where('business_id', $business->id)->with(['branch', 'category'])->get();
        $pdf = Pdf::loadView('tenant.reports.exports.services_pdf', compact('services'));
        return $pdf->download('services_' . date('Ymd_His') . '.pdf');
    }

    public function downloadTemplate()
    {
        return Excel::download(new ServiceTemplateExport(), 'services_import_template.xlsx');
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:10240',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        try {
            Excel::import(new ServiceImport($request->branch_id), $request->file('file'));
            return redirect()->back()->with('success', 'Services imported successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to import services. ' . $e->getMessage());
        }
    }

    /**
     * Toggle the online visibility of the service directly from index.
     */
    public function toggleOnlineVisibility(Request $request, Service $service)
    {
        $business = auth()->user()->business;
        abort_if($service->business_id !== $business->id, 403);

        $service->update([
            'is_online_visible' => !$service->is_online_visible
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Online visibility updated successfully',
            'is_online_visible' => $service->is_online_visible
        ]);
    }

    /**
     * Delete a specific service image.
     */
    public function deleteImage(Request $request, ServiceImage $image)
    {
        $business = auth()->user()->business;
        $service = $image->service;
        
        abort_if($service->business_id !== $business->id, 403);

        Storage::disk('public')->delete($image->image_path);
        $wasPrimary = $image->is_primary;
        $image->delete();

        // If we deleted the primary image, make the first remaining image primary
        if ($wasPrimary) {
            $firstRemaining = $service->images()->first();
            if ($firstRemaining) {
                $firstRemaining->update(['is_primary' => true]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Image deleted successfully'
        ]);
    }
}
