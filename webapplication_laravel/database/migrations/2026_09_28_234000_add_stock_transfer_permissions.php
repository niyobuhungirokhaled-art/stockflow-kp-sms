<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Permission;
use App\Models\Plan;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permissions = [
            ['name' => 'view_stock_transfers', 'label' => 'View Stock Transfers', 'module' => 'Inventory'],
            ['name' => 'create_stock_transfer', 'label' => 'Create / Dispatch Stock Transfer', 'module' => 'Inventory'],
            ['name' => 'receive_stock_transfer', 'label' => 'Receive / Confirm Stock Transfer', 'module' => 'Inventory'],
            ['name' => 'cancel_stock_transfer', 'label' => 'Cancel Stock Transfer', 'module' => 'Inventory'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                $permission
            );
        }

        // Attach permissions to Plans
        $allTransferPermissions = [
            'view_stock_transfers',
            'create_stock_transfer',
            'receive_stock_transfer',
            'cancel_stock_transfer',
        ];

        $professional = Plan::where('name', 'Professional')->first();
        if ($professional) {
            $ids = Permission::whereIn('name', $allTransferPermissions)->pluck('id');
            $professional->permissions()->syncWithoutDetaching($ids);
        }

        $enterprise = Plan::where('name', 'Enterprise')->first();
        if ($enterprise) {
            $ids = Permission::whereIn('name', $allTransferPermissions)->pluck('id');
            $enterprise->permissions()->syncWithoutDetaching($ids);
        }

        $starter = Plan::where('name', 'Starter')->first();
        if ($starter) {
            $ids = Permission::whereIn('name', ['view_stock_transfers', 'create_stock_transfer', 'receive_stock_transfer'])->pluck('id');
            $starter->permissions()->syncWithoutDetaching($ids);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Permission::whereIn('name', [
            'view_stock_transfers',
            'create_stock_transfer',
            'receive_stock_transfer',
            'cancel_stock_transfer',
        ])->delete();
    }
};
