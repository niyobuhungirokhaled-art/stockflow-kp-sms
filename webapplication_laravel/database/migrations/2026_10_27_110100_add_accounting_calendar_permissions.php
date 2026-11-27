<?php

use App\Models\Permission;
use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'view_financial_periods' => 'View Financial Years & Periods',
            'manage_financial_periods' => 'Create Financial Years & Periods',
            'close_financial_periods' => 'Close Financial Years & Periods',
            'reopen_financial_periods' => 'Reopen Financial Years & Periods',
        ] as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label, 'module' => 'Finance', 'is_active' => true]);
        }
        $ids = Permission::whereIn('name', ['view_financial_periods', 'manage_financial_periods', 'close_financial_periods', 'reopen_financial_periods'])->pluck('id');
        Plan::whereRaw('LOWER(name) = ?', ['enterprise'])->each(fn ($plan) => $plan->permissions()->syncWithoutDetaching($ids));
    }

    public function down(): void
    {
        Permission::whereIn('name', ['view_financial_periods', 'manage_financial_periods', 'close_financial_periods', 'reopen_financial_periods'])
            ->each(fn ($permission) => $permission->plans()->detach());
    }
};
