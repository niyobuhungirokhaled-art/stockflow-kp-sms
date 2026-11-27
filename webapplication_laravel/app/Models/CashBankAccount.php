<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CashBankAccount extends Model
{
    protected $guarded = ['id', 'business_id', 'created_by', 'updated_by'];

    protected $hidden = ['account_number'];

    protected $casts = ['is_active' => 'boolean', 'account_number' => 'encrypted', 'sharing_configured' => 'boolean'];

    public function ownerBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'owner_branch_id');
    }

    public function allowedBranches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'cash_bank_account_branches')->withPivot('business_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'account_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function maskedNumber(): ?string
    {
        $number = $this->account_number;

        return $number ? '•••• '.mb_substr($number, -4) : null;
    }
}
