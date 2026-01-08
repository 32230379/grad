-- =============================================
-- SAMPLE DATA FOR MULTI-BRANCH SYSTEM
-- Complete dataset with realistic data
-- =============================================

USE branch_system;

-- =============================================
-- 1. CATEGORIES (Already may exist, using INSERT IGNORE)
-- =============================================

INSERT IGNORE INTO categories (category_id, category_name, description, is_active) VALUES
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
-- 2. PRODUCTS (30 Products)
-- =============================================

INSERT IGNORE INTO products (product_id, product_code, product_name, description, category_id, unit, barcode, has_expiry, has_batch, reorder_level, min_stock_level, is_active) VALUES
-- Electronics
(1, 'ELEC001', 'Wireless Mouse', 'USB wireless mouse with ergonomic design', 1, 'piece', '1234567890001', FALSE, FALSE, 20, 10, TRUE),
(2, 'ELEC002', 'USB Cable Type-C', '1 meter USB Type-C charging cable', 1, 'piece', '1234567890002', FALSE, FALSE, 30, 15, TRUE),
(3, 'ELEC003', 'Phone Charger', 'Fast charging adapter 20W', 1, 'piece', '1234567890003', FALSE, FALSE, 25, 12, TRUE),
(4, 'ELEC004', 'Earphones', 'In-ear wired earphones', 1, 'piece', '1234567890004', FALSE, FALSE, 40, 20, TRUE),
(5, 'ELEC005', 'Power Bank', '10000mAh portable power bank', 1, 'piece', '1234567890005', FALSE, FALSE, 15, 8, TRUE),

-- Food & Beverages
(6, 'FOOD001', 'Coffee Beans', 'Premium Arabica coffee beans', 2, 'kg', '2234567890001', TRUE, TRUE, 50, 25, TRUE),
(7, 'FOOD002', 'Green Tea', 'Organic green tea bags', 2, 'box', '2234567890002', TRUE, TRUE, 30, 15, TRUE),
(8, 'FOOD003', 'Chocolate Bar', 'Dark chocolate 70% cocoa', 2, 'piece', '2234567890003', TRUE, TRUE, 100, 50, TRUE),
(9, 'FOOD004', 'Mineral Water', 'Natural mineral water 500ml', 2, 'bottle', '2234567890004', TRUE, TRUE, 200, 100, TRUE),
(10, 'FOOD005', 'Energy Drink', 'Energy drink 250ml', 2, 'can', '2234567890005', TRUE, TRUE, 80, 40, TRUE),

-- Clothing
(11, 'CLTH001', 'T-Shirt Cotton', 'Cotton t-shirt size M', 3, 'piece', '3234567890001', FALSE, FALSE, 50, 25, TRUE),
(12, 'CLTH002', 'Jeans', 'Denim jeans size 32', 3, 'piece', '3234567890002', FALSE, FALSE, 30, 15, TRUE),
(13, 'CLTH003', 'Socks', 'Cotton socks pack of 3', 3, 'pack', '3234567890003', FALSE, FALSE, 60, 30, TRUE),
(14, 'CLTH004', 'Cap', 'Baseball cap adjustable', 3, 'piece', '3234567890004', FALSE, FALSE, 40, 20, TRUE),
(15, 'CLTH005', 'Scarf', 'Winter scarf wool blend', 3, 'piece', '3234567890005', FALSE, FALSE, 25, 12, TRUE),

-- Home & Garden
(16, 'HOME001', 'Garden Shovel', 'Steel garden shovel with wooden handle', 4, 'piece', '4234567890001', FALSE, FALSE, 15, 8, TRUE),
(17, 'HOME002', 'Plant Pot', 'Ceramic plant pot 15cm', 4, 'piece', '4234567890002', FALSE, FALSE, 30, 15, TRUE),
(18, 'HOME003', 'LED Bulb', '9W LED energy saving bulb', 4, 'piece', '4234567890003', FALSE, FALSE, 50, 25, TRUE),
(19, 'HOME004', 'Door Mat', 'Rubber door mat 60x40cm', 4, 'piece', '4234567890004', FALSE, FALSE, 20, 10, TRUE),
(20, 'HOME005', 'Kitchen Towel', 'Microfiber kitchen towel set', 4, 'set', '4234567890005', FALSE, FALSE, 40, 20, TRUE),

