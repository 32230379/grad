<?php
// Fix branches and user assignments
$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h1>🏢 Fixing Branches & Users</h1>";
echo "<style>body{font-family:Arial;padding:20px;} .ok{color:green;font-size:18px;} .err{color:red;}</style>";

// 1. Make sure at least one branch exists
$check = $conn->query("SELECT * FROM branches WHERE branch_id = 1");
if ($check->num_rows == 0) {
    $sql = "INSERT INTO branches (branch_id, branch_code, branch_name, address, city, phone, email, is_active) 
            VALUES (1, 'BR001', 'Main Branch', '123 Main Street', 'City Center', '+1234567890', 'main@branch.com', 1)";
    if ($conn->query($sql)) {
        echo "<p class='ok'>✅ Created Main Branch (ID: 1)</p>";
    } else {
        echo "<p class='err'>Error creating branch: " . $conn->error . "</p>";
    }
} else {
    echo "<p class='ok'>✅ Main Branch exists</p>";
}

// 2. Show all branches
echo "<h3>📋 Branches:</h3>";
$result = $conn->query("SELECT * FROM branches");
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
echo "<tr style='background:#667eea;color:white;'><th>ID</th><th>Code</th><th>Name</th><th>Active</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['branch_id'] . "</td>";
    echo "<td>" . $row['branch_code'] . "</td>";
    echo "<td>" . $row['branch_name'] . "</td>";
    echo "<td>" . ($row['is_active'] ? '✅' : '❌') . "</td>";
    echo "</tr>";
}
echo "</table>";

// 3. Assign all users to branch 1 if they don't have a branch
$conn->query("UPDATE users SET branch_id = 1 WHERE branch_id IS NULL OR branch_id = 0");
echo "<p class='ok'>✅ All users assigned to Main Branch</p>";

// 4. Show all users and their branches
echo "<h3>👥 Users:</h3>";
$result = $conn->query("SELECT u.*, b.branch_name FROM users u LEFT JOIN branches b ON u.branch_id = b.branch_id");
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
echo "<tr style='background:#667eea;color:white;'><th>ID</th><th>Username</th><th>Role</th><th>Branch ID</th><th>Branch Name</th><th>Active</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['user_id'] . "</td>";
    echo "<td><strong>" . $row['username'] . "</strong></td>";
    echo "<td>" . $row['role'] . "</td>";
    echo "<td>" . ($row['branch_id'] ?? 'NULL') . "</td>";
    echo "<td>" . ($row['branch_name'] ?? 'No Branch') . "</td>";
    echo "<td>" . ($row['is_active'] ? '✅' : '❌') . "</td>";
    echo "</tr>";
}
echo "</table>";

// 5. Make sure inventory is linked to branch 1
$conn->query("UPDATE branch_inventory SET branch_id = 1 WHERE branch_id IS NULL OR branch_id = 0");
echo "<p class='ok'>✅ All inventory linked to Main Branch</p>";

// 6. Show inventory
echo "<h3>📦 Inventory:</h3>";
$result = $conn->query("SELECT bi.*, p.product_name, b.branch_name 
                        FROM branch_inventory bi 
                        JOIN products p ON bi.product_id = p.product_id 
                        LEFT JOIN branches b ON bi.branch_id = b.branch_id");
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
echo "<tr style='background:#2ecc71;color:white;'><th>Product</th><th>Branch</th><th>Inventory</th><th>On Shelf</th><th>Price</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td><strong>" . $row['product_name'] . "</strong></td>";
    echo "<td>" . ($row['branch_name'] ?? 'No Branch') . "</td>";
    echo "<td style='text-align:center;'>" . $row['quantity'] . "</td>";
    echo "<td style='text-align:center;background:#d4edda;'>" . ($row['on_shelf_quantity'] ?? 0) . "</td>";
    echo "<td>₱" . number_format($row['selling_price'] ?? 0, 2) . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<hr>";
echo "<h2 style='color:green;'>✅ ALL FIXED!</h2>";
echo "<p style='font-size:18px;'>Now try making a sale again!</p>";
echo "<a href='login.php' style='display:inline-block;padding:15px 30px;background:#2ecc71;color:white;text-decoration:none;border-radius:8px;font-size:18px;margin:10px;'>🔑 Login</a>";
echo "<a href='bos/index.php' style='display:inline-block;padding:15px 30px;background:#667eea;color:white;text-decoration:none;border-radius:8px;font-size:18px;margin:10px;'>🛒 Cashier (POS)</a>";

$conn->close();
?>

