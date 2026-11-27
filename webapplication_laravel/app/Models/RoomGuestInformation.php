<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoomGuestInformation extends Model
{
    use HasFactory;

    protected $table = 'room_guest_information';

    protected $fillable = [
        'room_id',

        // WiFi
        'wifi_name',
        'wifi_password',

        // Guest guide / manual
        'guide_title',
        'guide_description',
        'guide_pdf',

        // Important instructions
        'check_in_instructions',
        'check_out_instructions',
        'house_rules',
        'emergency_instructions',

        // Room equipment instructions
        'tv_instructions',
        'ac_instructions',
        'safe_box_instructions',
        'telephone_instructions',
        'hot_water_instructions',

        // Useful contacts
        'reception_phone',
        'room_service_phone',
        'housekeeping_phone',
        'emergency_phone',

        // Additional information
        'breakfast_information',
        'restaurant_information',
        'laundry_information',
        'parking_information',

        'notes',

        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function getGuidePdfUrlAttribute()
    {
        return $this->guide_pdf
            ? asset('storage/' . $this->guide_pdf)
            : null;
    }
}
