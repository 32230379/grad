<?php
// Complete Multi-Branch System Setup
// Creates: Hasbaya, Ein El Delb, Dwyer branches + Top Admin + Users for each branch

$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Multi-Branch System Setup</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif; 
            padding: 30px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 { color: #333; text-align: center; margin-bottom: 30px; font-size: 32px; }
        h2 { color: #667eea; border-bottom: 3px solid #667eea; padding-bottom: 10px; margin: 30px 0 20px; }
        .success { color: #27ae60; font-size: 16px; padding: 8px 0; }
        .error { color: #e74c3c; font-size: 16px; padding: 8px 0; }
        .info { color: #3498db; font-size: 16px; padding: 8px 0; }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0;
            font-size: 14px;
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 12px; 
            text-align: left;
        }
        th { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
        }
        tr:nth-child(even) { background: #f9f9f9; }
        tr:hover { background: #f0f4ff; }
        code { 
            background: #f0f0f0; 
            padding: 3px 8px; 
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-weight: bold;
        }
        .btn {
            display: inline-block;
            padding: 15px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-size: 18px;
            margin: 10px 5px;
            transition: transform 0.3s;
            font-weight: 600;
        }
        .btn:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(102,126,234,0.4); }
        .btn-success { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
        .summary {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            padding: 25px;
            margin: 25px 0;
            border: 2px solid #667eea;
        }
        .highlight { background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #f39c12; }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🏢 Multi-Branch System Setup</h1>";

// ============================================
// 1. ADD is_top_admin COLUMN
// ============================================
echo "<h2>Step 1: Update Users Table</h2>";

$check = $conn->query("SHOW COLUMNS FROM users LIKE 'is_top_admin'");
if ($check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN is_top_admin TINYINT(1) DEFAULT 0 AFTER is_admin");
    echo "<p class='success'>✅ Added is_top_admin column</p>";
} else {
    echo "<p class='info'>ℹ️ is_top_admin column already exists</p>";
}

// ============================================
// 2. CREATE 3 BRANCHES
// ============================================
echo "<h2>Step 2: Create Branches</h2>";

$branches = [
    ['BR001', 'Hasbaya Branch', 'Hasbaya Main Street', 'Hasbaya', '+961-7-123456', 'hasbaya@company.com'],
    ['BR002', 'Ein El Delb Branch', 'Ein El Delb Center', 'Ein El Delb', '+961-7-234567', 'eindelb@company.com'],
    ['BR003', 'Dwyer Branch', 'Dwyer Road', 'Dwyer', '+961-7-345678', 'dwyer@company.com']
];

foreach ($branches as $index => $branch) {
    $branch_id = $index + 1;
    $check = $conn->query("SELECT branch_id FROM branches WHERE branch_id = $branch_id");
    
    if ($check->num_rows == 0) {
        $sql = "INSERT INTO branches (branch_id, branch_code, branch_name, address, city, phone, email, is_active) 
                VALUES ($branch_id, '{$branch[0]}', '{$branch[1]}', '{$branch[2]}', '{$branch[3]}', '{$branch[4]}', '{$branch[5]}', 1)";
        if ($conn->query($sql)) {
            echo "<p class='success'>✅ Created: {$branch[1]}</p>";
        }
    } else {
        $sql = "UPDATE branches SET branch_code='{$branch[0]}', branch_name='{$branch[1]}', address='{$branch[2]}', 
                city='{$branch[3]}', phone='{$branch[4]}', email='{$branch[5]}', is_active=1 WHERE branch_id=$branch_id";
        $conn->query($sql);
        echo "<p class='info'>ℹ️ Updated: {$branch[1]}</p>";
    }
}

// ============================================
// 3. CREATE TOP ADMIN
// ============================================
echo "<h2>Step 3: Create Top Admin</h2>";

$top_admin_password = password_hash('top', PASSWORD_BCRYPT);
$check = $conn->query("SELECT user_id FROM users WHERE username = 'topadmin'");

if ($check->num_rows == 0) {
    $sql = "INSERT INTO users (username, password, full_name, email, phone, role, branch_id, is_admin, is_top_admin, is_active) 
            VALUES ('topadmin', '$top_admin_password', 'Top Administrator', 'topadmin@company.com', '+961-7-000000', 'admin', NULL, 1, 1, 1)";
    if ($conn->query($sql)) {
        echo "<p class='success'>✅ Created Top Admin</p>";
    }
} else {
    $conn->query("UPDATE users SET password='$top_admin_password', is_admin=1, is_top_admin=1, is_active=1, branch_id=NULL WHERE username='topadmin'");
    echo "<p class='info'>ℹ️ Updated Top Admin</p>";
}

// ============================================
// 4. CREATE USERS FOR EACH BRANCH
// ============================================
echo "<h2>Step 4: Create Users for Each Branch</h2>";

$roles = [
    ['admin', 'ad', 'Branch Admin', 'admin'],
    ['manager', 'mg', 'Branch Manager', 'manager'],
    ['cashier', 'ca', 'Cashier', 'cashier'],
    ['receiver', 'rc', 'Receiver', 'receiver']
];

$branch_names = ['hasbaya', 'eindelb', 'dwyer'];
$created_users = [];

for ($branch_num = 1; $branch_num <= 3; $branch_num++) {
    echo "<h3>🏢 Branch $branch_num: {$branches[$branch_num-1][1]}</h3>";
    
    foreach ($roles as $role) {
        $username = $role[0] . '_' . $branch_names[$branch_num - 1];
        $password_plain = $role[1] . $branch_num;
        $password_hash = password_hash($password_plain, PASSWORD_BCRYPT);
        $full_name = $role[2] . " - " . $branches[$branch_num-1][1];
        $email = $username . "@company.com";
        $db_role = $role[3];
        $is_admin = ($db_role === 'admin') ? 1 : 0;
        
        $check = $conn->query("SELECT user_id FROM users WHERE username = '$username'");
        
        if ($check->num_rows == 0) {
            $sql = "INSERT INTO users (username, password, full_name, email, role, branch_id, is_admin, is_top_admin, is_active) 
                    VALUES ('$username', '$password_hash', '$full_name', '$email', '$db_role', $branch_num, $is_admin, 0, 1)";
            if ($conn->query($sql)) {
                echo "<p class='success'>✅ Created: $username</p>";
            }
        } else {
            $conn->query("UPDATE users SET password='$password_hash', branch_id=$branch_num, role='$db_role', is_admin=$is_admin, is_active=1 WHERE username='$username'");
            echo "<p class='info'>ℹ️ Updated: $username</p>";
        }
        
        $created_users[] = [
            'branch' => $branches[$branch_num-1][1],
            'role' => $role[2],
            'username' => $username,
            'password' => $password_plain
        ];
    }
}

// ============================================
// 5. CREATE INVENTORY FOR EACH BRANCH
// ============================================
echo "<h2>Step 5: Create Inventory for Each Branch</h2>";

// Get all products
$products = $conn->query("SELECT product_id FROM products WHERE is_active = 1");
$product_ids = [];
while ($row = $products->fetch_assoc()) {
    $product_ids[] = $row['product_id'];
}

if (count($product_ids) > 0) {
    for ($branch_id = 1; $branch_id <= 3; $branch_id++) {
        foreach ($product_ids as $product_id) {
            $check = $conn->query("SELECT inventory_id FROM branch_inventory WHERE branch_id = $branch_id AND product_id = $product_id");
            
            if ($check->num_rows == 0) {
                // Random quantities for variety
                $qty = rand(30, 150);
                $shelf_qty = rand(10, 30);
                $cost = rand(100, 2000);
                $price = round($cost * 1.5);
                
                $sql = "INSERT INTO branch_inventory (branch_id, product_id, quantity, on_shelf_quantity, cost_price, selling_price, shelf_min_level, shelf_reorder_level, location) 
                        VALUES ($branch_id, $product_id, $qty, $shelf_qty, $cost, $price, 5, 10, 'A$branch_id-$product_id')";
                $conn->query($sql);
            }
        }
        echo "<p class='success'>✅ Created inventory for Branch $branch_id</p>";
    }
} else {
    echo "<p class='info'>ℹ️ No products found - inventory creation skipped</p>";
}

// ============================================
// SUMMARY
// ============================================
echo "<h2>📋 Login Credentials Summary</h2>";

echo "<div class='highlight'>";
echo "<h3 style='color: #e74c3c; text-align: center; margin-bottom: 15px;'>🔝 Top Administrator</h3>";
echo "<table>";
echo "<tr><th>Username</th><th>Password</th><th>Access</th></tr>";
echo "<tr><td><code>topadmin</code></td><td><code>top</code></td><td>All Branches - Full Control</td></tr>";
echo "</table>";
echo "</div>";

echo "<div class='summary'>";
echo "<h3 style='color: #667eea; text-align: center; margin-bottom: 15px;'>👥 Branch Users</h3>";
echo "<table>";
echo "<tr><th>Branch</th><th>Role</th><th>Username</th><th>Password</th></tr>";

foreach ($created_users as $user) {
    echo "<tr>";
    echo "<td><strong>{$user['branch']}</strong></td>";
    echo "<td>{$user['role']}</td>";
    echo "<td><code>{$user['username']}</code></td>";
    echo "<td><code>{$user['password']}</code></td>";
    echo "</tr>";
}

echo "</table>";
echo "</div>";

// Show branches
echo "<h2>🏢 Branches Created</h2>";
echo "<table>";
echo "<tr><th>ID</th><th>Code</th><th>Branch Name</th><th>City</th><th>Phone</th><th>Status</th></tr>";
$branches_result = $conn->query("SELECT * FROM branches WHERE is_active = 1 ORDER BY branch_id");
while ($b = $branches_result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$b['branch_id']}</td>";
    echo "<td><code>{$b['branch_code']}</code></td>";
    echo "<td><strong>{$b['branch_name']}</strong></td>";
    echo "<td>{$b['city']}</td>";
    echo "<td>{$b['phone']}</td>";
    echo "<td><span style='color:#27ae60;font-weight:bold;'>✅ Active</span></td>";
    echo "</tr>";
}
echo "</table>";

echo "<hr style='margin: 40px 0; border: none; border-top: 2px solid #667eea;'>";
echo "<h2 style='color: #27ae60; text-align: center; font-size: 28px;'>✅ Setup Complete!</h2>";
echo "<p style='text-align: center; font-size: 16px; color: #666; margin: 20px 0;'>Your multi-branch system is ready to use</p>";

echo "<div style='text-align: center; margin-top: 40px;'>";
echo "<a href='login_branches.php' class='btn btn-success'>🔑 Go to Login Page</a>";
echo "<a href='topadmin/dashboard.php' class='btn'>📊 Top Admin Dashboard</a>";
echo "</div>";

echo "</div></body></html>";

$conn->close();
?>

