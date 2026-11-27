<?php

use App\Models\Permission;
use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['view_chart_of_accounts' => 'View Chart of Accounts', 'manage_chart_of_accounts' => 'Manage Chart of Accounts'] as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label, 'module' => 'Finance', 'is_active' => true]);
        }
        $ids = Permission::whereIn('name', ['view_chart_of_accounts', 'manage_chart_of_accounts'])->pluck('id');
        Plan::whereRaw('LOWER(name) = ?', ['enterprise'])->each(fn ($plan) => $plan->permissions()->syncWithoutDetaching($ids));
    }

    public function down(): void
    {
        $permissions = Permission::whereIn('name', ['view_chart_of_accounts', 'manage_chart_of_accounts'])->get();
        foreach ($permissions as $permission) {
            $permission->plans()->detach();
        }
        // Retain permission records to preserve existing staff assignments on rollback.
    }
};
