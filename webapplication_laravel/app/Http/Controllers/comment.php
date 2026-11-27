INSERT INTO permissions (name, label, module, description, is_active, created_at, updated_at)
VALUES
('view_external_orders', 'View External Orders', 'External Orders', 'Allows viewing of external customer orders', 1, NOW(), NOW()),

('manage_external_orders', 'Manage & Update External Orders', 'External Orders', 'Allows managing and updating external orders', 1, NOW(), NOW()),

('assign_order_delivery', 'Assign Orders for Delivery', 'External Orders', 'Allows assigning orders to delivery personnel', 1, NOW(), NOW());



INSERT INTO permissions (name, label, module, created_at, updated_at) VALUES
('view_dashboard', 'View Dashboard', 'Dashboard', NOW(), NOW()),
('manage_products', 'Manage Products', 'Products', NOW(), NOW()),
('manage_categories', 'Manage Categories', 'Products', NOW(), NOW()),
('manage_sales', 'Manage Sales (Full)', 'Sales', NOW(), NOW()),
('view_sales', 'View Sales History', 'Sales', NOW(), NOW()),
('create_sales', 'Create New Sales', 'Sales', NOW(), NOW()),
('manage_purchases', 'Manage Purchases', 'Purchases', NOW(), NOW()),
('manage_customers', 'Manage Customers (Full)', 'CRM', NOW(), NOW()),
('view_customers', 'View Customers', 'CRM', NOW(), NOW()),
('manage_suppliers', 'Manage Suppliers', 'CRM', NOW(), NOW()),
('view_service_records', 'View Service Records', 'Services', NOW(), NOW()),
('create_service_records', 'Create Service Records', 'Services', NOW(), NOW()),
('view_inventory', 'View Inventory Stock', 'Inventory', NOW(), NOW()),
('view_reports', 'View Reports', 'Reports', NOW(), NOW()),
('manage_expenses', 'Manage Expenses', 'Finance', NOW(), NOW()),
('manage_branches', 'Manage Branches', 'Branches', NOW(), NOW()),
('manage_users', 'Manage Users', 'Users', NOW(), NOW()),
('manage_settings', 'Manage Settings', 'Settings', NOW(), NOW()),
('adjust_stock', 'Adjust Stock (Restock/Loss)', 'Inventory', NOW(), NOW()),
('delete_product', 'Delete Products', 'Products', NOW(), NOW()),
('edit_product', 'Edit Product Details', 'Products', NOW(), NOW()),
('create_product', 'Create New Products', 'Products', NOW(), NOW()),
('manage_services', 'Manage Services (Definition)', 'Services', NOW(), NOW()),
('view_external_orders', 'View External Orders', 'Orders', NOW(), NOW()),
('manage_external_orders', 'Manage External Orders', 'Orders', NOW(), NOW()),
('assign_order_delivery', 'Assign Order Delivery', 'Orders', NOW(), NOW())
ON DUPLICATE KEY UPDATE 
    label = VALUES(label), 
    module = VALUES(module), 
    updated_at = NOW();


-- =========================================================================
-- MIGRATION RAW SQL QUERIES (DOCUMENTATION)
-- =========================================================================

-- 1. Migration: Add Report Speed Indexes (2026_05_17_103000_add_report_speed_indexes.php)
-- Date: 2026-05-17
-- Description: Adds high-speed composite database indexes for optimized real-time reports.
ALTER TABLE sales ADD INDEX sales_business_date_idx (business_id, sale_date);
ALTER TABLE sales ADD INDEX sales_branch_date_idx (branch_id, sale_date);

ALTER TABLE expenses ADD INDEX expenses_business_date_idx (business_id, expense_date);
ALTER TABLE expenses ADD INDEX expenses_branch_date_idx (branch_id, expense_date);

ALTER TABLE stock_movements ADD INDEX stock_movements_business_date_idx (business_id, created_at);
ALTER TABLE stock_movements ADD INDEX stock_movements_branch_date_idx (branch_id, created_at);


-- 2. Migration: Add Images To Product Descriptions (2026_05_17_171545_add_images_to_product_descriptions_table.php)
-- Date: 2026-05-17
-- Description: Adds a nullable JSON column 'images' to store product description image arrays.
ALTER TABLE product_descriptions ADD COLUMN images JSON NULL AFTER full_description;


ALTER TABLE `services` 
ADD COLUMN `duration` INT UNSIGNED NOT NULL COMMENT 'Duration in minutes' 
AFTER `price`;


