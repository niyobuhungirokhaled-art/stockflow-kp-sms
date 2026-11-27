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