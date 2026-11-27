<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'max_dukas',
        'max_staff', // ✅ imeongezwa
        'max_rooms', // ✅ imeongezwa kwa ajili ya hotel module
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'max_dukas' => 'integer',
        'max_staff' => 'integer', // ✅ muhimu
        'max_rooms' => 'integer', // ✅ muhimu
        'is_active' => 'boolean',
    ];

    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'plan_permissions')
            ->withTimestamps();
    }

    public function hasPermission(string $permissionName): bool
    {
        return $this->permissions()
            ->where('name', $permissionName)
            ->exists();
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class);
    }

    /**
     * Angalia kama bado anaweza kuongeza staff
     */
    public function canAddStaff(int $currentStaffCount): bool
    {
        // null au 0 = unlimited
        if (is_null($this->max_staff) || $this->max_staff <= 0) {
            return true;
        }

        return $currentStaffCount < $this->max_staff;
    }

    /**
     * Angalia kama bado anaweza kuongeza matawi (dukas)
     */
    public function canAddBranch(int $currentBranchCount): bool
    {
        if (is_null($this->max_dukas) || $this->max_dukas <= 0) {
            return true;
        }

        return $currentBranchCount < $this->max_dukas;
    }

    /**
     * Angalia kama bado anaweza kuongeza vyumba (rooms) vya hotel
     */
    public function canAddRoom(int $currentRoomCount): bool
    {
        if (is_null($this->max_rooms) || $this->max_rooms <= 0) {
            return true;
        }

        return $currentRoomCount < $this->max_rooms;
    }
}
