<?php
// Direct password reset - no dependencies
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli('localhost', 'root', '', 'branch_system');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h1>Reset All Passwords</h1>";
echo "<style>body{font-family:Arial;padding:20px;} .ok{color:green;font-size:16px;} .err{color:red;}</style>";

// Define all users with their passwords
$users = [
    'topadmin' => 'top',
    'admin_hasbaya' => 'ad1',
    'manager_hasbaya' => 'mg1',
    'cashier_hasbaya' => 'ca1',
    'receiver_hasbaya' => 'rc1',
    'admin_eindelb' => 'ad2',
    'manager_eindelb' => 'mg2',
    'cashier_eindelb' => 'ca2',
    'receiver_eindelb' => 'rc2',
    'admin_dwyer' => 'ad3',
    'manager_dwyer' => 'mg3',
    'cashier_dwyer' => 'ca3',
    'receiver_dwyer' => 'rc3'
];

echo "<h2>Updating passwords...</h2>";

foreach ($users as $username => $password) {
    // Generate hash
    $hash = password_hash($password, PASSWORD_BCRYPT);
    
    // Update user
    $sql = "UPDATE users SET password = '$hash' WHERE username = '$username'";
    
    if ($conn->query($sql)) {
        $affected = $conn->affected_rows;
        if ($affected > 0) {
            echo "<p class='ok'>✅ $username → password: <strong>$password</strong></p>";
        } else {
            echo "<p style='color:orange;'>⚠️ User '$username' not found (will be skipped)</p>";
        }
    } else {
        echo "<p class='err'>❌ Error: " . $conn->error . "</p>";
    }
}

echo "<hr><h2>Testing passwords...</h2>";

// Test each password
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;width:100%;'>";
echo "<tr style='background:#667eea;color:white;'><th>Username</th><th>Password</th><th>Test Result</th></tr>";

foreach ($users as $username => $password) {
    $result = $conn->query("SELECT password FROM users WHERE username = '$username'");
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $test = password_verify($password, $row['password']);
        
        $status = $test ? 
            "<span style='color:#27ae60;font-weight:bold;'>✅ WORKS</span>" : 
            "<span style='color:#e74c3c;font-weight:bold;'>❌ FAILED</span>";
        
        echo "<tr>";
        echo "<td><code>$username</code></td>";
        echo "<td><code>$password</code></td>";
        echo "<td>$status</td>";
        echo "</tr>";
    } else {
        echo "<tr>";
        echo "<td><code>$username</code></td>";
        echo "<td><code>$password</code></td>";
        echo "<td><span style='color:#999;'>User not found</span></td>";
        echo "</tr>";
    }
}

echo "</table>";

echo "<hr>";
echo "<h2 style='color:#27ae60;'>✅ Done! Try logging in now</h2>";
echo "<a href='login_branches.php' style='display:inline-block;padding:15px 30px;background:#27ae60;color:white;text-decoration:none;border-radius:8px;margin:20px 0;font-weight:bold;'>🔑 Go to Login</a>";

$conn->close();
?>

