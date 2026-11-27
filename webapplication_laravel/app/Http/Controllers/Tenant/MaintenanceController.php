<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceRequest;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    private function canAccessMaintenance($user)
    {
        if ($user->isBusinessOwner()) {
            return true;
        }

        return $user->hasPermission('view_maintenance')
            || $user->hasPermission('create_maintenance')
            || $user->hasPermission('edit_maintenance')
            || $user->hasPermission('delete_maintenance')
            || $user->hasPermission('manage_maintenance')
            || $user->hasPermission('manage_housekeeping');
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$this->canAccessMaintenance($user)) {
            abort(403, 'Unauthorized access to Maintenance.');
        }

        $business = $user->business;
        if (!$business->enable_housekeeping) {
            return redirect()->route('tenant.dashboard')->with('error', 'Maintenance module is disabled for this business.');
        }

        $branchId = $request->get('branch_id') ?: (session('branch_id') ?: ($user->branch_id && !$user->isBusinessOwner() ? $user->branch_id : null));

        $query = MaintenanceRequest::where('business_id', $user->business_id)
            ->with(['room', 'assignedStaff', 'reporter'])
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId));

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $requests = $query->latest()->paginate(15);
        $rooms = Room::where('business_id', $user->business_id)->with(['roomType', 'activeCheckIn.guest'])->get();
        $staffMembers = User::forBusiness($user->business_id)->staff()->get();

        $stats = [
            'total' => MaintenanceRequest::where('business_id', $user->business_id)->count(),
            'pending' => MaintenanceRequest::where('business_id', $user->business_id)->where('status', 'pending')->count(),
            'in_progress' => MaintenanceRequest::where('business_id', $user->business_id)->where('status', 'in_progress')->count(),
            'resolved' => MaintenanceRequest::where('business_id', $user->business_id)->where('status', 'resolved')->count(),
        ];

        return view('tenant.maintenance.index', compact('requests', 'rooms', 'staffMembers', 'stats'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$this->canAccessMaintenance($user)) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => 'nullable|exists:rooms,id',
            'area' => 'nullable|string|max:255',
            'category' => 'required|string|in:plumbing,electrical,ac,furniture,general',
            'priority' => 'required|string|in:low,medium,high,emergency',
            'problem_description' => 'required|string',
            'assigned_to' => 'nullable|exists:users,id',
            'estimated_cost' => 'nullable|numeric|min:0',
            'actual_cost' => 'nullable|numeric|min:0',
        ]);

        $validated['business_id'] = $user->business_id;
        $validated['branch_id'] = $user->branch_id;
        $validated['reported_by'] = $user->id;
        $validated['status'] = 'pending';
        $validated['estimated_cost'] = $request->estimated_cost ?? 0;
        $validated['actual_cost'] = $request->actual_cost ?? 0;

        MaintenanceRequest::create($validated);

        // If room specified, update room status to maintenance
        if (!empty($validated['room_id'])) {
            $room = Room::find($validated['room_id']);
            if ($room) {
                $room->update(['status' => 'maintenance']);
            }
        }

        return redirect()->route('tenant.maintenance.index')->with('success', 'Maintenance request created successfully.');
    }

    public function edit(MaintenanceRequest $maintenance)
    {
        $user = auth()->user();
        if (!$this->canAccessMaintenance($user)) {
            abort(403, 'Unauthorized access to Maintenance.');
        }

        if ($maintenance->business_id !== $user->business_id) {
            abort(403);
        }

        $rooms = Room::where('business_id', $user->business_id)->with(['roomType', 'activeCheckIn.guest'])->get();
        $staffMembers = User::forBusiness($user->business_id)->staff()->get();

        return view('tenant.maintenance.edit', compact('maintenance', 'rooms', 'staffMembers'));
    }

    public function update(Request $request, MaintenanceRequest $maintenance)
    {
        $user = auth()->user();
        if (!$this->canAccessMaintenance($user)) {
            abort(403);
        }

        if ($maintenance->business_id !== $user->business_id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => 'nullable|exists:rooms,id',
            'area' => 'nullable|string|max:255',
            'category' => 'required|string|in:plumbing,electrical,ac,furniture,general',
            'priority' => 'required|string|in:low,medium,high,emergency',
            'problem_description' => 'required|string',
            'status' => 'required|string|in:pending,in_progress,resolved,cancelled',
            'assigned_to' => 'nullable|exists:users,id',
            'estimated_cost' => 'nullable|numeric|min:0',
            'actual_cost' => 'nullable|numeric|min:0',
            'resolution_notes' => 'nullable|string',
            'scheduled_date' => 'nullable|date',
            'completed_at' => 'nullable|date',
        ]);

        $validated['estimated_cost'] = $request->estimated_cost ?? 0;
        $validated['actual_cost'] = $request->actual_cost ?? 0;

        if ($validated['status'] === 'resolved' && empty($maintenance->completed_at) && empty($validated['completed_at'])) {
            $validated['completed_at'] = now();
        }

        $maintenance->update($validated);

        if ($validated['status'] === 'resolved' && $maintenance->room) {
            $maintenance->room->update(['status' => 'available']);
        } elseif (in_array($validated['status'], ['pending', 'in_progress']) && $maintenance->room) {
            $maintenance->room->update(['status' => 'maintenance']);
        }

        return redirect()->route('tenant.maintenance.index')->with('success', 'Maintenance request updated successfully.');
    }

    public function updateStatus(Request $request, MaintenanceRequest $maintenance)
    {
        $user = auth()->user();
        if (!$this->canAccessMaintenance($user)) {
            abort(403);
        }

        if ($maintenance->business_id !== $user->business_id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|string|in:pending,in_progress,resolved,cancelled',
            'actual_cost' => 'nullable|numeric|min:0',
            'estimated_cost' => 'nullable|numeric|min:0',
            'assigned_to' => 'nullable|exists:users,id',
            'resolution_notes' => 'nullable|string',
        ]);

        if ($validated['status'] === 'resolved' && empty($maintenance->completed_at)) {
            $validated['completed_at'] = now();
        }

        $maintenance->update($validated);

        if ($validated['status'] === 'resolved' && $maintenance->room) {
            $maintenance->room->update(['status' => 'available']);
        }

        return redirect()->route('tenant.maintenance.index')->with('success', 'Maintenance request updated successfully.');
    }

    public function destroy(MaintenanceRequest $maintenance)
    {
        $user = auth()->user();
        if (!$this->canAccessMaintenance($user)) {
            abort(403);
        }

        if ($maintenance->business_id !== $user->business_id) {
            abort(403);
        }

        $maintenance->delete();

        return redirect()->route('tenant.maintenance.index')->with('success', 'Maintenance request deleted successfully.');
    }
}
