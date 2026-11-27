<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'business_id',
        'branch_id',
        'role',
        'status',
        'profile_image',
        'last_seen_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'last_seen_at'      => 'datetime',
            'status'            => 'string',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /**
     * Scope ya kupata watumiaji wa business moja tu
     */
    public function scopeForBusiness(Builder $query, $businessId): Builder
    {
        return $query->where('business_id', $businessId);
    }

    /**
     * Scope ya kupata staff users
     */
    public function scopeStaff(Builder $query): Builder
    {
        return $query->whereIn('role', [
            'manager',
            'seller',
            'store_keeper',
            'accountant',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS
    |--------------------------------------------------------------------------
    */

    /**
     * Inarudisha URL ya picha au avatar placeholder
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->profile_image && Storage::disk('public')->exists($this->profile_image)) {
            return Storage::url($this->profile_image);
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&color=7F9CF5&background=EBF4FF';
    }

    /**
     * Inarudisha kama user yupo online ndani ya dakika 5
     */
    public function getIsOnlineAttribute(): bool
    {
        return $this->last_seen_at && $this->last_seen_at->gt(now()->subMinutes(5));
    }

    /*
    |--------------------------------------------------------------------------
    | ROLES
    |--------------------------------------------------------------------------
    */

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isBusinessOwner(): bool
    {
        return $this->role === 'business_owner';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isSeller(): bool
    {
        return $this->role === 'seller';
    }

    public function isStoreKeeper(): bool
    {
        return $this->role === 'store_keeper';
    }

    public function isAccountant(): bool
    {
        return $this->role === 'accountant';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [
            'manager',
            'seller',
            'store_keeper',
            'accountant',
        ], true);
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function canLoginToBusinessApp(): bool
    {
        return $this->isBusinessOwner() || $this->isSeller() || $this->isCustomer();
    }

    /**
     * Inarudisha level ya data scope ya user
     */
    public function scopeLevel(): string
    {
        if ($this->isSuperAdmin()) {
            return 'global';
        }

        if ($this->isBusinessOwner()) {
            return 'business';
        }

        if ($this->isSeller()) {
            return 'branch';
        }

        if ($this->isStaff()) {
            return 'branch';
        }

        return 'unknown';
    }

    /*
    |--------------------------------------------------------------------------
    | PERMISSIONS
    |--------------------------------------------------------------------------
    */

    /**
     * Angalia kama user ana ruhusa fulani
     */
    public function hasPermission(string $permissionName): bool
    {
        if ($this->isBusinessOwner()) {
            return true;
        }

        if (! $this->relationLoaded('permissions')) {
            $this->load('permissions');
        }

        return $this->permissions->contains('name', $permissionName);
    }

    /**
     * Logic ya kuangalia kama user anaweza kuuza
     */
    public function canSell(): bool
    {
        return $this->hasPermission('create_sales')
            || $this->isBusinessOwner()
            || $this->isSeller();
    }
}
