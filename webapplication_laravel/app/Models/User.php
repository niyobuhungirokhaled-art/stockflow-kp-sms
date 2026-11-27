<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements \Illuminate\Contracts\Auth\MustVerifyEmail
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
        'job_title',
        'status',
        'joining_date',
        'termination_date',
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
            'email_verification_required' => 'boolean',
            'phone_verification_required' => 'boolean',
            'phone_verified_at' => 'datetime',
            'password'          => 'hashed',
            'last_seen_at'      => 'datetime',
            'status'            => 'string',
            'joining_date'      => 'date',
            'termination_date'  => 'date',
        ];
    }

    public function markEmailAsUnverified(): bool
    {
        return $this->forceFill([
            'email_verified_at' => null,
        ])->save();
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
            'technician',
            'barmade',
            'waiter',
            'bartender',
            'dj',
            'bouncer',
            'receptionist',
            'housekeeper',
            'maintenance',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function stockCountTeamMember(): HasOne
    {
        return $this->hasOne(StockCountTeamMember::class);
    }

    public function belongsToStockCountTeam(): bool
    {
        return $this->stockCountTeamMember()->where('status', 'active')->exists();
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function salaries(): HasMany
    {
        return $this->hasMany(EmployeeSalary::class);
    }

    public function currentSalary(): HasOne
    {
        $today = now()->toDateString();

        return $this->hasOne(EmployeeSalary::class)
            ->where('status', 'active')
            ->whereDate('effective_from', '<=', $today)
            ->where(fn (Builder $query) => $query
                ->whereNull('effective_to')
                ->orWhereDate('effective_to', '>=', $today));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function customerProspects(): HasMany
    {
        return $this->hasMany(CustomerProspect::class, 'created_by');
    }

    public function customerVisits(): HasMany
    {
        return $this->hasMany(CustomerVisit::class, 'visited_by');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignedWorkspaceTasks(): HasMany
    {
        return $this->hasMany(WorkspaceTask::class, 'assigned_to');
    }

    public function createdWorkspaceTasks(): HasMany
    {
        return $this->hasMany(WorkspaceTask::class, 'created_by');
    }

    public function managedBranches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_user')->withTimestamps();
    }

    public function assignedBranchIds(): array
    {
        $primary = $this->getRawOriginal('branch_id') ?? $this->attributes['branch_id'] ?? null;
        $ids = $this->canAccessMultipleBranches()
            ? ($this->relationLoaded('managedBranches')
                ? $this->managedBranches->where('business_id', $this->business_id)->pluck('id')->all()
                : $this->managedBranches()->withoutGlobalScope('manager_branches')
                    ->where('branches.business_id', $this->business_id)->pluck('branches.id')->all())
            : [];

        return array_values(array_unique(array_map('intval', array_filter([...$ids, $primary]))));
    }

    // The web branch selection is request-local; the saved primary branch stays unchanged.
    public function getBranchIdAttribute($value)
    {
        $context = request()->attributes->get('manager_branch_context');
        return $this->canAccessMultipleBranches() && $context && (int) $context['user_id'] === (int) $this->id
            ? $context['branch_id'] : $value;
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withTimestamps();
    }

    /**
     * Get the service requests assigned to this user (technician)
     */
    public function assignedServiceRequests(): BelongsToMany
    {
        return $this->belongsToMany(ServiceRequest::class, 'service_request_user', 'user_id', 'service_request_id')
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
        if ($this->profile_image) {
            if (str_starts_with($this->profile_image, 'http://') || str_starts_with($this->profile_image, 'https://') || str_starts_with($this->profile_image, 'data:')) {
                return $this->profile_image;
            }
            if (str_starts_with($this->profile_image, '/')) {
                return asset(ltrim($this->profile_image, '/'));
            }
            if (file_exists(public_path('uploads/profiles/' . $this->profile_image))) {
                return asset('uploads/profiles/' . $this->profile_image);
            }
            if (file_exists(public_path('storage/' . ltrim($this->profile_image, '/')))) {
                return asset('storage/' . ltrim($this->profile_image, '/'));
            }
            if (Storage::disk('public')->exists($this->profile_image)) {
                return asset('storage/' . ltrim($this->profile_image, '/'));
            }
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&color=1264f4&background=edf4ff';
    }

    public function getAvatarAttribute(): ?string
    {
        return $this->profile_image ? $this->avatar_url : null;
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        return $this->profile_image ? $this->avatar_url : null;
    }

    /**
     * Inarudisha kama user yupo online ndani ya dakika 5
     */
    public function getIsOnlineAttribute(): bool
    {
        return $this->last_seen_at && \Illuminate\Support\Carbon::parse($this->last_seen_at)->gt(now()->subMinutes(5));
    }

    /*
    |--------------------------------------------------------------------------
    | ROLES
    |--------------------------------------------------------------------------
    */

    public function getDisplayRoleAttribute(): string
    {
        if (filled($this->job_title)) {
            return $this->job_title;
        }

        $key = 'messages.'.$this->role;

        return \Illuminate\Support\Facades\Lang::has($key)
            ? __($key) : \Illuminate\Support\Str::headline((string) $this->role);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isBusinessOwner(): bool
    {
        return $this->role === 'business_owner';
    }

    public function canAccessMultipleBranches(): bool
    {
        return in_array($this->role, ['manager', 'accountant'], true);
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
            'technician',
            'barmade',
            'waiter',
            'bartender',
            'dj',
            'bouncer',
            'receptionist',
            'housekeeper',
            'maintenance',
        ], true);
    }

    public function isTechnician(): bool
    {
        return $this->role === 'technician';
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
        return $this->isBusinessOwner() || $this->isStaff() || $this->isCustomer();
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
