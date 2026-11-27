<?php

use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $labels = [
                'view_reports' => 'View All Reports (Full)',
                'view_consolidated_reports' => 'View Consolidated Report',
                'view_sales_reports' => 'View Sales Reports',
                'view_inventory_reports' => 'View Inventory Reports',
                'view_purchase_reports' => 'View Purchase Reports',
                'view_expense_reports' => 'View Expense Reports',
                'view_profit_loss' => 'View Profit & Loss Reports',
            ];
            foreach ($labels as $name => $label) {
                $permission = Permission::firstOrCreate(['name' => $name], [
                    'label' => $label, 'module' => 'Reports', 'is_active' => true,
                ]);
                $permission->update(['label' => $label, 'module' => 'Reports']);
            }

        });
    }

    public function down(): void
    {
        // Preserve permission definitions and assignments when rolling back application code.
    }
};
