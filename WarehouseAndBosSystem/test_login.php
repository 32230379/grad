<?php
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['full_name'] = 'System Admin';
$_SESSION['role'] = 'admin';
$_SESSION['is_admin'] = true;
$_SESSION['branch_id'] = 1;  // Adjust if needed
$_SESSION['branch_name'] = 'Main Branch';  // Adjust if needed

echo "Session set. <a href='admin/dashboard.php'>Go to Admin Dashboard</a> or <a href='dashboard.php'>Manager Dashboard</a>";