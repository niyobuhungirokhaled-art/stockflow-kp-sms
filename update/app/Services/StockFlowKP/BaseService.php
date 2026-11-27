<?php

namespace App\Services\StockFlowKP;

use Illuminate\Support\Facades\Auth;

class BaseService
{
    protected function user()
    {
        return Auth::user();
    }

    protected function businessId(): ?int
    {
        return $this->user()?->business_id;
    }

    protected function branchId(): ?int
    {
        return $this->user()?->branch_id;
    }

    protected function setting($key, $default = null)
    {
        return business_setting($key, $default);
    }
}
