<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard
            ['name' => 'view_dashboard', 'label' => 'View Dashboard', 'module' => 'Dashboard'],

            // Products & Categories
            ['name' => 'manage_products', 'label' => 'Manage Products (Full)', 'module' => 'Products'],
            ['name' => 'view_products', 'label' => 'View Products', 'module' => 'Products'],
            ['name' => 'create_product', 'label' => 'Create New Products', 'module' => 'Products'],
            ['name' => 'edit_product', 'label' => 'Edit Product Details', 'module' => 'Products'],
            ['name' => 'delete_product', 'label' => 'Delete Products', 'module' => 'Products'],
            ['name' => 'manage_categories', 'label' => 'Manage Categories', 'module' => 'Products'],

            // Sales
            ['name' => 'manage_sales', 'label' => 'Manage Sales (Full)', 'module' => 'Sales'],
            ['name' => 'view_sales', 'label' => 'View Sales History', 'module' => 'Sales'],
            ['name' => 'create_sales', 'label' => 'Create New Sales', 'module' => 'Sales'],
            ['name' => 'edit_sales', 'label' => 'Edit Sales Records', 'module' => 'Sales'],
            ['name' => 'delete_sales', 'label' => 'Delete Sales Records', 'module' => 'Sales'],

            // Purchases
            ['name' => 'manage_purchases', 'label' => 'Manage Purchases (Full)', 'module' => 'Purchases'],
            ['name' => 'submit_purchase_drafts', 'label' => 'Submit Purchase Drafts to Finance (Enterprise)', 'module' => 'Purchases'],
            ['name' => 'receive_purchase_stock', 'label' => 'Receive Purchase Stock (Enterprise)', 'module' => 'Purchases'],
            ['name' => 'view_purchases', 'label' => 'View Purchase History', 'module' => 'Purchases'],
            ['name' => 'create_purchases', 'label' => 'Create New Purchases', 'module' => 'Purchases'],
            ['name' => 'edit_purchases', 'label' => 'Edit Purchase Records', 'module' => 'Purchases'],
            ['name' => 'delete_purchases', 'label' => 'Delete Purchase Records', 'module' => 'Purchases'],

            // Customers (CRM)
            ['name' => 'manage_customers', 'label' => 'Manage Customers (Full)', 'module' => 'CRM'],
            ['name' => 'view_customers', 'label' => 'View Customers', 'module' => 'CRM'],
            ['name' => 'create_customers', 'label' => 'Create New Customers', 'module' => 'CRM'],
            ['name' => 'edit_customers', 'label' => 'Edit Customer Details', 'module' => 'CRM'],
            ['name' => 'delete_customers', 'label' => 'Delete Customers', 'module' => 'CRM'],

            // Suppliers (CRM)
            ['name' => 'manage_suppliers', 'label' => 'Manage Suppliers (Full)', 'module' => 'CRM'],
            ['name' => 'view_suppliers', 'label' => 'View Suppliers', 'module' => 'CRM'],
            ['name' => 'create_suppliers', 'label' => 'Create New Suppliers', 'module' => 'CRM'],
            ['name' => 'edit_suppliers', 'label' => 'Edit Supplier Details', 'module' => 'CRM'],
            ['name' => 'delete_suppliers', 'label' => 'Delete Suppliers', 'module' => 'CRM'],

            // Services & Service Records
            ['name' => 'manage_services', 'label' => 'Manage Services (Definition)', 'module' => 'Services'],
            ['name' => 'view_service_records', 'label' => 'View Service Records', 'module' => 'Services'],
            ['name' => 'create_service_records', 'label' => 'Create Service Records', 'module' => 'Services'],
            ['name' => 'edit_service_records', 'label' => 'Edit Service Records', 'module' => 'Services'],
            ['name' => 'delete_service_records', 'label' => 'Delete Service Records', 'module' => 'Services'],

            // Inventory
            ['name' => 'view_inventory', 'label' => 'View Inventory Stock', 'module' => 'Inventory'],
            ['name' => 'adjust_stock', 'label' => 'Adjust Stock (Restock/Loss)', 'module' => 'Inventory'],

            // Expenses & Finance
            ['name' => 'manage_expenses', 'label' => 'Manage Expenses (Full)', 'module' => 'Finance'],
            ['name' => 'view_expenses', 'label' => 'View Expenses', 'module' => 'Finance'],
            ['name' => 'create_expenses', 'label' => 'Create New Expenses', 'module' => 'Finance'],
            ['name' => 'edit_expenses', 'label' => 'Edit Expenses', 'module' => 'Finance'],
            ['name' => 'delete_expenses', 'label' => 'Delete Expenses', 'module' => 'Finance'],

            // Reports
            ['name' => 'view_reports', 'label' => 'View All Reports (Full)', 'module' => 'Reports'],
            ['name' => 'view_consolidated_reports', 'label' => 'View Consolidated Report', 'module' => 'Reports'],
            ['name' => 'view_sales_reports', 'label' => 'View Sales Reports', 'module' => 'Reports'],
            ['name' => 'view_inventory_reports', 'label' => 'View Inventory Reports', 'module' => 'Reports'],
            ['name' => 'view_purchase_reports', 'label' => 'View Purchase Reports', 'module' => 'Reports'],
            ['name' => 'view_expense_reports', 'label' => 'View Expense Reports', 'module' => 'Reports'],
            ['name' => 'view_profit_loss', 'label' => 'View Profit & Loss Reports', 'module' => 'Reports'],
            ['name' => 'view_occupancy_reports', 'label' => 'View Occupancy & Hotel Reports', 'module' => 'Reports'],

            // Branches
            ['name' => 'manage_branches', 'label' => 'Manage Branches (Full)', 'module' => 'Branches'],
            ['name' => 'view_branches', 'label' => 'View Branches', 'module' => 'Branches'],
            ['name' => 'create_branches', 'label' => 'Create New Branches', 'module' => 'Branches'],

            // Staff & Users
            ['name' => 'manage_users', 'label' => 'Manage Users & Roles (Full)', 'module' => 'Users'],
            ['name' => 'view_users', 'label' => 'View Users', 'module' => 'Users'],
            ['name' => 'create_users', 'label' => 'Create Users', 'module' => 'Users'],
            ['name' => 'edit_users', 'label' => 'Edit Users', 'module' => 'Users'],
            ['name' => 'delete_users', 'label' => 'Delete Users', 'module' => 'Users'],

            // Confidential HR salary access is explicitly assigned, never role-defaulted.
            ['name' => 'view_employee_salaries', 'label' => 'View Employee Salaries', 'module' => 'HR'],
            ['name' => 'manage_employee_salaries', 'label' => 'Manage Employee Salaries', 'module' => 'HR'],
            ['name' => 'view_salary_history', 'label' => 'View Salary History', 'module' => 'HR'],
            ['name' => 'view_payroll', 'label' => 'View Payroll', 'module' => 'HR'],
            ['name' => 'create_payroll', 'label' => 'Create Payroll Runs', 'module' => 'HR'],
            ['name' => 'calculate_payroll', 'label' => 'Calculate Payroll', 'module' => 'HR'],
            ['name' => 'approve_payroll', 'label' => 'Approve Payroll', 'module' => 'HR'],
            ['name' => 'manage_payroll_payments', 'label' => 'Record Payroll Payments', 'module' => 'HR'],
            ['name' => 'view_payslips', 'label' => 'View Payslips', 'module' => 'HR'],

            ['name' => 'view_employee_loans', 'label' => 'View Employee Loans', 'module' => 'HR'],
            ['name' => 'manage_employee_loans', 'label' => 'Request Employee Loans', 'module' => 'HR'],
            ['name' => 'disburse_employee_loans', 'label' => 'Approve and Disburse Employee Loans', 'module' => 'HR'],
            ['name' => 'record_employee_loan_repayments', 'label' => 'Record Direct Employee Loan Repayments', 'module' => 'HR'],

            // Settings & System
            ['name' => 'manage_settings', 'label' => 'Manage Settings', 'module' => 'Settings'],
            ['name' => 'view_audit_logs', 'label' => 'View Audit Logs', 'module' => 'Settings'],
            ['name' => 'manage_whatsapp_sms', 'label' => 'Manage WhatsApp/SMS Integration', 'module' => 'Settings'],

            // Orders
            ['name' => 'view_external_orders', 'label' => 'View External Orders', 'module' => 'Orders'],
            ['name' => 'manage_external_orders', 'label' => 'Manage External Orders', 'module' => 'Orders'],
            ['name' => 'assign_order_delivery', 'label' => 'Assign Order Delivery', 'module' => 'Orders'],

            // Hotel & Guest Lounge Module
            ['name' => 'manage_guests', 'label' => 'Manage Guests (Full)', 'module' => 'Hotel'],
            ['name' => 'view_guests', 'label' => 'View Guests', 'module' => 'Hotel'],
            ['name' => 'create_guests', 'label' => 'Create Guests', 'module' => 'Hotel'],
            ['name' => 'edit_guests', 'label' => 'Edit Guests', 'module' => 'Hotel'],
            ['name' => 'delete_guests', 'label' => 'Delete Guests', 'module' => 'Hotel'],

            ['name' => 'manage_reservations', 'label' => 'Manage Reservations (Full)', 'module' => 'Hotel'],
            ['name' => 'view_reservations', 'label' => 'View Reservations', 'module' => 'Hotel'],
            ['name' => 'create_reservations', 'label' => 'Create Reservations', 'module' => 'Hotel'],
            ['name' => 'edit_reservations', 'label' => 'Edit Reservations', 'module' => 'Hotel'],
            ['name' => 'delete_reservations', 'label' => 'Delete Reservations', 'module' => 'Hotel'],

            ['name' => 'manage_checkins', 'label' => 'Manage Check-ins (Full)', 'module' => 'Hotel'],
            ['name' => 'view_checkins', 'label' => 'View Check-ins', 'module' => 'Hotel'],
            ['name' => 'create_checkins', 'label' => 'Create Check-ins', 'module' => 'Hotel'],
            ['name' => 'edit_checkins', 'label' => 'Edit Check-ins', 'module' => 'Hotel'],
            ['name' => 'delete_checkins', 'label' => 'Delete Check-ins', 'module' => 'Hotel'],

            ['name' => 'manage_checkouts', 'label' => 'Manage Check-outs (Full)', 'module' => 'Hotel'],
            ['name' => 'view_checkouts', 'label' => 'View Check-outs', 'module' => 'Hotel'],
            ['name' => 'create_checkouts', 'label' => 'Create Check-outs', 'module' => 'Hotel'],
            ['name' => 'edit_checkouts', 'label' => 'Edit Check-outs', 'module' => 'Hotel'],
            ['name' => 'delete_checkouts', 'label' => 'Delete Check-outs', 'module' => 'Hotel'],

            ['name' => 'manage_rooms', 'label' => 'Manage Rooms (Full)', 'module' => 'Hotel'],
            ['name' => 'view_rooms', 'label' => 'View Rooms', 'module' => 'Hotel'],
            ['name' => 'create_rooms', 'label' => 'Create Rooms', 'module' => 'Hotel'],
            ['name' => 'edit_rooms', 'label' => 'Edit Rooms', 'module' => 'Hotel'],
            ['name' => 'delete_rooms', 'label' => 'Delete Rooms', 'module' => 'Hotel'],

            ['name' => 'manage_room_types', 'label' => 'Manage Room Types (Full)', 'module' => 'Hotel'],
            ['name' => 'view_room_types', 'label' => 'View Room Types', 'module' => 'Hotel'],
            ['name' => 'create_room_types', 'label' => 'Create Room Types', 'module' => 'Hotel'],
            ['name' => 'edit_room_types', 'label' => 'Edit Room Types', 'module' => 'Hotel'],
            ['name' => 'delete_room_types', 'label' => 'Delete Room Types', 'module' => 'Hotel'],

            ['name' => 'manage_housekeeping', 'label' => 'Manage Housekeeping', 'module' => 'Hotel'],
            ['name' => 'manage_maintenance', 'label' => 'Manage Maintenance Requests', 'module' => 'Hotel'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                $permission
            );
        }

        $this->call(EnterpriseAccountingPermissionSeeder::class);
    }
}
