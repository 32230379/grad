-- =============================================
-- COMPLETE DATABASE SCHEMA WITH SAMPLE DATA
-- Multi-Branch Warehouse & BOS System
-- =============================================

-- Create and use database
CREATE DATABASE IF NOT EXISTS branch_system;
USE branch_system;

-- =============================================
-- 1. BRANCHES TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS branches (
    branch_id INT PRIMARY KEY AUTO_INCREMENT,
    branch_code VARCHAR(20) UNIQUE NOT NULL,
    branch_name VARCHAR(100) NOT NULL,
    address TEXT,
    city VARCHAR(50),
    phone VARCHAR(20),
    email VARCHAR(100),
    manager_id INT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code (branch_code),
    INDEX idx_manager (manager_id)
);

-- Insert Branches
INSERT INTO branches (branch_id, branch_code, branch_name, address, city, phone, email, is_active) VALUES
(1, 'BR001', 'Hasbaya Branch', 'Hasbaya Main Street', 'Hasbaya', '+961-7-123456', 'hasbaya@company.com', TRUE),
(2, 'BR002', 'Ein El Delb Branch', 'Ein El Delb Center', 'Ein El Delb', '+961-7-234567', 'eindelb@company.com', TRUE),
(3, 'BR003', 'Dwyer Branch', 'Dwyer Road', 'Dwyer', '+961-7-345678', 'dwyer@company.com', TRUE);

