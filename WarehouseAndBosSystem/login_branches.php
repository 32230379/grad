<?php
require_once 'config.php';
require_once 'functions.php';

// If already logged in, redirect based on role
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['is_top_admin']) && $_SESSION['is_top_admin']) {
        header('Location: topadmin/dashboard.php');
    } elseif ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($_SESSION['role'] === 'manager') {
        header('Location: dashboard.php');
    } elseif ($_SESSION['role'] === 'cashier') {
        header('Location: bos/index.php');
    } elseif ($_SESSION['role'] === 'receiver') {
        header('Location: receiver/dashboard.php');
    }
    exit();
}

$error = '';
$branches = [];
$selected_branch = '';
$selected_role = '';

// Get all active branches
$branch_query = mysqli_query($conn, "SELECT branch_id, branch_name, branch_code, city FROM branches WHERE is_active = 1 ORDER BY branch_id");
while ($row = mysqli_fetch_assoc($branch_query)) {
    $branches[] = $row;
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $branch_id = isset($_POST['branch_id']) ? intval($_POST['branch_id']) : 0;
    $role = isset($_POST['role']) ? mysqli_real_escape_string($conn, $_POST['role']) : '';
    $username = isset($_POST['username']) ? mysqli_real_escape_string($conn, $_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    $selected_branch = $branch_id;
    $selected_role = $role;
    
    // Top Admin login (branch_id = 0 means Top Admin)
    if ($branch_id == 0 && $role === 'topadmin') {
        $query = "SELECT u.*, NULL as branch_name 
                  FROM users u 
                  WHERE u.username = '$username' AND u.is_admin = 1 AND u.is_active = 1 AND (u.is_top_admin = 1 OR u.branch_id IS NULL)";
    } else {
        // Regular user login - must match branch and role
        $query = "SELECT u.*, b.branch_name 
                  FROM users u 
                  LEFT JOIN branches b ON u.branch_id = b.branch_id 
                  WHERE u.username = '$username' AND u.branch_id = $branch_id AND u.role = '$role' AND u.is_active = 1";
    }
    
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
        if (password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['branch_id'] = $user['branch_id'];
            $_SESSION['branch_name'] = $user['branch_name'];
            $_SESSION['is_admin'] = (bool)$user['is_admin'];
            $_SESSION['is_top_admin'] = isset($user['is_top_admin']) ? (bool)$user['is_top_admin'] : false;
            
            // Update last login
            mysqli_query($conn, "UPDATE users SET last_login = NOW() WHERE user_id = " . $user['user_id']);
            
            // Log activity
            try {
                logActivity($user['user_id'], 'Login', 'Authentication', "User logged in as {$user['role']}");
            } catch (Exception $e) {}
            
            // Redirect based on role
            if ($_SESSION['is_top_admin']) {
                header('Location: topadmin/dashboard.php');
            } elseif ($user['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } elseif ($user['role'] === 'manager') {
                header('Location: dashboard.php');
            } elseif ($user['role'] === 'cashier') {
                header('Location: bos/index.php');
            } elseif ($user['role'] === 'receiver') {
                header('Location: receiver/dashboard.php');
            } else {
                header('Location: dashboard.php');
            }
            exit();
        } else {
            $error = 'Invalid password';
        }
    } else {
        $error = 'Invalid credentials or user not found in this branch';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Multi-Branch System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 480px;
        }

        .login-box {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: slideUp 0.5s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .login-header .logo {
            font-size: 60px;
            margin-bottom: 15px;
        }

        .login-header h1 {
            font-size: 26px;
            margin-bottom: 8px;
        }

        .login-header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .login-content {
            padding: 40px 30px;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }

        .alert-error {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a5a 100%);
            color: white;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .form-group label .icon {
            margin-right: 8px;
        }

        .form-group select,
        .form-group input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .form-group select {
            cursor: pointer;
            appearance: none;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%23667eea' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") no-repeat right 15px center;
            background-size: 20px;
            padding-right: 45px;
        }

        .btn {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-family: inherit;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .login-footer {
            background: #f8f9fa;
            padding: 25px 30px;
            border-top: 1px solid #eee;
        }

        .credentials-table {
            width: 100%;
            font-size: 11px;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .credentials-table th {
            background: #667eea;
            color: white;
            padding: 8px;
            font-weight: 600;
            font-size: 10px;
        }

        .credentials-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .credentials-table code {
            background: #f0f0f0;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
        }

        .top-admin-highlight {
            background: #fff3cd !important;
        }

        .role-options {
            display: none;
        }

        .role-options.show {
            display: block;
        }

        #topadmin-notice {
            display: none;
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }

        #topadmin-notice.show {
            display: block;
        }

        .footer-note {
            text-align: center;
            margin-top: 15px;
            font-size: 11px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="logo">🏢</div>
                <h1>Multi-Branch System</h1>
                <p>Select your branch and login</p>
            </div>
            
            <div class="login-content">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        ⚠️ <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div id="topadmin-notice">
                    🔝 Top Administrator Login
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="form-group">
                        <label><span class="icon">🏢</span> Select Branch</label>
                        <select name="branch_id" id="branch_select" required onchange="updateRoleOptions()">
                            <option value="">-- Choose Branch --</option>
                            <option value="0" <?php echo $selected_branch === 0 ? 'selected' : ''; ?>>🔝 Top Admin (All Branches)</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?php echo $branch['branch_id']; ?>" <?php echo $selected_branch == $branch['branch_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($branch['branch_name']); ?> - <?php echo htmlspecialchars($branch['city']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group role-options" id="role-group">
                        <label><span class="icon">👤</span> Select Role</label>
                        <select name="role" id="role_select">
                            <option value="">-- Choose Role --</option>
                            <option value="admin">👨‍💼 Admin (Branch Administrator)</option>
                            <option value="manager">📊 Manager (Branch Manager)</option>
                            <option value="cashier">💳 Cashier</option>
                            <option value="receiver">📦 Receiver</option>
                        </select>
                    </div>

                    <div class="form-group role-options" id="topadmin-role" style="display:none;">
                        <input type="hidden" name="role" value="topadmin" id="topadmin_role_input" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label><span class="icon">👤</span> Username</label>
                        <input type="text" name="username" required placeholder="Enter your username">
                    </div>
                    
                    <div class="form-group">
                        <label><span class="icon">🔒</span> Password</label>
                        <input type="password" name="password" required placeholder="Enter your password">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        🔑 Login
                    </button>
                </form>
            </div>

            <div class="login-footer">
                <p style="text-align: center; margin-bottom: 15px; font-weight: 600; color: #667eea;">📋 Demo Credentials</p>
                <table class="credentials-table">
                    <tr>
                        <th>Branch</th>
                        <th>Role</th>
                        <th>Username</th>
                        <th>Password</th>
                    </tr>
                    <tr class="top-admin-highlight">
                        <td>🔝 All</td>
                        <td>Top Admin</td>
                        <td><code>topadmin</code></td>
                        <td><code>top</code></td>
                    </tr>
                    <tr>
                        <td>Hasbaya</td>
                        <td>Admin</td>
                        <td><code>admin_hasbaya</code></td>
                        <td><code>ad1</code></td>
                    </tr>
                    <tr>
                        <td>Hasbaya</td>
                        <td>Cashier</td>
                        <td><code>cashier_hasbaya</code></td>
                        <td><code>ca1</code></td>
                    </tr>
                    <tr>
                        <td>Ein El Delb</td>
                        <td>Manager</td>
                        <td><code>manager_eindelb</code></td>
                        <td><code>mg2</code></td>
                    </tr>
                </table>
                <p class="footer-note">
                    Other branches: Dwyer (ad3, mg3, ca3, rc3)
                </p>
            </div>
        </div>
    </div>

    <script>
        function updateRoleOptions() {
            const branchSelect = document.getElementById('branch_select');
            const roleGroup = document.getElementById('role-group');
            const roleSelect = document.getElementById('role_select');
            const topadminRole = document.getElementById('topadmin-role');
            const topadminRoleInput = document.getElementById('topadmin_role_input');
            const topadminNotice = document.getElementById('topadmin-notice');
            
            if (branchSelect.value === '0') {
                // Top Admin selected
                roleGroup.classList.remove('show');
                roleGroup.style.display = 'none';
                roleSelect.removeAttribute('required');
                roleSelect.disabled = true;
                
                topadminRoleInput.disabled = false;
                topadminNotice.classList.add('show');
            } else if (branchSelect.value) {
                // Regular branch selected
                roleGroup.classList.add('show');
                roleGroup.style.display = 'block';
                roleSelect.setAttribute('required', 'required');
                roleSelect.disabled = false;
                
                topadminRoleInput.disabled = true;
                topadminNotice.classList.remove('show');
            } else {
                // Nothing selected
                roleGroup.classList.remove('show');
                roleGroup.style.display = 'none';
                topadminNotice.classList.remove('show');
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', updateRoleOptions);
    </script>
</body>
</html>

