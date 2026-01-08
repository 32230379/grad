<?php
// Create user_sessions table for multi-user session support
require_once 'config.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Create Sessions Table</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #f5f5f5; padding: 30px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 20px; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        .success { color: #27ae60; padding: 8px 0; font-size: 16px; }
        .error { color: #e74c3c; padding: 8px 0; font-size: 16px; }
        .info { color: #3498db; padding: 8px 0; font-size: 16px; }
        .btn { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; margin: 20px 10px 0 0; font-weight: bold; }
        .btn:hover { background: #5568d3; }
        hr { margin: 20px 0; border: none; border-top: 1px solid #eee; }
    </style>
</head>
<body>
<div class='container'>
<h1>🔧 Create User Sessions Table</h1>";

// Check if table already exists
$check = mysqli_query($conn, "SHOW TABLES LIKE 'user_sessions'");
if (mysqli_num_rows($check) > 0) {
    echo "<p class='info'>ℹ️ user_sessions table already exists</p>";
} else {
    // Create user_sessions table
    $sql = "CREATE TABLE IF NOT EXISTS user_sessions (
        session_id VARCHAR(128) PRIMARY KEY,
        user_id INT NOT NULL DEFAULT 0,
        session_data TEXT,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_last_activity (last_activity)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (mysqli_query($conn, $sql)) {
        echo "<p class='success'>✅ user_sessions table created successfully!</p>";
    } else {
        echo "<p class='error'>❌ Error creating user_sessions table: " . mysqli_error($conn) . "</p>";
    }
}

// Verify table exists and show structure
echo "<h2>Verification</h2>";
$check = mysqli_query($conn, "SHOW TABLES LIKE 'user_sessions'");
if (mysqli_num_rows($check) > 0) {
    echo "<p class='success'>✅ user_sessions table exists and is ready to use</p>";
    
    // Show table structure
    $structure = mysqli_query($conn, "DESCRIBE user_sessions");
    if ($structure) {
        echo "<h3>Table Structure:</h3>";
        echo "<table style='width:100%; border-collapse: collapse; margin-top: 10px;'>";
        echo "<tr style='background:#f8f9fa;'><th style='padding:8px; text-align:left; border:1px solid #ddd;'>Column</th><th style='padding:8px; text-align:left; border:1px solid #ddd;'>Type</th><th style='padding:8px; text-align:left; border:1px solid #ddd;'>Null</th><th style='padding:8px; text-align:left; border:1px solid #ddd;'>Key</th></tr>";
        while ($row = mysqli_fetch_assoc($structure)) {
            echo "<tr>";
            echo "<td style='padding:8px; border:1px solid #ddd;'><strong>" . htmlspecialchars($row['Field']) . "</strong></td>";
            echo "<td style='padding:8px; border:1px solid #ddd;'>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td style='padding:8px; border:1px solid #ddd;'>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td style='padding:8px; border:1px solid #ddd;'>" . htmlspecialchars($row['Key']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Count existing sessions
    $count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM user_sessions"));
    echo "<p class='info'>ℹ️ Current active sessions: " . $count['count'] . "</p>";
} else {
    echo "<p class='error'>❌ user_sessions table does not exist</p>";
}

echo "<hr>";
echo "<h2 style='color:#27ae60;text-align:center;'>✅ Setup Complete!</h2>";
echo "<p style='text-align:center;color:#666;'>Multiple users can now log in simultaneously from the same browser.</p>";
echo "<p style='text-align:center;color:#666;margin-top:10px;'>Each user will have their own isolated session.</p>";

echo "<div style='text-align:center;margin-top:30px;'>";
echo "<a href='login_multi.php' class='btn'>🔑 Test Login</a>";
echo "<a href='dashboard.php' class='btn' style='background:#95a5a6;'>🏠 Dashboard</a>";
echo "</div>";

echo "</div></body></html>";

mysqli_close($conn);
?>

