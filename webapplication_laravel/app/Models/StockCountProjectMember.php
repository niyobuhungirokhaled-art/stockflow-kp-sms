<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCountProjectMember extends Model
{
    protected $fillable = ['project_id', 'team_member_id', 'role', 'can_create_products', 'can_edit_products', 'can_count'];

    protected $casts = ['can_create_products' => 'boolean', 'can_edit_products' => 'boolean', 'can_count' => 'boolean'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(StockCountProject::class, 'project_id');
    }

    public function teamMember(): BelongsTo
    {
        return $this->belongsTo(StockCountTeamMember::class, 'team_member_id');
    }
}