-- =============================================
-- 2. ROLES TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS roles (
    role_id INT PRIMARY KEY AUTO_INCREMENT,
    role_name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO roles (role_id, role_name, description, is_active) VALUES
(1, 'admin', 'System Administrator - Full access to all features', TRUE),
(2, 'manager', 'Branch Manager - Manages branch operations and staff', TRUE),
(3, 'cashier', 'Cashier - Handles sales transactions', TRUE),
(4, 'receiver', 'Receiver - Receives and processes shipments', TRUE);

-- =============================================
-- 3. PERMISSIONS TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS permissions (
    permission_id INT PRIMARY KEY AUTO_INCREMENT,
    permission_name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    module VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO permissions (permission_id, permission_name, description, module) VALUES
(1, 'manage_users', 'Create, edit, delete users', 'admin'),
(2, 'manage_roles', 'Manage roles and permissions', 'admin'),
(3, 'view_audit_logs', 'View activity logs', 'admin'),
(4, 'system_settings', 'Access system settings', 'admin'),
(5, 'view_dashboard', 'View dashboard', 'dashboard'),
(6, 'manage_inventory', 'Manage inventory', 'inventory'),
(7, 'manage_sales', 'Manage sales', 'sales'),
(8, 'manage_receiving', 'Manage receiving', 'receiving'),
(9, 'view_reports', 'View reports', 'reports'),
(10, 'manage_staff', 'Manage branch staff', 'staff'),
(11, 'process_sales', 'Process sales transactions', 'sales'),
(12, 'view_inventory', 'View inventory', 'inventory'),
(13, 'access_bos', 'Access BOS system', 'bos');

-- =============================================
-- 4. ROLE PERMISSIONS MAPPING
-- =============================================

CREATE TABLE IF NOT EXISTS role_permissions (
    role_permission_id INT PRIMARY KEY AUTO_INCREMENT,
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(permission_id) ON DELETE CASCADE,
    UNIQUE KEY unique_role_permission (role_id, permission_id)
);

-- Assign all permissions to admin
INSERT INTO role_permissions (role_id, permission_id) 
SELECT 1, permission_id FROM permissions;

-- Assign permissions to manager
INSERT INTO role_permissions (role_id, permission_id) 
SELECT 2, permission_id FROM permissions WHERE permission_id IN (5, 6, 7, 8, 9, 10);

-- Assign permissions to cashier
INSERT INTO role_permissions (role_id, permission_id) 
SELECT 3, permission_id FROM permissions WHERE permission_id IN (11, 12, 13);

-- Assign permissions to receiver
INSERT INTO role_permissions (role_id, permission_id) 
SELECT 4, permission_id FROM permissions WHERE permission_id IN (8, 12);

-- =============================================
-- 5. USERS TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'manager', 'cashier', 'receiver') NOT NULL,
    branch_id INT,
    is_admin BOOLEAN DEFAULT FALSE,
    is_top_admin BOOLEAN DEFAULT FALSE,
    admin_since TIMESTAMP NULL,
    created_by INT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_branch (branch_id),
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Insert Top Admin (password: top)
INSERT INTO users (username, password, full_name, email, phone, role, branch_id, is_admin, is_top_admin, is_active) VALUES
('topadmin', '$2y$10$YourHashedPasswordHere', 'Top Administrator', 'topadmin@company.com', '+961-7-000000', 'admin', NULL, TRUE, TRUE, TRUE);

-- Insert Branch Users (passwords: ad1, mg1, ca1, rc1, ad2, mg2, ca2, rc2, ad3, mg3, ca3, rc3)
INSERT INTO users (username, password, full_name, email, role, branch_id, is_admin, is_active) VALUES
-- Hasbaya Branch
('admin_hasbaya', '$2y$10$YourHashedPasswordHere', 'Branch Admin - Hasbaya', 'admin_hasbaya@company.com', 'admin', 1, TRUE, TRUE),
('manager_hasbaya', '$2y$10$YourHashedPasswordHere', 'Branch Manager - Hasbaya', 'manager_hasbaya@company.com', 'manager', 1, FALSE, TRUE),
('cashier_hasbaya', '$2y$10$YourHashedPasswordHere', 'Cashier - Hasbaya', 'cashier_hasbaya@company.com', 'cashier', 1, FALSE, TRUE),
('receiver_hasbaya', '$2y$10$YourHashedPasswordHere', 'Receiver - Hasbaya', 'receiver_hasbaya@company.com', 'receiver', 1, FALSE, TRUE),
-- Ein El Delb Branch
('admin_eindelb', '$2y$10$YourHashedPasswordHere', 'Branch Admin - Ein El Delb', 'admin_eindelb@company.com', 'admin', 2, TRUE, TRUE),
('manager_eindelb', '$2y$10$YourHashedPasswordHere', 'Branch Manager - Ein El Delb', 'manager_eindelb@company.com', 'manager', 2, FALSE, TRUE),
('cashier_eindelb', '$2y$10$YourHashedPasswordHere', 'Cashier - Ein El Delb', 'cashier_eindelb@company.com', 'cashier', 2, FALSE, TRUE),
('receiver_eindelb', '$2y$10$YourHashedPasswordHere', 'Receiver - Ein El Delb', 'receiver_eindelb@company.com', 'receiver', 2, FALSE, TRUE),
-- Dwyer Branch
('admin_dwyer', '$2y$10$YourHashedPasswordHere', 'Branch Admin - Dwyer', 'admin_dwyer@company.com', 'admin', 3, TRUE, TRUE),
('manager_dwyer', '$2y$10$YourHashedPasswordHere', 'Branch Manager - Dwyer', 'manager_dwyer@company.com', 'manager', 3, FALSE, TRUE),
('cashier_dwyer', '$2y$10$YourHashedPasswordHere', 'Cashier - Dwyer', 'cashier_dwyer@company.com', 'cashier', 3, FALSE, TRUE),
('receiver_dwyer', '$2y$10$YourHashedPasswordHere', 'Receiver - Dwyer', 'receiver_dwyer@company.com', 'receiver', 3, FALSE, TRUE);

-- =============================================
-- 6. USER AUDIT LOG TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS user_audit_log (
    audit_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
);

-- =============================================
-- 7. CATEGORIES TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    parent_category_id INT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_parent (parent_category_id)
);

INSERT INTO categories (category_id, category_name, description, is_active) VALUES
(1, 'Electronics', 'Electronic devices and accessories', TRUE),
(2, 'Food & Beverages', 'Food items and drinks', TRUE),
(3, 'Clothing', 'Apparel and fashion items', TRUE),
(4, 'Home & Garden', 'Home improvement and garden supplies', TRUE),
(5, 'Health & Beauty', 'Personal care and cosmetics', TRUE),
(6, 'Stationery', 'Office and school supplies', TRUE),
(7, 'Toys & Games', 'Children toys and games', TRUE),
(8, 'Sports', 'Sports equipment and accessories', TRUE),
(9, 'Automotive', 'Car accessories and parts', TRUE),
(10, 'Books', 'Books and magazines', TRUE);

