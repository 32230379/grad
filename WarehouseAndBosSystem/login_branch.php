<?php
require_once 'config.php';
require_once 'functions.php';

// If already logged in, redirect based on role
if (isset($_SESSION['user_id'])) {
    redirectByRole();
    exit();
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
    $selected_branch = $_POST['branch'] ?? '';
    $selected_role = $_POST['role'] ?? '';
    $username = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'الرجاء إدخال اسم المستخدم وكلمة المرور';
    } elseif (empty($selected_role)) {
        $error = 'الرجاء اختيار المهمة';
    } else {
        // Build query based on selection
        if ($selected_branch === 'top_admin') {
            // Top Admin login - no branch restriction
            $query = "SELECT u.*, NULL as branch_name 
                      FROM users u 
                      WHERE u.username = '$username' 
                      AND u.is_active = 1 
                      AND (u.role = 'top_admin' OR u.is_top_admin = 1)";
        } else {
            // Branch-specific login
            $branch_id = intval($selected_branch);
            $query = "SELECT u.*, b.branch_name 
                      FROM users u 
                      LEFT JOIN branches b ON u.branch_id = b.branch_id 
                      WHERE u.username = '$username' 
                      AND u.is_active = 1 
                      AND u.branch_id = $branch_id 
                      AND u.role = '$selected_role'";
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
                $_SESSION['branch_name'] = $user['branch_name'] ?? 'جميع الفروع';
                $_SESSION['is_admin'] = (bool)$user['is_admin'];
                $_SESSION['is_top_admin'] = (bool)($user['is_top_admin'] ?? 0);
                
                // Update last login
                mysqli_query($conn, "UPDATE users SET last_login = NOW() WHERE user_id = {$user['user_id']}");
                
                // Log activity
                $ip = $_SERVER['REMOTE_ADDR'];
                @mysqli_query($conn, "INSERT INTO activity_logs (user_id, branch_id, action, module, description, ip_address) 
                                     VALUES ({$user['user_id']}, " . ($user['branch_id'] ?? 'NULL') . ", 'Login', 'Authentication', 'User logged in', '$ip')");
                
                // Redirect based on role
                redirectByRole();
                exit();
            } else {
                $error = 'كلمة المرور غير صحيحة';
            }
        } else {
            $error = 'المستخدم غير موجود أو لا يملك صلاحية الوصول لهذا الفرع';
        }
    }
}

function redirectByRole() {
    $role = $_SESSION['role'] ?? '';
    $is_top_admin = $_SESSION['is_top_admin'] ?? false;
    
    if ($is_top_admin || $role === 'top_admin') {
        header('Location: top_admin/dashboard.php');
    } elseif ($role === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($role === 'manager') {
        header('Location: dashboard.php');
    } elseif ($role === 'cashier') {
        header('Location: bos/index.php');
    } elseif ($role === 'receiver') {
        header('Location: receiver/dashboard.php');
    } else {
        header('Location: dashboard.php');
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
            direction: rtl;
        }

        .login-container {
            width: 100%;
            max-width: 450px;
        }

        .login-box {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .login-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .login-header p {
            font-size: 14px;
            opacity: 0.9;
        }

        .login-content {
            padding: 40px 30px;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: center;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #333;
            font-size: 15px;
        }

        .form-group select,
        .form-group input {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            background: #f9f9f9;
        }

        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .form-group select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23667eea' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: left 15px center;
            padding-left: 40px;
        }

        .btn {
            width: 100%;
            padding: 15px 20px;
            border: none;
            border-radius: 10px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .login-footer {
            background: #f8f9fa;
            padding: 20px 30px;
            border-top: 1px solid #eee;
            text-align: center;
        }

        .login-footer p {
            font-size: 12px;
            color: #666;
            margin: 5px 0;
        }

        .login-footer strong {
            color: #667eea;
        }

        .branch-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .role-options {
            display: none;
        }

        .role-options.show {
            display: block;
        }

        /* Top Admin Special Styling */
        .top-admin-option {
            background: linear-gradient(135deg, #ffd700 0%, #ff8c00 100%) !important;
            color: #333 !important;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="branch-icon">🏢</div>
                <h1>نظام إدارة الفروع</h1>
                <p>الرجاء اختيار الفرع والمهمة لتسجيل الدخول</p>
            </div>
            
            <div class="login-content">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        ⚠️ <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="loginForm">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="form-group">
                        <label for="branch">🏢 اختر الفرع</label>
                        <select id="branch" name="branch" required onchange="updateRoles()">
                            <option value="">-- اختر الفرع --</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?php echo $branch['branch_id']; ?>" 
                                        <?php echo ($selected_branch == $branch['branch_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($branch['branch_name']); ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="top_admin" class="top-admin-option" <?php echo ($selected_branch == 'top_admin') ? 'selected' : ''; ?>>
                                🔝 Top Admin - المدير العام
                            </option>
                        </select>
                    </div>

                    <div class="form-group role-options" id="roleGroup">
                        <label for="role">👤 اختر المهمة</label>
                        <select id="role" name="role" required>
                            <option value="">-- اختر المهمة --</option>
                            <option value="admin" <?php echo ($selected_role == 'admin') ? 'selected' : ''; ?>>👨‍💼 Admin - مدير النظام</option>
                            <option value="manager" <?php echo ($selected_role == 'manager') ? 'selected' : ''; ?>>📊 Manager - المدير</option>
                            <option value="cashier" <?php echo ($selected_role == 'cashier') ? 'selected' : ''; ?>>💳 Cashier - الكاشير</option>
                            <option value="receiver" <?php echo ($selected_role == 'receiver') ? 'selected' : ''; ?>>📦 Receiver - المستلم</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="username">👤 اسم المستخدم</label>
                        <input type="text" id="username" name="username" required 
                               placeholder="أدخل اسم المستخدم"
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">🔒 كلمة المرور</label>
                        <input type="password" id="password" name="password" required
                               placeholder="أدخل كلمة المرور">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">🔑 تسجيل الدخول</button>
                </form>
            </div>

            <div class="login-footer">
                <p><strong>بيانات الدخول التجريبية:</strong></p>
                <p>Top Admin: <code>topadmin</code> / <code>top</code></p>
                <p>فرع 1: <code>manager1</code> / <code>m1</code></p>
                <p>فرع 2: <code>cashier2</code> / <code>c2</code></p>
            </div>
        </div>
    </div>

    <script>
        function updateRoles() {
            const branch = document.getElementById('branch').value;
            const roleGroup = document.getElementById('roleGroup');
            const roleSelect = document.getElementById('role');
            
            if (branch === 'top_admin') {
                // Hide role selection for Top Admin
                roleGroup.classList.remove('show');
                roleSelect.value = 'top_admin';
                roleSelect.required = false;
            } else if (branch) {
                // Show role selection for branch users
                roleGroup.classList.add('show');
                roleSelect.required = true;
                // Reset to show normal roles
                roleSelect.innerHTML = `
                    <option value="">-- اختر المهمة --</option>
                    <option value="admin">👨‍💼 Admin - مدير النظام</option>
                    <option value="manager">📊 Manager - المدير</option>
                    <option value="cashier">💳 Cashier - الكاشير</option>
                    <option value="receiver">📦 Receiver - المستلم</option>
                `;
            } else {
                roleGroup.classList.remove('show');
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateRoles();
        });
    </script>
</body>
</html>
