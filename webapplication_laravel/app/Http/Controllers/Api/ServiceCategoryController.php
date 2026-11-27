<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServiceCategoryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        Log::info('📋 SERVICE CATEGORY: Creating new category', [
            'user_id'     => $user?->id,
            'business_id' => $user?->business_id,
        ]);

        try {
            $validated = $request->validate([
                'name'        => 'required|string|max:255',
                'description' => 'nullable|string',
                'status'      => 'nullable|boolean',
            ]);

            $category = DB::transaction(function () use ($validated, $request, $user) {
                return ServiceCategory::create([
                    'business_id' => $user->business_id,
                    'created_by'  => $user->id,
                    'name'        => $validated['name'],
                    'slug'        => $this->generateUniqueSlug($validated['name']),
                    'description' => $validated['description'] ?? null,
                    'status'      => $request->has('status')
                        ? filter_var($request->status, FILTER_VALIDATE_BOOLEAN)
                        : true,
                ]);
            });

            Log::info('✅ SERVICE CATEGORY: Created successfully', [
                'category_id'   => $category->id,
                'category_name' => $category->name,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Category saved successfully',
                'data'    => $category->load('creator'),
            ], 201);
        } catch (ValidationException $e) {
            Log::warning('⚠️ SERVICE CATEGORY validation failed', [
                'errors'  => $e->errors(),
                'user_id' => $user?->id,
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('❌ Database error while saving Service Category', [
                'error'   => $e->getMessage(),
                'user_id' => $user?->id,
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Database error: failed to save category.',
                'error'   => $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            Log::error('❌ Failed to save Service Category', [
                'error'   => $e->getMessage(),
                'user_id' => $user?->id,
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Could not save category. Please try again.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
    public function index(Request $request)
    {
        Log::info('📋 SERVICE CATEGORIES: Listing all service categories', [
            'user_id'     => auth()->id(),
            'business_id' => auth()->user()->business_id,
        ]);

        $user = auth()->user();

        try {
            $query = ServiceCategory::query()
                ->where('business_id', $user->business_id)
                ->with(['creator', 'services']);

            $categories = $query
                ->latest()
                ->get();

            Log::info('✅ SERVICE CATEGORIES: Successfully retrieved categories', [
                'category_count' => $categories->count(),
            ]);

            return response()->json([
                'message' => 'Service categories retrieved successfully',
                'count'   => $categories->count(),
                'data'    => $categories,
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ SERVICE CATEGORIES: Error retrieving categories', [
                'error'   => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'Error retrieving service categories',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show a specific service category.
     */
    public function show($id)
    {
        Log::info('📋 SERVICE CATEGORY: Fetching specific category', [
            'category_id' => $id,
            'user_id'     => auth()->id(),
        ]);

        try {
            $user = auth()->user();

            $category = ServiceCategory::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->with(['creator', 'services'])
                ->firstOrFail();

            Log::info('✅ SERVICE CATEGORY: Retrieved successfully', [
                'category_id'   => $id,
                'category_name' => $category->name,
            ]);

            return response()->json([
                'message' => 'Service category retrieved successfully',
                'data'    => $category,
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ SERVICE CATEGORY: Category not found', [
                'category_id' => $id,
                'error'       => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Service category not found',
                'error'   => $e->getMessage(),
            ], 404);
        }
    }

    public function update(Request $request, $id)
    {
        Log::info('📋 SERVICE CATEGORY: Updating category', [
            'category_id' => $id,
            'user_id'     => auth()->id(),
        ]);

        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $user = auth()->user();

            $category = ServiceCategory::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $category->update([
                'name'        => $request->name,
                'description' => $request->description,
            ]);

            Log::info('✅ SERVICE CATEGORY: Updated successfully', [
                'category_id'   => $category->id,
                'category_name' => $category->name,
            ]);

            return response()->json([
                'message' => 'Service category updated successfully',
                'data'    => $category,
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ SERVICE CATEGORY: Error updating category', [
                'category_id' => $id,
                'error'       => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error updating service category',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a service category.
     */
    public function destroy($id)
    {
        Log::info('📋 SERVICE CATEGORY: Deleting category', [
            'category_id' => $id,
            'user_id'     => auth()->id(),
        ]);

        try {
            $user = auth()->user();

            $category = ServiceCategory::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $category->delete();

            Log::info('✅ SERVICE CATEGORY: Deleted successfully', [
                'category_id'   => $id,
                'category_name' => $category->name,
            ]);

            return response()->json([
                'message' => 'Service category deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ SERVICE CATEGORY: Error deleting category', [
                'category_id' => $id,
                'error'       => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error deleting service category',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate a unique slug for the service category.
     */
    private function generateUniqueSlug(string $name): string
    {
        $slug         = Str::slug($name);
        $originalSlug = $slug;
        $counter      = 1;

        // Check if slug exists globally and increment counter if needed
        while (ServiceCategory::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
