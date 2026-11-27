<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CategoryController extends Controller
{
    /**
     * List all categories for the authenticated user's business.
     */
    public function index(Request $request): JsonResponse
    {
        Log::info('📋 CATEGORIES: Listing all categories', [
            'user_id'     => auth()->id(),
            'business_id' => auth()->user()->business_id,
        ]);

        $user = auth()->user();

        try {
            $query = Category::query()
                ->where('business_id', $user->business_id)
                ->with(['products']);

            // Optional filtering by status
            if ($request->has('status')) {
                $query->where('status', $request->status);
                Log::info('📋 CATEGORIES: Filtering by status', ['status' => $request->status]);
            }

            $categories = $query
                ->latest()
                ->get();

            Log::info('✅ CATEGORIES: Successfully retrieved categories', [
                'category_count' => $categories->count(),
            ]);

            return response()->json([
                'message' => 'Categories retrieved successfully',
                'count'   => $categories->count(),
                'data'    => $categories,
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ CATEGORIES: Error retrieving categories', [
                'error'   => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'Error retrieving categories',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show a specific category.
     */
    public function show($id): JsonResponse
    {
        Log::info('📋 CATEGORY: Fetching specific category', [
            'category_id' => $id,
            'user_id'     => auth()->id(),
        ]);

        try {
            $user = auth()->user();

            $category = Category::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->with(['products'])
                ->firstOrFail();

            Log::info('✅ CATEGORY: Retrieved successfully', [
                'category_id'   => $id,
                'category_name' => $category->name,
            ]);

            return response()->json([
                'message' => 'Category retrieved successfully',
                'data'    => $category,
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ CATEGORY: Category not found', [
                'category_id' => $id,
                'error'       => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Category not found',
                'error'   => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Create a new category.
     */
    public function store(Request $request): JsonResponse
    {
        Log::info('📋 CATEGORY: Creating new category', [
            'user_id'     => auth()->id(),
            'business_id' => auth()->user()->business_id,
        ]);

        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'in:active,inactive',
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

                $category = Category::create([
                    'business_id' => $user->business_id,
                    'name'        => $request->name,
                    'description' => $request->description,
                    'status'      => $request->status ?? 'active',
                ]);

                Log::info('✅ CATEGORY: Created successfully', [
                    'category_id'   => $category->id,
                    'category_name' => $category->name,
                ]);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Category created successfully',
                    'data'    => $category->load('products'),
                ], 201);
            });
        } catch (\Exception $e) {
            Log::error('❌ Failed to create category', [
                'error'   => $e->getMessage(),
                'user_id' => $request->user()->id,
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Could not create category. Please try again.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update a category.
     */
    public function update(Request $request, $id): JsonResponse
    {
        Log::info('📋 CATEGORY: Updating category', [
            'category_id' => $id,
            'user_id'     => auth()->id(),
        ]);

        $validator = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $user = auth()->user();

            $category = Category::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $category->update([
                'name'        => $request->name,
                'description' => $request->description,
                'status'      => $request->status ?? $category->status,
            ]);

            Log::info('✅ CATEGORY: Updated successfully', [
                'category_id'   => $category->id,
                'category_name' => $category->name,
            ]);

            return response()->json([
                'message' => 'Category updated successfully',
                'data'    => $category->load('products'),
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ CATEGORY: Error updating category', [
                'category_id' => $id,
                'error'       => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error updating category',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete a category.
     */
    public function destroy($id): JsonResponse
    {
        Log::info('📋 CATEGORY: Deleting category', [
            'category_id' => $id,
            'user_id'     => auth()->id(),
        ]);

        try {
            $user = auth()->user();

            $category = Category::query()
                ->where('business_id', $user->business_id)
                ->where('id', $id)
                ->firstOrFail();

            $category->delete();

            Log::info('✅ CATEGORY: Deleted successfully', [
                'category_id'   => $id,
                'category_name' => $category->name,
            ]);

            return response()->json([
                'message' => 'Category deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            Log::error('❌ CATEGORY: Error deleting category', [
                'category_id' => $id,
                'error'       => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error deleting category',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
