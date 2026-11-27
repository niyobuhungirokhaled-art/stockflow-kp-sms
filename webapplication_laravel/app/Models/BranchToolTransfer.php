<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BranchToolTransfer extends Model
{
    protected $fillable = [
        'business_id',
        'branch_tool_id',
        'from_branch_id',
        'to_branch_id',
        'quantity',
        'status',
        'requested_by',
        'actioned_by',
        'notes',
        'rejection_reason',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branchTool()
    {
        return $this->belongsTo(BranchTool::class);
    }

    public function fromBranch()
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch()
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function actionedBy()
    {
        return $this->belongsTo(User::class, 'actioned_by');
    }
}
