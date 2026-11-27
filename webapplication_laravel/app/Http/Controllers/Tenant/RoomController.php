<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Floor;
use App\Models\HousekeepingTask;
use App\Models\MaintenanceRequest;
use App\Models\MinibarCheck;
use App\Models\MinibarCheckItem;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomDocument;
use App\Models\RoomGuestInformation;
use App\Models\RoomMinibarStock;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_rooms') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->value('id');

        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:available,occupied,dirty,cleaning,maintenance',
            'floor_id' => 'nullable|integer',
        ]);
        $baseQuery = Room::where('business_id', $business->id)->where('branch_id', $branchId);
        $statusCounts = (clone $baseQuery)->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')->pluck('total', 'status');
        $roomCounts = [
            'all' => $statusCounts->sum(),
            'available' => (int) ($statusCounts['available'] ?? 0),
            'occupied' => (int) ($statusCounts['occupied'] ?? 0),
            'cleaning' => (int) ($statusCounts['dirty'] ?? 0) + (int) ($statusCounts['cleaning'] ?? 0),
            'maintenance' => (int) ($statusCounts['maintenance'] ?? 0),
        ];
        $rooms = (clone $baseQuery)->with(['roomType', 'floorRelation'])
            ->when($filters['status'] ?? null, function ($query, $status) {
                $status === 'cleaning' ? $query->whereIn('status', ['dirty', 'cleaning']) : $query->where('status', $status);
            })
            ->when($filters['floor_id'] ?? null, fn ($query, $id) => $query->where('floor_id', $id))
            ->when(trim($filters['search'] ?? '') !== '', function ($query) use ($filters) {
                $search = trim($filters['search']);
                $query->where(function ($query) use ($search) {
                    $query->where('room_number', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('floor', 'like', "%{$search}%")
                        ->orWhereHas('roomType', fn ($type) => $type->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('floorRelation', fn ($floor) => $floor->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('room_number')->paginate(15)->withQueryString();
        $floors = Floor::where('business_id', $business->id)
            ->where(fn ($query) => $query->where('branch_id', $branchId)->orWhereNull('branch_id'))
            ->withCount(['rooms' => fn ($query) => $query->where('business_id', $business->id)->where('branch_id', $branchId)])
            ->orderBy('name')->get();

        return view('tenant.rooms.index', compact('rooms', 'floors', 'roomCounts'));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_rooms') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;
        $roomTypes = RoomType::where('business_id', $business->id)->where('branch_id', $branchId)->get();
        $floors = Floor::where('business_id', $business->id)
            ->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            })
            ->orderBy('name', 'asc')
            ->get();

        return view('tenant.rooms.create', compact('roomTypes', 'floors'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_rooms') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $request->validate([
            'room_type_id' => 'required|exists:room_types,id',
            'floor_id' => 'nullable|exists:floors,id',
            'room_number' => 'required|string|max:50',
            'name' => 'nullable|string|max:255',
            'floor' => 'nullable|string|max:50',
            'status' => 'required|string',
            'price_override' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // Check unique constraint for branch_id & room_number
        $exists = Room::where('branch_id', $branchId)->where('room_number', $request->room_number)->exists();
        if ($exists) {
            return redirect()->back()->withInput()->withErrors(['room_number' => 'Room number already exists in this branch.']);
        }

        $data = $request->all();
        if (!empty($data['floor_id']) && empty($data['floor'])) {
            $flr = Floor::find($data['floor_id']);
            if ($flr) {
                $data['floor'] = $flr->name;
            }
        }

        Room::create(array_merge($data, [
            'business_id' => $business->id,
            'branch_id' => $branchId,
        ]));

        return redirect()->route('tenant.rooms.index')->with('success', 'Room created successfully.');
    }

    public function edit(Room $room)
    {
        $user = auth()->user();
        if ($room->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('edit_rooms') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;
        $roomTypes = RoomType::where('business_id', $business->id)->where('branch_id', $branchId)->get();
        $floors = Floor::where('business_id', $business->id)
            ->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            })
            ->orderBy('name', 'asc')
            ->get();

        return view('tenant.rooms.edit', compact('room', 'roomTypes', 'floors'));
    }

    public function update(Request $request, Room $room)
    {
        $user = auth()->user();
        if ($room->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('edit_rooms') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'room_type_id' => 'required|exists:room_types,id',
            'floor_id' => 'nullable|exists:floors,id',
            'room_number' => 'required|string|max:50',
            'name' => 'nullable|string|max:255',
            'floor' => 'nullable|string|max:50',
            'status' => 'required|string',
            'price_override' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // Check unique constraint for branch_id & room_number excluding this room
        $exists = Room::where('branch_id', $room->branch_id)
            ->where('room_number', $request->room_number)
            ->where('id', '!=', $room->id)
            ->exists();
        if ($exists) {
            return redirect()->back()->withInput()->withErrors(['room_number' => 'Room number already exists in this branch.']);
        }

        $data = $request->all();
        if (!empty($data['floor_id']) && empty($data['floor'])) {
            $flr = Floor::find($data['floor_id']);
            if ($flr) {
                $data['floor'] = $flr->name;
            }
        }

        $room->update($data);

        return redirect()->route('tenant.rooms.index')->with('success', 'Room updated successfully.');
    }

    public function destroy(Room $room)
    {
        $user = auth()->user();
        if ($room->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('delete_rooms') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        try {
            DB::transaction(function () use ($room) {
                $this->deleteRoomWithRelations($room->id);
                $room->delete();
            });

            return redirect()->route('tenant.rooms.index')->with('success', "Room {$room->room_number} and all related details deleted successfully.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Error deleting room: ' . $e->getMessage());
        }
    }

    /**
     * Delete multiple rooms and all their associated details.
     */
    public function bulkDestroy(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('delete_rooms') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'room_ids' => 'required|array',
            'room_ids.*' => 'integer|exists:rooms,id',
        ]);

        $businessId = $user->business->id;
        $roomIds = Room::whereIn('id', $request->room_ids)
            ->where('business_id', $businessId)
            ->pluck('id');

        if ($roomIds->isEmpty()) {
            return redirect()->back()->with('error', 'No valid rooms selected for deletion.');
        }

        try {
            DB::transaction(function () use ($roomIds) {
                foreach ($roomIds as $roomId) {
                    $this->deleteRoomWithRelations($roomId);
                }
                Room::whereIn('id', $roomIds)->delete();
            });

            return redirect()->route('tenant.rooms.index')->with('success', count($roomIds) . ' room(s) and all related details deleted successfully.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Error during bulk room deletion: ' . $e->getMessage());
        }
    }

    /**
     * Delete all associated details for a given room ID.
     */
    protected function deleteRoomWithRelations(int $roomId): void
    {
        // 1. Guest Directory Information & Uploaded Documents
        RoomGuestInformation::where('room_id', $roomId)->delete();
        RoomDocument::where('room_id', $roomId)->delete();

        // 2. Minibar Stocks, Checks & Check Items
        RoomMinibarStock::where('room_id', $roomId)->delete();
        $checkIds = MinibarCheck::where('room_id', $roomId)->pluck('id');
        if ($checkIds->isNotEmpty()) {
            MinibarCheckItem::whereIn('minibar_check_id', $checkIds)->delete();
            MinibarCheck::whereIn('id', $checkIds)->delete();
        }

        // 3. Housekeeping Tasks & Cleaning Logs
        HousekeepingTask::where('room_id', $roomId)->delete();
        DB::table('housekeeping_cleaning_logs')->where('room_id', $roomId)->delete();

        // 4. Maintenance Requests
        MaintenanceRequest::where('room_id', $roomId)->delete();

        // 5. Guest Voice Calls & Chat Conversations
        DB::table('voice_calls')->where('room_id', $roomId)->delete();
        DB::table('conversations')->where('room_id', $roomId)->delete();

        // 6. Reservations & Check-Ins
        ReservationRoom::where('room_id', $roomId)->delete();
        CheckIn::where('room_id', $roomId)->delete();
    }

    public function history(Room $room)
    {
        $user = auth()->user();
        if ($room->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('view_rooms') && !$user->hasPermission('manage_rooms') && !$user->hasPermission('manage_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        $room->load([
            'roomType',
            'floorRelation',
            'housekeepingTasks.assignedStaff',
            'maintenanceRequests.assignedStaff',
            'maintenanceRequests.reporter',
            'latestCompletedHousekeepingTask.assignedStaff',
            'latestHousekeepingTask.assignedStaff',
            'latestCompletedMaintenanceRequest.assignedStaff',
            'latestMaintenanceRequest.assignedStaff',
        ]);

        return view('tenant.rooms.history', compact('room'));
    }
}
