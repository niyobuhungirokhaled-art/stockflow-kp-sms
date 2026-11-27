<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'room_type_id',
        'floor_id',
        'room_number',
        'name',
        'floor',
        'status',
        'has_minibar',
        'price_override',
        'notes',
    ];

    protected $casts = [
        'has_minibar' => 'boolean',
        'price_override' => 'decimal:2',
    ];

    public function minibarStocks()
    {
        return $this->hasMany(RoomMinibarStock::class, 'room_id');
    }

    public function minibarChecks()
    {
        return $this->hasMany(MinibarCheck::class, 'room_id');
    }

    public function latestMinibarCheck()
    {
        return $this->hasOne(MinibarCheck::class, 'room_id')->latestOfMany('checked_at');
    }

    /**
     * Compute room minibar stock health status cleanly.
     * Statuses:
     * - no_minibar (has_minibar = false)
     * - not_configured (has_minibar = true, but 0 assigned products)
     * - out_of_stock (at least 1 assigned product current_stock <= 0)
     * - low_stock (no zero stock, but at least 1 assigned product current_stock <= reorder_level or < par_level)
     * - healthy (all assigned products adequately stocked)
     */
    public function computeMinibarStockHealth(): string
    {
        if (!$this->has_minibar) {
            return 'no_minibar';
        }

        $assignedStocks = $this->minibarStocks;
        if ($assignedStocks->isEmpty()) {
            return 'not_configured';
        }

        $hasOutOfStock = false;
        $hasLowStock = false;

        foreach ($assignedStocks as $st) {
            $cur = (int) $st->current_stock;
            $reorder = (int) ($st->reorder_level ?? 1);
            $par = (int) ($st->par_level ?? 0);

            if ($cur <= 0) {
                $hasOutOfStock = true;
            } elseif ($cur <= $reorder || $cur < $par) {
                $hasLowStock = true;
            }
        }

        if ($hasOutOfStock) {
            return 'out_of_stock';
        }
        if ($hasLowStock) {
            return 'low_stock';
        }

        return 'healthy';
    }

    public function getQrUrlAttribute(): string
    {
        return url('/guest/room/' . $this->id);
    }

    public function floorRelation()
    {
        return $this->belongsTo(Floor::class, 'floor_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function reservationRooms()
    {
        return $this->hasMany(ReservationRoom::class);
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class);
    }

    public function activeCheckIn()
    {
        return $this->hasOne(CheckIn::class)->where('status', 'checked_in')->with(['guest', 'reservation', 'checkedInBy']);
    }

    public function hasActiveGuest(): bool
    {
        return $this->checkIns()->where('status', 'checked_in')->exists();
    }

    public function serviceRequests()
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('service_requests', 'room_id')) {
            return $this->hasMany(ServiceRequest::class, 'id')->whereRaw('1 = 0');
        }
        return $this->hasMany(ServiceRequest::class);
    }

    public function housekeepingTasks()
    {
        return $this->hasMany(HousekeepingTask::class);
    }

    public function latestHousekeepingTask()
    {
        return $this->hasOne(HousekeepingTask::class)->latestOfMany('created_at');
    }

    public function latestCompletedHousekeepingTask()
    {
        return $this->hasOne(HousekeepingTask::class)->where('status', 'completed')->latestOfMany('completion_time');
    }

    public function maintenanceRequests()
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function latestMaintenanceRequest()
    {
        return $this->hasOne(MaintenanceRequest::class)->latestOfMany('created_at');
    }

    public function latestCompletedMaintenanceRequest()
    {
        return $this->hasOne(MaintenanceRequest::class)->where('status', 'completed')->latestOfMany('completed_at');
    }

    public function guestInformation()
    {
        return $this->hasOne(RoomGuestInformation::class);
    }

    public function documents()
    {
        return $this->hasMany(RoomDocument::class)->orderBy('sort_order');
    }
}
