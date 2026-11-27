<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HousekeepingTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'room_id',
        'reservation_room_id',
        'check_in_id',
        'assigned_to',
        'task_type',
        'task_date',
        'priority',
        'status',
        'start_time',
        'completion_time',
        'scheduled_for',
        'due_at',
        'inspection_required',
        'inspected_by',
        'inspected_at',
        'remarks',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'completion_time' => 'datetime',
        'scheduled_for' => 'datetime',
        'due_at' => 'datetime',
        'inspected_at' => 'datetime',
        'task_date' => 'date',
        'inspection_required' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function reservationRoom()
    {
        return $this->belongsTo(ReservationRoom::class, 'reservation_room_id');
    }

    public function checkIn()
    {
        return $this->belongsTo(CheckIn::class, 'check_in_id');
    }

    public function assignedStaff()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function inspector()
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function isOverdue(): bool
    {
        if (in_array($this->status, ['completed', 'cancelled', 'skipped'])) {
            return false;
        }

        return $this->due_at !== null && now()->greaterThan($this->due_at);
    }
}
