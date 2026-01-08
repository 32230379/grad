<?php
require_once 'config.php';

echo "<h2>🔐 Password Fix Tool</h2>";

// Define passwords for each user
$user_passwords = [
    'admin' => 'ad',
    'manager' => 'ma',
    'cashier' => 'ca'
];

$success_count = 0;

foreach ($user_passwords as $username => $password) {
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    $escaped_username = mysqli_real_escape_string($conn, $username);
    
    $update_query = "UPDATE users SET password = '$hashed_password' WHERE username = '$escaped_username'";
    
    if (mysqli_query($conn, $update_query)) {
        $affected = mysqli_affected_rows($conn);
        if ($affected > 0) {
            echo "<p style='color: green;'>✅ <strong>$username</strong> password set to: <code>$password</code></p>";
            $success_count++;
        } else {
            echo "<p style='color: orange;'>⚠️ User <strong>$username</strong> not found in database</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Error updating $username: " . mysqli_error($conn) . "</p>";
    }
}

echo "<hr>";
echo "<h3>✅ Updated $success_count users!</h3>";

// Show all users
echo "<h3>Current Users:</h3>";
$result = mysqli_query($conn, "SELECT user_id, username, full_name, role, is_active FROM users");

if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr style='background: #667eea; color: white;'><th>ID</th><th>Username</th><th>Full Name</th><th>Role</th><th>Password</th><th>Active</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        $pwd = isset($user_passwords[$row['username']]) ? $user_passwords[$row['username']] : '(unchanged)';
        echo "<tr>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td><strong>" . $row['username'] . "</strong></td>";
        echo "<td>" . $row['full_name'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td><code>" . $pwd . "</code></td>";
        echo "<td>" . ($row['is_active'] ? '✅ Yes' : '❌ No') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    echo "<h3>🔑 Login Credentials:</h3>";
    echo "<table border='1' cellpadding='15' style='border-collapse: collapse; font-size: 18px;'>";
    echo "<tr style='background: #667eea; color: white;'><th>Username</th><th>Password</th><th>Role</th></tr>";
    echo "<tr><td><strong>admin</strong></td><td><code>ad</code></td><td>Admin</td></tr>";
    echo "<tr><td><strong>manager</strong></td><td><code>ma</code></td><td>Manager</td></tr>";
    echo "<tr><td><strong>cashier</strong></td><td><code>ca</code></td><td>Cashier</td></tr>";
    echo "</table>";
    
    echo "<p><a href='login.php' style='display: inline-block; padding: 15px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; font-size: 18px;'>🔑 Go to Login Page</a></p>";
} else {
    echo "<p style='color: red;'>No users found in database!</p>";
    echo "<p><a href='setup_database.php'>Run Database Setup First</a></p>";
}
?>