-- =============================================
-- 8. PRODUCTS TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS products (
    product_id INT PRIMARY KEY AUTO_INCREMENT,
    product_code VARCHAR(50) UNIQUE NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT,
    unit VARCHAR(20) NOT NULL,
    barcode VARCHAR(100),
    has_expiry BOOLEAN DEFAULT FALSE,
    has_batch BOOLEAN DEFAULT FALSE,
    reorder_level INT DEFAULT 0,
    min_stock_level INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id),
    INDEX idx_code (product_code),
    INDEX idx_barcode (barcode),
    INDEX idx_category (category_id)
);

INSERT INTO products (product_id, product_code, product_name, description, category_id, unit, barcode, has_expiry, has_batch, reorder_level, min_stock_level, is_active) VALUES
-- Electronics
(1, 'ELEC001', 'Wireless Mouse', 'USB wireless mouse with ergonomic design', 1, 'piece', '1234567890001', FALSE, FALSE, 20, 10, TRUE),
(2, 'ELEC002', 'USB Cable Type-C', '1 meter USB Type-C charging cable', 1, 'piece', '1234567890002', FALSE, FALSE, 30, 15, TRUE),
(3, 'ELEC003', 'Phone Charger', 'Fast charging adapter 20W', 1, 'piece', '1234567890003', FALSE, FALSE, 25, 12, TRUE),
(4, 'ELEC004', 'Earphones', 'In-ear wired earphones', 1, 'piece', '1234567890004', FALSE, FALSE, 40, 20, TRUE),
(5, 'ELEC005', 'Power Bank', '10000mAh portable power bank', 1, 'piece', '1234567890005', FALSE, FALSE, 15, 8, TRUE),
-- Food & Beverages
(6, 'FOOD001', 'Coffee Beans', 'Premium Arabica coffee beans', 2, 'piece', '2234567890001', TRUE, TRUE, 50, 25, TRUE),
(7, 'FOOD002', 'Green Tea', 'Organic green tea bags', 2, 'piece', '2234567890002', TRUE, TRUE, 30, 15, TRUE),
(8, 'FOOD003', 'Chocolate Bar', 'Dark chocolate 70% cocoa', 2, 'piece', '2234567890003', TRUE, TRUE, 100, 50, TRUE),
(9, 'FOOD004', 'Mineral Water', 'Natural mineral water 500ml', 2, 'piece', '2234567890004', TRUE, TRUE, 200, 100, TRUE),
(10, 'FOOD005', 'Energy Drink', 'Energy drink 250ml', 2, 'piece', '2234567890005', TRUE, TRUE, 80, 40, TRUE),
-- Clothing
(11, 'CLTH001', 'T-Shirt Cotton', 'Cotton t-shirt size M', 3, 'piece', '3234567890001', FALSE, FALSE, 50, 25, TRUE),
(12, 'CLTH002', 'Jeans', 'Denim jeans size 32', 3, 'piece', '3234567890002', FALSE, FALSE, 30, 15, TRUE),
(13, 'CLTH003', 'Socks', 'Cotton socks pack of 3', 3, 'piece', '3234567890003', FALSE, FALSE, 60, 30, TRUE),
(14, 'CLTH004', 'Cap', 'Baseball cap adjustable', 3, 'piece', '3234567890004', FALSE, FALSE, 40, 20, TRUE),
(15, 'CLTH005', 'Scarf', 'Winter scarf wool blend', 3, 'piece', '3234567890005', FALSE, FALSE, 25, 12, TRUE),
-- Home & Garden
(16, 'HOME001', 'Garden Shovel', 'Steel garden shovel with wooden handle', 4, 'piece', '4234567890001', FALSE, FALSE, 15, 8, TRUE),
(17, 'HOME002', 'Plant Pot', 'Ceramic plant pot 15cm', 4, 'piece', '4234567890002', FALSE, FALSE, 30, 15, TRUE),
(18, 'HOME003', 'LED Bulb', '9W LED energy saving bulb', 4, 'piece', '4234567890003', FALSE, FALSE, 50, 25, TRUE),
(19, 'HOME004', 'Door Mat', 'Rubber door mat 60x40cm', 4, 'piece', '4234567890004', FALSE, FALSE, 20, 10, TRUE),
(20, 'HOME005', 'Kitchen Towel', 'Microfiber kitchen towel set', 4, 'piece', '4234567890005', FALSE, FALSE, 40, 20, TRUE),
-- Health & Beauty
(21, 'HLTH001', 'Hand Sanitizer', 'Antibacterial hand sanitizer 250ml', 5, 'piece', '5234567890001', TRUE, TRUE, 100, 50, TRUE),
(22, 'HLTH002', 'Face Mask', 'Disposable face mask box of 50', 5, 'piece', '5234567890002', TRUE, TRUE, 60, 30, TRUE),
(23, 'HLTH003', 'Shampoo', 'Herbal shampoo 400ml', 5, 'piece', '5234567890003', TRUE, TRUE, 40, 20, TRUE),
(24, 'HLTH004', 'Toothpaste', 'Whitening toothpaste 100g', 5, 'piece', '5234567890004', TRUE, TRUE, 80, 40, TRUE),
(25, 'HLTH005', 'Body Lotion', 'Moisturizing body lotion 200ml', 5, 'piece', '5234567890005', TRUE, TRUE, 35, 18, TRUE),
-- Stationery
(26, 'STAT001', 'Notebook A4', 'Spiral notebook 100 pages', 6, 'piece', '6234567890001', FALSE, FALSE, 100, 50, TRUE),
(27, 'STAT002', 'Pen Blue', 'Ballpoint pen blue ink', 6, 'piece', '6234567890002', FALSE, FALSE, 200, 100, TRUE),
(28, 'STAT003', 'Pencil HB', 'HB pencil with eraser', 6, 'piece', '6234567890003', FALSE, FALSE, 150, 75, TRUE),
(29, 'STAT004', 'Eraser', 'White rubber eraser', 6, 'piece', '6234567890004', FALSE, FALSE, 120, 60, TRUE),
(30, 'STAT005', 'Ruler 30cm', 'Plastic ruler 30cm', 6, 'piece', '6234567890005', FALSE, FALSE, 80, 40, TRUE);

