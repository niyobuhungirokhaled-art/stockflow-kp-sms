<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Services\UnitConversionService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UnitConversionController extends Controller
{
    public function __construct(
        protected UnitConversionService $conversionService
    ) {}

    public function index(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        if (!$business->isHotel()) {
            abort(403, 'Unit Conversions management is available for Hotel businesses only.');
        }

        $query = UnitConversion::with(['product', 'fromUnit', 'toUnit', 'creator'])
            ->where(function ($q) use ($business) {
                $q->where('business_id', $business->id)
                  ->orWhereNull('business_id');
            });

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', function ($pq) use ($search) {
                    $pq->where('name', 'like', "%{$search}%");
                })->orWhereHas('fromUnit', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                })->orWhereHas('toUnit', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                });
            });
        }

        $conversions = $query->orderBy('is_active', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(25)
            ->withQueryString();

        $units = Unit::where('business_id', $business->id)->orderBy('name')->get();
        $products = Product::where('business_id', $business->id)
            ->whereIn('product_type', [Product::TYPE_INGREDIENT, Product::TYPE_BOTH])
            ->orderBy('name')
            ->get();

        return view('tenant.hotel.conversions.index', compact('conversions', 'units', 'products'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        if (!$business->isHotel()) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $business->id),
            ],
            'from_unit_id' => [
                'required',
                'integer',
                Rule::exists('units', 'id')->where('business_id', $business->id),
            ],
            'to_unit_id' => [
                'required',
                'integer',
                'different:from_unit_id',
                Rule::exists('units', 'id')->where('business_id', $business->id),
            ],
            'conversion_factor' => 'required|numeric|gt:0',
            'notes'             => 'nullable|string|max:500',
        ]);

        try {
            $data = $validated;
            $data['business_id'] = $business->id;
            $data['created_by']  = $user->id;

            $conversion = $this->conversionService->saveConversion($data);

            return redirect()->back()->with('success', 'Unit conversion rule saved successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(UnitConversion $conversion)
    {
        $user = auth()->user();
        if ($conversion->business_id && $conversion->business_id !== $user->business_id) {
            abort(403, 'Unauthorized access.');
        }

        $conversion->delete();

        return redirect()->back()->with('success', 'Unit conversion rule deleted successfully.');
    }
}
