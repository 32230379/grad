<?php
// Quick script to rename shelf columns to hall
$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Rename Columns</title>";
echo "<style>body{font-family:Arial;padding:30px;background:#f5f5f5;}.container{max-width:800px;margin:0 auto;background:white;padding:30px;border-radius:10px;}h1{color:#333;}.success{color:#27ae60;font-size:16px;padding:5px 0;}.error{color:#e74c3c;}.btn{display:inline-block;padding:15px 30px;background:#27ae60;color:white;text-decoration:none;border-radius:8px;margin:20px 10px;font-weight:bold;}</style>";
echo "</head><body><div class='container'>";

echo "<h1>🔄 Rename Shelf to Hall</h1>";

// Check current column names
$check = $conn->query("SHOW COLUMNS FROM branch_inventory LIKE 'on_shelf_quantity'");
$has_shelf = $check->num_rows > 0;

$check2 = $conn->query("SHOW COLUMNS FROM branch_inventory LIKE 'on_hall_quantity'");
$has_hall = $check2->num_rows > 0;

if ($has_hall) {
    echo "<p class='success'>✅ Columns already renamed to 'hall'</p>";
    echo "<p>Your database is ready to use!</p>";
} else if ($has_shelf) {
    echo "<p>📝 Renaming columns from 'shelf' to 'hall'...</p>";
    
    // Rename columns
    $queries = [
        "ALTER TABLE branch_inventory CHANGE COLUMN on_shelf_quantity on_hall_quantity INT NOT NULL DEFAULT 0",
        "ALTER TABLE branch_inventory CHANGE COLUMN shelf_min_level hall_min_level INT NOT NULL DEFAULT 0",
        "ALTER TABLE branch_inventory CHANGE COLUMN shelf_reorder_level hall_reorder_level INT NOT NULL DEFAULT 0"
    ];
    
    foreach ($queries as $query) {
        if ($conn->query($query)) {
            echo "<p class='success'>✅ Column renamed successfully</p>";
        } else {
            echo "<p class='error'>❌ Error: " . $conn->error . "</p>";
        }
    }
    
    echo "<p class='success'>✅ All columns renamed!</p>";
} else {
    // Columns don't exist at all - create them
    echo "<p>📝 Creating hall columns...</p>";
    
    $queries = [
        "ALTER TABLE branch_inventory ADD COLUMN on_hall_quantity INT NOT NULL DEFAULT 0 AFTER quantity",
        "ALTER TABLE branch_inventory ADD COLUMN hall_min_level INT NOT NULL DEFAULT 5 AFTER on_hall_quantity",
        "ALTER TABLE branch_inventory ADD COLUMN hall_reorder_level INT NOT NULL DEFAULT 10 AFTER hall_min_level"
    ];
    
    foreach ($queries as $query) {
        if ($conn->query($query)) {
            echo "<p class='success'>✅ Column created</p>";
        } else {
            echo "<p class='error'>❌ Error: " . $conn->error . "</p>";
        }
    }
}

// Verify
echo "<h2>✅ Verification</h2>";
$result = $conn->query("SHOW COLUMNS FROM branch_inventory");
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;width:100%;'>";
echo "<tr style='background:#667eea;color:white;'><th>Column Name</th><th>Type</th></tr>";
while ($row = $result->fetch_assoc()) {
    $highlight = (strpos($row['Field'], 'hall') !== false) ? "style='background:#d4edda;'" : "";
    echo "<tr $highlight><td><strong>{$row['Field']}</strong></td><td>{$row['Type']}</td></tr>";
}
echo "</table>";

echo "<hr>";
echo "<h2 style='color:#27ae60;text-align:center;'>✅ Done!</h2>";
echo "<p style='text-align:center;'>Now you can import the sample data</p>";

echo "<div style='text-align:center;'>";
echo "<a href='import_sample_data.php' class='btn'>📦 Import Sample Data</a>";
echo "<a href='login_branches.php' class='btn' style='background:#667eea;'>🔑 Login</a>";
echo "</div>";

echo "</div></body></html>";

$conn->close();
?>

