<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExternalOrderController extends Controller
{
    public function getOnlineNearbyProducts(Request $request): JsonResponse
    {
        $userLat = $request->latitude;
        $userLng = $request->longitude;

        $products = Product::query()
            ->join('branches', 'products.branch_id', '=', 'branches.id')
            ->join('product_descriptions', 'products.id', '=', 'product_descriptions.product_id')
            ->select('products.*', 'branches.name as branch_name')
            ->selectRaw(
                "(6371 * acos(cos(radians(?)) * cos(radians(branches.latitude)) 
                * cos(radians(branches.longitude) - radians(?)) + sin(radians(?)) 
                * sin(radians(branches.latitude)))) AS distance",
                [$userLat, $userLng, $userLat]
            )
            ->where('product_descriptions.is_online_visible', true)
            ->where('product_descriptions.is_active', true)
            ->where('products.status', 'active')
            ->orderBy('distance', 'asc')
            ->orderBy('products.created_at', 'desc')
            ->paginate(20);

        return response()->json($products);
    }
}