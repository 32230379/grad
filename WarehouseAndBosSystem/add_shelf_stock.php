<?php
// Simple script - NO LOGIN REQUIRED
$conn = mysqli_connect('localhost', 'root', '', 'branch_system');

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

echo "<h2>📦 Adding Products to Shelf</h2>";

// First, check if on_shelf_quantity column exists
$check = mysqli_query($conn, "SHOW COLUMNS FROM branch_inventory LIKE 'on_shelf_quantity'");

if (mysqli_num_rows($check) == 0) {
    // Add column if it doesn't exist
    mysqli_query($conn, "ALTER TABLE branch_inventory ADD COLUMN on_shelf_quantity INT NOT NULL DEFAULT 0");
    mysqli_query($conn, "ALTER TABLE branch_inventory ADD COLUMN shelf_min_level INT NOT NULL DEFAULT 5");
    mysqli_query($conn, "ALTER TABLE branch_inventory ADD COLUMN shelf_reorder_level INT NOT NULL DEFAULT 10");
    echo "<p style='color: green;'>✅ Added shelf columns to database</p>";
}

// Update all products - put half of inventory on shelf
$update = "UPDATE branch_inventory 
           SET on_shelf_quantity = FLOOR(quantity / 2),
               quantity = quantity - FLOOR(quantity / 2)
           WHERE on_shelf_quantity = 0 OR on_shelf_quantity IS NULL";

if (mysqli_query($conn, $update)) {
    $affected = mysqli_affected_rows($conn);
    echo "<p style='color: green; font-size: 20px;'>✅ Updated $affected products - moved to shelf!</p>";
} else {
    echo "<p style='color: red;'>Error: " . mysqli_error($conn) . "</p>";
}

// Show results
echo "<h3>📊 Current Stock:</h3>";
$result = mysqli_query($conn, "SELECT p.product_name, p.product_code, p.is_active,
                                      bi.quantity as inventory, 
                                      bi.on_shelf_quantity as shelf,
                                      bi.selling_price
                               FROM branch_inventory bi
                               JOIN products p ON bi.product_id = p.product_id
                               ORDER BY p.product_name");

echo "<table border='1' cellpadding='12' style='border-collapse: collapse; font-size: 16px;'>";
echo "<tr style='background: #2ecc71; color: white;'>";
echo "<th>Product</th><th>Code</th><th>Price</th><th>Inventory</th><th>On Shelf</th><th>Status</th>";
echo "</tr>";

while ($row = mysqli_fetch_assoc($result)) {
    $shelf = $row['shelf'] ?? 0;
    $status = $shelf > 0 ? '✅ AVAILABLE' : '❌ Out of Shelf';
    $bg = $shelf > 0 ? '#d4edda' : '#f8d7da';
    
    echo "<tr>";
    echo "<td><strong>" . $row['product_name'] . "</strong></td>";
    echo "<td>" . $row['product_code'] . "</td>";
    echo "<td>₱" . number_format($row['selling_price'] ?? 0, 2) . "</td>";
    echo "<td style='text-align:center;'>" . $row['inventory'] . "</td>";
    echo "<td style='text-align:center; font-weight:bold; font-size:18px;'>" . $shelf . "</td>";
    echo "<td style='background:$bg; font-weight:bold;'>$status</td>";
    echo "</tr>";
}
echo "</table>";

echo "<br><br>";
echo "<p style='font-size: 20px;'>✅ <strong>Done!</strong> Now login as Cashier and try again!</p>";
echo "<a href='login.php' style='display:inline-block; padding:20px 40px; background:#2ecc71; color:white; text-decoration:none; border-radius:8px; font-size:20px;'>🔑 Go to Login</a>";

mysqli_close($conn);
?>

