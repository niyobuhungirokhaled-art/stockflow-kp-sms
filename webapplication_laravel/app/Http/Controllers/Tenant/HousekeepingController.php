<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\HousekeepingTask;
use App\Models\Room;
use App\Models\User;
use App\Models\CheckIn;
use App\Services\Hotel\HousekeepingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class HousekeepingController extends Controller
{
    protected HousekeepingService $housekeepingService;

    public function __construct(HousekeepingService $housekeepingService)
    {
        $this->housekeepingService = $housekeepingService;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403, 'Unauthorized access to Housekeeping.');
        }

        $business = $user->business;
        if (!$business->enable_housekeeping) {
            return redirect()->route('tenant.dashboard')->with('error', 'Housekeeping module is disabled for this business.');
        }

        $settings = $business->settings()->firstOrCreate([]);

        // Active Check-Ins (Occupied Rooms with Active Guest Stays)
        $activeCheckIns = CheckIn::where('business_id', $user->business_id)
            ->where('status', 'checked_in')
            ->with(['room.roomType', 'guest', 'reservation', 'checkedInBy'])
            ->get();

        // Check stayover cleaning needs for active stays
        $todayDate = now()->toDateString();
        $occupiedRoomsNeedingClean = collect();
        foreach ($activeCheckIns as $checkIn) {
            $hasCleaningTaskToday = HousekeepingTask::where('business_id', $user->business_id)
                ->where('room_id', $checkIn->room_id)
                ->where('task_type', 'stayover')
                ->whereDate('task_date', $todayDate)
                ->exists();

            $checkInDate = Carbon::parse($checkIn->check_in_time);
            $stayDays = max(1, (int) $checkInDate->diffInDays(now()) + 1);

            $occupiedRoomsNeedingClean->push([
                'check_in' => $checkIn,
                'room' => $checkIn->room,
                'guest' => $checkIn->guest,
                'has_task_today' => $hasCleaningTaskToday,
                'stay_days' => $stayDays,
            ]);
        }

        // Rooms needing clean (dirty rooms OR occupied rooms without today's stayover task)
        $occupiedRoomIdsNeedingClean = $occupiedRoomsNeedingClean->where('has_task_today', false)->pluck('room.id')->filter()->toArray();
        $roomsNeedingClean = Room::where('business_id', $user->business_id)
            ->where(function ($q) use ($occupiedRoomIdsNeedingClean) {
                $q->where('status', 'dirty')
                    ->orWhereIn('id', $occupiedRoomIdsNeedingClean);
            })
            ->with(['roomType', 'activeCheckIn.guest', 'activeCheckIn.reservation', 'activeCheckIn.checkedInBy'])
            ->get();

        // Main Query for Housekeeping Tasks with optimized Eager Loading
        $query = HousekeepingTask::where('business_id', $user->business_id)
            ->with([
                'room.roomType',
                'room.activeCheckIn.guest',
                'room.activeCheckIn.reservation',
                'room.activeCheckIn.checkedInBy',
                'assignedStaff',
                'inspector',
                'checkIn.guest'
            ]);

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('task_type')) {
            $query->where('task_type', $request->task_type);
        }

        if ($request->filled('assigned_to')) {
            if ($request->assigned_to === 'unassigned') {
                $query->whereNull('assigned_to');
            } else {
                $query->where('assigned_to', $request->assigned_to);
            }
        }

        if ($request->filled('floor_id')) {
            $query->whereHas('room', function ($q) use ($request) {
                $q->where('floor_id', $request->floor_id);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('room', function ($q) use ($search) {
                $q->where('room_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $tasks = $query->latest()->paginate(15)->appends($request->query());

        $rooms = Room::where('business_id', $user->business_id)
            ->with(['roomType', 'activeCheckIn.guest', 'activeCheckIn.reservation', 'activeCheckIn.checkedInBy'])
            ->get();

        $staffMembers = User::forBusiness($user->business_id)->staff()->get();

        // Calculate Overview Statistics
        $totalTasks = HousekeepingTask::where('business_id', $user->business_id)->count();
        $pendingTasks = HousekeepingTask::where('business_id', $user->business_id)->where('status', 'pending')->count();
        $inProgressTasks = HousekeepingTask::where('business_id', $user->business_id)->where('status', 'in_progress')->count();
        $awaitingInspectionTasks = HousekeepingTask::where('business_id', $user->business_id)->where('status', 'awaiting_inspection')->count();
        $completedToday = HousekeepingTask::where('business_id', $user->business_id)->where('status', 'completed')->whereDate('completion_time', today())->count();
        $dirtyRoomsCount = Room::where('business_id', $user->business_id)->where('status', 'dirty')->count();
        $occupiedRoomsCount = $activeCheckIns->count();
        $overdueCount = HousekeepingTask::where('business_id', $user->business_id)
            ->whereNotIn('status', ['completed', 'cancelled', 'skipped'])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->count();
        $unassignedCount = HousekeepingTask::where('business_id', $user->business_id)->whereNull('assigned_to')->whereNotIn('status', ['completed', 'cancelled', 'skipped'])->count();
        $urgentTurnoversCount = HousekeepingTask::where('business_id', $user->business_id)->where('priority', 'urgent')->whereNotIn('status', ['completed', 'cancelled', 'skipped'])->count();

        $stats = [
            'total' => $totalTasks,
            'pending' => $pendingTasks,
            'in_progress' => $inProgressTasks,
            'awaiting_inspection' => $awaitingInspectionTasks,
            'completed_today' => $completedToday,
            'dirty_rooms_count' => $dirtyRoomsCount,
            'occupied_count' => $occupiedRoomsCount,
            'overdue_count' => $overdueCount,
            'unassigned_count' => $unassignedCount,
            'urgent_turnovers_count' => $urgentTurnoversCount,
            'needing_clean_count' => $occupiedRoomsNeedingClean->where('has_task_today', false)->count(),
            'rooms_needing_clean_count' => $roomsNeedingClean->count(),
        ];

        return view('tenant.housekeeping.index', compact(
            'tasks',
            'rooms',
            'staffMembers',
            'stats',
            'occupiedRoomsNeedingClean',
            'roomsNeedingClean',
            'settings'
        ));
    }

    public function generateDailyTasks(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        $createdCount = $this->housekeepingService->generateStayoverTasksForToday($user->business);

        return redirect()->route('tenant.housekeeping.index')->with(
            'success',
            $createdCount > 0
                ? "Daily stayover cleaning tasks successfully generated for {$createdCount} occupied room(s)."
                : "All eligible occupied rooms already have daily stayover cleaning tasks generated for today."
        );
    }

    public function updateConfig(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        $validated = $request->validate([
            'hk_start_time' => 'required|string',
            'hk_end_time' => 'required|string',
            'hk_default_duration' => 'required|integer|min:5|max:480',
            'hk_auto_daily_task' => 'nullable',
            'hk_auto_dirty_checkout' => 'nullable',
            'hk_stayover_enabled' => 'nullable',
            'hk_stayover_start_time' => 'nullable|string',
            'hk_stayover_end_time' => 'nullable|string',
            'hk_checkout_cleaning_duration' => 'nullable|integer|min:5|max:480',
            'hk_inspection_required' => 'nullable',
        ]);

        $settings = $user->business->settings()->firstOrCreate([]);
        $settings->update([
            'hk_start_time' => $validated['hk_start_time'],
            'hk_end_time' => $validated['hk_end_time'],
            'hk_default_duration' => $validated['hk_default_duration'],
            'hk_auto_daily_task' => $request->has('hk_auto_daily_task'),
            'hk_auto_dirty_checkout' => $request->has('hk_auto_dirty_checkout'),
            'hk_stayover_enabled' => $request->has('hk_stayover_enabled'),
            'hk_stayover_start_time' => $validated['hk_stayover_start_time'] ?? '09:00',
            'hk_stayover_end_time' => $validated['hk_stayover_end_time'] ?? '14:00',
            'hk_checkout_cleaning_duration' => $validated['hk_checkout_cleaning_duration'] ?? 60,
            'hk_inspection_required' => $request->has('hk_inspection_required'),
        ]);

        return redirect()->route('tenant.housekeeping.index')->with('success', 'Housekeeping configuration settings updated successfully.');
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => [
                'required',
                Rule::exists('rooms', 'id')->where('business_id', $user->business_id),
            ],
            'assigned_to' => [
                'nullable',
                Rule::exists('users', 'id')->where('business_id', $user->business_id),
            ],
            'task_type' => 'required|string|in:stayover,checkout_cleaning,deep_clean,inspection,turndown,cleaning',
            'priority' => 'required|string|in:low,medium,high,urgent',
            'remarks' => 'nullable|string',
        ]);

        $room = Room::where('business_id', $user->business_id)->findOrFail($validated['room_id']);
        $hasActiveGuest = $this->housekeepingService->roomHasActiveGuest($room, $user->business_id);
        $activeCheckIn = $room->activeCheckIn;

        $taskType = $validated['task_type'];
        if ($hasActiveGuest && in_array($taskType, ['checkout_cleaning', 'cleaning'])) {
            $taskType = 'stayover';
        }

        $taskDate = now()->toDateString();
        $duration = $user->business->settings ? ($user->business->settings->hk_default_duration ?? 45) : 45;

        $task = HousekeepingTask::create([
            'business_id' => $user->business_id,
            'branch_id' => $room->branch_id,
            'room_id' => $room->id,
            'check_in_id' => $activeCheckIn ? $activeCheckIn->id : null,
            'assigned_to' => $validated['assigned_to'] ?? null,
            'task_type' => $taskType,
            'task_date' => $taskDate,
            'priority' => $validated['priority'],
            'status' => 'pending',
            'scheduled_for' => now(),
            'due_at' => now()->addMinutes($duration),
            'inspection_required' => $user->business->settings ? ($user->business->settings->hk_inspection_required ?? false) : false,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        if ($room->status !== 'out_of_service') {
            if ($hasActiveGuest) {
                $room->update(['status' => 'occupied']);
            } else if (in_array($validated['task_type'], ['checkout_cleaning', 'cleaning', 'deep_clean'])) {
                $room->update(['status' => 'dirty']);
            }
        }

        return redirect()->route('tenant.housekeeping.index')->with('success', 'Housekeeping task created successfully.');
    }

    public function updateStatus(Request $request, HousekeepingTask $task)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        if ($task->business_id !== $user->business_id) {
            abort(403, 'Unauthorized operation.');
        }

        $validated = $request->validate([
            'status' => 'required|string|in:pending,assigned,in_progress,completed,cancelled,skipped,awaiting_inspection',
        ]);

        $newStatus = $validated['status'];

        if ($newStatus === 'in_progress') {
            $this->housekeepingService->startTask($task, $user);
        } else if ($newStatus === 'completed') {
            $this->housekeepingService->completeTask($task, $user);
        } else {
            $task->update(['status' => $newStatus]);
        }

        return redirect()->route('tenant.housekeeping.index')->with('success', 'Task status updated.');
    }

    public function approveInspection(Request $request, HousekeepingTask $task)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        if ($task->business_id !== $user->business_id) {
            abort(403);
        }

        $request->validate(['remarks' => 'nullable|string']);
        $this->housekeepingService->approveInspection($task, $user, $request->input('remarks'));

        return redirect()->route('tenant.housekeeping.index')->with('success', 'Housekeeping inspection APPROVED. Room is now available.');
    }

    public function rejectInspection(Request $request, HousekeepingTask $task)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        if ($task->business_id !== $user->business_id) {
            abort(403);
        }

        $request->validate(['remarks' => 'required|string']);
        $this->housekeepingService->rejectInspection($task, $user, $request->input('remarks'));

        return redirect()->route('tenant.housekeeping.index')->with('warning', 'Housekeeping inspection REJECTED. Task returned to cleaner.');
    }

    public function skipTask(Request $request, HousekeepingTask $task)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        if ($task->business_id !== $user->business_id) {
            abort(403);
        }

        $request->validate(['reason' => 'required|string']);
        $this->housekeepingService->skipTask($task, $user, $request->input('reason'));

        return redirect()->route('tenant.housekeeping.index')->with('success', 'Housekeeping task marked as skipped.');
    }

    public function assignStaff(Request $request, HousekeepingTask $task)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        if ($task->business_id !== $user->business_id) {
            abort(403);
        }

        $validated = $request->validate([
            'assigned_to' => [
                'nullable',
                Rule::exists('users', 'id')->where('business_id', $user->business_id),
            ],
        ]);

        $task->update([
            'assigned_to' => $validated['assigned_to'],
            'status' => ($task->status === 'pending' && !empty($validated['assigned_to'])) ? 'assigned' : $task->status,
        ]);

        $staffName = $task->assignedStaff ? $task->assignedStaff->name : 'Unassigned';
        return redirect()->back()->with('success', "Housekeeper updated to {$staffName} for Room " . ($task->room->room_number ?? ''));
    }

    public function quickRoomClean(Request $request, Room $room)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        if ($room->business_id !== $user->business_id) {
            abort(403);
        }

        $this->housekeepingService->quickRoomClean($room, $user);

        return redirect()->back()->with('success', 'Cleaning task created/assigned for Room ' . $room->room_number);
    }

    public function bulkAssign(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        $validated = $request->validate([
            'room_ids' => 'required|array|min:1',
            'room_ids.*' => [
                Rule::exists('rooms', 'id')->where('business_id', $user->business_id),
            ],
            'assigned_to' => [
                'required',
                Rule::exists('users', 'id')->where('business_id', $user->business_id),
            ],
            'task_type' => 'nullable|string|in:stayover,checkout_cleaning,deep_clean,inspection,turndown,cleaning',
            'priority' => 'nullable|string|in:low,medium,high,urgent',
        ]);

        $housekeeper = User::find($validated['assigned_to']);
        $assignedCount = 0;

        foreach ($validated['room_ids'] as $roomId) {
            $room = Room::where('business_id', $user->business_id)->find($roomId);
            if (!$room) continue;

            $hasActiveGuest = $this->housekeepingService->roomHasActiveGuest($room, $user->business_id);
            $defaultTaskType = $hasActiveGuest ? 'stayover' : 'checkout_cleaning';
            $taskType = $validated['task_type'] ?? $defaultTaskType;
            $priority = $validated['priority'] ?? $this->housekeepingService->calculatePriority($room, $taskType);

            $task = HousekeepingTask::where('business_id', $user->business_id)
                ->where('room_id', $roomId)
                ->whereIn('status', ['pending', 'assigned', 'in_progress', 'awaiting_inspection'])
                ->first();

            if ($task) {
                $task->update([
                    'assigned_to' => $validated['assigned_to'],
                    'task_type' => $taskType,
                    'priority' => $priority,
                    'status' => 'assigned',
                ]);
            } else {
                $activeCheckIn = $room->activeCheckIn;
                HousekeepingTask::create([
                    'business_id' => $user->business_id,
                    'branch_id' => $room->branch_id,
                    'room_id' => $roomId,
                    'check_in_id' => $activeCheckIn ? $activeCheckIn->id : null,
                    'assigned_to' => $validated['assigned_to'],
                    'task_type' => $taskType,
                    'task_date' => now()->toDateString(),
                    'priority' => $priority,
                    'status' => 'assigned',
                    'scheduled_for' => now(),
                    'due_at' => now()->addMinutes(60),
                    'remarks' => 'Bulk assigned housekeeper task',
                ]);
            }

            if ($room->status !== 'out_of_service') {
                if ($hasActiveGuest) {
                    $room->update(['status' => 'occupied']);
                } else if ($room->status === 'available') {
                    $room->update(['status' => 'dirty']);
                }
            }

            $assignedCount++;
        }

        return redirect()->route('tenant.housekeeping.index')->with(
            'success',
            "Successfully assigned {$assignedCount} room(s) to housekeeper " . ($housekeeper->name ?? 'Staff') . "."
        );
    }

    public function cleanAll(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        $cleanedCount = $this->housekeepingService->cleanAll($user->business);

        return redirect()->route('tenant.housekeeping.index')->with(
            'success',
            "Safe Clean-All execution completed for {$cleanedCount} item(s)! Active guest stays preserved as occupied."
        );
    }

    public function cleanBulk(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        $validated = $request->validate([
            'task_ids' => 'nullable|array',
            'task_ids.*' => [
                Rule::exists('housekeeping_tasks', 'id')->where('business_id', $user->business_id),
            ],
            'room_ids' => 'nullable|array',
            'room_ids.*' => [
                Rule::exists('rooms', 'id')->where('business_id', $user->business_id),
            ],
        ]);

        $taskIds = $validated['task_ids'] ?? [];
        $roomIds = $validated['room_ids'] ?? [];

        $cleanedCount = $this->housekeepingService->cleanBulk($user->business, $taskIds, $roomIds, $user);

        return redirect()->route('tenant.housekeeping.index')->with(
            'success',
            "Selected {$cleanedCount} item(s) processed safely."
        );
    }

    public function destroy(HousekeepingTask $task)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping')) {
            abort(403);
        }

        if ($task->business_id !== $user->business_id) {
            abort(403);
        }

        $task->delete();

        return redirect()->route('tenant.housekeeping.index')->with('success', 'Housekeeping task deleted.');
    }
}