-- =============================================
-- 9. BRANCH INVENTORY TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS branch_inventory (
    inventory_id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    product_id INT NOT NULL,
    batch_number VARCHAR(50),
    quantity INT NOT NULL DEFAULT 0,
    on_shelf_quantity INT NOT NULL DEFAULT 0,
    shelf_min_level INT NOT NULL DEFAULT 5,
    shelf_reorder_level INT NOT NULL DEFAULT 10,
    expiry_date DATE NULL,
    cost_price DECIMAL(10,2),
    selling_price DECIMAL(10,2),
    location VARCHAR(50),
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    INDEX idx_branch_product (branch_id, product_id),
    INDEX idx_batch (batch_number),
    INDEX idx_expiry (expiry_date)
);

-- Hasbaya Branch Inventory
INSERT INTO branch_inventory (branch_id, product_id, batch_number, quantity, on_shelf_quantity, cost_price, selling_price, shelf_min_level, shelf_reorder_level, location) VALUES
(1, 1, 'BATCH-H-001', 45, 15, 8.00, 12.00, 5, 10, 'A1-01'),
(1, 2, 'BATCH-H-002', 80, 25, 2.50, 4.00, 10, 20, 'A1-02'),
(1, 3, 'BATCH-H-003', 60, 20, 5.00, 8.00, 8, 15, 'A1-03'),
(1, 4, 'BATCH-H-004', 90, 30, 3.00, 5.00, 15, 25, 'A1-04'),
(1, 5, 'BATCH-H-005', 35, 12, 15.00, 22.00, 5, 10, 'A1-05'),
(1, 6, 'BATCH-H-006', 120, 40, 12.00, 18.00, 20, 35, 'B1-01'),
(1, 7, 'BATCH-H-007', 70, 25, 5.00, 8.00, 12, 20, 'B1-02'),
(1, 8, 'BATCH-H-008', 200, 60, 1.50, 2.50, 30, 50, 'B1-03'),
(1, 9, 'BATCH-H-009', 350, 100, 0.50, 1.00, 50, 80, 'B1-04'),
(1, 10, 'BATCH-H-010', 150, 50, 1.20, 2.00, 25, 40, 'B1-05'),
(1, 11, 'BATCH-H-011', 100, 35, 8.00, 15.00, 15, 25, 'C1-01'),
(1, 12, 'BATCH-H-012', 60, 20, 25.00, 40.00, 10, 18, 'C1-02'),
(1, 13, 'BATCH-H-013', 120, 40, 3.00, 5.00, 20, 35, 'C1-03'),
(1, 14, 'BATCH-H-014', 80, 28, 6.00, 10.00, 15, 25, 'C1-04'),
(1, 15, 'BATCH-H-015', 50, 18, 10.00, 16.00, 8, 15, 'C1-05'),
(1, 16, 'BATCH-H-016', 30, 10, 12.00, 20.00, 5, 10, 'D1-01'),
(1, 17, 'BATCH-H-017', 65, 22, 4.00, 7.00, 10, 18, 'D1-02'),
(1, 18, 'BATCH-H-018', 100, 35, 2.00, 3.50, 15, 25, 'D1-03'),
(1, 19, 'BATCH-H-019', 40, 15, 8.00, 13.00, 8, 12, 'D1-04'),
(1, 20, 'BATCH-H-020', 85, 30, 5.00, 8.00, 12, 20, 'D1-05'),
(1, 21, 'BATCH-H-021', 180, 60, 3.00, 5.00, 30, 50, 'E1-01'),
(1, 22, 'BATCH-H-022', 120, 40, 8.00, 12.00, 20, 35, 'E1-02'),
(1, 23, 'BATCH-H-023', 90, 30, 6.00, 10.00, 15, 25, 'E1-03'),
(1, 24, 'BATCH-H-024', 150, 50, 2.50, 4.00, 25, 40, 'E1-04'),
(1, 25, 'BATCH-H-025', 70, 25, 7.00, 11.00, 12, 20, 'E1-05'),
(1, 26, 'BATCH-H-026', 200, 70, 1.50, 2.50, 35, 60, 'F1-01'),
(1, 27, 'BATCH-H-027', 400, 140, 0.30, 0.50, 70, 120, 'F1-02'),
(1, 28, 'BATCH-H-028', 300, 105, 0.25, 0.40, 50, 90, 'F1-03'),
(1, 29, 'BATCH-H-029', 250, 85, 0.20, 0.35, 40, 70, 'F1-04'),
(1, 30, 'BATCH-H-030', 160, 55, 0.50, 0.80, 25, 45, 'F1-05');