-- Health & Beauty
(21, 'HLTH001', 'Hand Sanitizer', 'Antibacterial hand sanitizer 250ml', 5, 'bottle', '5234567890001', TRUE, TRUE, 100, 50, TRUE),
(22, 'HLTH002', 'Face Mask', 'Disposable face mask box of 50', 5, 'box', '5234567890002', TRUE, TRUE, 60, 30, TRUE),
(23, 'HLTH003', 'Shampoo', 'Herbal shampoo 400ml', 5, 'bottle', '5234567890003', TRUE, TRUE, 40, 20, TRUE),
(24, 'HLTH004', 'Toothpaste', 'Whitening toothpaste 100g', 5, 'tube', '5234567890004', TRUE, TRUE, 80, 40, TRUE),
(25, 'HLTH005', 'Body Lotion', 'Moisturizing body lotion 200ml', 5, 'bottle', '5234567890005', TRUE, TRUE, 35, 18, TRUE),

-- Stationery
(26, 'STAT001', 'Notebook A4', 'Spiral notebook 100 pages', 6, 'piece', '6234567890001', FALSE, FALSE, 100, 50, TRUE),
(27, 'STAT002', 'Pen Blue', 'Ballpoint pen blue ink', 6, 'piece', '6234567890002', FALSE, FALSE, 200, 100, TRUE),
(28, 'STAT003', 'Pencil HB', 'HB pencil with eraser', 6, 'piece', '6234567890003', FALSE, FALSE, 150, 75, TRUE),
(29, 'STAT004', 'Eraser', 'White rubber eraser', 6, 'piece', '6234567890004', FALSE, FALSE, 120, 60, TRUE),
(30, 'STAT005', 'Ruler 30cm', 'Plastic ruler 30cm', 6, 'piece', '6234567890005', FALSE, FALSE, 80, 40, TRUE);

-- =============================================
-- 3. BRANCH INVENTORY (Stock for each branch)
-- =============================================

-- Hasbaya Branch (Branch ID: 1)
INSERT IGNORE INTO branch_inventory (branch_id, product_id, batch_number, quantity, on_hall_quantity, cost_price, selling_price, shelf_min_level, shelf_reorder_level, location) VALUES
-- Electronics
(1, 1, 'BATCH-H-001', 45, 15, 8.00, 12.00, 5, 10, 'A1-01'),
(1, 2, 'BATCH-H-002', 80, 25, 2.50, 4.00, 10, 20, 'A1-02'),
(1, 3, 'BATCH-H-003', 60, 20, 5.00, 8.00, 8, 15, 'A1-03'),
(1, 4, 'BATCH-H-004', 90, 30, 3.00, 5.00, 15, 25, 'A1-04'),
(1, 5, 'BATCH-H-005', 35, 12, 15.00, 22.00, 5, 10, 'A1-05'),
-- Food & Beverages
(1, 6, 'BATCH-H-006', 120, 40, 12.00, 18.00, 20, 35, 'B1-01'),
(1, 7, 'BATCH-H-007', 70, 25, 5.00, 8.00, 12, 20, 'B1-02'),
(1, 8, 'BATCH-H-008', 200, 60, 1.50, 2.50, 30, 50, 'B1-03'),
(1, 9, 'BATCH-H-009', 350, 100, 0.50, 1.00, 50, 80, 'B1-04'),
(1, 10, 'BATCH-H-010', 150, 50, 1.20, 2.00, 25, 40, 'B1-05'),
-- Clothing
(1, 11, 'BATCH-H-011', 100, 35, 8.00, 15.00, 15, 25, 'C1-01'),
(1, 12, 'BATCH-H-012', 60, 20, 25.00, 40.00, 10, 18, 'C1-02'),
(1, 13, 'BATCH-H-013', 120, 40, 3.00, 5.00, 20, 35, 'C1-03'),
(1, 14, 'BATCH-H-014', 80, 28, 6.00, 10.00, 15, 25, 'C1-04'),
(1, 15, 'BATCH-H-015', 50, 18, 10.00, 16.00, 8, 15, 'C1-05'),
-- Home & Garden
(1, 16, 'BATCH-H-016', 30, 10, 12.00, 20.00, 5, 10, 'D1-01'),
(1, 17, 'BATCH-H-017', 65, 22, 4.00, 7.00, 10, 18, 'D1-02'),
(1, 18, 'BATCH-H-018', 100, 35, 2.00, 3.50, 15, 25, 'D1-03'),
(1, 19, 'BATCH-H-019', 40, 15, 8.00, 13.00, 8, 12, 'D1-04'),
(1, 20, 'BATCH-H-020', 85, 30, 5.00, 8.00, 12, 20, 'D1-05'),
-- Health & Beauty
(1, 21, 'BATCH-H-021', 180, 60, 3.00, 5.00, 30, 50, 'E1-01'),
(1, 22, 'BATCH-H-022', 120, 40, 8.00, 12.00, 20, 35, 'E1-02'),
(1, 23, 'BATCH-H-023', 90, 30, 6.00, 10.00, 15, 25, 'E1-03'),
(1, 24, 'BATCH-H-024', 150, 50, 2.50, 4.00, 25, 40, 'E1-04'),
(1, 25, 'BATCH-H-025', 70, 25, 7.00, 11.00, 12, 20, 'E1-05'),
-- Stationery
(1, 26, 'BATCH-H-026', 200, 70, 1.50, 2.50, 35, 60, 'F1-01'),
(1, 27, 'BATCH-H-027', 400, 140, 0.30, 0.50, 70, 120, 'F1-02'),
(1, 28, 'BATCH-H-028', 300, 105, 0.25, 0.40, 50, 90, 'F1-03'),
(1, 29, 'BATCH-H-029', 250, 85, 0.20, 0.35, 40, 70, 'F1-04'),
(1, 30, 'BATCH-H-030', 160, 55, 0.50, 0.80, 25, 45, 'F1-05');

