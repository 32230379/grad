<?php
// Fix all passwords for multi-branch system
$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Fix Passwords</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
        h1 { color: #333; }
        .success { color: #27ae60; font-size: 16px; padding: 5px 0; }
        .error { color: #e74c3c; font-size: 16px; padding: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #667eea; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        code { background: #f0f0f0; padding: 3px 8px; border-radius: 4px; font-weight: bold; }
        .btn { display: inline-block; padding: 15px 30px; background: #27ae60; color: white; text-decoration: none; border-radius: 8px; margin: 20px 10px; font-weight: bold; }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🔧 Fix All Passwords</h1>";

// Define all users with their correct passwords
$users = [
    // Top Admin
    ['topadmin', 'top', 'Top Administrator'],
    
    // Hasbaya Branch
    ['admin_hasbaya', 'ad1', 'Hasbaya Admin'],
    ['manager_hasbaya', 'mg1', 'Hasbaya Manager'],
    ['cashier_hasbaya', 'ca1', 'Hasbaya Cashier'],
    ['receiver_hasbaya', 'rc1', 'Hasbaya Receiver'],
    
    // Ein El Delb Branch
    ['admin_eindelb', 'ad2', 'Ein El Delb Admin'],
    ['manager_eindelb', 'mg2', 'Ein El Delb Manager'],
    ['cashier_eindelb', 'ca2', 'Ein El Delb Cashier'],
    ['receiver_eindelb', 'rc2', 'Ein El Delb Receiver'],
    
    // Dwyer Branch
    ['admin_dwyer', 'ad3', 'Dwyer Admin'],
    ['manager_dwyer', 'mg3', 'Dwyer Manager'],
    ['cashier_dwyer', 'ca3', 'Dwyer Cashier'],
    ['receiver_dwyer', 'rc3', 'Dwyer Receiver'],
];

echo "<h2>Updating Passwords...</h2>";

foreach ($users as $user) {
    $username = $user[0];
    $password = $user[1];
    $name = $user[2];
    
    // Hash the password
    $hashed = password_hash($password, PASSWORD_BCRYPT);
    
    // Update in database
    $sql = "UPDATE users SET password = '$hashed' WHERE username = '$username'";
    
    if ($conn->query($sql)) {
        $affected = $conn->affected_rows;
        if ($affected > 0) {
            echo "<p class='success'>✅ Updated: <strong>$username</strong> → password: <code>$password</code></p>";
        } else {
            echo "<p class='error'>⚠️ User not found: <strong>$username</strong></p>";
        }
    } else {
        echo "<p class='error'>❌ Error updating $username: " . $conn->error . "</p>";
    }
}

// Verify passwords
echo "<h2>✅ Verification - Testing Passwords</h2>";

echo "<table>";
echo "<tr><th>Username</th><th>Password</th><th>Test Result</th><th>Branch</th><th>Role</th></tr>";

$result = $conn->query("SELECT u.username, u.password, u.role, b.branch_name 
                        FROM users u 
                        LEFT JOIN branches b ON u.branch_id = b.branch_id 
                        ORDER BY u.branch_id, u.role");

while ($row = $result->fetch_assoc()) {
    $username = $row['username'];
    $stored_hash = $row['password'];
    
    // Find the plain password for this user
    $plain_password = '';
    foreach ($users as $u) {
        if ($u[0] === $username) {
            $plain_password = $u[1];
            break;
        }
    }
    
    // Test if password works
    $test_result = password_verify($plain_password, $stored_hash);
    $status = $test_result ? '<span style="color:#27ae60;font-weight:bold;">✅ WORKS</span>' : '<span style="color:#e74c3c;font-weight:bold;">❌ FAILED</span>';
    
    $branch = $row['branch_name'] ? $row['branch_name'] : '🔝 All Branches';
    
    echo "<tr>";
    echo "<td><code>$username</code></td>";
    echo "<td><code>$plain_password</code></td>";
    echo "<td>$status</td>";
    echo "<td>$branch</td>";
    echo "<td>" . ucfirst($row['role']) . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h2>📋 Complete Login Credentials</h2>";

echo "<table>";
echo "<tr><th>Branch</th><th>Role</th><th>Username</th><th>Password</th></tr>";

echo "<tr style='background:#fff3cd;'>";
echo "<td><strong>🔝 All Branches</strong></td>";
echo "<td><strong>Top Admin</strong></td>";
echo "<td><code>topadmin</code></td>";
echo "<td><code>top</code></td>";
echo "</tr>";

$branches_data = [
    ['Hasbaya', 'hasbaya', 1],
    ['Ein El Delb', 'eindelb', 2],
    ['Dwyer', 'dwyer', 3]
];

$roles_data = [
    ['Admin', 'admin', 'ad'],
    ['Manager', 'manager', 'mg'],
    ['Cashier', 'cashier', 'ca'],
    ['Receiver', 'receiver', 'rc']
];

foreach ($branches_data as $branch) {
    foreach ($roles_data as $role) {
        echo "<tr>";
        echo "<td>{$branch[0]}</td>";
        echo "<td>{$role[0]}</td>";
        echo "<td><code>{$role[1]}_{$branch[1]}</code></td>";
        echo "<td><code>{$role[2]}{$branch[2]}</code></td>";
        echo "</tr>";
    }
}

echo "</table>";

echo "<hr style='margin:30px 0;'>";
echo "<h2 style='color:#27ae60;text-align:center;'>✅ All Passwords Fixed!</h2>";
echo "<p style='text-align:center;font-size:18px;'>You can now login with the credentials above</p>";

echo "<div style='text-align:center;'>";
echo "<a href='login.php' class='btn'>🔑 Go to Login Page</a>";
echo "<a href='login_branches.php' class='btn' style='background:#667eea;'>🏢 Branch Login</a>";
echo "</div>";

echo "</div></body></html>";

$conn->close();
?>

