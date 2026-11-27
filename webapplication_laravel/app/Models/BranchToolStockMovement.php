<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchToolStockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'branch_tool_id',
        'type',
        'source',
        'quantity',
        'before_quantity',
        'after_quantity',
        'note',
        'created_by',
    ];

    protected $casts = [
        'quantity' => 'double',
        'before_quantity' => 'double',
        'after_quantity' => 'double',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function branchTool(): BelongsTo
    {
        return $this->belongsTo(BranchTool::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
