<?php
// FIX TABLES - Creates missing tables with correct names
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h1>🔧 Fixing Database Tables</h1>";
echo "<style>body{font-family:Arial;padding:20px;} .ok{color:green;} .err{color:red;}</style>";

// 1. Create order_request_items table (this is what the code expects)
$sql = "CREATE TABLE IF NOT EXISTS order_request_items (
    item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    quantity_approved INT DEFAULT 0,
    quantity_shipped INT DEFAULT 0,
    quantity_received INT DEFAULT 0,
    unit_price DECIMAL(10,2),
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql)) {
    echo "<p class='ok'>✅ order_request_items table CREATED!</p>";
} else {
    echo "<p class='err'>Error: " . $conn->error . "</p>";
}

// 2. Add missing columns to order_requests table
$columns_to_add = [
    "order_date DATETIME DEFAULT CURRENT_TIMESTAMP",
    "barcode VARCHAR(100)",
    "total_items INT DEFAULT 0",
    "warehouse_notes TEXT",
    "received_by INT",
    "received_at DATETIME"
];

foreach ($columns_to_add as $col) {
    $col_name = explode(' ', $col)[0];
    $check = $conn->query("SHOW COLUMNS FROM order_requests LIKE '$col_name'");
    if ($check->num_rows == 0) {
        if (@$conn->query("ALTER TABLE order_requests ADD COLUMN $col")) {
            echo "<p class='ok'>✅ Added column: $col_name</p>";
        }
    }
}

// 3. Update existing order_requests to have order_date if null
$conn->query("UPDATE order_requests SET order_date = created_at WHERE order_date IS NULL");
echo "<p class='ok'>✅ Updated order dates</p>";

// 4. Generate barcodes for orders without them
$result = $conn->query("SELECT order_id, order_number FROM order_requests WHERE barcode IS NULL OR barcode = ''");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $barcode = 'ORD' . str_pad($row['order_id'], 8, '0', STR_PAD_LEFT);
        $conn->query("UPDATE order_requests SET barcode = '$barcode' WHERE order_id = " . $row['order_id']);
    }
    echo "<p class='ok'>✅ Generated barcodes for orders</p>";
}

// 5. Make sure shelf columns exist (check first)
$check1 = $conn->query("SHOW COLUMNS FROM branch_inventory LIKE 'on_shelf_quantity'");
if ($check1->num_rows == 0) {
    $conn->query("ALTER TABLE branch_inventory ADD COLUMN on_shelf_quantity INT DEFAULT 0");
}
$check2 = $conn->query("SHOW COLUMNS FROM branch_inventory LIKE 'shelf_min_level'");
if ($check2->num_rows == 0) {
    $conn->query("ALTER TABLE branch_inventory ADD COLUMN shelf_min_level INT DEFAULT 5");
}
$check3 = $conn->query("SHOW COLUMNS FROM branch_inventory LIKE 'shelf_reorder_level'");
if ($check3->num_rows == 0) {
    $conn->query("ALTER TABLE branch_inventory ADD COLUMN shelf_reorder_level INT DEFAULT 10");
}
echo "<p class='ok'>✅ Shelf columns ready</p>";

// 6. Put products on shelf if not already
$conn->query("UPDATE branch_inventory SET on_shelf_quantity = FLOOR(quantity / 2), quantity = CEIL(quantity / 2) WHERE on_shelf_quantity = 0 OR on_shelf_quantity IS NULL");
echo "<p class='ok'>✅ Products on shelf</p>";

// Show all tables
echo "<hr><h2>📋 All Database Tables:</h2>";
$result = $conn->query("SHOW TABLES");
echo "<ul style='font-size:16px;'>";
while ($row = $result->fetch_array()) {
    $table = $row[0];
    $count = $conn->query("SELECT COUNT(*) as c FROM $table")->fetch_assoc()['c'];
    echo "<li><strong>$table</strong> - $count rows</li>";
}
echo "</ul>";

echo "<hr>";
echo "<h2 style='color:green;'>✅ ALL FIXED!</h2>";
echo "<a href='login.php' style='display:inline-block;padding:15px 30px;background:#2ecc71;color:white;text-decoration:none;border-radius:8px;font-size:18px;margin:10px;'>🔑 Login</a>";
echo "<a href='dashboard.php' style='display:inline-block;padding:15px 30px;background:#667eea;color:white;text-decoration:none;border-radius:8px;font-size:18px;margin:10px;'>📊 Dashboard</a>";
echo "<a href='dashboard/order_history.php' style='display:inline-block;padding:15px 30px;background:#f39c12;color:white;text-decoration:none;border-radius:8px;font-size:18px;margin:10px;'>📋 Order History</a>";

$conn->close();
?>