-- Ein El Delb Branch Inventory
INSERT INTO branch_inventory (branch_id, product_id, batch_number, quantity, on_shelf_quantity, cost_price, selling_price, shelf_min_level, shelf_reorder_level, location) VALUES
(2, 1, 'BATCH-E-001', 50, 18, 8.00, 12.00, 5, 10, 'A2-01'),
(2, 2, 'BATCH-E-002', 75, 28, 2.50, 4.00, 10, 20, 'A2-02'),
(2, 3, 'BATCH-E-003', 55, 22, 5.00, 8.00, 8, 15, 'A2-03'),
(2, 4, 'BATCH-E-004', 85, 32, 3.00, 5.00, 15, 25, 'A2-04'),
(2, 5, 'BATCH-E-005', 40, 15, 15.00, 22.00, 5, 10, 'A2-05'),
(2, 6, 'BATCH-E-006', 110, 42, 12.00, 18.00, 20, 35, 'B2-01'),
(2, 7, 'BATCH-E-007', 65, 28, 5.00, 8.00, 12, 20, 'B2-02'),
(2, 8, 'BATCH-E-008', 190, 65, 1.50, 2.50, 30, 50, 'B2-03'),
(2, 9, 'BATCH-E-009', 330, 110, 0.50, 1.00, 50, 80, 'B2-04'),
(2, 10, 'BATCH-E-010', 140, 55, 1.20, 2.00, 25, 40, 'B2-05'),
(2, 11, 'BATCH-E-011', 95, 38, 8.00, 15.00, 15, 25, 'C2-01'),
(2, 12, 'BATCH-E-012', 55, 22, 25.00, 40.00, 10, 18, 'C2-02'),
(2, 13, 'BATCH-E-013', 115, 42, 3.00, 5.00, 20, 35, 'C2-03'),
(2, 14, 'BATCH-E-014', 75, 30, 6.00, 10.00, 15, 25, 'C2-04'),
(2, 15, 'BATCH-E-015', 48, 20, 10.00, 16.00, 8, 15, 'C2-05'),
(2, 16, 'BATCH-E-016', 28, 12, 12.00, 20.00, 5, 10, 'D2-01'),
(2, 17, 'BATCH-E-017', 60, 25, 4.00, 7.00, 10, 18, 'D2-02'),
(2, 18, 'BATCH-E-018', 95, 38, 2.00, 3.50, 15, 25, 'D2-03'),
(2, 19, 'BATCH-E-019', 38, 18, 8.00, 13.00, 8, 12, 'D2-04'),
(2, 20, 'BATCH-E-020', 80, 32, 5.00, 8.00, 12, 20, 'D2-05'),
(2, 21, 'BATCH-E-021', 170, 65, 3.00, 5.00, 30, 50, 'E2-01'),
(2, 22, 'BATCH-E-022', 115, 42, 8.00, 12.00, 20, 35, 'E2-02'),
(2, 23, 'BATCH-E-023', 85, 32, 6.00, 10.00, 15, 25, 'E2-03'),
(2, 24, 'BATCH-E-024', 145, 52, 2.50, 4.00, 25, 40, 'E2-04'),
(2, 25, 'BATCH-E-025', 68, 28, 7.00, 11.00, 12, 20, 'E2-05'),
(2, 26, 'BATCH-E-026', 190, 75, 1.50, 2.50, 35, 60, 'F2-01'),
(2, 27, 'BATCH-E-027', 380, 150, 0.30, 0.50, 70, 120, 'F2-02'),
(2, 28, 'BATCH-E-028', 290, 110, 0.25, 0.40, 50, 90, 'F2-03'),
(2, 29, 'BATCH-E-029', 240, 90, 0.20, 0.35, 40, 70, 'F2-04'),
(2, 30, 'BATCH-E-030', 155, 60, 0.50, 0.80, 25, 45, 'F2-05');

