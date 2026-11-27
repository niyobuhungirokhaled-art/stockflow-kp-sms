<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope('manager_branches', function ($query) {
            $context = request()->attributes->get('manager_branch_context');
            if ($context) {
                $query->whereIn('branches.id', $context['assigned_ids'])
                    ->where('branches.business_id', $context['business_id']);
            }
        });
    }

    protected $fillable = [
        'business_id',
        'name',
        'logo',
        'type',
        'code',
        'phone',
        'whatsapp_number',
        'email',
        'website',
        'address',
        'description',
        'latitude',
        'longitude',
        'opening_time',
        'closing_time',
        'city',
        'country',
        'is_main',
        'status',
        'layout_settings',
        'social_links',
        'additional_information',
        'offers_nationwide_shipping',
        'min_order_amount',
        'shipping_regions',
        'shipping_fee_estimate',
        'shipping_carrier_notes',
        'payment_methods',
    ];

    protected $casts = [
        'is_main' => 'boolean',
        'offers_nationwide_shipping' => 'boolean',
        'min_order_amount' => 'decimal:2',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'shipping_fee_estimate' => 'decimal:2',
        'layout_settings' => 'array',
        'social_links' => 'array',
        'additional_information' => 'array',
        'shipping_regions' => 'array',
        'payment_methods' => 'array',
    ];

    protected $appends = ['supports_serial_tracking'];

    public function getSupportsSerialTrackingAttribute(): bool
    {
        return $this->isElectronics();
    }

    public function isElectronics(): bool
    {
        if (strtolower(trim((string) $this->type)) === 'electronics') return true;
        $business = $this->relationLoaded('business') ? $this->business : Business::with('category')->find($this->business_id);
        $category = $business?->category;
        return strtolower(trim((string) $category?->slug)) === 'electronics'
            || strtolower(trim((string) $category?->name)) === 'electronics';
    }

    /**
     * Check if this branch ships to a given region or nationwide.
     */
    public function shipsToRegion(?string $region = null): bool
    {
        if (!$this->offers_nationwide_shipping) {
            return false;
        }

        if (empty($region)) {
            return true;
        }

        $regions = $this->shipping_regions ?? [];
        if (empty($regions) || in-array('all', $regions) || in-array('Tanzania', $regions)) {
            return true;
        }

        foreach ($regions as $r) {
            if (strcasecmp($r, $region) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get a human readable summary of shipping capabilities.
     */
    public function getShippingSummaryAttribute(): string
    {
        if (!$this->offers_nationwide_shipping) {
            return 'Dukani / Local Delivery Only';
        }

        $regions = $this->shipping_regions ?? [];
        if (empty($regions) || in-array('all', $regions)) {
            return 'Tunasafirisha Mikoa Yote (Nationwide Delivery)';
        }

        return 'Tunasafirisha Mikoani: ' . implode(', ', $regions);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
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


    public function businessCategory()
    {
        return $this->hasOneThrough(
            BusinessCategory::class,
            Business::class,
            'id',
            'id',
            'business_id',
            'business_category_id'
        );
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function inventoryLocations(): HasMany
    {
        return $this->hasMany(InventoryLocation::class);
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
}
