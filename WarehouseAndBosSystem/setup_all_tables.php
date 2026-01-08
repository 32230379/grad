<?php
// Complete setup - NO LOGIN REQUIRED
$conn = mysqli_connect('localhost', 'root', '', 'branch_system');

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

echo "<h2>🔧 Complete Database Setup</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    .success { color: green; }
    .error { color: red; }
    .warning { color: orange; }
    table { border-collapse: collapse; margin: 20px 0; }
    th, td { border: 1px solid #ddd; padding: 10px; }
    th { background: #667eea; color: white; }
    .btn { display: inline-block; padding: 15px 30px; background: #2ecc71; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
    .btn-blue { background: #667eea; }
</style>";

$tables_created = 0;
$errors = [];

// 1. ORDER REQUESTS TABLE
$sql = "CREATE TABLE IF NOT EXISTS order_requests (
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    FOREIGN KEY (requested_by) REFERENCES users(user_id),
    FOREIGN KEY (approved_by) REFERENCES users(user_id),
    INDEX idx_order_number (order_number),
    INDEX idx_branch (branch_id),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
)";

if (mysqli_query($conn, $sql)) {
    echo "<p class='success'>✅ order_requests table ready</p>";
    $tables_created++;
} else {
    $errors[] = "order_requests: " . mysqli_error($conn);
}

// 2. ORDER ITEMS TABLE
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES order_requests(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id),
    INDEX idx_order (order_id),
    INDEX idx_product (product_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "<p class='success'>✅ order_items table ready</p>";
    $tables_created++;
} else {
    $errors[] = "order_items: " . mysqli_error($conn);
}

// 3. ORDER RECEIPTS TABLE
$sql = "CREATE TABLE IF NOT EXISTS order_receipts (
    receipt_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    received_by INT NOT NULL,
    receipt_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    status ENUM('completed', 'partial', 'rejected') DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES order_requests(order_id),
    FOREIGN KEY (received_by) REFERENCES users(user_id),
    INDEX idx_order (order_id),
    INDEX idx_received_by (received_by)
)";

if (mysqli_query($conn, $sql)) {
    echo "<p class='success'>✅ order_receipts table ready</p>";
    $tables_created++;
} else {
    $errors[] = "order_receipts: " . mysqli_error($conn);
}

// 4. RECEIPT ITEMS TABLE
$sql = "CREATE TABLE IF NOT EXISTS receipt_items (
    receipt_item_id INT PRIMARY KEY AUTO_INCREMENT,
    receipt_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity_received INT NOT NULL,
    status ENUM('received', 'partial', 'damaged', 'not_received') NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (receipt_id) REFERENCES order_receipts(receipt_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "<p class='success'>✅ receipt_items table ready</p>";
    $tables_created++;
} else {
    $errors[] = "receipt_items: " . mysqli_error($conn);
}

// 5. SHELF TRANSFERS TABLE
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
    FOREIGN KEY (transferred_by) REFERENCES users(user_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "<p class='success'>✅ shelf_transfers table ready</p>";
    $tables_created++;
} else {
    $errors[] = "shelf_transfers: " . mysqli_error($conn);
}

// 6. SHELF STOCK ALERTS TABLE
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
    FOREIGN KEY (product_id) REFERENCES products(product_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "<p class='success'>✅ shelf_stock_alerts table ready</p>";
    $tables_created++;
} else {
    $errors[] = "shelf_stock_alerts: " . mysqli_error($conn);
}

// 7. SHELF STOCK HISTORY TABLE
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "<p class='success'>✅ shelf_stock_history table ready</p>";
    $tables_created++;
} else {
    $errors[] = "shelf_stock_history: " . mysqli_error($conn);
}

// 8. Add shelf columns to branch_inventory if missing
$check = mysqli_query($conn, "SHOW COLUMNS FROM branch_inventory LIKE 'on_shelf_quantity'");
if (mysqli_num_rows($check) == 0) {
    mysqli_query($conn, "ALTER TABLE branch_inventory ADD COLUMN on_shelf_quantity INT NOT NULL DEFAULT 0 AFTER quantity");
    mysqli_query($conn, "ALTER TABLE branch_inventory ADD COLUMN shelf_min_level INT NOT NULL DEFAULT 5 AFTER on_shelf_quantity");
    mysqli_query($conn, "ALTER TABLE branch_inventory ADD COLUMN shelf_reorder_level INT NOT NULL DEFAULT 10 AFTER shelf_min_level");
    echo "<p class='success'>✅ Added shelf columns to branch_inventory</p>";
}

// 9. Put products on shelf
$update = "UPDATE branch_inventory 
           SET on_shelf_quantity = FLOOR(quantity / 2),
               quantity = quantity - FLOOR(quantity / 2)
           WHERE on_shelf_quantity = 0";
mysqli_query($conn, $update);
echo "<p class='success'>✅ Moved products to shelf</p>";

// Show errors if any
if (count($errors) > 0) {
    echo "<h3 class='error'>⚠️ Some errors occurred:</h3>";
    foreach ($errors as $err) {
        echo "<p class='error'>$err</p>";
    }
}

// Summary
echo "<hr>";
echo "<h3 style='color: green;'>✅ Setup Complete! Created/verified $tables_created tables</h3>";

// Show all tables
echo "<h3>📋 Database Tables:</h3>";
$result = mysqli_query($conn, "SHOW TABLES");
echo "<table><tr><th>#</th><th>Table Name</th><th>Rows</th></tr>";
$i = 1;
while ($row = mysqli_fetch_array($result)) {
    $table = $row[0];
    $count_result = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM $table");
    $count = mysqli_fetch_assoc($count_result)['cnt'];
    echo "<tr><td>$i</td><td><strong>$table</strong></td><td>$count</td></tr>";
    $i++;
}
echo "</table>";

// Show products on shelf
echo "<h3>🛒 Products on Shelf:</h3>";
$result = mysqli_query($conn, "SELECT p.product_name, bi.quantity as inventory, bi.on_shelf_quantity as shelf, bi.selling_price
                               FROM branch_inventory bi 
                               JOIN products p ON bi.product_id = p.product_id");
echo "<table><tr><th>Product</th><th>Price</th><th>Inventory</th><th>On Shelf</th></tr>";
while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td><strong>" . $row['product_name'] . "</strong></td>";
    echo "<td>₱" . number_format($row['selling_price'] ?? 0, 2) . "</td>";
    echo "<td style='text-align:center;'>" . $row['inventory'] . "</td>";
    echo "<td style='text-align:center; background:#d4edda; font-weight:bold;'>" . $row['shelf'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<br><br>";
echo "<a href='login.php' class='btn'>🔑 Login</a>";
echo "<a href='dashboard.php' class='btn btn-blue'>📊 Manager Dashboard</a>";
echo "<a href='bos/index.php' class='btn'>🛒 Cashier (BOS)</a>";

mysqli_close($conn);
?>

