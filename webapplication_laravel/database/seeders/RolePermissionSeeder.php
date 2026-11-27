<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\RoleDefaultPermission;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roleMappings = [
            'receptionist' => [
                'view_dashboard',
                'view_reservations', 'create_reservations', 'edit_reservations', 'delete_reservations',
                'view_checkins', 'create_checkins', 'edit_checkins',
                'view_checkouts', 'create_checkouts',
                'view_rooms', 'view_room_types',
                'view_guests', 'create_guests', 'edit_guests',
                'view_customers',
            ],
            'housekeeper' => [
                'manage_housekeeping', 'view_rooms',
            ],
            'maintenance' => [
                'manage_maintenance', 'view_rooms',
            ],
            'seller' => [
                'view_dashboard', 'create_sales', 'view_sales', 'view_customers', 'view_inventory',
            ],
            'accountant' => [
                'view_dashboard', 'manage_expenses', 'view_reports', 'view_sales', 'manage_purchases',
            ],
            'store_keeper' => [
                'view_inventory', 'adjust_stock', 'manage_products', 'manage_categories',
            ],
            'technician' => [
                'view_service_records', 'create_service_records',
            ],
        ];

        // Managers get all permissions
        $allPermissionNames = Permission::pluck('name')->toArray();
        $roleMappings['manager'] = $allPermissionNames;

        foreach ($roleMappings as $role => $permissionNames) {
            $permissionIds = Permission::whereIn('name', $permissionNames)->pluck('id');
            foreach ($permissionIds as $permId) {
                RoleDefaultPermission::updateOrCreate([
                    'role' => $role,
                    'permission_id' => $permId,
                ]);
            }
        }
    }
}
