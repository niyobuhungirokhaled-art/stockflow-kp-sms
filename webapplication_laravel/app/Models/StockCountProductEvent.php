<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCountProductEvent extends Model
{
    protected $fillable = ['temp_product_id', 'user_id', 'action', 'before', 'after', 'reason'];

    protected $casts = ['before' => 'array', 'after' => 'array'];
}
