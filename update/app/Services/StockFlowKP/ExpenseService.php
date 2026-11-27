<?php

namespace App\Services\StockFlowKP;

use App\Models\Expense;

class ExpenseService extends BaseService
{
    public function create(array $data): Expense
    {
        return Expense::create([
            'business_id'  => $this->businessId(),
            'branch_id'    => $data['branch_id'] ?? $this->branchId(),
            'title'        => $data['title'],
            'amount'       => $data['amount'],
            'expense_date' => $data['expense_date'],
            'category'     => $data['category'] ?? null,
            'note'         => $data['note'] ?? null,
            'created_by'   => $this->user()->id,
        ]);
    }
}
