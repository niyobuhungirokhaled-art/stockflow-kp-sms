<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    /**
     * List all services for the authenticated user's business.
     */
    public function index(Request $request): JsonResponse
    {
        Log::info('📋 SERVICES: Listing all services', [
            'user_id'     => auth()->id(),
            'business_id' => auth()->user()->business_id,
            'branch_id'   => auth()->user()->branch_id,
        ]);

        $user = auth()->user();

        try {
            $query = Service::query()
                ->where('business_id', $user->business_id)
                ->when($user->branch_id, fn($q) => $q->where('branch_id', $user->branch_id))
                ->with(['category', 'branch', 'creator']);

            // Optional filtering by status
            if ($request->has('status')) {
                $query->where('status', $request->boolean('status'));
                Log::info('📋 SERVICES: Filtering by status', ['status' => $request->status]);
            }

            // Optional filtering by category
            if ($request->has('service_category_id')) {
                $query->where('service_category_id', $request->service_category_id);
                Log::info('📋 SERVICES: Filtering by category', ['category_id' => $request->service_category_id]);
            }

            $services = $query
                ->latest()
                ->get();

            Log::info('✅ SERVICES: Successfully retrieved services', [
                'service_count' => $services->count(),
                'filters'       => $request->all(),
            ]);

            return response()->json([
                'message' => 'Services retrieved successfully',
                'count'   => $services->count(),
                'data'    => $services,
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ SERVICES: Error retrieving services', [
                'error'   => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'Error retrieving services',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show a specific service.
     */
    public function show($id): JsonResponse
    {
        Log::info('📋 SERVICE: Fetching specific service', [
            'service_id' => $id,
            'user_id'    => auth()->id(),
        ]);

        try {
            $user = auth()->user();

            $service = Service::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->with(['category', 'branch', 'creator'])
                ->firstOrFail();

            Log::info('✅ SERVICE: Retrieved successfully', [
                'service_id'   => $id,
                'service_name' => $service->name,
            ]);

            return response()->json([
                'message' => 'Service retrieved successfully',
                'data'    => $service,
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ SERVICE: Service not found', [
                'service_id' => $id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Service not found',
                'error'   => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Create a new service.
     */
    public function store(Request $request): JsonResponse
    {
        Log::info('📋 SERVICE: Creating new service', [
            'user_id'     => auth()->id(),
            'business_id' => auth()->user()->business_id,
        ]);

        $validator = Validator::make($request->all(), [
            'service_category_id' => 'required|exists:service_categories,id',
            'branch_id'           => 'nullable|exists:branches,id',
            'name'                => 'required|string|max:255',
            'price'               => 'required|numeric|min:0',
            'cost'                => 'nullable|numeric|min:0',
            'duration'            => 'nullable|integer|min:0',
            'description'         => 'nullable|string',
            'image'               => 'nullable|string',
            'status'              => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            return DB::transaction(function () use ($request) {
                $user = $request->user();

                // Validate that the service category belongs to the user's business
                $category = \App\Models\ServiceCategory::where('id', $request->service_category_id)
                    ->where('business_id', $user->business_id)
                    ->first();

                if (! $category) {
                    return response()->json([
                        'message' => 'Invalid service category',
                    ], 422);
                }

                $service = Service::create([
                    'business_id'         => $user->business_id,
                    'branch_id'           => $request->branch_id,
                    'service_category_id' => $request->service_category_id,
                    'created_by'          => $user->id,
                    'name'                => $request->name,
                    'slug'                => $this->generateUniqueSlug($request->name),
                    'cost'                => $request->cost ?? $request->price,
                    'duration'            => $request->duration,
                    'description'         => $request->description,
                    'image'               => $request->image,
                    'status'              => $request->has('status') ? $request->status : true,
                ]);

                Log::info('✅ SERVICE: Created successfully', [
                    'service_id'   => $service->id,
                    'service_name' => $service->name,
                ]);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Service created successfully',
                    'data'    => $service->load('category', 'branch', 'creator'),
                ], 201);
            });

        } catch (\Exception $e) {
            Log::error('❌ Failed to create service', [
                'error'   => $e->getMessage(),
                'user_id' => $request->user()->id,
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Could not create service. Please try again.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update a service.
     */
    public function update(Request $request, $id): JsonResponse
    {
        Log::info('📋 SERVICE: Updating service', [
            'service_id' => $id,
            'user_id'    => auth()->id(),
        ]);

        $validator = Validator::make($request->all(), [
            'service_category_id' => 'required|exists:service_categories,id',
            'branch_id'           => 'nullable|exists:branches,id',
            'name'                => 'required|string|max:255',
            'price'               => 'required|numeric|min:0',
            'cost'                => 'nullable|numeric|min:0',
            'duration'            => 'nullable|integer|min:0',
            'description'         => 'nullable|string',
            'image'               => 'nullable|string',
            'status'              => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $user = auth()->user();

            $service = Service::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            // Validate that the service category belongs to the user's business
            $category = \App\Models\ServiceCategory::where('id', $request->service_category_id)
                ->where('business_id', $user->business_id)
                ->first();

            if (! $category) {
                return response()->json([
                    'message' => 'Invalid service category',
                ], 422);
            }

            $service->update([
                'branch_id'           => $request->branch_id,
                'service_category_id' => $request->service_category_id,
                'name'                => $request->name,
                'cost'                => $request->cost ?? $request->price,
                'duration'            => $request->duration,
                'description'         => $request->description,
                'image'               => $request->image,
                'status'              => $request->has('status') ? $request->status : $service->status,
            ]);

            Log::info('✅ SERVICE: Updated successfully', [
                'service_id'   => $service->id,
                'service_name' => $service->name,
            ]);

            return response()->json([
                'message' => 'Service updated successfully',
                'data'    => $service->load('category', 'branch', 'creator'),
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ SERVICE: Error updating service', [
                'service_id' => $id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error updating service',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a service.
     */
    public function destroy($id): JsonResponse
    {
        Log::info('📋 SERVICE: Deleting service', [
            'service_id' => $id,
            'user_id'    => auth()->id(),
        ]);

        try {
            $user = auth()->user();

            $service = Service::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $service->delete();

            Log::info('✅ SERVICE: Deleted successfully', [
                'service_id'   => $id,
                'service_name' => $service->name,
            ]);

            return response()->json([
                'message' => 'Service deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ SERVICE: Error deleting service', [
                'service_id' => $id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error deleting service',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate a unique slug for the service.
     */
    private function generateUniqueSlug(string $name): string
    {
        $slug         = Str::slug($name);
        $originalSlug = $slug;
        $counter      = 1;

        // Check if slug exists globally and increment counter if needed
        while (Service::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