-- Ein El Delb Branch (Branch ID: 2)
INSERT IGNORE INTO branch_inventory (branch_id, product_id, batch_number, quantity, on_hall_quantity, cost_price, selling_price, shelf_min_level, shelf_reorder_level, location) VALUES
-- Electronics
(2, 1, 'BATCH-E-001', 50, 18, 8.00, 12.00, 5, 10, 'A2-01'),
(2, 2, 'BATCH-E-002', 75, 28, 2.50, 4.00, 10, 20, 'A2-02'),
(2, 3, 'BATCH-E-003', 55, 22, 5.00, 8.00, 8, 15, 'A2-03'),
(2, 4, 'BATCH-E-004', 85, 32, 3.00, 5.00, 15, 25, 'A2-04'),
(2, 5, 'BATCH-E-005', 40, 15, 15.00, 22.00, 5, 10, 'A2-05'),
-- Food & Beverages
(2, 6, 'BATCH-E-006', 110, 42, 12.00, 18.00, 20, 35, 'B2-01'),
(2, 7, 'BATCH-E-007', 65, 28, 5.00, 8.00, 12, 20, 'B2-02'),
(2, 8, 'BATCH-E-008', 190, 65, 1.50, 2.50, 30, 50, 'B2-03'),
(2, 9, 'BATCH-E-009', 330, 110, 0.50, 1.00, 50, 80, 'B2-04'),
(2, 10, 'BATCH-E-010', 140, 55, 1.20, 2.00, 25, 40, 'B2-05'),
-- Clothing
(2, 11, 'BATCH-E-011', 95, 38, 8.00, 15.00, 15, 25, 'C2-01'),
(2, 12, 'BATCH-E-012', 55, 22, 25.00, 40.00, 10, 18, 'C2-02'),
(2, 13, 'BATCH-E-013', 115, 42, 3.00, 5.00, 20, 35, 'C2-03'),
(2, 14, 'BATCH-E-014', 75, 30, 6.00, 10.00, 15, 25, 'C2-04'),
(2, 15, 'BATCH-E-015', 48, 20, 10.00, 16.00, 8, 15, 'C2-05'),
-- Home & Garden
(2, 16, 'BATCH-E-016', 28, 12, 12.00, 20.00, 5, 10, 'D2-01'),
(2, 17, 'BATCH-E-017', 60, 25, 4.00, 7.00, 10, 18, 'D2-02'),
(2, 18, 'BATCH-E-018', 95, 38, 2.00, 3.50, 15, 25, 'D2-03'),
(2, 19, 'BATCH-E-019', 38, 18, 8.00, 13.00, 8, 12, 'D2-04'),
(2, 20, 'BATCH-E-020', 80, 32, 5.00, 8.00, 12, 20, 'D2-05'),
-- Health & Beauty
(2, 21, 'BATCH-E-021', 170, 65, 3.00, 5.00, 30, 50, 'E2-01'),
(2, 22, 'BATCH-E-022', 115, 42, 8.00, 12.00, 20, 35, 'E2-02'),
(2, 23, 'BATCH-E-023', 85, 32, 6.00, 10.00, 15, 25, 'E2-03'),
(2, 24, 'BATCH-E-024', 145, 52, 2.50, 4.00, 25, 40, 'E2-04'),
(2, 25, 'BATCH-E-025', 68, 28, 7.00, 11.00, 12, 20, 'E2-05'),
-- Stationery
(2, 26, 'BATCH-E-026', 190, 75, 1.50, 2.50, 35, 60, 'F2-01'),
(2, 27, 'BATCH-E-027', 380, 150, 0.30, 0.50, 70, 120, 'F2-02'),
(2, 28, 'BATCH-E-028', 290, 110, 0.25, 0.40, 50, 90, 'F2-03'),
(2, 29, 'BATCH-E-029', 240, 90, 0.20, 0.35, 40, 70, 'F2-04'),
(2, 30, 'BATCH-E-030', 155, 60, 0.50, 0.80, 25, 45, 'F2-05');