-- Dwyer Branch Inventory
INSERT INTO branch_inventory (branch_id, product_id, batch_number, quantity, on_shelf_quantity, cost_price, selling_price, shelf_min_level, shelf_reorder_level, location) VALUES
(3, 1, 'BATCH-D-001', 42, 16, 8.00, 12.00, 5, 10, 'A3-01'),
(3, 2, 'BATCH-D-002', 70, 26, 2.50, 4.00, 10, 20, 'A3-02'),
(3, 3, 'BATCH-D-003', 52, 20, 5.00, 8.00, 8, 15, 'A3-03'),
(3, 4, 'BATCH-D-004', 88, 33, 3.00, 5.00, 15, 25, 'A3-04'),
(3, 5, 'BATCH-D-005', 38, 14, 15.00, 22.00, 5, 10, 'A3-05'),
(3, 6, 'BATCH-D-006', 115, 45, 12.00, 18.00, 20, 35, 'B3-01'),
(3, 7, 'BATCH-D-007', 68, 27, 5.00, 8.00, 12, 20, 'B3-02'),
(3, 8, 'BATCH-D-008', 195, 68, 1.50, 2.50, 30, 50, 'B3-03'),
(3, 9, 'BATCH-D-009', 340, 115, 0.50, 1.00, 50, 80, 'B3-04'),
(3, 10, 'BATCH-D-010', 145, 58, 1.20, 2.00, 25, 40, 'B3-05'),
(3, 11, 'BATCH-D-011', 98, 37, 8.00, 15.00, 15, 25, 'C3-01'),
(3, 12, 'BATCH-D-012', 58, 23, 25.00, 40.00, 10, 18, 'C3-02'),
(3, 13, 'BATCH-D-013', 118, 43, 3.00, 5.00, 20, 35, 'C3-03'),
(3, 14, 'BATCH-D-014', 78, 31, 6.00, 10.00, 15, 25, 'C3-04'),
(3, 15, 'BATCH-D-015', 49, 19, 10.00, 16.00, 8, 15, 'C3-05'),
(3, 16, 'BATCH-D-016', 29, 11, 12.00, 20.00, 5, 10, 'D3-01'),
(3, 17, 'BATCH-D-017', 63, 24, 4.00, 7.00, 10, 18, 'D3-02'),
(3, 18, 'BATCH-D-018', 98, 37, 2.00, 3.50, 15, 25, 'D3-03'),
(3, 19, 'BATCH-D-019', 39, 17, 8.00, 13.00, 8, 12, 'D3-04'),
(3, 20, 'BATCH-D-020', 83, 33, 5.00, 8.00, 12, 20, 'D3-05'),
(3, 21, 'BATCH-D-021', 175, 68, 3.00, 5.00, 30, 50, 'E3-01'),
(3, 22, 'BATCH-D-022', 118, 43, 8.00, 12.00, 20, 35, 'E3-02'),
(3, 23, 'BATCH-D-023', 88, 33, 6.00, 10.00, 15, 25, 'E3-03'),
(3, 24, 'BATCH-D-024', 148, 53, 2.50, 4.00, 25, 40, 'E3-04'),
(3, 25, 'BATCH-D-025', 69, 27, 7.00, 11.00, 12, 20, 'E3-05'),
(3, 26, 'BATCH-D-026', 195, 73, 1.50, 2.50, 35, 60, 'F3-01'),
(3, 27, 'BATCH-D-027', 390, 145, 0.30, 0.50, 70, 120, 'F3-02'),
(3, 28, 'BATCH-D-028', 295, 108, 0.25, 0.40, 50, 90, 'F3-03'),
(3, 29, 'BATCH-D-029', 245, 88, 0.20, 0.35, 40, 70, 'F3-04'),
(3, 30, 'BATCH-D-030', 158, 58, 0.50, 0.80, 25, 45, 'F3-05');

