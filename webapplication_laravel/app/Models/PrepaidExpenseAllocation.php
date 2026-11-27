<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrepaidExpenseAllocation extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'starts_on' => 'date', 'ends_on' => 'date', 'recognition_date' => 'date', 'amount' => 'decimal:2',
    ];

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }
}
