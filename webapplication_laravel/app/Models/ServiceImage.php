<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceImage extends Model
{
    protected $fillable = ['service_id', 'image_path', 'is_primary'];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
