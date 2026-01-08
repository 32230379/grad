<?php
// Update Shelf terminology to Hall throughout the system
$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Update Shelf to Hall</title>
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

echo "<h1>🔄 Update Shelf to Hall System</h1>";

// 1. Rename columns in branch_inventory
echo "<h2>Step 1: Rename Columns in branch_inventory</h2>";

$columns_to_rename = [
    ['on_shelf_quantity', 'on_hall_quantity'],
    ['shelf_min_level', 'hall_min_level'],
    ['shelf_reorder_level', 'hall_reorder_level']
];

foreach ($columns_to_rename as $cols) {
    $old_name = $cols[0];
    $new_name = $cols[1];
    
    // Check if old column exists
    $check = $conn->query("SHOW COLUMNS FROM branch_inventory LIKE '$old_name'");
    if ($check->num_rows > 0) {
        // Check if new column already exists
        $check_new = $conn->query("SHOW COLUMNS FROM branch_inventory LIKE '$new_name'");
        if ($check_new->num_rows == 0) {
            $sql = "ALTER TABLE branch_inventory CHANGE COLUMN $old_name $new_name INT NOT NULL DEFAULT 0";
            if ($conn->query($sql)) {
                echo "<p class='success'>✅ Renamed: $old_name → $new_name</p>";
            } else {
                echo "<p class='error'>❌ Error renaming $old_name: " . $conn->error . "</p>";
            }
        } else {
            echo "<p class='info'>ℹ️ Column $new_name already exists</p>";
        }
    } else {
        echo "<p class='info'>ℹ️ Column $old_name doesn't exist (may already be renamed)</p>";
    }
}

// 2. Rename shelf_transfers to hall_transfers
echo "<h2>Step 2: Rename shelf_transfers to hall_transfers</h2>";

$check_old = $conn->query("SHOW TABLES LIKE 'shelf_transfers'");
$check_new = $conn->query("SHOW TABLES LIKE 'hall_transfers'");

if ($check_old->num_rows > 0 && $check_new->num_rows == 0) {
    if ($conn->query("RENAME TABLE shelf_transfers TO hall_transfers")) {
        echo "<p class='success'>✅ Renamed table: shelf_transfers → hall_transfers</p>";
    } else {
        echo "<p class='error'>❌ Error: " . $conn->error . "</p>";
    }
} else if ($check_new->num_rows > 0) {
    echo "<p class='info'>ℹ️ Table hall_transfers already exists</p>";
} else {
    echo "<p class='info'>ℹ️ Creating hall_transfers table...</p>";
    $sql = "CREATE TABLE IF NOT EXISTS hall_transfers (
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
        echo "<p class='success'>✅ Created hall_transfers table</p>";
    }
}

// 3. Rename shelf_stock_alerts to hall_stock_alerts
echo "<h2>Step 3: Rename shelf_stock_alerts to hall_stock_alerts</h2>";

$check_old = $conn->query("SHOW TABLES LIKE 'shelf_stock_alerts'");
$check_new = $conn->query("SHOW TABLES LIKE 'hall_stock_alerts'");

if ($check_old->num_rows > 0 && $check_new->num_rows == 0) {
    if ($conn->query("RENAME TABLE shelf_stock_alerts TO hall_stock_alerts")) {
        echo "<p class='success'>✅ Renamed table: shelf_stock_alerts → hall_stock_alerts</p>";
    }
} else if ($check_new->num_rows > 0) {
    echo "<p class='info'>ℹ️ Table hall_stock_alerts already exists</p>";
} else {
    echo "<p class='info'>ℹ️ Creating hall_stock_alerts table...</p>";
    $sql = "CREATE TABLE IF NOT EXISTS hall_stock_alerts (
        alert_id INT PRIMARY KEY AUTO_INCREMENT,
        branch_id INT NOT NULL,
        product_id INT NOT NULL,
        alert_type ENUM('hall_low_stock', 'hall_critical', 'inventory_low_stock', 'inventory_critical') NOT NULL,
        current_hall_qty INT,
        current_inventory_qty INT,
        hall_min_level INT,
        hall_reorder_level INT,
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
        echo "<p class='success'>✅ Created hall_stock_alerts table</p>";
    }
}

// 4. Rename shelf_stock_history to hall_stock_history
echo "<h2>Step 4: Rename shelf_stock_history to hall_stock_history</h2>";

$check_old = $conn->query("SHOW TABLES LIKE 'shelf_stock_history'");
$check_new = $conn->query("SHOW TABLES LIKE 'hall_stock_history'");

