<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesLeadItem extends Model
{
    protected $fillable = ['product_id', 'product_name', 'quantity', 'price'];
    protected $casts = ['quantity' => 'decimal:3', 'price' => 'decimal:2'];
    public function lead() { return $this->belongsTo(SalesLead::class, 'sales_lead_id'); }
    public $timestamps = false;
    public function product() { return $this->belongsTo(Product::class); }
}
