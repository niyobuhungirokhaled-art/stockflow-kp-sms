<?php

namespace App\Imports\Tenant;

use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\{OnEachRow, WithHeadingRow, SkipsEmptyRows};
use Maatwebsite\Excel\Row;

// Reading a file never writes sales or touches inventory. Confirmation is handled separately.
class SaleImport implements OnEachRow, WithHeadingRow, SkipsEmptyRows
{
    public array $rows = [];

    public function onRow(Row $row): void
    {
        if (count($this->rows) >= 5000) {
            throw ValidationException::withMessages(['file' => __('sale_import.too_many_rows')]);
        }
        $this->rows[] = ['number' => $row->getIndex(), 'data' => $row->toArray()];
    }
}