-- 3. Migration: Create Service Requests Table (2026_05_23_215219_create_service_requests_table.php)
-- Date: 2026-05-23
-- Description: Creates the service_requests table.
CREATE TABLE `service_requests` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `branch_id` BIGINT UNSIGNED NULL,
    `service_id` BIGINT UNSIGNED NOT NULL,
    `customer_id` BIGINT UNSIGNED NULL,
    `request_number` VARCHAR(255) NOT NULL,
    `priority` VARCHAR(255) NOT NULL DEFAULT 'medium',
    `problem` TEXT NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
    `requested_date` DATETIME NOT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `service_requests_request_number_unique` (`request_number`),
    KEY `service_requests_business_id_branch_id_index` (`business_id`, `branch_id`),
    KEY `service_requests_service_id_requested_date_index` (`service_id`, `requested_date`),
    KEY `service_requests_customer_id_status_index` (`customer_id`, `status`),
    CONSTRAINT `service_requests_business_id_foreign` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `service_requests_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
    CONSTRAINT `service_requests_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
    CONSTRAINT `service_requests_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
);


-- 4. Migration: Add Type to Branches Table (2026_05_23_221718_add_type_to_branches_table.php)
-- Date: 2026-05-23
-- Description: Adds type enum column to branches table.
ALTER TABLE `branches` ADD COLUMN `type` ENUM('product', 'service', 'both') NOT NULL DEFAULT 'both' AFTER `name`;


-- 5. Migration: Add Service Request ID to Service Records Table (2026_05_23_224026_add_service_request_id_to_service_records_table.php)
-- Date: 2026-05-23
-- Description: Adds service_request_id column to service_records table.
ALTER TABLE `service_records` ADD COLUMN `service_request_id` BIGINT UNSIGNED NULL AFTER `service_id`,
ADD CONSTRAINT `service_records_service_request_id_foreign` FOREIGN KEY (`service_request_id`) REFERENCES `service_requests` (`id`) ON DELETE SET NULL;


-- 6. Migration: Create Branch Tools Table (2026_05_23_225955_create_branch_tools_table.php)
-- Date: 2026-05-23
-- Description: Creates branch_tools table to track branch tools.
CREATE TABLE `branch_tools` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `branch_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `code` VARCHAR(255) NOT NULL UNIQUE,
    `type` ENUM('consumable', 'non-consumable') NOT NULL,
    `stock_quantity` INT NOT NULL DEFAULT 0,
    `condition` VARCHAR(255) NOT NULL DEFAULT 'good',
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    KEY `branch_tools_business_id_branch_id_index` (`business_id`, `branch_id`),
    CONSTRAINT `branch_tools_business_id_foreign` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `branch_tools_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
);


-- 7. Migration: Add Unit and Cost Price to Branch Tools Table (2026_05_23_231739_add_unit_and_price_to_branch_tools_table.php)
-- Date: 2026-05-23
-- Description: Adds unit and cost_price columns to branch_tools table.
ALTER TABLE `branch_tools` ADD COLUMN `unit` VARCHAR(255) NOT NULL DEFAULT 'pcs' AFTER `type`,
ADD COLUMN `cost_price` DECIMAL(15, 2) NOT NULL DEFAULT 0.00 AFTER `unit`;


-- 8. Migration: Add Type to Businesses Table (2026_05_24_130408_add_type_to_businesses_table.php)
-- Date: 2026-05-24
-- Description: Adds type enum column to businesses table.
ALTER TABLE `businesses` ADD COLUMN `type` ENUM('pos', 'service', 'both') NOT NULL DEFAULT 'both' AFTER `business_category_id`;


-- 9. Migration: Drop Price From Services Table (2026_05_24_173731_drop_price_from_services_table.php)
-- Date: 2026-05-24
-- Description: Drops the price column from services table.
-- PHP:
-- Schema::table('services', function (Blueprint $table) {
--     $table->dropColumn('price');
-- });
-- SQL:
ALTER TABLE `services` DROP COLUMN `price`;


-- 10. Migration: Create Salary Contracts Table (2026_05_25_123357_create_salary_contracts_table.php)
-- Date: 2026-05-25
-- Description: Creates the salary_contracts table.
CREATE TABLE `salary_contracts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `base_salary` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `allowances` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `deductions` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `payment_cycle` VARCHAR(255) NOT NULL DEFAULT 'monthly',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    CONSTRAINT `salary_contracts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `salary_contracts_business_id_foreign` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
);


-- 11. Migration: Create Payrolls Table (2026_05_25_123405_create_payrolls_table.php)
-- Date: 2026-05-25
-- Description: Creates the payrolls table.
CREATE TABLE `payrolls` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `payroll_month` VARCHAR(255) NOT NULL,
    `base_salary` DECIMAL(12, 2) NOT NULL,
    `allowances` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `deductions` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `net_salary` DECIMAL(12, 2) NOT NULL,
    `status` VARCHAR(255) NOT NULL DEFAULT 'pending',
    `paid_at` TIMESTAMP NULL,
    `payment_method` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    CONSTRAINT `payrolls_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `payrolls_business_id_foreign` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
);