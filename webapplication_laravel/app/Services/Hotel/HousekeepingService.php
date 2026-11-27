<?php

namespace App\Services\Hotel;

use App\Models\Business;
use App\Models\CheckIn;
use App\Models\HousekeepingTask;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HousekeepingService
{
    /**
     * Determine if a room currently has an active checked-in guest.
     */
    public function roomHasActiveGuest(Room|int $room, ?int $businessId = null): bool
    {
        $roomId = $room instanceof Room ? $room->id : $room;
        $query = CheckIn::where('room_id', $roomId)
            ->where('status', 'checked_in');

        if ($businessId) {
            $query->where('business_id', $businessId);
        }

        return $query->exists();
    }

    /**
     * Calculate task priority based on room and task type.
     */
    public function calculatePriority(Room $room, string $taskType): string
    {
        if ($taskType === 'checkout_cleaning') {
            // Check if there is an upcoming reservation for this room today
            $hasSameDayArrival = ReservationRoom::where('room_id', $room->id)
                ->whereIn('status', ['confirmed', 'reserved', 'checked_in'])
                ->whereHas('reservation', function ($q) {
                    $q->whereDate('check_in_date', today());
                })
                ->exists();

            return $hasSameDayArrival ? 'urgent' : 'high';
        }

        return match ($taskType) {
            'stayover' => 'medium',
            'deep_clean' => 'medium',
            'inspection' => 'medium',
            'turndown' => 'low',
            default => 'medium',
        };
    }

    /**
     * Create an idempotent checkout cleaning task when a guest checks out.
     */
    /**
     * Build stayover schedule times (scheduled_for and due_at) for a given date and settings.
     *
     * @return array{scheduled_for: Carbon, due_at: Carbon, stayover_start: Carbon, stayover_end: Carbon, duration: int}
     */
    public function buildStayoverSchedule(Carbon|string $taskDate, ?object $settings = null, string $timezone = 'UTC'): array
    {
        $dateStr = $taskDate instanceof Carbon ? $taskDate->toDateString() : $taskDate;

        $startStr = $settings->hk_stayover_start_time ?? ($settings->hk_start_time ?? '09:00');
        $endStr = $settings->hk_stayover_end_time ?? ($settings->hk_end_time ?? '14:00');
        $duration = (int) ($settings->hk_default_duration ?? 30);

        $stayoverStart = Carbon::createFromFormat('Y-m-d H:i', $dateStr . ' ' . $startStr, $timezone);
        $stayoverEnd = Carbon::createFromFormat('Y-m-d H:i', $dateStr . ' ' . $endStr, $timezone);

        $scheduledFor = $stayoverStart->copy();
        $dueAt = $scheduledFor->copy()->addMinutes($duration);

        if ($dueAt->gt($stayoverEnd)) {
            $dueAt = $stayoverEnd->copy();
        }

        return [
            'scheduled_for' => $scheduledFor,
            'due_at' => $dueAt,
            'stayover_start' => $stayoverStart,
            'stayover_end' => $stayoverEnd,
            'duration' => $duration,
        ];
    }

    /**
     * Build checkout schedule times (scheduled_for and due_at) for checkout cleaning.
     *
     * @return array{scheduled_for: Carbon, due_at: Carbon, duration: int}
     */
    public function buildCheckoutSchedule(?object $settings = null, string $timezone = 'UTC'): array
    {
        $localNow = Carbon::now($timezone);
        $duration = (int) ($settings->hk_checkout_cleaning_duration ?? 60);

        return [
            'scheduled_for' => $localNow,
            'due_at' => $localNow->copy()->addMinutes($duration),
            'duration' => $duration,
        ];
    }

    /**
     * Create an idempotent checkout cleaning task when a guest checks out.
     */
    public function createCheckoutCleaning(CheckIn $checkIn): ?HousekeepingTask
    {
        $business = $checkIn->business;
        $settings = $business ? $business->settings : null;
        $room = $checkIn->room;

        if ($settings && isset($settings->hk_auto_dirty_checkout) && !$settings->hk_auto_dirty_checkout) {
            return null;
        }

        $timezone = $settings?->timezone
            ?? $business?->timezone
            ?? config('app.timezone', 'UTC');

        $schedule = $this->buildCheckoutSchedule($settings, $timezone);
        $inspectionRequired = $settings ? ($settings->hk_inspection_required ?? false) : false;

        $taskDate = Carbon::now($timezone)->toDateString();
        $priority = $room ? $this->calculatePriority($room, 'checkout_cleaning') : 'high';

        // Derive branch_id directly from room/checkIn entity for tenant isolation
        $branchId = $checkIn->branch_id ?? ($room ? $room->branch_id : null);

        // Update room status to dirty upon checkout (NEVER override out_of_service)
        if ($room && $room->status !== 'out_of_service') {
            $room->update(['status' => 'dirty']);
        }

        // Complete any older open tasks for this room so duplicate tasks do not accumulate
        if ($room) {
            HousekeepingTask::where('business_id', $checkIn->business_id)
                ->where('room_id', $room->id)
                ->whereIn('status', ['pending', 'in_progress'])
                ->where('check_in_id', '!=', $checkIn->id)
                ->update(['status' => 'completed', 'completion_time' => now()]);
        }

        // Idempotent creation using check_in_id & task_type
        return HousekeepingTask::firstOrCreate(
            [
                'business_id' => $checkIn->business_id,
                'room_id' => $checkIn->room_id,
                'check_in_id' => $checkIn->id,
                'task_type' => 'checkout_cleaning',
            ],
            [
                'branch_id' => $branchId,
                'reservation_room_id' => $checkIn->reservation_id ? ReservationRoom::where('reservation_id', $checkIn->reservation_id)->where('room_id', $checkIn->room_id)->value('id') : null,
                'task_date' => $taskDate,
                'priority' => $priority,
                'status' => 'pending',
                'scheduled_for' => $schedule['scheduled_for'],
                'due_at' => $schedule['due_at'],
                'inspection_required' => $inspectionRequired,
                'remarks' => 'Checkout cleaning for guest: ' . ($checkIn->guest->full_name ?? 'Guest') . ' (Room ' . ($room->room_number ?? '') . ')',
            ]
        );
    }

    /**
     * Generate daily stayover tasks for active check-ins of a business.
     */
    public function generateStayoverTasksForToday(Business $business, bool $ignoreWindow = false): int
    {
        $settings = $business->settings;
        if ($settings) {
            if (isset($settings->hk_stayover_enabled) && !$settings->hk_stayover_enabled) {
                return 0;
            }
            if (isset($settings->hk_auto_daily_task) && !$settings->hk_auto_daily_task) {
                return 0;
            }
        }

        $timezone = $settings?->timezone
            ?? $business->timezone
            ?? config('app.timezone', 'UTC');

        $localNow = Carbon::now($timezone);
        $taskDate = $localNow->toDateString();

        $schedule = $this->buildStayoverSchedule($taskDate, $settings, $timezone);

        if (!$ignoreWindow) {
            if ($localNow->lt($schedule['stayover_start'])) {
                // Too early — skip for now until stayover window starts
                return 0;
            }

            if ($localNow->gt($schedule['stayover_end'])) {
                // Too late — do not auto-create today's stayover task after window ends
                return 0;
            }
        }

        $activeCheckIns = CheckIn::where('business_id', $business->id)
            ->where('status', 'checked_in')
            ->with(['room', 'guest'])
            ->get();

        $createdCount = 0;

        foreach ($activeCheckIns as $checkIn) {
            // Do not create stayover task on the check-in day itself
            $checkInDateTime = Carbon::parse($checkIn->check_in_time)->setTimezone($timezone);
            $checkInDate = $checkInDateTime->toDateString();
            if ($checkInDate === $taskDate) {
                continue;
            }

            $stayDays = max(1, (int) $checkInDateTime->diffInDays($localNow) + 1);
            $branchId = $checkIn->branch_id ?? ($checkIn->room ? $checkIn->room->branch_id : null);
            $reservationRoomId = $checkIn->reservation_id ? ReservationRoom::where('reservation_id', $checkIn->reservation_id)->where('room_id', $checkIn->room_id)->value('id') : null;

            $task = HousekeepingTask::firstOrCreate(
                [
                    'business_id' => $business->id,
                    'room_id' => $checkIn->room_id,
                    'check_in_id' => $checkIn->id,
                    'task_type' => 'stayover',
                    'task_date' => $taskDate,
                ],
                [
                    'branch_id' => $branchId,
                    'reservation_room_id' => $reservationRoomId,
                    'priority' => 'medium',
                    'status' => 'pending',
                    'scheduled_for' => $schedule['scheduled_for'],
                    'due_at' => $schedule['due_at'],
                    'inspection_required' => false,
                    'remarks' => 'Daily stayover housekeeping (Day ' . $stayDays . ') for guest: ' . ($checkIn->guest->full_name ?? 'Guest'),
                ]
            );

            if ($task->wasRecentlyCreated) {
                // Ensure occupied room stays occupied
                if ($checkIn->room && $checkIn->room->status !== 'out_of_service') {
                    $checkIn->room->update(['status' => 'occupied']);
                }

                $createdCount++;
            }
        }

        return $createdCount;
    }

    /**
     * Start a housekeeping task (pending/assigned -> in_progress).
     */
    public function startTask(HousekeepingTask $task, User $user): HousekeepingTask
    {
        $task->update([
            'status' => 'in_progress',
            'start_time' => $task->start_time ?? now(),
        ]);

        $room = $task->room;
        if ($room && $room->status !== 'out_of_service') {
            $hasActiveGuest = $this->roomHasActiveGuest($room, $task->business_id);
            if ($hasActiveGuest) {
                $room->update(['status' => 'occupied']);
            } else if (in_array($task->task_type, ['checkout_cleaning', 'deep_clean', 'cleaning'])) {
                $room->update(['status' => 'cleaning']);
            }
        }

        return $task;
    }

    /**
     * Complete a housekeeping task with safe state transitions & optional inspection.
     */
    public function completeTask(HousekeepingTask $task, User $user): HousekeepingTask
    {
        $room = $task->room;
        $hasActiveGuest = $room ? $this->roomHasActiveGuest($room, $task->business_id) : false;

        if ($task->inspection_required && in_array($task->task_type, ['checkout_cleaning', 'deep_clean', 'cleaning']) && !$hasActiveGuest) {
            $task->update([
                'status' => 'awaiting_inspection',
                'completion_time' => now(),
            ]);

            if ($room && $room->status !== 'out_of_service') {
                $room->update(['status' => 'cleaning']);
            }
        } else {
            $task->update([
                'status' => 'completed',
                'completion_time' => $task->completion_time ?? now(),
            ]);

            if ($room && $room->status !== 'out_of_service') {
                if ($hasActiveGuest) {
                    $room->update(['status' => 'occupied']);
                } else {
                    $room->update(['status' => 'available']);
                }
            }
        }

        // Close any other open duplicate tasks for this room
        if ($room) {
            HousekeepingTask::where('business_id', $task->business_id)
                ->where('room_id', $room->id)
                ->whereIn('status', ['pending', 'in_progress', 'awaiting_inspection'])
                ->where('id', '!=', $task->id)
                ->update(['status' => 'completed', 'completion_time' => now()]);
        }

        return $task;
    }

    /**
     * Approve supervisor inspection (awaiting_inspection -> completed).
     */
    public function approveInspection(HousekeepingTask $task, User $inspector, ?string $remarks = null): HousekeepingTask
    {
        $updatedRemarks = $task->remarks;
        if (!empty($remarks)) {
            $updatedRemarks .= "\n[Inspection Approved by " . $inspector->name . "]: " . $remarks;
        }

        $task->update([
            'status' => 'completed',
            'inspected_by' => $inspector->id,
            'inspected_at' => now(),
            'remarks' => $updatedRemarks,
        ]);

        $room = $task->room;
        if ($room && $room->status !== 'out_of_service') {
            $hasActiveGuest = $this->roomHasActiveGuest($room, $task->business_id);
            if ($hasActiveGuest) {
                $room->update(['status' => 'occupied']);
            } else {
                $room->update(['status' => 'available']);
            }
        }

        return $task;
    }

    /**
     * Reject supervisor inspection (awaiting_inspection -> in_progress).
     */
    public function rejectInspection(HousekeepingTask $task, User $inspector, string $remarks): HousekeepingTask
    {
        $updatedRemarks = $task->remarks . "\n[Inspection Failed by " . $inspector->name . "]: " . $remarks;

        $task->update([
            'status' => 'in_progress',
            'inspected_by' => $inspector->id,
            'inspected_at' => now(),
            'remarks' => $updatedRemarks,
        ]);

        $room = $task->room;
        if ($room && $room->status !== 'out_of_service') {
            $hasActiveGuest = $this->roomHasActiveGuest($room, $task->business_id);
            if ($hasActiveGuest) {
                $room->update(['status' => 'occupied']);
            } else {
                $room->update(['status' => 'cleaning']);
            }
        }

        return $task;
    }

    /**
     * Skip a cleaning task (e.g. Guest requested DND / Skip).
     */
    public function skipTask(HousekeepingTask $task, User $user, string $reason): HousekeepingTask
    {
        $task->update([
            'status' => 'skipped',
            'remarks' => ($task->remarks ? $task->remarks . "\n" : '') . "[Skipped/DND by " . $user->name . "]: " . $reason,
        ]);

        $room = $task->room;
        if ($room && $room->status !== 'out_of_service') {
            $hasActiveGuest = $this->roomHasActiveGuest($room, $task->business_id);
            if ($hasActiveGuest) {
                $room->update(['status' => 'occupied']);
            }
        }

        return $task;
    }

    /**
     * Quick 1-click room cleaning trigger.
     */
    public function quickRoomClean(Room $room, User $user, ?string $notes = null): HousekeepingTask
    {
        $hasActiveGuest = $this->roomHasActiveGuest($room, $room->business_id);
        $taskType = $hasActiveGuest ? 'stayover' : 'checkout_cleaning';
        $priority = $this->calculatePriority($room, $taskType);
        $todayDate = now()->toDateString();

        $activeCheckIn = $room->activeCheckIn;

        $task = HousekeepingTask::where('business_id', $room->business_id)
            ->where('room_id', $room->id)
            ->whereIn('status', ['pending', 'in_progress', 'awaiting_inspection'])
            ->first();

        if ($task) {
            return $task;
        }

        $task = HousekeepingTask::create([
            'business_id' => $room->business_id,
            'branch_id' => $room->branch_id,
            'room_id' => $room->id,
            'check_in_id' => $activeCheckIn ? $activeCheckIn->id : null,
            'reservation_room_id' => $activeCheckIn && $activeCheckIn->reservation_id ? ReservationRoom::where('reservation_id', $activeCheckIn->reservation_id)->where('room_id', $room->id)->value('id') : null,
            'task_type' => $taskType,
            'task_date' => $todayDate,
            'priority' => $priority,
            'status' => 'pending',
            'scheduled_for' => now(),
            'due_at' => now()->addMinutes(60),
            'remarks' => $notes ?? 'Quick 1-click room clean triggered',
        ]);

        if ($room->status !== 'out_of_service') {
            if ($hasActiveGuest) {
                $room->update(['status' => 'occupied']);
            } else {
                $room->update(['status' => 'dirty']);
            }
        }

        return $task;
    }

    /**
     * Safely complete all active housekeeping tasks for a business.
     */
    public function cleanAll(Business $business, ?int $branchId = null): int
    {
        $query = HousekeepingTask::where('business_id', $business->id)
            ->whereIn('status', ['pending', 'assigned', 'in_progress', 'awaiting_inspection']);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $activeTasks = $query->get();
        $cleanedCount = 0;

        foreach ($activeTasks as $task) {
            // Override inspection for bulk clean all to complete directly
            $task->update([
                'status' => 'completed',
                'start_time' => $task->start_time ?? now(),
                'completion_time' => now(),
            ]);

            $room = $task->room;
            if ($room && $room->status !== 'out_of_service') {
                $hasActiveGuest = $this->roomHasActiveGuest($room, $business->id);
                if ($hasActiveGuest) {
                    $room->update(['status' => 'occupied']);
                } else {
                    $room->update(['status' => 'available']);
                }
            }

            $cleanedCount++;
        }

        // For dirty rooms without tasks: if active guest exists set occupied; if no active guest exists generate checkout_cleaning task
        $roomQuery = Room::where('business_id', $business->id)->where('status', 'dirty');
        if ($branchId) {
            $roomQuery->where('branch_id', $branchId);
        }
        $dirtyRooms = $roomQuery->get();

        foreach ($dirtyRooms as $room) {
            $hasActiveGuest = $this->roomHasActiveGuest($room, $business->id);
            if ($hasActiveGuest) {
                $room->update(['status' => 'occupied']);
                $cleanedCount++;
            } else {
                // Check if task exists; if not create one or keep dirty
                $hasTask = HousekeepingTask::where('room_id', $room->id)->whereIn('status', ['pending', 'in_progress'])->exists();
                if (!$hasTask) {
                    // Create pending task instead of blindly forcing to available
                    HousekeepingTask::create([
                        'business_id' => $business->id,
                        'branch_id' => $room->branch_id,
                        'room_id' => $room->id,
                        'task_type' => 'checkout_cleaning',
                        'task_date' => now()->toDateString(),
                        'priority' => 'high',
                        'status' => 'pending',
                        'scheduled_for' => now(),
                        'due_at' => now()->addMinutes(60),
                        'remarks' => 'Auto-generated turnover cleaning task from bulk clean safety check',
                    ]);
                }
            }
        }

        return $cleanedCount;
    }

    /**
     * Safely complete selected bulk tasks and rooms.
     */
    public function cleanBulk(Business $business, array $taskIds = [], array $roomIds = [], ?User $user = null): int
    {
        $cleanedCount = 0;

        if (!empty($taskIds)) {
            $tasks = HousekeepingTask::where('business_id', $business->id)
                ->whereIn('id', $taskIds)
                ->get();

            foreach ($tasks as $task) {
                $this->completeTask($task, $user ?? auth()->user());
                $cleanedCount++;
            }
        }

        if (!empty($roomIds)) {
            $rooms = Room::where('business_id', $business->id)
                ->whereIn('id', $roomIds)
                ->get();

            foreach ($rooms as $room) {
                $hasActiveGuest = $this->roomHasActiveGuest($room, $business->id);
                if ($hasActiveGuest) {
                    $room->update(['status' => 'occupied']);
                } else if ($room->status === 'dirty') {
                    $room->update(['status' => 'available']);
                }
                $cleanedCount++;
            }
        }

        return $cleanedCount;
    }
}
