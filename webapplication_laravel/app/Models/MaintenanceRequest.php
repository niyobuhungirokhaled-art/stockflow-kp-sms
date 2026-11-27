<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaintenanceRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'room_id',
        'reported_by',
        'area',
        'category',
        'priority',
        'problem_description',
        'image_path',
        'status',
        'assigned_to',
        'estimated_cost',
        'actual_cost',
        'resolution_notes',
        'scheduled_date',
        'completed_at',
    ];

    protected $casts = [
        'estimated_cost' => 'decimal:2',
        'actual_cost'    => 'decimal:2',
        'scheduled_date' => 'datetime',
        'completed_at'   => 'datetime',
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

    public function assignedStaff()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
