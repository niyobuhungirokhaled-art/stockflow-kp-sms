<?php

namespace App\Services\StockFlowKP;

use App\Models\Branch;

class BranchService extends BaseService
{
    public function getByBusiness($businessId)
    {
        return Branch::where('business_id', $businessId)->get();
    }

    public function create(array $data)
    {
        return Branch::create($data);
    }

    public function update(Branch $branch, array $data)
    {
        $branch->update($data);
        return $branch;
    }
}
