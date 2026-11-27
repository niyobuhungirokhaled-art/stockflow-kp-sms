<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanFeature;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'description' => 'For small shops and startups.',
                'price' => 20000,
                'max_dukas' => 1,
                'max_staff' => 2,
                'max_rooms' => 0,
                'features' => [
                    'Inventory Tracking',
                    'Basic Sales Reporting',
                    '1 Branch Included',
                    'Up to 2 Staff members',
                ],
                'permissions' => [
                    'view_dashboard',
                    'manage_products',
                    'manage_categories',
                    'view_sales',
                    'create_sales',
                    'view_customers',
                    'view_inventory',
                    'view_service_records',
                    'adjust_stock',
                    'delete_product',
                    'edit_product',
                    'create_product',
                    'manage_services',
                ],
            ],
            [
                'name' => 'Professional',
                'description' => 'Best for growing businesses with multiple locations.',
                'price' => 50000,
                'max_dukas' => 5,
                'max_staff' => 10,
                'max_rooms' => 0,
                'features' => [
                    'Multi-Branch Support',
                    'Advanced Analytics',
                    'Staff Permissions',
                    'Up to 5 Branches',
                    'Up to 10 Staff members',
                ],
                'permissions' => [
                    'view_dashboard',
                    'manage_products',
                    'manage_categories',
                    'manage_sales',
                    'view_sales',
                    'create_sales',
                    'manage_purchases',
                    'manage_customers',
                    'view_customers',
                    'manage_suppliers',
                    'view_service_records',
                    'create_service_records',
                    'view_inventory',
                    'view_reports',
                    'manage_expenses',
                    'manage_users',
                    'adjust_stock',
                    'delete_product',
                    'edit_product',
                    'create_product',
                    'manage_services',
                ],
            ],
            [
                'name' => 'Enterprise',
                'description' => 'Custom solutions for large scale operations.',
                'price' => 0,
                'max_dukas' => 100,
                'max_staff' => 0, // Unlimited
                'max_rooms' => 0,
                'features' => [
                    'Unlimited Scalability',
                    'Dedicated Support',
                    'Custom Integrations',
                    'API Access',
                    'Unlimited Branches',
                    'Unlimited Staff',
                ],
                'permissions' => '*', // All permissions
            ],
            [
                'name' => 'Guest House Lite',
                'description' => 'Perfect for guest houses wanting POS, inventory, and reservation tracking.',
                'price' => 35000,
                'max_dukas' => 1,
                'max_staff' => 4,
                'max_rooms' => 10,
                'features' => [
                    'POS & Inventory',
                    'Guests Management',
                    'Reservations Booking',
                    'Check-in & Check-out',
                    'Receipts & Invoices',
                    'Basic Reports',
                    'Up to 10 Rooms Capacity',
                    'Up to 4 Staff Members',
                ],
                'permissions' => [
                    'view_dashboard',
                    'manage_products',
                    'manage_categories',
                    'view_sales',
                    'create_sales',
                    'view_customers',
                    'view_inventory',
                    'adjust_stock',
                    'delete_product',
                    'edit_product',
                    'create_product',
                    'manage_guests',
                    'manage_reservations',
                ],
            ],
            [
                'name' => 'Hotel Standard',
                'description' => 'Ideal for hotels syncing sales, bookings, calendar, and housekeeping.',
                'price' => 70000,
                'max_dukas' => 2,
                'max_staff' => 10,
                'max_rooms' => 30,
                'features' => [
                    'Everything in Lite Included',
                    'Housekeeping Management',
                    'Maintenance Requests',
                    'Reservation Calendar',
                    'Expense Tracking',
                    'Advanced Sales & Occupancy Reports',
                    'Restaurant/POS Orders',
                    'Up to 30 Rooms Capacity',
                    'Up to 10 Staff Members',
                ],
                'permissions' => [
                    'view_dashboard',
                    'manage_products',
                    'manage_categories',
                    'manage_sales',
                    'view_sales',
                    'create_sales',
                    'manage_purchases',
                    'manage_customers',
                    'view_customers',
                    'manage_suppliers',
                    'view_inventory',
                    'view_reports',
                    'manage_expenses',
                    'adjust_stock',
                    'delete_product',
                    'edit_product',
                    'create_product',
                    'manage_guests',
                    'manage_reservations',
                    'manage_housekeeping',
                    'manage_maintenance',
                    'view_occupancy_reports',
                    'manage_services',
                    'view_service_records',
                    'create_service_records',
                ],
            ],
            [
                'name' => 'Hotel Pro',
                'description' => 'For premium hotels requiring multiple branches, advanced logs, customer balances, and WhatsApp integration.',
                'price' => 130000,
                'max_dukas' => 5,
                'max_staff' => 25,
                'max_rooms' => 100,
                'features' => [
                    'Everything in Standard Included',
                    'Multiple Hotels/Branches',
                    'Advanced Permissions',
                    'Detailed Audit Logs',
                    'Customer Balances',
                    'WhatsApp/SMS Integration',
                    'Priority Support',
                    'Consolidated Branch Reports',
                    'Up to 100 Rooms Capacity',
                    'Up to 25 Staff Members',
                ],
                'permissions' => [
                    'view_dashboard',
                    'manage_products',
                    'manage_categories',
                    'manage_sales',
                    'view_sales',
                    'create_sales',
                    'manage_purchases',
                    'manage_customers',
                    'view_customers',
                    'manage_suppliers',
                    'view_inventory',
                    'view_reports',
                    'manage_expenses',
                    'adjust_stock',
                    'delete_product',
                    'edit_product',
                    'create_product',
                    'manage_guests',
                    'manage_reservations',
                    'manage_housekeeping',
                    'manage_maintenance',
                    'view_occupancy_reports',
                    'manage_services',
                    'view_service_records',
                    'create_service_records',
                    'manage_branches',
                    'manage_users',
                    'manage_settings',
                    'view_external_orders',
                    'manage_external_orders',
                    'assign_order_delivery',
                    'view_audit_logs',
                    'manage_whatsapp_sms',
                ],
            ],
        ];

        foreach ($plans as $planData) {
            $features = $planData['features'];
            $planPermissions = $planData['permissions'];
            unset($planData['features'], $planData['permissions']);

            $plan = \App\Models\Plan::updateOrCreate(
                ['name' => $planData['name']],
                $planData
            );

            // Sync features
            $plan->features()->delete();
            foreach ($features as $featureName) {
                \App\Models\PlanFeature::create([
                    'plan_id' => $plan->id,
                    'name' => $featureName,
                ]);
            }

            // Sync permissions
            if ($planPermissions === '*') {
                $permissionIds = \App\Models\Permission::pluck('id')->toArray();
            } else {
                $permissionIds = \App\Models\Permission::whereIn('name', $planPermissions)->pluck('id')->toArray();
            }
            $plan->permissions()->sync($permissionIds);
        }
    }
}
