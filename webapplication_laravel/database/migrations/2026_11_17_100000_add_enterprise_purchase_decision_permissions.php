<?php

use App\Models\Permission;
use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'submit_purchase_drafts' => 'Submit Purchase Drafts to Finance (Enterprise)',
            'receive_purchase_stock' => 'Receive Purchase Stock (Enterprise)',
        ] as $name => $label) {
            Permission::updateOrCreate(['name' => $name], [
                'label' => $label, 'module' => 'Purchases', 'is_active' => true,
            ]);
        }
        $ids = Permission::whereIn('name', ['submit_purchase_drafts', 'receive_purchase_stock'])->pluck('id');
        Plan::whereRaw('LOWER(TRIM(name)) = ?', ['enterprise'])
            ->each(fn ($plan) => $plan->permissions()->syncWithoutDetaching($ids));
    }

    public function down(): void
    {
        Permission::whereIn('name', ['submit_purchase_drafts', 'receive_purchase_stock'])
            ->each(function ($permission) {
                $permission->plans()->detach();
                $permission->delete();
            });
    }
};
