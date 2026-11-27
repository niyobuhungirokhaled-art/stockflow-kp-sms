<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Floor;
use App\Models\Room;
use Illuminate\Http\Request;

class FloorController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_rooms') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('create_rooms') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $floors = Floor::where('business_id', $business->id)
            ->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            })
            ->withCount('rooms')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($floors);
        }

        return view('tenant.floors.index', compact('floors'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_rooms') && !$user->hasPermission('create_rooms') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $request->validate([
            'name' => 'required|string|max:100',
            'floor_number' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        $floor = Floor::create([
            'business_id' => $business->id,
            'branch_id' => $branchId,
            'name' => $request->name,
            'floor_number' => $request->floor_number,
            'description' => $request->description,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Floor registered successfully.', 'floor' => $floor]);
        }

        return redirect()->route('tenant.floors.index')->with('success', 'Floor registered successfully.');
    }

    public function update(Request $request, Floor $floor)
    {
        $user = auth()->user();
        if ($floor->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('manage_rooms') && !$user->hasPermission('create_rooms') && !$user->hasPermission('manage_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'name' => 'required|string|max:100',
            'floor_number' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        $floor->update([
            'name' => $request->name,
            'floor_number' => $request->floor_number,
            'description' => $request->description,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Floor updated successfully.', 'floor' => $floor]);
        }

        return redirect()->route('tenant.floors.index')->with('success', 'Floor updated successfully.');
    }

    public function destroy(Floor $floor)
    {
        $user = auth()->user();
        if ($floor->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('manage_rooms') && !$user->hasPermission('create_rooms') && !$user->hasPermission('manage_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        // Unlink floor from rooms before deletion to prevent constraint errors
        Room::where('floor_id', $floor->id)->update(['floor_id' => null]);

        $floor->delete();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['success' => true, 'message' => 'Floor deleted successfully.']);
        }

        return redirect()->route('tenant.floors.index')->with('success', 'Floor deleted successfully.');
    }
}
