<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactInfo extends Model
{
    use HasFactory;

    protected $table = 'contact_infos';

    protected $fillable = [
        'business_id',
        'company_name',
        'primary_phone',
        'secondary_phone',
        'third_phone',
        'primary_email',
        'secondary_email',
        'support_email',
        'website',
        'demo_link',
        'address',
        'social_links',
        'working_hours',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'social_links' => 'array',
        'is_active' => 'boolean',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Return all configured phone numbers as array.
     */
    public function getPhoneNumbersAttribute(): array
    {
        return array_values(array_filter([
            $this->primary_phone,
            $this->secondary_phone,
            $this->third_phone,
        ]));
    }

    /**
     * Return all configured emails as array.
     */
    public function getEmailsAttribute(): array
    {
        return array_values(array_filter([
            $this->primary_email,
            $this->secondary_email,
            $this->support_email,
        ]));
    }

    /**
     * Helper to get system global contact info (for SuperAdmin/Landing Page).
     */
    public static function getSystemContactInfo(): ?self
    {
        return self::whereNull('business_id')->where('is_active', true)->first();
    }

    /**
     * Scope only active contact information.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
