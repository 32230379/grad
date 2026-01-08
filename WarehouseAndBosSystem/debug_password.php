<?php
require_once 'config.php';

echo "<h2>🔍 Password Debug Tool</h2>";

// Check database connection
if ($conn) {
    echo "<p style='color: green;'>✅ Database connected!</p>";
} else {
    echo "<p style='color: red;'>❌ Database connection failed!</p>";
    exit;
}

// Check if users table exists
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if (mysqli_num_rows($table_check) == 0) {
    echo "<p style='color: red;'>❌ Users table does not exist!</p>";
    echo "<p><a href='setup_database.php'>Click here to run database setup</a></p>";
    exit;
}

echo "<p style='color: green;'>✅ Users table exists!</p>";

// Get all users
$result = mysqli_query($conn, "SELECT user_id, username, password, role, is_active FROM users");
$user_count = mysqli_num_rows($result);

echo "<p>Found <strong>$user_count</strong> users in database</p>";

if ($user_count == 0) {
    echo "<p style='color: red;'>❌ No users found! Need to create users first.</p>";
    
    // Create users now
    echo "<h3>Creating users...</h3>";
    
    $users_to_create = [
        ['admin', 'ad', 'System Administrator', 'admin@branch.com', 'admin', 1],
        ['manager', 'ma', 'John Manager', 'manager@branch.com', 'manager', 0],
        ['cashier', 'ca', 'Jane Cashier', 'cashier@branch.com', 'cashier', 0]
    ];
    
    foreach ($users_to_create as $user) {
        $username = $user[0];
        $password = password_hash($user[1], PASSWORD_BCRYPT);
        $full_name = $user[2];
        $email = $user[3];
        $role = $user[4];
        $is_admin = $user[5];
        
        $insert = "INSERT INTO users (username, password, full_name, email, role, is_admin, is_active, branch_id) 
                   VALUES ('$username', '$password', '$full_name', '$email', '$role', $is_admin, 1, 1)";
        
        if (mysqli_query($conn, $insert)) {
            echo "<p style='color: green;'>✅ Created user: <strong>$username</strong></p>";
        } else {
            echo "<p style='color: red;'>❌ Error creating $username: " . mysqli_error($conn) . "</p>";
        }
    }
    
    echo "<hr>";
    echo "<p><a href='debug_password.php'>Refresh to verify</a></p>";
    exit;
}

echo "<hr><h3>Users and Password Test:</h3>";
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr style='background: #667eea; color: white;'>";
echo "<th>ID</th><th>Username</th><th>Role</th><th>Active</th><th>Test 'ad'</th><th>Test 'ma'</th><th>Test 'ca'</th><th>Hash (first 20 chars)</th>";
echo "</tr>";

mysqli_data_seek($result, 0);
while ($row = mysqli_fetch_assoc($result)) {
    $test_ad = password_verify('ad', $row['password']) ? '✅' : '❌';
    $test_ma = password_verify('ma', $row['password']) ? '✅' : '❌';
    $test_ca = password_verify('ca', $row['password']) ? '✅' : '❌';
    
    echo "<tr>";
    echo "<td>" . $row['user_id'] . "</td>";
    echo "<td><strong>" . $row['username'] . "</strong></td>";
    echo "<td>" . $row['role'] . "</td>";
    echo "<td>" . ($row['is_active'] ? '✅ Yes' : '❌ No') . "</td>";
    echo "<td>$test_ad</td>";
    echo "<td>$test_ma</td>";
    echo "<td>$test_ca</td>";
    echo "<td><code>" . substr($row['password'], 0, 20) . "...</code></td>";
    echo "</tr>";
}
echo "</table>";

echo "<hr><h3>🔧 Fix Passwords Now:</h3>";

// Update passwords
$updates = [
    'admin' => 'ad',
    'manager' => 'ma', 
    'cashier' => 'ca'
];

foreach ($updates as $username => $password) {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $sql = "UPDATE users SET password = '$hash', is_active = 1 WHERE username = '$username'";
    
    if (mysqli_query($conn, $sql)) {
        $affected = mysqli_affected_rows($conn);
        if ($affected > 0) {
            echo "<p style='color: green;'>✅ Updated <strong>$username</strong> → password: <code>$password</code></p>";
        } else {
            echo "<p style='color: orange;'>⚠️ User <strong>$username</strong> not found</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Error: " . mysqli_error($conn) . "</p>";
    }
}

echo "<hr><h3>🔑 Final Credentials:</h3>";
echo "<table border='1' cellpadding='15' style='border-collapse: collapse; font-size: 20px;'>";
echo "<tr style='background: #2ecc71; color: white;'><th>Username</th><th>Password</th><th>Role</th></tr>";
echo "<tr><td><strong>admin</strong></td><td><code style='font-size: 24px;'>ad</code></td><td>Admin</td></tr>";
echo "<tr><td><strong>manager</strong></td><td><code style='font-size: 24px;'>ma</code></td><td>Manager</td></tr>";
echo "<tr><td><strong>cashier</strong></td><td><code style='font-size: 24px;'>ca</code></td><td>Cashier</td></tr>";
echo "</table>";

echo "<br><br>";
echo "<a href='login.php' style='display: inline-block; padding: 20px 40px; background: #2ecc71; color: white; text-decoration: none; border-radius: 8px; font-size: 20px; font-weight: bold;'>🔑 GO TO LOGIN</a>";
?>

