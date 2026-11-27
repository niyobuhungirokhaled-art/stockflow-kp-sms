<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Business extends Model
{
    use HasFactory;

    protected static function booted()
    {
        static::deleting(function ($business) {
            // Cleanup Product Images
            foreach ($business->products as $product) {
                if ($product->image) {
                    Storage::disk('public')->delete($product->image);
                }
            }

            // Cleanup User Profiles
            foreach ($business->users as $user) {
                if ($user->profile_image) {
                    $path = public_path($user->profile_image);
                    if (file_exists($path)) {
                        @unlink($path);
                    }
                }
            }

            // Cleanup Business Logo
            if ($business->logo) {
                Storage::disk('public')->delete($business->logo);
            }
        });
    }

    protected $fillable = [
        'name',
        'code',
        'phone',
        'email',
        'address',
        'logo',
        'status',
        'plan_id',
        'business_category_id',
        'subscription_status',
        'subscription_ends_at',
    ];

    protected $casts = [
        'subscription_ends_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(BusinessCategory::class, 'business_category_id');
    }

    public function plan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class);
    }

    public function hasPermission(string $permissionName): bool
    {
        return $this->plan ? $this->plan->hasPermission($permissionName) : false;
    }

    public function activeSubscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function isTrial(): bool
    {
        return $this->activeSubscription?->status === 'trial';
    }

    public function isTrialExpired(): bool
    {
        $subscription = $this->activeSubscription;

        if (!$subscription) {
            return true;
        }

        if (in_array($subscription->status, ['expired', 'cancelled'])) {
            return true;
        }

        if ($subscription->status === 'trial') {
            return $subscription->trial_ends_at ? now()->gt($subscription->trial_ends_at) : true;
        }

        if ($subscription->status === 'active') {
            return $subscription->end_date ? now()->gt($subscription->end_date) : false;
        }

        return false;
    }

    public function settings(): HasOne
    {
        return $this->hasOne(Setting::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    /**
     * Angalia kama idadi ya matawi active imezidi kikomo cha plan
     */
    public function branchLimitExceeded(): bool
    {
        if (!$this->plan) {
            return false;
        }

        $max = $this->plan->max_dukas;
        if (is_null($max) || $max <= 0) {
            return false;
        }

        return $this->branches()->where('status', 'active')->count() > $max;
    }

    /**
     * Idadi ya matawi ya ziada yanayohitaji kuzimwa
     */
    public function excessBranchesCount(): int
    {
        if (!$this->branchLimitExceeded()) {
            return 0;
        }

        return $this->branches()->where('status', 'active')->count() - $this->plan->max_dukas;
    }
    /**
     * Scope for businesses with an active subscription (trial or active and not expired)
     */
    public function scopeWithActiveSubscription(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereHas('activeSubscription', function ($q) {
            $q->whereIn('status', ['active', 'trial'])
                ->where(function ($sub) {
                    $sub->where('status', 'trial')
                        ->where('trial_ends_at', '>', now());
                })
                ->orWhere(function ($sub) {
                    $sub->where('status', 'active')
                        ->where('end_date', '>', now());
                });
        });
    }

    /**
     * Get the business owner user.
     */
    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', 'business_owner');
    }
}