-- Dwyer Branch (Branch ID: 3)
INSERT IGNORE INTO branch_inventory (branch_id, product_id, batch_number, quantity, on_hall_quantity, cost_price, selling_price, shelf_min_level, shelf_reorder_level, location) VALUES
-- Electronics
(3, 1, 'BATCH-D-001', 42, 16, 8.00, 12.00, 5, 10, 'A3-01'),
(3, 2, 'BATCH-D-002', 70, 26, 2.50, 4.00, 10, 20, 'A3-02'),
(3, 3, 'BATCH-D-003', 52, 20, 5.00, 8.00, 8, 15, 'A3-03'),
(3, 4, 'BATCH-D-004', 88, 33, 3.00, 5.00, 15, 25, 'A3-04'),
(3, 5, 'BATCH-D-005', 38, 14, 15.00, 22.00, 5, 10, 'A3-05'),
-- Food & Beverages
(3, 6, 'BATCH-D-006', 115, 45, 12.00, 18.00, 20, 35, 'B3-01'),
(3, 7, 'BATCH-D-007', 68, 27, 5.00, 8.00, 12, 20, 'B3-02'),
(3, 8, 'BATCH-D-008', 195, 68, 1.50, 2.50, 30, 50, 'B3-03'),
(3, 9, 'BATCH-D-009', 340, 115, 0.50, 1.00, 50, 80, 'B3-04'),
(3, 10, 'BATCH-D-010', 145, 58, 1.20, 2.00, 25, 40, 'B3-05'),
-- Clothing
(3, 11, 'BATCH-D-011', 98, 37, 8.00, 15.00, 15, 25, 'C3-01'),
(3, 12, 'BATCH-D-012', 58, 23, 25.00, 40.00, 10, 18, 'C3-02'),
(3, 13, 'BATCH-D-013', 118, 43, 3.00, 5.00, 20, 35, 'C3-03'),
(3, 14, 'BATCH-D-014', 78, 31, 6.00, 10.00, 15, 25, 'C3-04'),
(3, 15, 'BATCH-D-015', 49, 19, 10.00, 16.00, 8, 15, 'C3-05'),
-- Home & Garden
(3, 16, 'BATCH-D-016', 29, 11, 12.00, 20.00, 5, 10, 'D3-01'),
(3, 17, 'BATCH-D-017', 63, 24, 4.00, 7.00, 10, 18, 'D3-02'),
(3, 18, 'BATCH-D-018', 98, 37, 2.00, 3.50, 15, 25, 'D3-03'),
(3, 19, 'BATCH-D-019', 39, 17, 8.00, 13.00, 8, 12, 'D3-04'),
(3, 20, 'BATCH-D-020', 83, 33, 5.00, 8.00, 12, 20, 'D3-05'),
-- Health & Beauty
(3, 21, 'BATCH-D-021', 175, 68, 3.00, 5.00, 30, 50, 'E3-01'),
(3, 22, 'BATCH-D-022', 118, 43, 8.00, 12.00, 20, 35, 'E3-02'),
(3, 23, 'BATCH-D-023', 88, 33, 6.00, 10.00, 15, 25, 'E3-03'),
(3, 24, 'BATCH-D-024', 148, 53, 2.50, 4.00, 25, 40, 'E3-04'),
(3, 25, 'BATCH-D-025', 69, 27, 7.00, 11.00, 12, 20, 'E3-05'),
-- Stationery
(3, 26, 'BATCH-D-026', 195, 73, 1.50, 2.50, 35, 60, 'F3-01'),
(3, 27, 'BATCH-D-027', 390, 145, 0.30, 0.50, 70, 120, 'F3-02'),
(3, 28, 'BATCH-D-028', 295, 108, 0.25, 0.40, 50, 90, 'F3-03'),
(3, 29, 'BATCH-D-029', 245, 88, 0.20, 0.35, 40, 70, 'F3-04'),
(3, 30, 'BATCH-D-030', 158, 58, 0.50, 0.80, 25, 45, 'F3-05');

