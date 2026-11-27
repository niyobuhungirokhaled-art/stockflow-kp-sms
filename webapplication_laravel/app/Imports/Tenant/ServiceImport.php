<?php

namespace App\Imports\Tenant;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Row;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ServiceImport implements OnEachRow, WithHeadingRow, SkipsEmptyRows
{
    protected $business_id;
    protected $branch_id;

    public function __construct($branch_id = null)
    {
        $this->business_id = Auth::user()->business_id;
        $this->branch_id = $branch_id ?? session('active_branch_id');
    }

    public function onRow(Row $row)
    {
        $rowData = $row->toArray();

        // Convert key names from the heading row in case they are formatted differently
        $name = $rowData['name'] ?? null;
        if (empty($name)) {
            Log::warning('ServiceImport: Skipping row - empty service name', ['row' => $rowData]);
            return;
        }

        DB::transaction(function () use ($rowData, $name) {
            // Find or create Category
            $categoryName = $rowData['category'] ?? 'General';
            $category = ServiceCategory::firstOrCreate(
                [
                    'business_id' => $this->business_id,
                    'name' => trim($categoryName),
                ],
                [
                    'created_by' => Auth::id(),
                ]
            );

            // Parse status
            $statusStr = strtolower(trim($rowData['status'] ?? 'active'));
            $status = in_array($statusStr, ['active', '1', 'true', 'yes', 'y']);

            // Parse labour cost
            $cost = floatval($rowData['labour_cost'] ?? 0);

            // Parse duration
            $duration = isset($rowData['duration_minutes']) ? intval($rowData['duration_minutes']) : null;
            if ($duration === null && isset($rowData['duration'])) {
                $duration = intval($rowData['duration']);
            }

            Service::updateOrCreate(
                [
                    'business_id' => $this->business_id,
                    'name' => trim($name),
                ],
                [
                    'branch_id' => $this->branch_id,
                    'service_category_id' => $category->id,
                    'cost' => $cost,
                    'duration' => $duration,
                    'description' => $rowData['description'] ?? null,
                    'status' => $status,
                    'slug' => Str::slug($name) . '-' . Str::random(5),
                    'created_by' => Auth::id(),
                ]
            );
        });
    }
}
