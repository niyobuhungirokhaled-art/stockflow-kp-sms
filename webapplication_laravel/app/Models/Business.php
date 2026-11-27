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
            
            // Cleanup Business Banner
            if ($business->banner) {
                Storage::disk('public')->delete($business->banner);
            }

            // Cleanup Invoice Settings Stamp & Signature
            if ($business->invoiceSetting) {
                if ($business->invoiceSetting->digital_signature) {
                    Storage::disk('public')->delete($business->invoiceSetting->digital_signature);
                }
                if ($business->invoiceSetting->stamp) {
                    Storage::disk('public')->delete($business->invoiceSetting->stamp);
                }
            }

            // Cleanup Lounge Images
            foreach ($business->loungeImages as $loungeImage) {
                if ($loungeImage->image_path) {
                    Storage::disk('public')->delete($loungeImage->image_path);
                }
            }
        });
    }

    protected $fillable = [
        'is_testing_account',
        'name',
        'code',
        'phone',
        'email',
        'address',
        'logo',
        'banner',
        'status',
        'vat_number',
        'vrn',
        'plan_id',
        'business_category_id',
        'subscription_status',
        'subscription_ends_at',
        'type',
        'enable_housekeeping',
        'enable_laundry',
    ];

    protected $casts = [
        'is_testing_account' => 'boolean',
        'subscription_ends_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'enable_housekeeping' => 'boolean',
        'enable_laundry' => 'boolean',
    ];

    public function supportsSerialTracking(?int $branchId = null): bool
    {
        if (strtolower(trim((string) $this->category?->slug)) === 'electronics'
            || strtolower(trim((string) $this->category?->name)) === 'electronics') {
            return true;
        }

        if ($this->relationLoaded('branches')) {
            if ($branchId) {
                $branch = $this->branches->firstWhere('id', $branchId);
                return (bool) $branch?->isElectronics();
            }
            return $this->branches->contains(fn ($b) => $b->isElectronics());
        }

        if (! $this->exists) {
            return false;
        }

        try {
            if ($branchId) {
                $branch = $this->branches()->find($branchId);
                return (bool) $branch?->isElectronics();
            }

            return $this->branches()->get()->contains(fn ($b) => $b->isElectronics());
        } catch (\Throwable $e) {
            return false;
        }
    }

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

    public function workspaceTasks(): HasMany
    {
        return $this->hasMany(WorkspaceTask::class);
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

    /** Separate test tenants without changing their subscription or access permissions. */
    public function scopeSubscriptionGroup(\Illuminate\Database\Eloquent\Builder $query, string $group): \Illuminate\Database\Eloquent\Builder
    {
        if ($group === 'testing') {
            return $query->where('is_testing_account', true);
        }
        if ($group === 'all') {
            return $query;
        }
        $query->where('is_testing_account', false);
        $live = function ($subscription) {
            $subscription->where(function ($active) {
                $active->where('status', 'active')->where(function ($end) {
                    $end->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString());
                });
            })->orWhere(function ($trial) {
                $trial->where('status', 'trial')->where('trial_ends_at', '>=', now()->toDateString());
            });
        };
        return $group === 'live'
            ? $query->whereHas('activeSubscription', $live)
            : $query->whereDoesntHave('activeSubscription', $live);
    }

    public function activeSubscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (empty($this->logo)) {
            return null;
        }

        if (str_starts_with($this->logo, 'http://') || str_starts_with($this->logo, 'https://') || str_starts_with($this->logo, 'data:')) {
            return $this->logo;
        }

        return asset('storage/' . ltrim($this->logo, '/'));
    }

    public function getBannerUrlAttribute(): ?string
    {
        if (empty($this->banner)) {
            return null;
        }

        if (str_starts_with($this->banner, 'http://') || str_starts_with($this->banner, 'https://') || str_starts_with($this->banner, 'data:')) {
            return $this->banner;
        }

        return asset('storage/' . ltrim($this->banner, '/'));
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

    public function accountingAccounts(): HasMany
    {
        return $this->hasMany(AccountingAccount::class);
    }

    public function accountingFiscalYears(): HasMany
    {
        return $this->hasMany(AccountingFiscalYear::class);
    }

    public function invoiceSetting(): HasOne
    {
        return $this->hasOne(InvoiceSetting::class);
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

    public function isPos(): bool
    {
        return $this->type === 'pos';
    }

    public function isService(): bool
    {
        return $this->type === 'service';
    }

    public function isBoth(): bool
    {
        return $this->type === 'both' || empty($this->type);
    }

    public function supportsPos(): bool
    {
        return $this->isPos() || $this->isBoth();
    }

    public function supportsService(): bool
    {
        return $this->isService() || $this->isBoth();
    }

    /**
     * Check if the business belongs to the Hotel / Guest Lounge category.
     */
    public function isHotel(): bool
    {
        $catSlug = strtolower($this->category->slug ?? '');
        $catName = strtolower($this->category->name ?? '');
        return in_array($this->business_category_id, [20, 21, 22, 23]) 
            || in_array($catSlug, ['hotel', 'hotels', 'guest_lounge', 'guest_launge', 'guest-lounge', 'guest-house', 'lodging', 'rooms', 'hospitality', 'hotel-guest-lounge'])
            || str_contains($catSlug, 'hotel')
            || str_contains($catName, 'hotel')
            || str_contains($catSlug, 'lounge')
            || str_contains($catName, 'lounge')
            || str_contains($catSlug, 'guest')
            || str_contains($catName, 'guest');
    }

    public function hasMinibar(): bool
    {
        return $this->isHotel() && ($this->settings?->hotel_minibar_enabled ?? true);
    }

    public function hasLaundry(): bool
    {
        return $this->isHotel() && ($this->enable_laundry ?? ($this->settings?->hotel_laundry_enabled ?? true));
    }

    public function hasHousekeeping(): bool
    {
        return $this->isHotel() && ($this->enable_housekeeping ?? true);
    }

    public function canChargeToRoom(): bool
    {
        return $this->isHotel() && ($this->settings?->hotel_charge_to_room_enabled ?? true);
    }

    public function hasRoomService(): bool
    {
        return $this->isHotel() && ($this->settings?->hotel_room_service_enabled ?? true);
    }

    public function hasExternalOutlets(): bool
    {
        return $this->isHotel() && ($this->settings?->hotel_external_outlets_enabled ?? true);
    }

    /**
     * Get the storefront URL for this business (Hotel frontend or standard Storefront).
     */
    public function getStorefrontUrl($branchId = null): string
    {
        $bId = $branchId ?? $this->branches()->where('status', 'active')->first()?->id;

        $host = request()->getHost();
        $scheme = request()->getScheme();

        if ($host === 'localhost' || $host === '127.0.0.1' || $host === '127.0.1.1') {
            try {
                $lanIp = trim(explode(' ', exec('hostname -I'))[0] ?? '');
                if ($lanIp && filter_var($lanIp, FILTER_VALIDATE_IP) && $lanIp !== '127.0.0.1') {
                    $host = $lanIp;
                }
            } catch (\Throwable $e) {}
        }

        if (env('STOREFRONT_URL')) {
            $ecommerceUrl = env('STOREFRONT_URL');
        } else {
            $ecommerceUrl = "{$scheme}://{$host}:3000";
        }

        if ($this->isHotel()) {
            $baseUrl = env('HOTEL_MANAGEMENT_URL', 'https://hospitality.stockflow.world');
            $encoded = $bId ? base64_encode($bId) : '';
            return $encoded ? ($baseUrl . '/?b=' . $encoded) : $baseUrl;
        }

        return $bId ? "{$ecommerceUrl}/store/{$bId}" : $ecommerceUrl;
    }

    public function loungeImages(): HasMany
    {
        return $this->hasMany(LoungeImage::class)->orderBy('sort_order', 'asc')->latest();
    }

    public function inventoryLocations(): HasMany
    {
        return $this->hasMany(InventoryLocation::class);
    }

    public function bgRemovalSubscriptions(): HasMany
    {
        return $this->hasMany(BgRemovalSubscription::class);
    }

    public function activeBgRemovalSubscription(): HasOne
    {
        return $this->hasOne(BgRemovalSubscription::class)
            ->where('status', 'active')
            ->where('ends_at', '>', now())
            ->latestOfMany('id');
    }

    public function bgRemovalPayments(): HasMany
    {
        return $this->hasMany(BgRemovalPayment::class);
    }

    public function bgRemovalJobs(): HasMany
    {
        return $this->hasMany(BgRemovalJob::class);
    }
}

