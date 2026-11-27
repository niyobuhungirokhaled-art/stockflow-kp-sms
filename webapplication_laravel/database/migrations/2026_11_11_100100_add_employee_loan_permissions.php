<?php

use App\Models\Permission;
use App\Models\Plan;
use App\Services\Tenant\Hr\EmployeeLoanAccess;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (EmployeeLoanAccess::PERMISSIONS as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label, 'module' => 'HR', 'is_active' => true]);
        }
        $ids = Permission::whereIn('name', array_keys(EmployeeLoanAccess::PERMISSIONS))->pluck('id');
        Plan::whereRaw('LOWER(TRIM(name)) = ?', ['enterprise'])
            ->each(fn (Plan $plan) => $plan->permissions()->syncWithoutDetaching($ids));
    }

    public function down(): void
    {
        Permission::whereIn('name', array_keys(EmployeeLoanAccess::PERMISSIONS))->get()
            ->each(function (Permission $permission) {
                $permission->plans()->detach();
                $permission->delete();
            });
    }
};
