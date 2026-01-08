<?php
require_once 'config.php';
require_once 'functions.php';

// If already logged in, redirect based on role
if (isset($_SESSION['user_id'])) {
    redirectBasedOnRole();
}

$error = '';
$branches = [];
$selected_branch = '';
$selected_role = '';

// Get all active branches
$branch_query = mysqli_query($conn, "SELECT branch_id, branch_name, branch_code FROM branches WHERE is_active = 1 ORDER BY branch_id");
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
                  WHERE u.username = '$username' AND u.is_top_admin = 1 AND u.is_active = 1";
    } else {
        // Regular user login
        $query = "SELECT u.*, b.branch_name 
                  FROM users u 
                  LEFT JOIN branches b ON u.branch_id = b.branch_id 
                  WHERE u.username = '$username' AND u.branch_id = $branch_id AND u.role = '$role' AND u.is_active = 1";
    }
    
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
        if (password_verify($password, $user['password'])) {
            // CRITICAL: Close any existing session to prevent conflicts
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            
            // Use a unique session name per user to allow multiple users in same browser
            // Format: PHPSESSID_{user_id} - this creates separate cookies per user
            // Example: Manager (user_id=5) gets PHPSESSID_5, Cashier (user_id=7) gets PHPSESSID_7
            $user_id = intval($user['user_id']);
            $branch_id = intval($user['branch_id'] ?? 0);
            $session_name = 'PHPSESSID_' . $user_id;
            
            // Set session name BEFORE starting (must be done before session_start)
            session_name($session_name);
            
            // Configure session cookie to be user-specific
            ini_set('session.cookie_lifetime', 0); // Cookie expires when browser closes
            ini_set('session.cookie_path', '/');
            ini_set('session.cookie_domain', '');
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            
            // Start new session for this specific user
            session_start();
            
            // Regenerate session ID for security (creates new unique session ID)
            session_regenerate_id(true);
            
            // Set session variables - linked to user_id + branch_id
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['branch_id'] = $branch_id;
            $_SESSION['branch_name'] = $user['branch_name'] ?? '';
            $_SESSION['is_admin'] = (bool)$user['is_admin'];
            $_SESSION['is_top_admin'] = (bool)($user['is_top_admin'] ?? 0);
            
            // Store metadata for session validation
            $_SESSION['session_user_id'] = $user['user_id']; // For session isolation
            $_SESSION['session_branch_id'] = $branch_id; // For branch validation
            $_SESSION['login_time'] = time(); // Track login time
            $_SESSION['created'] = time(); // Track session creation time
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? ''; // Track IP for security
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? ''; // Track IP
            
            // Session will be automatically saved to database by the custom handler
            
            // Update last login
            mysqli_query($conn, "UPDATE users SET last_login = NOW() WHERE user_id = " . $user['user_id']);
            
            // Log activity
            try {
                logActivity($user['user_id'], 'Login', 'Authentication', "تسجيل دخول كـ {$user['role']}");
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
            $error = 'كلمة المرور غير صحيحة';
        }
    } else {
        $error = 'بيانات الدخول غير صحيحة أو المستخدم غير موجود في هذا الفرع';
    }
}

function redirectBasedOnRole() {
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
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام إدارة الفروع</title>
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
            max-width: 450px;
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
            font-size: 24px;
            margin-bottom: 5px;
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
            margin-left: 8px;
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
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%23667eea' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") no-repeat left 15px center;
            background-size: 20px;
            padding-left: 45px;
        }

        .btn {
            width: 100%;
            padding: 15px;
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
            padding: 20px 30px;
            border-top: 1px solid #eee;
        }

        .credentials-table {
            width: 100%;
            font-size: 11px;
            border-collapse: collapse;
        }

        .credentials-table th {
            background: #667eea;
            color: white;
            padding: 8px;
            font-weight: 600;
        }

        .credentials-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #eee;
            text-align: center;
        }

        .credentials-table code {
            background: #f0f0f0;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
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
            background: linear-gradient(135deg, #f39c12 0%, #e74c3c 100%);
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
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="logo">🏢</div>
                <h1>نظام إدارة الفروع</h1>
                <p>سجّل دخولك للمتابعة</p>
            </div>
            
            <div class="login-content">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        ⚠️ <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div id="topadmin-notice">
                    🔝 تسجيل دخول المسؤول الأعلى
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="form-group">
                        <label><span class="icon">🏢</span> اختر الفرع</label>
                        <select name="branch_id" id="branch_select" required onchange="updateRoleOptions()">
                            <option value="">-- اختر الفرع --</option>
                            <option value="0" <?php echo $selected_branch === 0 ? 'selected' : ''; ?>>🔝 Top Admin (المسؤول الأعلى)</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?php echo $branch['branch_id']; ?>" <?php echo $selected_branch == $branch['branch_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($branch['branch_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group role-options" id="role-group">
                        <label><span class="icon">👤</span> اختر المهمة</label>
                        <select name="role" id="role_select">
                            <option value="">-- اختر المهمة --</option>
                            <option value="admin">👨‍💼 Admin (مدير النظام)</option>
                            <option value="manager">📊 Manager (مدير الفرع)</option>
                            <option value="cashier">💳 Cashier (كاشير)</option>
                            <option value="receiver">📦 Receiver (مستلم البضائع)</option>
                        </select>
                    </div>

                    <div class="form-group role-options" id="topadmin-role" style="display:none;">
                        <input type="hidden" name="role" value="topadmin" id="topadmin_role_input" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label><span class="icon">👤</span> اسم المستخدم</label>
                        <input type="text" name="username" required placeholder="أدخل اسم المستخدم">
                    </div>
                    
                    <div class="form-group">
                        <label><span class="icon">🔒</span> كلمة المرور</label>
                        <input type="password" name="password" required placeholder="أدخل كلمة المرور">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        🔑 تسجيل الدخول
                    </button>
                </form>
            </div>

            <div class="login-footer">
                <p style="text-align: center; margin-bottom: 15px; font-weight: 600; color: #667eea;">📋 بيانات الدخول</p>
                <table class="credentials-table">
                    <tr>
                        <th>الفرع</th>
                        <th>الدور</th>
                        <th>المستخدم</th>
                        <th>كلمة المرور</th>
                    </tr>
                    <tr class="top-admin-highlight">
                        <td>🔝 Top Admin</td>
                        <td>المسؤول الأعلى</td>
                        <td><code>topadmin</code></td>
                        <td><code>top</code></td>
                    </tr>
                    <tr>
                        <td rowspan="4">فرع 1</td>
                        <td>Admin</td>
                        <td><code>admin1</code></td>
                        <td><code>a1</code></td>
                    </tr>
                    <tr>
                        <td>Manager</td>
                        <td><code>manager1</code></td>
                        <td><code>m1</code></td>
                    </tr>
                    <tr>
                        <td>Cashier</td>
                        <td><code>cashier1</code></td>
                        <td><code>c1</code></td>
                    </tr>
                    <tr>
                        <td>Receiver</td>
                        <td><code>receiver1</code></td>
                        <td><code>r1</code></td>
                    </tr>
                </table>
                <p style="text-align: center; margin-top: 10px; font-size: 11px; color: #999;">
                    فرع 2: admin2/a2, manager2/m2, cashier2/c2, receiver2/r2<br>
                    فرع 3: admin3/a3, manager3/m3, cashier3/c3, receiver3/r3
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

