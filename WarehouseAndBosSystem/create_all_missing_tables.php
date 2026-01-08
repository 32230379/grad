<?php
// Create all missing tables for the system
require_once 'config.php';

$messages = [];
$errors = [];

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Create Missing Tables</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #f5f5f5; padding: 30px; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 20px; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        h2 { color: #555; margin: 20px 0 10px 0; font-size: 18px; }
        .success { color: #27ae60; padding: 8px 0; }
        .error { color: #e74c3c; padding: 8px 0; }
        .info { color: #3498db; padding: 8px 0; }
        .btn { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; margin: 20px 10px 0 0; font-weight: bold; }
        .btn:hover { background: #5568d3; }
        hr { margin: 20px 0; border: none; border-top: 1px solid #eee; }
    </style>
</head>
<body>
<div class='container'>
<h1>🔧 Create All Missing Tables</h1>";

// 1. Create order_requests table (if missing)
echo "<h2>1. Checking order_requests table...</h2>";
$check = mysqli_query($conn, "SHOW TABLES LIKE 'order_requests'");
if (mysqli_num_rows($check) == 0) {
    $sql = "CREATE TABLE IF NOT EXISTS order_requests (
        order_id INT PRIMARY KEY AUTO_INCREMENT,
        order_number VARCHAR(50) UNIQUE NOT NULL,
        barcode VARCHAR(100),
        branch_id INT NOT NULL,
        requested_by INT NOT NULL,
        order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        notes TEXT,
        status ENUM('pending', 'sent', 'received', 'cancelled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE CASCADE,
        FOREIGN KEY (requested_by) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX idx_branch (branch_id),
        INDEX idx_status (status),
        INDEX idx_order_date (order_date)
    )";
    if (mysqli_query($conn, $sql)) {
        echo "<p class='success'>✅ order_requests table created</p>";
        $messages[] = "order_requests";
    } else {
        echo "<p class='error'>❌ Error: " . mysqli_error($conn) . "</p>";
        $errors[] = "order_requests: " . mysqli_error($conn);
    }
} else {
    echo "<p class='info'>ℹ️ order_requests table already exists</p>";
}

// 2. Create order_request_items table (if missing)
echo "<h2>2. Checking order_request_items table...</h2>";
$check = mysqli_query($conn, "SHOW TABLES LIKE 'order_request_items'");
if (mysqli_num_rows($check) == 0) {
    $sql = "CREATE TABLE IF NOT EXISTS order_request_items (
        item_id INT PRIMARY KEY AUTO_INCREMENT,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES order_requests(order_id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
        INDEX idx_order (order_id),
        INDEX idx_product (product_id)
    )";
    if (mysqli_query($conn, $sql)) {
        echo "<p class='success'>✅ order_request_items table created</p>";
        $messages[] = "order_request_items";
    } else {
        echo "<p class='error'>❌ Error: " . mysqli_error($conn) . "</p>";
        $errors[] = "order_request_items: " . mysqli_error($conn);
    }
} else {
    echo "<p class='info'>ℹ️ order_request_items table already exists</p>";
}

// 3. Create order_receipts table
echo "<h2>3. Creating order_receipts table...</h2>";
$check = mysqli_query($conn, "SHOW TABLES LIKE 'order_receipts'");
if (mysqli_num_rows($check) == 0) {
    $sql = "CREATE TABLE IF NOT EXISTS order_receipts (
        receipt_id INT PRIMARY KEY AUTO_INCREMENT,
        order_id INT NOT NULL,
        received_by INT NOT NULL,
        receipt_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        notes TEXT,
        status ENUM('completed', 'partial', 'rejected') DEFAULT 'completed',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES order_requests(order_id) ON DELETE CASCADE,
        FOREIGN KEY (received_by) REFERENCES users(user_id) ON DELETE CASCADE,
        INDEX idx_order (order_id),
        INDEX idx_received_by (received_by),
        INDEX idx_date (receipt_date)
    )";
    if (mysqli_query($conn, $sql)) {
        echo "<p class='success'>✅ order_receipts table created</p>";
        $messages[] = "order_receipts";
    } else {
        echo "<p class='error'>❌ Error: " . mysqli_error($conn) . "</p>";
        $errors[] = "order_receipts: " . mysqli_error($conn);
    }
} else {
    echo "<p class='info'>ℹ️ order_receipts table already exists</p>";
}

// 4. Create receipt_items table
echo "<h2>4. Creating receipt_items table...</h2>";
$check = mysqli_query($conn, "SHOW TABLES LIKE 'receipt_items'");
if (mysqli_num_rows($check) == 0) {
    $sql = "CREATE TABLE IF NOT EXISTS receipt_items (
        receipt_item_id INT PRIMARY KEY AUTO_INCREMENT,
        receipt_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity_received INT NOT NULL,
        status ENUM('received', 'partial', 'damaged', 'not_received') NOT NULL,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (receipt_id) REFERENCES order_receipts(receipt_id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
        INDEX idx_receipt (receipt_id),
        INDEX idx_product (product_id)
    )";
    if (mysqli_query($conn, $sql)) {
        echo "<p class='success'>✅ receipt_items table created</p>";
        $messages[] = "receipt_items";
    } else {
        echo "<p class='error'>❌ Error: " . mysqli_error($conn) . "</p>";
        $errors[] = "receipt_items: " . mysqli_error($conn);
    }
} else {
    echo "<p class='info'>ℹ️ receipt_items table already exists</p>";
}

// 5. Create shelf_stock_history table
echo "<h2>5. Creating shelf_stock_history table...</h2>";
$check = mysqli_query($conn, "SHOW TABLES LIKE 'shelf_stock_history'");
if (mysqli_num_rows($check) == 0) {
    $sql = "CREATE TABLE IF NOT EXISTS shelf_stock_history (
        history_id INT PRIMARY KEY AUTO_INCREMENT,
        branch_id INT NOT NULL,
        product_id INT NOT NULL,
        action VARCHAR(50) NOT NULL,
        quantity_change INT,
        old_shelf_qty INT,
        new_shelf_qty INT,
        old_inventory_qty INT DEFAULT NULL,
        new_inventory_qty INT DEFAULT NULL,
        performed_by INT,
        reference_id INT,
        reference_type VARCHAR(50),
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
        FOREIGN KEY (performed_by) REFERENCES users(user_id) ON DELETE SET NULL,
        INDEX idx_branch_product (branch_id, product_id),
        INDEX idx_action (action),
        INDEX idx_created (created_at)
    )";
    if (mysqli_query($conn, $sql)) {
        echo "<p class='success'>✅ shelf_stock_history table created</p>";
        $messages[] = "shelf_stock_history";
    } else {
        echo "<p class='error'>❌ Error: " . mysqli_error($conn) . "</p>";
        $errors[] = "shelf_stock_history: " . mysqli_error($conn);
    }
} else {
    echo "<p class='info'>ℹ️ shelf_stock_history table already exists</p>";
}

// 6. Verify all tables exist
echo "<h2>6. Verification</h2>";
$required_tables = ['order_requests', 'order_request_items', 'order_receipts', 'receipt_items', 'shelf_stock_history'];
$all_exist = true;

foreach ($required_tables as $table) {
    $check = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($check) > 0) {
        echo "<p class='success'>✅ Table '$table' exists</p>";
    } else {
        echo "<p class='error'>❌ Table '$table' is missing</p>";
        $all_exist = false;
    }
}

echo "<hr>";

if ($all_exist && empty($errors)) {
    echo "<h2 style='color:#27ae60;text-align:center;'>✅ All Tables Created Successfully!</h2>";
    echo "<p style='text-align:center;color:#666;'>You can now use the receiver dashboard and complete sales.</p>";
} else if (!empty($errors)) {
    echo "<h2 style='color:#e74c3c;text-align:center;'>⚠️ Some Errors Occurred</h2>";
    echo "<p style='text-align:center;color:#666;'>Please check the errors above and try again.</p>";
}

echo "<div style='text-align:center;margin-top:30px;'>";
echo "<a href='receiver/dashboard.php' class='btn'>📦 Receiver Dashboard</a>";
echo "<a href='bos/index.php' class='btn' style='background:#f39c12;'>🛒 BOS System</a>";
echo "<a href='login.php' class='btn' style='background:#95a5a6;'>🔑 Login</a>";
echo "</div>";

echo "</div></body></html>";

mysqli_close($conn);
?>

