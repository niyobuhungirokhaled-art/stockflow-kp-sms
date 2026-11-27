<?php

namespace App\Imports\Tenant;

use App\Models\BranchTool;
use App\Models\Branch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Row;

class BranchToolImport implements OnEachRow, WithHeadingRow, SkipsEmptyRows
{
    protected $business_id;
    protected $branch_id;

    public function __construct($branch_id)
    {
        $this->business_id = Auth::user()->business_id;
        $this->branch_id = $branch_id;
    }

    public function onRow(Row $row)
    {
        $rowData = $row->toArray();

        if (empty($rowData['name']) || empty($rowData['code'])) {
            Log::warning('BranchToolImport: Skipping row - empty name or code', ['row' => $rowData]);
            return;
        }

        // Validate type
        $type = strtolower(trim($rowData['type'] ?? ''));
        if (!in_array($type, ['consumable', 'non-consumable'])) {
            $type = 'non-consumable'; // Default
        }

        // Validate unit
        $unit = strtolower(trim($rowData['unit'] ?? ''));
        if (!in_array($unit, ['pcs', 'liters', 'meters', 'kg', 'box'])) {
            $unit = 'pcs'; // Default
        }

        $costPrice = (float)($rowData['cost_price'] ?? 0);
        $stockQuantity = (int)($rowData['stock_quantity'] ?? 0);
        $condition = trim($rowData['condition'] ?? 'good');

        if ($type === 'consumable') {
            $condition = 'good';
        } else {
            $stockQuantity = 0;
        }

        DB::transaction(function () use ($rowData, $type, $unit, $costPrice, $stockQuantity, $condition) {
            BranchTool::updateOrCreate(
                [
                    'business_id' => $this->business_id,
                    'code' => $rowData['code'],
                ],
                [
                    'branch_id' => $this->branch_id,
                    'name' => $rowData['name'],
                    'type' => $type,
                    'unit' => $unit,
                    'cost_price' => $costPrice,
                    'stock_quantity' => $stockQuantity,
                    'condition' => $condition,
                ]
            );
        });
    }
}
