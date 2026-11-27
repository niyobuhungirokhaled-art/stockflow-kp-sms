<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseCategory extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function getDisplayNameAttribute(): string
    {
        return $this->template_key ? __('expense_categories.items.'.$this->template_key) : $this->name;
    }
}
