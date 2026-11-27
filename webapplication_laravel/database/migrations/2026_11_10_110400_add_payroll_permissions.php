<?php

use App\Models\Permission;
use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private const PERMISSIONS = [
        'view_payroll' => 'View Payroll',
        'create_payroll' => 'Create Payroll Runs',
        'calculate_payroll' => 'Calculate Payroll',
        'approve_payroll' => 'Approve Payroll',
        'manage_payroll_payments' => 'Record Payroll Payments',
        'view_payslips' => 'View Payslips',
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