-- =============================================
-- 4. SAMPLE SALES TRANSACTIONS
-- =============================================

-- Hasbaya Branch Sales
INSERT IGNORE INTO sales_transactions (transaction_id, transaction_number, branch_id, sale_date, sale_time, cashier_id, customer_name, subtotal, discount, tax, total_amount, payment_method, payment_status) VALUES
(1, 'TXN-202412-00001', 1, CURDATE(), '09:15:00', (SELECT user_id FROM users WHERE username='cashier_hasbaya' LIMIT 1), 'Ahmad Hassan', 45.00, 0.00, 2.25, 47.25, 'cash', 'paid'),
(2, 'TXN-202412-00002', 1, CURDATE(), '10:30:00', (SELECT user_id FROM users WHERE username='cashier_hasbaya' LIMIT 1), 'Sara Ali', 28.50, 2.00, 1.33, 27.83, 'card', 'paid'),
(3, 'TXN-202412-00003', 1, CURDATE(), '11:45:00', (SELECT user_id FROM users WHERE username='cashier_hasbaya' LIMIT 1), 'Mohammed Khalil', 67.00, 5.00, 3.10, 65.10, 'cash', 'paid'),
(4, 'TXN-202412-00004', 1, CURDATE() - INTERVAL 1 DAY, '14:20:00', (SELECT user_id FROM users WHERE username='cashier_hasbaya' LIMIT 1), 'Fatima Nour', 92.50, 0.00, 4.63, 97.13, 'card', 'paid'),
(5, 'TXN-202412-00005', 1, CURDATE() - INTERVAL 1 DAY, '16:35:00', (SELECT user_id FROM users WHERE username='cashier_hasbaya' LIMIT 1), 'Ali Mahmoud', 34.00, 0.00, 1.70, 35.70, 'mobile', 'paid');

-- Ein El Delb Branch Sales
INSERT IGNORE INTO sales_transactions (transaction_id, transaction_number, branch_id, sale_date, sale_time, cashier_id, customer_name, subtotal, discount, tax, total_amount, payment_method, payment_status) VALUES
(6, 'TXN-202412-00006', 2, CURDATE(), '09:00:00', (SELECT user_id FROM users WHERE username='cashier_eindelb' LIMIT 1), 'Layla Ahmad', 53.00, 3.00, 2.50, 52.50, 'cash', 'paid'),
(7, 'TXN-202412-00007', 2, CURDATE(), '11:15:00', (SELECT user_id FROM users WHERE username='cashier_eindelb' LIMIT 1), 'Hassan Omar', 41.50, 0.00, 2.08, 43.58, 'card', 'paid'),
(8, 'TXN-202412-00008', 2, CURDATE(), '13:40:00', (SELECT user_id FROM users WHERE username='cashier_eindelb' LIMIT 1), 'Nour Hadi', 78.00, 8.00, 3.50, 73.50, 'cash', 'paid'),
(9, 'TXN-202412-00009', 2, CURDATE() - INTERVAL 1 DAY, '10:25:00', (SELECT user_id FROM users WHERE username='cashier_eindelb' LIMIT 1), 'Zainab Saad', 105.00, 5.00, 5.00, 105.00, 'card', 'paid'),
(10, 'TXN-202412-00010', 2, CURDATE() - INTERVAL 1 DAY, '15:50:00', (SELECT user_id FROM users WHERE username='cashier_eindelb' LIMIT 1), 'Karim Youssef', 62.00, 0.00, 3.10, 65.10, 'mobile', 'paid');

