<?php

use App\Models\Permission;
use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['view_cash_bank' => 'View Cash & Bank Position', 'manage_cash_bank' => 'Manage Cash & Bank Accounts'] as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label, 'module' => 'Finance', 'is_active' => true]);
        }
        $ids = Permission::whereIn('name', ['view_cash_bank', 'manage_cash_bank'])->pluck('id');
        Plan::whereRaw('LOWER(name) = ?', ['enterprise'])->each(fn ($plan) => $plan->permissions()->syncWithoutDetaching($ids));
    }

    public function down(): void
    {
        Permission::whereIn('name', ['view_cash_bank', 'manage_cash_bank'])->each(function ($permission) {
            $permission->plans()->detach();
            $permission->delete();
        });
    }
};