if ($check_old->num_rows > 0 && $check_new->num_rows == 0) {
    if ($conn->query("RENAME TABLE shelf_stock_history TO hall_stock_history")) {
        echo "<p class='success'>✅ Renamed table: shelf_stock_history → hall_stock_history</p>";
    }
} else if ($check_new->num_rows > 0) {
    echo "<p class='info'>ℹ️ Table hall_stock_history already exists</p>";
} else {
    echo "<p class='info'>ℹ️ Creating hall_stock_history table...</p>";
    $sql = "CREATE TABLE IF NOT EXISTS hall_stock_history (
        history_id INT PRIMARY KEY AUTO_INCREMENT,
        branch_id INT NOT NULL,
        product_id INT NOT NULL,
        action VARCHAR(50) NOT NULL,
        quantity_change INT,
        old_hall_qty INT,
        new_hall_qty INT,
        old_inventory_qty INT,
        new_inventory_qty INT,
        performed_by INT,
        reference_id INT,
        reference_type VARCHAR(50),
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
        FOREIGN KEY (product_id) REFERENCES products(product_id),
        FOREIGN KEY (performed_by) REFERENCES users(user_id),
        INDEX idx_branch_product (branch_id, product_id),
        INDEX idx_action (action),
        INDEX idx_created (created_at)
    )";
    if ($conn->query($sql)) {
        echo "<p class='success'>✅ Created hall_stock_history table</p>";
    }
}

// 5. Update alert types in alerts table
echo "<h2>Step 5: Update Alert Types</h2>";

$sql = "ALTER TABLE alerts MODIFY alert_type ENUM('low_stock', 'expiry_warning', 'expired', 'reorder_point', 'discrepancy', 'system', 'hall_low_stock', 'hall_critical', 'inventory_low_stock', 'inventory_critical') NOT NULL";
if ($conn->query($sql)) {
    echo "<p class='success'>✅ Updated alert types in alerts table</p>";
} else {
    echo "<p class='info'>ℹ️ Alert types may already be updated</p>";
}

// 6. Create/Update Views
echo "<h2>Step 6: Create/Update Views</h2>";

// Drop old views if they exist
$conn->query("DROP VIEW IF EXISTS v_low_shelf_stock");
$conn->query("DROP VIEW IF EXISTS v_shelf_stock_status");

// Create new views with Hall terminology
$sql = "CREATE OR REPLACE VIEW v_low_hall_stock AS
SELECT 
    bi.inventory_id,
    bi.branch_id,
    bi.product_id,
    p.product_name,
    p.product_code,
    bi.on_hall_quantity,
    bi.hall_min_level,
    bi.hall_reorder_level,
    bi.quantity as inventory_quantity,
    b.branch_name
FROM branch_inventory bi
JOIN products p ON bi.product_id = p.product_id
JOIN branches b ON bi.branch_id = b.branch_id
WHERE bi.on_hall_quantity <= bi.hall_min_level
AND p.is_active = TRUE";

if ($conn->query($sql)) {
    echo "<p class='success'>✅ Created view: v_low_hall_stock</p>";
}

$sql = "CREATE OR REPLACE VIEW v_hall_stock_status AS
SELECT 
    bi.inventory_id,
    bi.branch_id,
    bi.product_id,
    p.product_name,
    p.product_code,
    bi.quantity as inventory_qty,
    bi.on_hall_quantity as hall_qty,
    (bi.quantity + bi.on_hall_quantity) as total_qty,
    bi.hall_min_level,
    bi.hall_reorder_level,
    p.reorder_level as inventory_reorder_level,
    p.min_stock_level as inventory_min_level,
    CASE 
        WHEN bi.on_hall_quantity <= bi.hall_min_level THEN 'CRITICAL'
        WHEN bi.on_hall_quantity <= bi.hall_reorder_level THEN 'LOW'
        ELSE 'OK'
    END as hall_status,
    CASE 
        WHEN bi.quantity <= p.min_stock_level THEN 'CRITICAL'
        WHEN bi.quantity <= p.reorder_level THEN 'LOW'
        ELSE 'OK'
    END as inventory_status,
    b.branch_name
FROM branch_inventory bi
JOIN products p ON bi.product_id = p.product_id
JOIN branches b ON bi.branch_id = b.branch_id
WHERE p.is_active = TRUE";

if ($conn->query($sql)) {
    echo "<p class='success'>✅ Created view: v_hall_stock_status</p>";
}

echo "<hr>";
echo "<h2 style='color:#27ae60;'>✅ Update Complete!</h2>";
echo "<p style='font-size:18px;'>All 'Shelf' terminology has been changed to 'Hall'</p>";

echo "<div style='margin-top:30px;'>";
echo "<a href='dashboard.php' class='btn'>📊 Go to Dashboard</a>";
echo "<a href='login_branches.php' class='btn' style='background:#667eea;'>🔑 Login</a>";
echo "</div>";

echo "</div></body></html>";

$conn->close();
?>

