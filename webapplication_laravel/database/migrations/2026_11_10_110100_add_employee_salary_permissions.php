<?php

use App\Models\Permission;
use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const PERMISSIONS = [
        'view_employee_salaries' => 'View Employee Salaries',
        'manage_employee_salaries' => 'Manage Employee Salaries',
        'view_salary_history' => 'View Salary History',
    ];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $name => $label) {
            Permission::updateOrCreate(
                ['name' => $name],
                ['label' => $label, 'module' => 'HR', 'is_active' => true]
            );
        }

        $ids = Permission::whereIn('name', array_keys(self::PERMISSIONS))->pluck('id');
        Plan::whereRaw('LOWER(TRIM(name)) = ?', ['enterprise'])
            ->each(fn (Plan $plan) => $plan->permissions()->syncWithoutDetaching($ids));
    }

    public function down(): void
    {
        Permission::whereIn('name', array_keys(self::PERMISSIONS))
            ->each(fn (Permission $permission) => $permission->plans()->detach());
    }
};
