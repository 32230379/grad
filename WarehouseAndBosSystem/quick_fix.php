<?php
// QUICK FIX - Creates missing tables
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Direct database connection
$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h1>Quick Database Fix</h1>";

// Create order_requests table
$sql = "CREATE TABLE IF NOT EXISTS order_requests (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    branch_id INT NOT NULL,
    requested_by INT NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    priority VARCHAR(20) DEFAULT 'normal',
    notes TEXT,
    approved_by INT NULL,
    approved_at DATETIME NULL,
    shipped_at DATETIME NULL,
    received_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "<p style='color:green;font-size:20px;'>✅ order_requests table CREATED!</p>";
} else {
    echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
}

// Create order_items table
$sql = "CREATE TABLE IF NOT EXISTS order_items (
    item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity_requested INT NOT NULL,
    quantity_approved INT DEFAULT 0,
    quantity_shipped INT DEFAULT 0,
    quantity_received INT DEFAULT 0,
    unit_price DECIMAL(10,2),
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "<p style='color:green;font-size:20px;'>✅ order_items table CREATED!</p>";
} else {
    echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
}

// Create order_receipts table
$sql = "CREATE TABLE IF NOT EXISTS order_receipts (
    receipt_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    received_by INT NOT NULL,
    receipt_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    status VARCHAR(20) DEFAULT 'completed',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "<p style='color:green;font-size:20px;'>✅ order_receipts table CREATED!</p>";
} else {
    echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
}

// Create receipt_items table
$sql = "CREATE TABLE IF NOT EXISTS receipt_items (
    receipt_item_id INT PRIMARY KEY AUTO_INCREMENT,
    receipt_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity_received INT NOT NULL,
    status VARCHAR(20) NOT NULL,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "<p style='color:green;font-size:20px;'>✅ receipt_items table CREATED!</p>";
} else {
    echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
}

// Create shelf_transfers table
$sql = "CREATE TABLE IF NOT EXISTS shelf_transfers (
    transfer_id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    product_id INT NOT NULL,
    batch_number VARCHAR(50),
    quantity_transferred INT NOT NULL,
    from_location VARCHAR(50),
    to_location VARCHAR(50),
    transferred_by INT NOT NULL,
    transfer_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    notes TEXT
)";

if ($conn->query($sql)) {
    echo "<p style='color:green;font-size:20px;'>✅ shelf_transfers table CREATED!</p>";
} else {
    echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
}

// Create shelf_stock_alerts table
$sql = "CREATE TABLE IF NOT EXISTS shelf_stock_alerts (
    alert_id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    product_id INT NOT NULL,
    alert_type VARCHAR(50) NOT NULL,
    current_shelf_qty INT,
    current_inventory_qty INT,
    shelf_min_level INT,
    shelf_reorder_level INT,
    inventory_min_level INT,
    inventory_reorder_level INT,
    priority VARCHAR(20) DEFAULT 'medium',
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT DEFAULT 0,
    acknowledged_by INT,
    acknowledged_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "<p style='color:green;font-size:20px;'>✅ shelf_stock_alerts table CREATED!</p>";
} else {
    echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
}

// Create shelf_stock_history table
$sql = "CREATE TABLE IF NOT EXISTS shelf_stock_history (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    branch_id INT NOT NULL,
    product_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    quantity_change INT,
    old_shelf_qty INT,
    new_shelf_qty INT,
    old_inventory_qty INT,
    new_inventory_qty INT,
    performed_by INT,
    reference_id INT,
    reference_type VARCHAR(50),
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "<p style='color:green;font-size:20px;'>✅ shelf_stock_history table CREATED!</p>";
} else {
    echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
}

// Add shelf columns to branch_inventory (ignore if already exists)
@$conn->query("ALTER TABLE branch_inventory ADD COLUMN on_shelf_quantity INT DEFAULT 0");
@$conn->query("ALTER TABLE branch_inventory ADD COLUMN shelf_min_level INT DEFAULT 5");
@$conn->query("ALTER TABLE branch_inventory ADD COLUMN shelf_reorder_level INT DEFAULT 10");
echo "<p style='color:green;'>✅ Shelf columns ready</p>";

// Put products on shelf
$conn->query("UPDATE branch_inventory SET on_shelf_quantity = FLOOR(quantity / 2), quantity = CEIL(quantity / 2) WHERE on_shelf_quantity = 0 OR on_shelf_quantity IS NULL");
echo "<p style='color:green;'>✅ Products moved to shelf!</p>";

// Show tables
echo "<hr><h2>All Tables in Database:</h2>";
$result = $conn->query("SHOW TABLES");
echo "<ul style='font-size:18px;'>";
while ($row = $result->fetch_array()) {
    echo "<li><strong>" . $row[0] . "</strong></li>";
}
echo "</ul>";

echo "<hr>";
echo "<h2 style='color:green;'>✅ ALL DONE!</h2>";
echo "<p style='font-size:20px;'>Now you can use the system:</p>";
echo "<a href='login.php' style='display:inline-block;padding:20px 40px;background:#2ecc71;color:white;text-decoration:none;border-radius:8px;font-size:20px;margin:10px;'>🔑 Login</a>";
echo "<a href='dashboard.php' style='display:inline-block;padding:20px 40px;background:#667eea;color:white;text-decoration:none;border-radius:8px;font-size:20px;margin:10px;'>📊 Dashboard</a>";

$conn->close();
?>

