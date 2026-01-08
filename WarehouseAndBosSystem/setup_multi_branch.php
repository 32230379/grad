<?php
// Setup Multi-Branch System
// Creates 3 branches, Top Admin, and users for each branch

$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<!DOCTYPE html>
<html lang='ar' dir='rtl'>
<head>
    <meta charset='UTF-8'>
    <title>إعداد نظام الفروع المتعددة</title>
    <style>
        * { box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif; 
            padding: 30px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 { color: #333; text-align: center; margin-bottom: 30px; }
        h2 { color: #667eea; border-bottom: 2px solid #667eea; padding-bottom: 10px; margin-top: 30px; }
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
            text-align: center;
        }
        th { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        tr:nth-child(even) { background: #f9f9f9; }
        tr:hover { background: #f0f4ff; }
        code { 
            background: #f0f0f0; 
            padding: 2px 8px; 
            border-radius: 4px;
            font-family: monospace;
        }
        .btn {
            display: inline-block;
            padding: 15px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 18px;
            margin: 10px;
            transition: transform 0.3s;
        }
        .btn:hover { transform: translateY(-3px); }
        .btn-success { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
        .summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🏢 إعداد نظام الفروع المتعددة</h1>";

// ============================================
// 1. ADD is_top_admin COLUMN IF NOT EXISTS
// ============================================
echo "<h2>1️⃣ تحديث جدول المستخدمين</h2>";

$check = $conn->query("SHOW COLUMNS FROM users LIKE 'is_top_admin'");
if ($check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN is_top_admin TINYINT(1) DEFAULT 0 AFTER is_admin");
    echo "<p class='success'>✅ تمت إضافة عمود is_top_admin</p>";
} else {
    echo "<p class='info'>ℹ️ عمود is_top_admin موجود مسبقاً</p>";
}

// ============================================
// 2. CREATE 3 BRANCHES
// ============================================
echo "<h2>2️⃣ إنشاء الفروع</h2>";

$branches = [
    ['BR001', 'الفرع الرئيسي', 'شارع الملك فهد', 'الرياض', '0501234567', 'main@company.com'],
    ['BR002', 'الفرع الثاني', 'شارع التحلية', 'جدة', '0507654321', 'branch2@company.com'],
    ['BR003', 'الفرع الثالث', 'شارع الأمير سلطان', 'الدمام', '0509876543', 'branch3@company.com']
];

foreach ($branches as $index => $branch) {
    $branch_id = $index + 1;
    $check = $conn->query("SELECT branch_id FROM branches WHERE branch_id = $branch_id");
    
    if ($check->num_rows == 0) {
        $sql = "INSERT INTO branches (branch_id, branch_code, branch_name, address, city, phone, email, is_active) 
                VALUES ($branch_id, '{$branch[0]}', '{$branch[1]}', '{$branch[2]}', '{$branch[3]}', '{$branch[4]}', '{$branch[5]}', 1)";
        if ($conn->query($sql)) {
            echo "<p class='success'>✅ تم إنشاء: {$branch[1]}</p>";
        }
    } else {
        // Update existing branch
        $sql = "UPDATE branches SET branch_code='{$branch[0]}', branch_name='{$branch[1]}', address='{$branch[2]}', 
                city='{$branch[3]}', phone='{$branch[4]}', email='{$branch[5]}', is_active=1 WHERE branch_id=$branch_id";
        $conn->query($sql);
        echo "<p class='info'>ℹ️ تم تحديث: {$branch[1]}</p>";
    }
}

// ============================================
// 3. CREATE TOP ADMIN
// ============================================
echo "<h2>3️⃣ إنشاء Top Admin</h2>";

$top_admin_password = password_hash('top', PASSWORD_BCRYPT);
$check = $conn->query("SELECT user_id FROM users WHERE username = 'topadmin'");

if ($check->num_rows == 0) {
    $sql = "INSERT INTO users (username, password, full_name, email, phone, role, branch_id, is_admin, is_top_admin, is_active) 
            VALUES ('topadmin', '$top_admin_password', 'المسؤول الأعلى', 'topadmin@company.com', '0500000000', 'admin', NULL, 1, 1, 1)";
    if ($conn->query($sql)) {
        echo "<p class='success'>✅ تم إنشاء Top Admin</p>";
    }
} else {
    $conn->query("UPDATE users SET password='$top_admin_password', is_admin=1, is_top_admin=1, is_active=1 WHERE username='topadmin'");
    echo "<p class='info'>ℹ️ تم تحديث Top Admin</p>";
}

// ============================================
// 4. CREATE USERS FOR EACH BRANCH
// ============================================
echo "<h2>4️⃣ إنشاء المستخدمين لكل فرع</h2>";

$roles = [
    ['admin', 'a', 'مدير النظام', 'admin'],
    ['manager', 'm', 'مدير الفرع', 'manager'],
    ['cashier', 'c', 'كاشير', 'cashier'],
    ['receiver', 'r', 'مستلم البضائع', 'receiver']
];

$created_users = [];

for ($branch_num = 1; $branch_num <= 3; $branch_num++) {
    echo "<h3>🏢 الفرع $branch_num</h3>";
    
    foreach ($roles as $role) {
        $username = $role[0] . $branch_num;
        $password_plain = $role[1] . $branch_num;
        $password_hash = password_hash($password_plain, PASSWORD_BCRYPT);
        $full_name = $role[2] . " - فرع $branch_num";
        $email = $username . "@company.com";
        $db_role = $role[3];
        $is_admin = ($db_role === 'admin') ? 1 : 0;
        
        $check = $conn->query("SELECT user_id FROM users WHERE username = '$username'");
        
        if ($check->num_rows == 0) {
            $sql = "INSERT INTO users (username, password, full_name, email, role, branch_id, is_admin, is_top_admin, is_active) 
                    VALUES ('$username', '$password_hash', '$full_name', '$email', '$db_role', $branch_num, $is_admin, 0, 1)";
            if ($conn->query($sql)) {
                echo "<p class='success'>✅ $username</p>";
            }
        } else {
            $conn->query("UPDATE users SET password='$password_hash', branch_id=$branch_num, role='$db_role', is_admin=$is_admin, is_active=1 WHERE username='$username'");
            echo "<p class='info'>ℹ️ تم تحديث: $username</p>";
        }
        
        $created_users[] = [
            'branch' => "فرع $branch_num",
            'role' => $role[2],
            'username' => $username,
            'password' => $password_plain
        ];
    }
}

// ============================================
// 5. CREATE INVENTORY FOR EACH BRANCH
// ============================================
echo "<h2>5️⃣ إنشاء المخزون لكل فرع</h2>";

// Get all products
$products = $conn->query("SELECT product_id FROM products");
$product_ids = [];
while ($row = $products->fetch_assoc()) {
    $product_ids[] = $row['product_id'];
}

for ($branch_id = 1; $branch_id <= 3; $branch_id++) {
    foreach ($product_ids as $product_id) {
        $check = $conn->query("SELECT inventory_id FROM branch_inventory WHERE branch_id = $branch_id AND product_id = $product_id");
        
        if ($check->num_rows == 0) {
            // Random quantities for variety
            $qty = rand(20, 100);
            $shelf_qty = rand(5, 20);
            $cost = rand(100, 1000);
            $price = $cost * 1.5;
            
            $sql = "INSERT INTO branch_inventory (branch_id, product_id, quantity, on_shelf_quantity, cost_price, selling_price, shelf_min_level, shelf_reorder_level, location) 
                    VALUES ($branch_id, $product_id, $qty, $shelf_qty, $cost, $price, 5, 10, 'A$branch_id-$product_id')";
            $conn->query($sql);
        }
    }
    echo "<p class='success'>✅ تم إنشاء مخزون الفرع $branch_id</p>";
}

// ============================================
// SUMMARY
// ============================================
echo "<h2>📋 ملخص بيانات الدخول</h2>";

echo "<div class='summary'>";
echo "<h3 style='color: #e74c3c; text-align: center;'>🔝 Top Admin</h3>";
echo "<table>";
echo "<tr><th>المستخدم</th><th>كلمة المرور</th><th>الصلاحية</th></tr>";
echo "<tr><td><code>topadmin</code></td><td><code>top</code></td><td>مسؤول جميع الفروع</td></tr>";
echo "</table>";
echo "</div>";

echo "<div class='summary'>";
echo "<h3 style='color: #667eea; text-align: center;'>👥 مستخدمي الفروع</h3>";
echo "<table>";
echo "<tr><th>الفرع</th><th>الدور</th><th>المستخدم</th><th>كلمة المرور</th></tr>";

foreach ($created_users as $user) {
    echo "<tr>";
    echo "<td>{$user['branch']}</td>";
    echo "<td>{$user['role']}</td>";
    echo "<td><code>{$user['username']}</code></td>";
    echo "<td><code>{$user['password']}</code></td>";
    echo "</tr>";
}

echo "</table>";
echo "</div>";

echo "<hr style='margin: 30px 0;'>";
echo "<h2 style='color: #27ae60; text-align: center;'>✅ تم إعداد النظام بنجاح!</h2>";

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='login_multi.php' class='btn btn-success'>🔑 صفحة تسجيل الدخول الجديدة</a>";
echo "<a href='dashboard.php' class='btn'>📊 لوحة التحكم</a>";
echo "</div>";

echo "</div></body></html>";

$conn->close();
?>