-- =============================================
-- 10. SALES TRANSACTIONS TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS sales_transactions (
    transaction_id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_number VARCHAR(50) UNIQUE NOT NULL,
    branch_id INT NOT NULL,
    sale_date DATE NOT NULL,
    sale_time TIME NOT NULL,
    cashier_id INT NOT NULL,
    customer_name VARCHAR(100),
    customer_phone VARCHAR(20),
    subtotal DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    tax DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'mobile', 'credit') NOT NULL,
    payment_status ENUM('paid', 'partial', 'pending') DEFAULT 'paid',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    FOREIGN KEY (cashier_id) REFERENCES users(user_id),
    INDEX idx_transaction_number (transaction_number),
    INDEX idx_branch_date (branch_id, sale_date),
    INDEX idx_cashier (cashier_id)
);

-- =============================================
-- 11. SALES ITEMS TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS sales_items (
    item_id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id INT NOT NULL,
    product_id INT NOT NULL,
    batch_number VARCHAR(50),
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (transaction_id) REFERENCES sales_transactions(transaction_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    INDEX idx_transaction (transaction_id),
    INDEX idx_product (product_id)
);

-- =============================================
-- 12. ACTIVITY LOGS TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS activity_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    branch_id INT,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(50) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    INDEX idx_user (user_id),
    INDEX idx_module (module),
    INDEX idx_created (created_at)
);

-- =============================================
-- 13. ALERTS TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS alerts (
    alert_id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    alert_type ENUM('low_stock', 'expiry_warning', 'expired', 'reorder_point', 'discrepancy', 'system', 'shelf_low_stock', 'shelf_critical', 'inventory_low_stock', 'inventory_critical') NOT NULL,
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    product_id INT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    INDEX idx_branch_unread (branch_id, is_read),
    INDEX idx_type (alert_type)
);

-- =============================================
-- 14. ORDER REQUESTS TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS order_requests (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    branch_id INT NOT NULL,
    requested_by INT NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'shipped', 'received', 'cancelled') DEFAULT 'pending',
    priority ENUM('low', 'normal', 'high', 'urgent') DEFAULT 'normal',
    notes TEXT,
    approved_by INT NULL,
    approved_at TIMESTAMP NULL,
    shipped_at TIMESTAMP NULL,
    received_at TIMESTAMP NULL,
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    barcode VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    FOREIGN KEY (requested_by) REFERENCES users(user_id),
    FOREIGN KEY (approved_by) REFERENCES users(user_id),
    INDEX idx_order_number (order_number),
    INDEX idx_branch (branch_id),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
);

-- =============================================
-- 15. ORDER REQUEST ITEMS TABLE
-- =============================================

CREATE TABLE IF NOT EXISTS order_request_items (
    item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    quantity_approved INT DEFAULT 0,
    quantity_shipped INT DEFAULT 0,
    quantity_received INT DEFAULT 0,
    unit_price DECIMAL(10,2),
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES order_requests(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    INDEX idx_order (order_id),
    INDEX idx_product (product_id)
);

-- =============================================
-- SUMMARY
-- =============================================

SELECT 'Database created successfully with sample data!' as Status;
SELECT COUNT(*) as 'Total Branches' FROM branches;
SELECT COUNT(*) as 'Total Users' FROM users;
SELECT COUNT(*) as 'Total Products' FROM products;
SELECT COUNT(*) as 'Total Inventory Items' FROM branch_inventory;

