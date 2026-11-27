<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesLeadFollowUp extends Model
{
    protected $fillable = ['created_by', 'type', 'scheduled_at', 'notes', 'completed_at', 'reminded_at'];
    protected $casts = ['scheduled_at' => 'datetime', 'completed_at' => 'datetime', 'reminded_at' => 'datetime'];
    public function lead() { return $this->belongsTo(SalesLead::class, 'sales_lead_id'); }
    
}
