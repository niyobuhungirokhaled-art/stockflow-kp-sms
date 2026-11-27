<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesLeadActivity extends Model
{
    protected $fillable = ['created_by', 'type', 'body'];
    protected $casts = [];
    public function lead() { return $this->belongsTo(SalesLead::class, 'sales_lead_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
