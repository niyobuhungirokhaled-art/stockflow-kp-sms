<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class ServiceRecord extends Model
{
    protected $guarded = [];

    protected $appends = [
        'service_date',
        'qty',
        'unit_price',
        'discount',
        'tax',
        'total',
        'paid_amount',
        'due_amount',
        'payment_status',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'next_service_date' => 'date',
        'verified_at' => 'datetime',
    ];

    protected function serviceDate(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $this->started_at ?? $this->created_at ?? null,
            set: fn ($value) => [
                'started_at' => $value,
                'completed_at' => $value,
            ],
        );
    }

    protected function qty(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => 1.0,
            set: fn ($value) => [],
        );
    }

    protected function unitPrice(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (float) ($this->service?->cost ?? 0.0),
            set: fn ($value) => [],
        );
    }

    protected function discount(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => 0.0,
            set: fn ($value) => [],
        );
    }

    protected function tax(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => 0.0,
            set: fn ($value) => [],
        );
    }

    protected function total(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (float) ($this->service?->cost ?? 0.0),
            set: fn ($value) => [],
        );
    }

    protected function paidAmount(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (float) ($this->service?->cost ?? 0.0),
            set: fn ($value) => [],
        );
    }

    protected function dueAmount(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => 0.0,
            set: fn ($value) => [],
        );
    }

    protected function paymentStatus(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => 'paid',
            set: fn ($value) => [],
        );
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function serviceRequest()
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Accessors & Smart Status Flow
    public function getFormattedDurationAttribute()
    {
        if (!$this->actual_duration) return 'N/A';
        $hours = floor($this->actual_duration / 60);
        $minutes = $this->actual_duration % 60;
        
        if ($hours > 0) {
            return "{$hours}h {$minutes}m";
        }
        return "{$minutes}m";
    }

    public function isVerified()
    {
        return !is_null($this->verified_at);
    }

    public function markAsVerified($userId)
    {
        $this->update([
            'verified_by' => $userId,
            'verified_at' => now(),
            'status' => 'verified'
        ]);
    }
}
