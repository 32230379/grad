<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $ip = $_SERVER['REMOTE_ADDR'];
    $session_id = session_id();
    
    // Delete session from database
    if ($session_id) {
        mysqli_query($conn, "DELETE FROM user_sessions WHERE session_id = '" . mysqli_real_escape_string($conn, $session_id) . "'");
    }
    
    // Check if user exists before logging activity
    $check_user = mysqli_query($conn, "SELECT user_id FROM users WHERE user_id = $user_id");
    if ($check_user && mysqli_num_rows($check_user) > 0) {
        // Log activity only if user exists
        mysqli_query($conn, "INSERT INTO activity_logs (user_id, action, module, description, ip_address) 
                            VALUES ($user_id, 'Logout', 'Authentication', 'User logged out', '$ip')");
    }
}

// Destroy session and clear cookie
$session_name = session_name();
session_destroy();

// Clear the user-specific session cookie (handles both PHPSESSID and PHPSESSID_X formats)
if (isset($_COOKIE[$session_name])) {
    setcookie($session_name, '', time() - 3600, '/');
    unset($_COOKIE[$session_name]);
}

// Also clear any other user-specific session cookies that might exist
if (isset($_COOKIE) && is_array($_COOKIE)) {
    foreach ($_COOKIE as $name => $value) {
        if (preg_match('/^PHPSESSID_(\d+)$/', $name) && $name !== $session_name) {
            // Don't clear other users' sessions - only clear the current one
            // This allows multiple users to stay logged in
        }
    }
}

// Redirect to login
header('Location: login.php');
exit();
?>

// Clear the user-specific session cookie (handles both PHPSESSID and PHPSESSID_X formats)
if (isset($_COOKIE[$session_name])) {
    setcookie($session_name, '', time() - 3600, '/');
    unset($_COOKIE[$session_name]);
}

// Also clear any other user-specific session cookies that might exist
if (isset($_COOKIE) && is_array($_COOKIE)) {
    foreach ($_COOKIE as $name => $value) {
        if (preg_match('/^PHPSESSID_(\d+)$/', $name) && $name !== $session_name) {
            // Don't clear other users' sessions - only clear the current one
            // This allows multiple users to stay logged in
        }
    }
}

// Redirect to login
header('Location: login.php');
exit();
?>
