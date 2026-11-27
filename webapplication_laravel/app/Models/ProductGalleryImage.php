<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductGalleryImage extends Model
{
    protected $guarded = [];
    protected $casts = ['position' => 'integer'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
