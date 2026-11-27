<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Unit;
use Illuminate\Http\Request;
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

        $units = Unit::where('business_id', $business->id)
            ->when($request->search_unit, function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->search_unit . '%')
                    ->orWhere('short_name', 'like', '%' . $request->search_unit . '%');
            })
            ->latest()
            ->paginate(10, ['*'], 'units_page');

        return view('tenant.categories_units.index', compact('categories', 'units'));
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
