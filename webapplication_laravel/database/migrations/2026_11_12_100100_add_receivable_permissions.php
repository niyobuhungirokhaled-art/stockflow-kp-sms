<?php

use App\Models\Permission;
use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['view_receivables' => 'View Debtors & Receivables', 'manage_receivables' => 'Record Manual Customer Debts & Payments'] as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label, 'module' => 'Finance', 'is_active' => true]);
        }
        $ids = Permission::whereIn('name', ['view_receivables', 'manage_receivables'])->pluck('id');
        Plan::whereRaw('LOWER(TRIM(name)) = ?', ['enterprise'])
            ->each(fn (Plan $plan) => $plan->permissions()->syncWithoutDetaching($ids));
    }

    public function down(): void
    {
        Permission::whereIn('name', ['view_receivables', 'manage_receivables'])->get()->each(function (Permission $permission) {
            $permission->plans()->detach();
            $permission->delete();
        });
    }
};
