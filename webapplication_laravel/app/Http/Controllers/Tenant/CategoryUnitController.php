<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Exports\CategoryUnitExport;
use Maatwebsite\Excel\Facades\Excel;

class CategoryUnitController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_categories')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;

        $categories = Category::where('business_id', $business->id)
            ->when($request->search_category, function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->search_category . '%');
            })
            ->latest()
            ->paginate(10, ['*'], 'categories_page');

        $branches = $business->branches()->where('status', 'active')->get();
        $branchId = $request->input('branch_id') ?: session('branch_id') ?: $user->branch_id;
        $stockBranch = $branches->firstWhere('id', (int) $branchId)
            ?? $branches->firstWhere('is_main', true)
            ?? $branches->first();

        if ($stockBranch) {
            session()->put('branch_id', $stockBranch->id);
            session()->put('branch_name', $stockBranch->name);
        }

        $categoryStocks = DB::table('products')
            ->join('product_stocks as stocks', 'products.id', '=', 'stocks.product_id')
            ->leftJoin('units', function ($join) use ($business) {
                $join->on('units.id', '=', 'products.unit_id')
                    ->where('units.business_id', $business->id);
            })
            ->where('stocks.business_id', $business->id)
            ->where('products.business_id', $business->id)
            ->where('stocks.branch_id', $stockBranch?->id ?? 0)
            ->where('products.is_service', false)
            ->where('products.track_inventory', true)
            ->whereIn('products.category_id', $categories->pluck('id'))
            ->select('products.category_id', 'products.unit_id', 'units.short_name', 'units.name as unit_name')
            ->selectRaw('SUM(stocks.quantity) as remaining_quantity')
            ->groupBy('products.category_id', 'products.unit_id', 'units.short_name', 'units.name')
            ->orderBy('units.name')
            ->get()
            ->groupBy('category_id');

        $units = Unit::where('business_id', $business->id)
            ->when($request->search_unit, function ($query) use ($request) {
                $query->where(function ($query) use ($request) {
                    $query->where('name', 'like', '%' . $request->search_unit . '%')
                        ->orWhere('short_name', 'like', '%' . $request->search_unit . '%');
                });
            })
            ->latest()
            ->paginate(10, ['*'], 'units_page');

        return view('tenant.categories_units.index', compact('categories', 'units', 'categoryStocks', 'stockBranch', 'branches'));
    }

    // Category Methods
    public function storeCategory(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_categories')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);

        Category::create([
            'business_id' => $business->id,
            'name' => $validated['name'],
            'description' => $validated['description'],
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Category created successfully.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_categories')) {
            abort(403, 'Unauthorized access.');
        }
        if ($category->business_id !== $user->business_id) abort(403);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);
        $category->update($validated);
        return back()->with('success', 'Category updated successfully.');
    }

    public function destroyCategory(Category $category)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_categories')) {
            abort(403, 'Unauthorized access.');
        }
        if ($category->business_id !== $user->business_id) abort(403);
        if ($category->products()->count() > 0) {
            return back()->with('error', 'Cannot delete category with associated products.');
        }
        $category->delete();
        return back()->with('success', 'Category deleted successfully.');
    }

    // Unit Methods
    public function storeUnit(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_categories')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'required|string|max:10',
        ]);

        Unit::create([
            'business_id' => $business->id,
            'name' => $validated['name'],
            'short_name' => $validated['short_name'],
        ]);

        return back()->with('success', 'Unit created successfully.');
    }

    public function updateUnit(Request $request, Unit $unit)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_categories')) {
            abort(403, 'Unauthorized access.');
        }
        if ($unit->business_id !== $user->business_id) abort(403);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'required|string|max:10',
        ]);
        $unit->update($validated);
        return back()->with('success', 'Unit updated successfully.');
    }

    public function destroyUnit(Unit $unit)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_categories')) {
            abort(403, 'Unauthorized access.');
        }
        if ($unit->business_id !== $user->business_id) abort(403);
        if ($unit->products()->count() > 0) {
            return back()->with('error', 'Cannot delete unit with associated products.');
        }
        $unit->delete();
        return back()->with('success', 'Unit deleted successfully.');
    }

    // CSV Import Methods
    public function importCategories(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_categories')) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'file' => 'required|mimes:csv,txt|max:2048',
        ]);

        $business = $user->business;
        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'r');

        $header = fgetcsv($handle); // Skip header

        $count = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (empty($row[0])) continue;

            Category::updateOrCreate(
                ['business_id' => $business->id, 'name' => $row[0]],
                [
                    'description' => $row[1] ?? null,
                    'status' => $row[2] ?? 'active',
                ]
            );
            $count++;
        }

        fclose($handle);

        return back()->with('success', "$count categories imported successfully.");
    }

    public function importUnits(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_categories')) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'file' => 'required|mimes:csv,txt|max:2048',
        ]);

        $business = $user->business;
        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'r');

        $header = fgetcsv($handle); // Skip header

        $count = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (empty($row[0]) || empty($row[1])) continue;

            Unit::updateOrCreate(
                ['business_id' => $business->id, 'name' => $row[0]],
                [
                    'short_name' => $row[1],
                ]
            );
            $count++;
        }

        fclose($handle);
        return back()->with('success', "$count units imported successfully.");
    }

    public function exportExcel()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_categories')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;

        $categories = Category::where('business_id', $business->id)
            ->withCount('products')
            ->latest()
            ->get();

        $units = Unit::where('business_id', $business->id)
            ->withCount('products')
            ->latest()
            ->get();

        return Excel::download(new CategoryUnitExport($categories, $units), 'categories_units_' . date('Ymd_His') . '.xlsx');
    }
}
