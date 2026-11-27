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
        // 1. Sync All Permissions
        $permissions = [
            ['name' => 'view_dashboard', 'label' => 'View Dashboard', 'module' => 'Dashboard'],
            ['name' => 'manage_products', 'label' => 'Manage Products', 'module' => 'Products'],
            ['name' => 'manage_categories', 'label' => 'Manage Categories', 'module' => 'Products'],
            ['name' => 'manage_sales', 'label' => 'Manage Sales (Full)', 'module' => 'Sales'],
            ['name' => 'view_sales', 'label' => 'View Sales History', 'module' => 'Sales'],
            ['name' => 'create_sales', 'label' => 'Create New Sales', 'module' => 'Sales'],
            ['name' => 'manage_purchases', 'label' => 'Manage Purchases', 'module' => 'Purchases'],
            ['name' => 'manage_customers', 'label' => 'Manage Customers (Full)', 'module' => 'CRM'],
            ['name' => 'view_customers', 'label' => 'View Customers', 'module' => 'CRM'],
            ['name' => 'manage_suppliers', 'label' => 'Manage Suppliers', 'module' => 'CRM'],
            ['name' => 'view_service_records', 'label' => 'View Service Records', 'module' => 'Services'],
            ['name' => 'create_service_records', 'label' => 'Create Service Records', 'module' => 'Services'],
            ['name' => 'view_inventory', 'label' => 'View Inventory Stock', 'module' => 'Inventory'],
            ['name' => 'view_reports', 'label' => 'View Reports', 'module' => 'Reports'],
            ['name' => 'manage_expenses', 'label' => 'Manage Expenses', 'module' => 'Finance'],
            ['name' => 'manage_branches', 'label' => 'Manage Branches', 'module' => 'Branches'],
            ['name' => 'manage_users', 'label' => 'Manage Users', 'module' => 'Users'],
            ['name' => 'manage_settings', 'label' => 'Manage Settings', 'module' => 'Settings'],
            ['name' => 'adjust_stock', 'label' => 'Adjust Stock (Restock/Loss)', 'module' => 'Inventory'],
            ['name' => 'delete_product', 'label' => 'Delete Products', 'module' => 'Products'],
            ['name' => 'edit_product', 'label' => 'Edit Product Details', 'module' => 'Products'],
            ['name' => 'create_product', 'label' => 'Create New Products', 'module' => 'Products'],
            ['name' => 'manage_services', 'label' => 'Manage Services (Definition)', 'module' => 'Services'],
            ['name' => 'view_external_orders', 'label' => 'View External Orders', 'module' => 'Orders'],
            ['name' => 'manage_external_orders', 'label' => 'Manage External Orders', 'module' => 'Orders'],
            ['name' => 'assign_order_delivery', 'label' => 'Assign Order Delivery', 'module' => 'Orders'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                $permission
            );
        }

        // 2. Sync Plan Permissions
        $starterPermissions = [
            'view_dashboard', 'manage_products', 'manage_categories', 'view_sales',
            'create_sales', 'view_customers', 'view_inventory', 'view_service_records',
            'adjust_stock', 'delete_product', 'edit_product', 'create_product',
            'manage_services',
        ];

        $professionalPermissions = [
            'view_dashboard', 'manage_products', 'manage_categories', 'manage_sales',
            'view_sales', 'create_sales', 'manage_purchases', 'manage_customers',
            'view_customers', 'manage_suppliers', 'view_service_records',
            'create_service_records', 'view_inventory', 'view_reports',
            'manage_expenses', 'manage_users', 'adjust_stock', 'delete_product',
            'edit_product', 'create_product', 'manage_services',
        ];

        $starter = Plan::where('name', 'Starter')->first();
        if ($starter) {
            $ids = Permission::whereIn('name', $starterPermissions)->pluck('id');
            $starter->permissions()->sync($ids);
        }

        $professional = Plan::where('name', 'Professional')->first();
        if ($professional) {
            $ids = Permission::whereIn('name', $professionalPermissions)->pluck('id');
            $professional->permissions()->sync($ids);
        }

        $enterprise = Plan::where('name', 'Enterprise')->first();
        if ($enterprise) {
            $ids = Permission::pluck('id');
            $enterprise->permissions()->sync($ids);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No rollback for permissions data
    }
};