-- Dwyer Branch Sales
INSERT IGNORE INTO sales_transactions (transaction_id, transaction_number, branch_id, sale_date, sale_time, cashier_id, customer_name, subtotal, discount, tax, total_amount, payment_method, payment_status) VALUES
(11, 'TXN-202412-00011', 3, CURDATE(), '08:45:00', (SELECT user_id FROM users WHERE username='cashier_dwyer' LIMIT 1), 'Rania Fadi', 39.00, 0.00, 1.95, 40.95, 'cash', 'paid'),
(12, 'TXN-202412-00012', 3, CURDATE(), '10:20:00', (SELECT user_id FROM users WHERE username='cashier_dwyer' LIMIT 1), 'Omar Bilal', 56.50, 6.50, 2.50, 52.50, 'card', 'paid'),
(13, 'TXN-202412-00013', 3, CURDATE(), '12:55:00', (SELECT user_id FROM users WHERE username='cashier_dwyer' LIMIT 1), 'Maha Tariq', 84.00, 4.00, 4.00, 84.00, 'cash', 'paid'),
(14, 'TXN-202412-00014', 3, CURDATE() - INTERVAL 1 DAY, '09:30:00', (SELECT user_id FROM users WHERE username='cashier_dwyer' LIMIT 1), 'Sami Nabil', 118.50, 0.00, 5.93, 124.43, 'card', 'paid'),
(15, 'TXN-202412-00015', 3, CURDATE() - INTERVAL 1 DAY, '14:45:00', (SELECT user_id FROM users WHERE username='cashier_dwyer' LIMIT 1), 'Dina Walid', 47.00, 0.00, 2.35, 49.35, 'mobile', 'paid');

-- =============================================
-- 5. SALES ITEMS (Details of each transaction)
-- =============================================

-- Transaction 1 items
INSERT IGNORE INTO sales_items (transaction_id, product_id, batch_number, quantity, unit_price, discount, subtotal) VALUES
(1, 1, 'BATCH-H-001', 2, 12.00, 0.00, 24.00),
(1, 8, 'BATCH-H-008', 5, 2.50, 0.00, 12.50),
(1, 27, 'BATCH-H-027', 17, 0.50, 0.00, 8.50);

-- Transaction 2 items
INSERT IGNORE INTO sales_items (transaction_id, product_id, batch_number, quantity, unit_price, discount, subtotal) VALUES
(2, 11, 'BATCH-H-011', 1, 15.00, 2.00, 13.00),
(2, 23, 'BATCH-H-023', 1, 10.00, 0.00, 10.00),
(2, 29, 'BATCH-H-029', 16, 0.35, 0.00, 5.60);

-- Transaction 3 items
INSERT IGNORE INTO sales_items (transaction_id, product_id, batch_number, quantity, unit_price, discount, subtotal) VALUES
(3, 5, 'BATCH-H-005', 1, 22.00, 0.00, 22.00),
(3, 12, 'BATCH-H-012', 1, 40.00, 5.00, 35.00),
(3, 18, 'BATCH-H-018', 3, 3.50, 0.00, 10.50);

-- Add more sales items for other transactions...
INSERT IGNORE INTO sales_items (transaction_id, product_id, batch_number, quantity, unit_price, discount, subtotal) VALUES
(4, 6, 'BATCH-H-006', 3, 18.00, 0.00, 54.00),
(4, 21, 'BATCH-H-021', 5, 5.00, 0.00, 25.00),
(4, 26, 'BATCH-H-026', 5, 2.50, 0.00, 12.50);

INSERT IGNORE INTO sales_items (transaction_id, product_id, batch_number, quantity, unit_price, discount, subtotal) VALUES
(5, 13, 'BATCH-H-013', 4, 5.00, 0.00, 20.00),
(5, 24, 'BATCH-H-024', 3, 4.00, 0.00, 12.00),
(5, 30, 'BATCH-H-030', 3, 0.80, 0.00, 2.40);

-- =============================================
-- SUMMARY
-- =============================================

SELECT 'Sample data inserted successfully!' as Status;
SELECT COUNT(*) as 'Total Products' FROM products;
SELECT COUNT(*) as 'Total Inventory Items' FROM branch_inventory;
SELECT COUNT(*) as 'Total Sales Transactions' FROM sales_transactions;
SELECT branch_name, COUNT(*) as 'Inventory Items' 
FROM branch_inventory bi 
JOIN branches b ON bi.branch_id = b.branch_id 
GROUP BY b.branch_name;

