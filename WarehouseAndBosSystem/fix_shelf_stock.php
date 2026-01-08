<?php
require_once 'config.php';

echo "<h2>📦 Fix Shelf Stock</h2>";

// Check if on_shelf_quantity column exists
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM branch_inventory LIKE 'on_shelf_quantity'");

if (mysqli_num_rows($check_column) == 0) {
    echo "<p style='color: orange;'>⚠️ Adding on_shelf_quantity column...</p>";
    
    // Add the shelf columns
    mysqli_query($conn, "ALTER TABLE branch_inventory ADD COLUMN on_shelf_quantity INT NOT NULL DEFAULT 0 AFTER quantity");
    mysqli_query($conn, "ALTER TABLE branch_inventory ADD COLUMN shelf_min_level INT NOT NULL DEFAULT 5 AFTER on_shelf_quantity");
    mysqli_query($conn, "ALTER TABLE branch_inventory ADD COLUMN shelf_reorder_level INT NOT NULL DEFAULT 10 AFTER shelf_min_level");
    
    echo "<p style='color: green;'>✅ Columns added!</p>";
}

// Transfer some inventory to shelf for each product
echo "<h3>🚚 Transferring inventory to shelf...</h3>";

// Get all inventory items
$result = mysqli_query($conn, "SELECT bi.*, p.product_name, p.product_code 
                               FROM branch_inventory bi 
                               JOIN products p ON bi.product_id = p.product_id");

echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr style='background: #667eea; color: white;'>";
echo "<th>Product</th><th>Code</th><th>Inventory Before</th><th>Shelf Before</th><th>Transfer</th><th>Inventory After</th><th>Shelf After</th>";
echo "</tr>";

while ($row = mysqli_fetch_assoc($result)) {
    $inventory_id = $row['inventory_id'];
    $current_qty = $row['quantity'];
    $current_shelf = $row['on_shelf_quantity'] ?? 0;
    
    // Transfer 50% of inventory to shelf (or all if less than 10)
    $transfer_qty = min($current_qty, max(10, floor($current_qty * 0.5)));
    
    $new_inventory = $current_qty - $transfer_qty;
    $new_shelf = $current_shelf + $transfer_qty;
    
    // Update database
    $update = "UPDATE branch_inventory 
               SET quantity = $new_inventory, 
                   on_shelf_quantity = $new_shelf 
               WHERE inventory_id = $inventory_id";
    
    if (mysqli_query($conn, $update)) {
        echo "<tr>";
        echo "<td><strong>" . htmlspecialchars($row['product_name']) . "</strong></td>";
        echo "<td>" . htmlspecialchars($row['product_code']) . "</td>";
        echo "<td style='text-align: center;'>$current_qty</td>";
        echo "<td style='text-align: center;'>$current_shelf</td>";
        echo "<td style='text-align: center; color: green; font-weight: bold;'>+$transfer_qty →</td>";
        echo "<td style='text-align: center;'>$new_inventory</td>";
        echo "<td style='text-align: center; background: #d4edda; font-weight: bold;'>$new_shelf</td>";
        echo "</tr>";
    }
}
echo "</table>";

echo "<hr>";
echo "<h3 style='color: green;'>✅ Done! Products are now on the shelf!</h3>";

// Show final state
echo "<h3>📊 Current Stock Status:</h3>";
$final = mysqli_query($conn, "SELECT p.product_name, p.product_code, bi.quantity as inventory, bi.on_shelf_quantity as shelf, bi.selling_price
                              FROM branch_inventory bi 
                              JOIN products p ON bi.product_id = p.product_id
                              ORDER BY p.product_name");

echo "<table border='1' cellpadding='12' style='border-collapse: collapse; font-size: 16px;'>";
echo "<tr style='background: #2ecc71; color: white;'>";
echo "<th>Product</th><th>Code</th><th>Price</th><th>Inventory</th><th>On Shelf</th><th>Status</th>";
echo "</tr>";

while ($row = mysqli_fetch_assoc($final)) {
    $status = $row['shelf'] > 0 ? '✅ Available' : '❌ Out of Shelf';
    $status_color = $row['shelf'] > 0 ? '#d4edda' : '#f8d7da';
    
    echo "<tr>";
    echo "<td><strong>" . htmlspecialchars($row['product_name']) . "</strong></td>";
    echo "<td>" . htmlspecialchars($row['product_code']) . "</td>";
    echo "<td>₱" . number_format($row['selling_price'], 2) . "</td>";
    echo "<td style='text-align: center;'>" . $row['inventory'] . "</td>";
    echo "<td style='text-align: center; font-weight: bold;'>" . $row['shelf'] . "</td>";
    echo "<td style='background: $status_color;'>$status</td>";
    echo "</tr>";
}
echo "</table>";

echo "<br><br>";
echo "<a href='bos/index.php' style='display: inline-block; padding: 20px 40px; background: #2ecc71; color: white; text-decoration: none; border-radius: 8px; font-size: 20px; font-weight: bold;'>🛒 GO TO CASHIER (BOS)</a>";
echo "&nbsp;&nbsp;";
echo "<a href='bos/shelf_management.php' style='display: inline-block; padding: 20px 40px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-size: 20px; font-weight: bold;'>📦 SHELF MANAGEMENT</a>";
?>

