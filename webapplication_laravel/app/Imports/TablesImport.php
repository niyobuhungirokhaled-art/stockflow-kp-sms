<?php

namespace App\Imports;

use App\Models\Table;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Str;

class TablesImport implements ToModel, WithHeadingRow
{
    protected $businessId;
    protected $branchId;
    protected $baseX;
    protected $baseY;

    public function __construct($businessId, $branchId)
    {
        $this->businessId = $businessId;
        $this->branchId = $branchId;
        $this->baseX = 20;
        $this->baseY = 20;
    }

    public function model(array $row)
    {
        // Skip if table number is empty
        if (empty($row['table_number'])) {
            return null;
        }

        // Check if table already exists in this branch
        $exists = Table::where('business_id', $this->businessId)
            ->where('branch_id', $this->branchId)
            ->where('table_number', $row['table_number'])
            ->exists();

        if ($exists) {
            return null; // Skip duplicates
        }

        // Auto stagger positions slightly for imported tables
        $this->baseX += 10;
        $this->baseY += 10;

        return new Table([
            'business_id' => $this->businessId,
            'branch_id' => $this->branchId,
            'table_number' => $row['table_number'],
            'capacity' => $row['capacity'] ?? 4,
            'status' => 'available',
            'x_position' => $this->baseX,
            'y_position' => $this->baseY,
            'qr_code_token' => Str::uuid()->toString(),
        ]);
    }
}
