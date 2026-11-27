<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\RoleDefaultPermission;
use Illuminate\Database\Seeder;

class RoleDefaultPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $allPermissions = Permission::where('is_active', true)->pluck('id', 'name')->toArray();

        $rolePermissionMap = [
            'manager' => array_keys($allPermissions), // Managers get full access

            'receptionist' => [
                'view_dashboard',
                'manage_guests',
                'view_guests',
                'create_guests',
                'edit_guests',
                'manage_reservations',
                'view_reservations',
                'create_reservations',
                'edit_reservations',
                'manage_checkins',
                'view_checkins',
                'create_checkins',
                'edit_checkins',
                'manage_checkouts',
                'view_checkouts',
                'create_checkouts',
                'edit_checkouts',
                'manage_rooms',
                'view_rooms',
                'create_rooms',
                'edit_rooms',
                'manage_room_types',
                'view_room_types',
                'create_room_types',
                'edit_room_types',
                'manage_housekeeping',
                'manage_maintenance',
                'view_occupancy_reports',
            ],

            'housekeeper' => [
                'view_dashboard',
                'manage_housekeeping',
                'manage_maintenance',
                'view_rooms',
                'view_checkins',
                'view_checkouts',
            ],

            'maintenance' => [
                'view_dashboard',
                'manage_maintenance',
                'view_rooms',
            ],

            'technician' => [
                'view_dashboard',
                'manage_maintenance',
                'view_rooms',
                'view_service_records',
                'create_service_records',
                'edit_service_records',
            ],

            'seller' => [
                'view_dashboard',
                'create_sales',
                'view_sales',
                'manage_sales',
                'edit_sales',
                'view_products',
                'view_inventory',
                'view_customers',
                'create_customers',
                'edit_customers',
                'manage_customers',
            ],

            'accountant' => [
                'view_dashboard',
                'manage_expenses',
                'view_expenses',
                'create_expenses',
                'edit_expenses',
                'delete_expenses',
                'view_sales',
                'view_purchases',
                'view_reports',
                'view_sales_reports',
                'view_inventory_reports',
                'view_purchase_reports',
                'view_expense_reports',
                'view_profit_loss',
                'view_occupancy_reports',
                'view_chart_of_accounts',
                'manage_chart_of_accounts',
                'view_financial_periods',
                'manage_financial_periods',
                'close_financial_periods',
                'reopen_financial_periods',
                'view_journal_entries',
                'manage_journal_entries',
                'sync_accounting_operations',
                'reverse_journal_entries',
                'view_general_ledger',
                'view_financial_statements',
                'view_cash_bank',
                'manage_cash_bank',
                'transfer_cash_bank',
                'reconcile_cash_bank',
                'view_account_mappings',
                'manage_account_mappings',
                'view_opening_balances',
                'manage_opening_balances',
                'view_supplier_payments',
                'manage_supplier_payments',
                'view_liabilities',
                'manage_liabilities',
            ],

            'store_keeper' => [
                'view_dashboard',
                'view_inventory',
                'adjust_stock',
                'view_stock_transfers',
                'create_stock_transfer',
                'receive_stock_transfer',
                'cancel_stock_transfer',
                'manage_products',
                'view_products',
                'create_product',
                'edit_product',
                'manage_categories',
                'manage_purchases',
                'view_purchases',
                'create_purchases',
                'edit_purchases',
                'manage_suppliers',
                'view_suppliers',
                'create_suppliers',
                'edit_suppliers',
            ],

            'bartender' => [
                'view_dashboard',
                'create_sales',
                'view_sales',
                'view_products',
                'view_inventory',
                'view_external_orders',
                'manage_external_orders',
            ],

            'barmade' => [
                'view_dashboard',
                'create_sales',
                'view_sales',
                'view_products',
                'view_inventory',
                'view_external_orders',
            ],

            'waiter' => [
                'view_dashboard',
                'create_sales',
                'view_sales',
                'view_products',
                'view_external_orders',
            ],

            'dj' => [
                'view_dashboard',
            ],

            'bouncer' => [
                'view_dashboard',
            ],
        ];

        RoleDefaultPermission::truncate();

        foreach ($rolePermissionMap as $role => $permNames) {
            if (in_array($role, ['manager', 'accountant'], true)) {
                $permNames = array_diff($permNames, EnterpriseAccountingPermissionSeeder::EXPLICIT_ASSIGNMENT);
            }
            foreach ($permNames as $permName) {
                if (isset($allPermissions[$permName])) {
                    RoleDefaultPermission::create([
                        'role' => $role,
                        'permission_id' => $allPermissions[$permName],
                    ]);
                }
            }
        }
    }
}
