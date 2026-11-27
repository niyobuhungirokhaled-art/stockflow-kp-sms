<?php

use App\Models\Permission;
use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Permission::updateOrCreate(
            ['name' => 'return_sales'],
            [
                'label' => 'Return Sale Items',
                'module' => 'Sales',
                'description' => 'Allow a staff member to return sold items and reverse stock/payment values.',
                'is_active' => true,
            ]
        );

        $permissionId = Permission::where('name', 'return_sales')->value('id');
        if (!$permissionId) {
            return;
        }

        Plan::whereIn('name', ['Professional', 'Enterprise'])
            ->get()
            ->each(fn ($plan) => $plan->permissions()->syncWithoutDetaching([$permissionId]));
    }

    public function down(): void
    {
        Permission::where('name', 'return_sales')->delete();
    }
};
