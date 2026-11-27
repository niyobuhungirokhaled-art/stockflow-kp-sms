<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
    ];

    public function isHotelCategory(): bool
    {
        $slug = strtolower($this->slug ?? '');
        $name = strtolower($this->name ?? '');
        return in_array($slug, ['hotel', 'hotels', 'guest_lounge', 'guest_launge', 'guest-lounge', 'guest-house', 'guest_house', 'lodging', 'rooms', 'hospitality', 'hotel-guest-lounge'])
            || str_contains($slug, 'hotel') || str_contains($name, 'hotel')
            || str_contains($slug, 'lounge') || str_contains($name, 'lounge')
            || str_contains($slug, 'guest') || str_contains($name, 'guest');
    }

    public function businesses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Business::class);
    }
}
