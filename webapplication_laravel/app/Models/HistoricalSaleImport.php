<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoricalSaleImport extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'invoices' => 'array', 'errors' => 'array', 'summary' => 'array',
        'expires_at' => 'datetime', 'confirmed_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
