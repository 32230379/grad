<?php
// Create missing tables for shelf/hall stock management
$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Create Missing Tables</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        h1 { color: #333; }
        .success { color: #27ae60; font-size: 16px; padding: 5px 0; }
        .error { color: #e74c3c; font-size: 16px; padding: 5px 0; }
        .info { color: #3498db; font-size: 16px; padding: 5px 0; }
        .btn { display: inline-block; padding: 15px 30px; background: #27ae60; color: white; text-decoration: none; border-radius: 8px; margin: 20px 10px; font-weight: bold; }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🔧 Create Missing Tables</h1>";

// 1. Create shelf_stock_history table
echo "<h2>Creating shelf_stock_history table...</h2>";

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

if ($conn->query($sql)) {
    echo "<p class='success'>✅ shelf_stock_history table created</p>";
} else {
    echo "<p class='error'>❌ Error: " . $conn->error . "</p>";
}

// 2. Create shelf_transfers table
echo "<h2>Creating shelf_transfers table...</h2>";

$sql = "CREATE TABLE IF NOT EXISTS shelf_transfers (
    transfer_id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    product_id INT NOT NULL,
    batch_number VARCHAR(50),
    quantity_transferred INT NOT NULL,
    from_location VARCHAR(50),
    to_location VARCHAR(50),
    transferred_by INT NOT NULL,
    transfer_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    FOREIGN KEY (transferred_by) REFERENCES users(user_id),
    INDEX idx_branch_product (branch_id, product_id),
    INDEX idx_transfer_date (transfer_date)
)";

if ($conn->query($sql)) {
    echo "<p class='success'>✅ shelf_transfers table created</p>";
} else {
    echo "<p class='error'>❌ Error: " . $conn->error . "</p>";
}

// 3. Create shelf_stock_alerts table
echo "<h2>Creating shelf_stock_alerts table...</h2>";

$sql = "CREATE TABLE IF NOT EXISTS shelf_stock_alerts (
    alert_id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    product_id INT NOT NULL,
    alert_type ENUM('shelf_low_stock', 'shelf_critical', 'inventory_low_stock', 'inventory_critical') NOT NULL,
    current_shelf_qty INT,
    current_inventory_qty INT,
    shelf_min_level INT,
    shelf_reorder_level INT,
    inventory_min_level INT,
    inventory_reorder_level INT,
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    acknowledged_by INT,
    acknowledged_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    FOREIGN KEY (acknowledged_by) REFERENCES users(user_id),
    INDEX idx_branch_unread (branch_id, is_read),
    INDEX idx_alert_type (alert_type),
    INDEX idx_created (created_at)
)";

if ($conn->query($sql)) {
    echo "<p class='success'>✅ shelf_stock_alerts table created</p>";
} else {
    echo "<p class='error'>❌ Error: " . $conn->error . "</p>";
}

// 4. Check if on_shelf_quantity column exists
echo "<h2>Checking branch_inventory columns...</h2>";

$check = $conn->query("SHOW COLUMNS FROM branch_inventory LIKE 'on_shelf_quantity'");
if ($check->num_rows == 0) {
    $conn->query("ALTER TABLE branch_inventory ADD COLUMN on_shelf_quantity INT NOT NULL DEFAULT 0 AFTER quantity");
    $conn->query("ALTER TABLE branch_inventory ADD COLUMN shelf_min_level INT NOT NULL DEFAULT 5 AFTER on_shelf_quantity");
    $conn->query("ALTER TABLE branch_inventory ADD COLUMN shelf_reorder_level INT NOT NULL DEFAULT 10 AFTER shelf_min_level");
    echo "<p class='success'>✅ Added shelf columns to branch_inventory</p>";
} else {
    echo "<p class='info'>ℹ️ Shelf columns already exist</p>";
}

// 5. Verify all tables exist
echo "<h2>Verification</h2>";

$tables = ['shelf_stock_history', 'shelf_transfers', 'shelf_stock_alerts'];
foreach ($tables as $table) {
    $check = $conn->query("SHOW TABLES LIKE '$table'");
    if ($check->num_rows > 0) {
        echo "<p class='success'>✅ Table '$table' exists</p>";
    } else {
        echo "<p class='error'>❌ Table '$table' missing</p>";
    }
}

echo "<hr>";
echo "<h2 style='color:#27ae60;text-align:center;'>✅ Done!</h2>";
echo "<p style='text-align:center;'>All required tables are now created</p>";

echo "<div style='text-align:center;'>";
echo "<a href='bos/index.php' class='btn'>🛒 Go to BOS</a>";
echo "<a href='login_branches.php' class='btn' style='background:#667eea;'>🔑 Login</a>";
echo "</div>";

echo "</div></body></html>";

$conn->close();
?>

