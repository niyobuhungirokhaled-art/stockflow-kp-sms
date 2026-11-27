<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\BusinessCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;

class ShopController extends Controller
{
    /**
     * List all business categories that have active businesses.
     */
    public function categories(): JsonResponse
    {
        try {
            $categories = BusinessCategory::where('status', 'active')
                ->whereHas('businesses', function ($query) {
                    $query->withActiveSubscription();
                })
                ->get();

            return response()->json([
                'status' => 'success',
                'data' => $categories
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch categories',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * List all branches (shops) with optional category filtering.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Branch::where('status', 'active')
                ->whereHas('business', function (Builder $query) {
                    $query->withActiveSubscription();
                });

            if ($request->has('category_id')) {
                $query->whereHas('business', function ($q) use ($request) {
                    $q->where('business_category_id', $request->category_id);
                });
            }

            $shops = $query->whereHas('products.descriptions', function (Builder $query) {
                $query->where('is_online_visible', true);
            })
                ->withCount(['products' => function (Builder $query) {
                    $query->whereHas('descriptions', function (Builder $q) {
                        $q->where('is_online_visible', true);
                    });
                }])
                ->get();

            return response()->json([
                'status' => 'success',
                'data' => $shops
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch shops',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show branch details and its online visible products.
     */
    public function show($id): JsonResponse
    {
        try {
            $branch = Branch::whereHas('business', function ($q) {
                $q->withActiveSubscription();
            })->with(['business'])->findOrFail($id);

            $products = Product::where('branch_id', $id)
                ->where('status', 'active')
                ->whereHas('descriptions', function (Builder $query) {
                    $query->where('is_online_visible', true);
                })
                ->with(['descriptions' => function ($query) {
                    $query->where('is_online_visible', true);
                }, 'category', 'unit'])
                ->get();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'shop' => $branch,
                    'products' => $products
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Shop not found or business inactive',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Explore all online visible products across all branches.
     */
    public function exploreProducts(Request $request): JsonResponse
    {
        try {
            $query = Product::where('status', 'active')
                ->whereHas('branch.business', function (Builder $query) {
                    $query->withActiveSubscription();
                });

            if ($request->has('category_id')) {
                $query->whereHas('branch.business', function ($q) use ($request) {
                    $q->where('business_category_id', $request->category_id);
                });
            }

            $query->whereHas('descriptions', function (Builder $query) {
                $query->where('is_online_visible', true);
            })
                ->with(['descriptions' => function ($q) {
                    $q->where('is_online_visible', true);
                }, 'branch', 'category', 'unit']);

            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%$search%")
                        ->orWhereHas('descriptions', function ($qd) use ($search) {
                            $qd->where('title', 'like', "%$search%")
                                ->orWhere('short_description', 'like', "%$search%");
                        });
                });
            }

            $products = $query->latest()->paginate(20);

            return response()->json([
                'status' => 'success',
                'data' => $products
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to explore products',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
