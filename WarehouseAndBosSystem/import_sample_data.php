<?php
// Import Sample Data Script
$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Import Sample Data</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        h1 { color: #333; }
        .success { color: #27ae60; font-size: 16px; padding: 5px 0; }
        .error { color: #e74c3c; font-size: 16px; padding: 5px 0; }
        .info { color: #3498db; font-size: 16px; padding: 5px 0; }
        .btn { display: inline-block; padding: 15px 30px; background: #27ae60; color: white; text-decoration: none; border-radius: 8px; margin: 20px 10px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #667eea; color: white; }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>📦 Import Sample Data</h1>";

// Read and execute SQL file
$sql_file = 'sample_data.sql';

if (!file_exists($sql_file)) {
    echo "<p class='error'>❌ Error: sample_data.sql file not found!</p>";
    echo "</div></body></html>";
    exit;
}

echo "<p class='info'>📄 Reading sample_data.sql...</p>";

$sql = file_get_contents($sql_file);

// Split SQL file into individual queries
$queries = array_filter(array_map('trim', explode(';', $sql)));

$success_count = 0;
$error_count = 0;
$errors = [];

echo "<h2>Executing Queries...</h2>";

foreach ($queries as $query) {
    // Skip comments and empty queries
    if (empty($query) || substr($query, 0, 2) == '--' || substr($query, 0, 2) == '/*') {
        continue;
    }
    
    if (mysqli_query($conn, $query)) {
        $success_count++;
        
        // Show important operations
        if (stripos($query, 'INSERT') !== false) {
            $affected = mysqli_affected_rows($conn);
            if ($affected > 0) {
                echo "<p class='success'>✅ Inserted $affected row(s)</p>";
            }
        }
    } else {
        $error_count++;
        $error_msg = mysqli_error($conn);
        
        // Ignore duplicate entry errors (expected with INSERT IGNORE)
        if (stripos($error_msg, 'Duplicate entry') === false) {
            $errors[] = $error_msg;
            echo "<p class='error'>❌ Error: $error_msg</p>";
        }
    }
}

echo "<hr>";
echo "<h2>Import Summary</h2>";
echo "<p class='success'>✅ Successful queries: $success_count</p>";
if ($error_count > 0) {
    echo "<p class='error'>⚠️ Errors (may include expected duplicates): $error_count</p>";
}

// Show statistics
echo "<h2>📊 Database Statistics</h2>";

$stats = [
    'Products' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM products"))['count'],
    'Categories' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM categories"))['count'],
    'Branches' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM branches"))['count'],
    'Users' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users"))['count'],
    'Inventory Items' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM branch_inventory"))['count'],
    'Sales Transactions' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM sales_transactions"))['count'],
    'Sales Items' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM sales_items"))['count'],
];

echo "<table>";
echo "<tr><th>Item</th><th>Count</th></tr>";
foreach ($stats as $label => $count) {
    echo "<tr><td>$label</td><td><strong>$count</strong></td></tr>";
}
echo "</table>";

// Show inventory by branch
echo "<h2>📦 Inventory by Branch</h2>";
$branch_inventory = mysqli_query($conn, "SELECT b.branch_name, 
                                                 COUNT(DISTINCT bi.product_id) as products,
                                                 SUM(bi.quantity) as total_inventory,
                                                 SUM(bi.on_hall_quantity) as total_hall
                                          FROM branch_inventory bi
                                          JOIN branches b ON bi.branch_id = b.branch_id
                                          GROUP BY b.branch_name");

echo "<table>";
echo "<tr><th>Branch</th><th>Products</th><th>Inventory Qty</th><th>Hall Qty</th><th>Total Qty</th></tr>";
while ($row = mysqli_fetch_assoc($branch_inventory)) {
    $total = $row['total_inventory'] + $row['total_hall'];
    echo "<tr>";
    echo "<td><strong>{$row['branch_name']}</strong></td>";
    echo "<td>{$row['products']}</td>";
    echo "<td>" . number_format($row['total_inventory']) . "</td>";
    echo "<td>" . number_format($row['total_hall']) . "</td>";
    echo "<td><strong>" . number_format($total) . "</strong></td>";
    echo "</tr>";
}
echo "</table>";

// Show sales by branch
echo "<h2>💰 Sales by Branch</h2>";
$branch_sales = mysqli_query($conn, "SELECT b.branch_name, 
                                             COUNT(st.transaction_id) as transactions,
                                             SUM(st.total_amount) as total_sales
                                      FROM sales_transactions st
                                      JOIN branches b ON st.branch_id = b.branch_id
                                      GROUP BY b.branch_name");

echo "<table>";
echo "<tr><th>Branch</th><th>Transactions</th><th>Total Sales</th></tr>";
while ($row = mysqli_fetch_assoc($branch_sales)) {
    echo "<tr>";
    echo "<td><strong>{$row['branch_name']}</strong></td>";
    echo "<td>{$row['transactions']}</td>";
    echo "<td>₱" . number_format($row['total_sales'], 2) . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<hr>";
echo "<h2 style='color:#27ae60;text-align:center;'>✅ Sample Data Imported Successfully!</h2>";
echo "<p style='text-align:center;font-size:18px;'>Your system is now populated with realistic data</p>";

echo "<div style='text-align:center;'>";
echo "<a href='login_branches.php' class='btn'>🔑 Go to Login</a>";
echo "<a href='topadmin/dashboard.php' class='btn' style='background:#667eea;'>📊 Top Admin Dashboard</a>";
echo "</div>";

echo "</div></body></html>";

$conn->close();
?>

