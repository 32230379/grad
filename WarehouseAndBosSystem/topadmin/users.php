<?php
require_once '../config.php';
require_once '../functions.php';

requireLogin();

// Check if user is Top Admin
if (!isset($_SESSION['is_top_admin']) || !$_SESSION['is_top_admin']) {
    header('Location: ../login_multi.php');
    exit();
}

$user = getUserInfo();
$message = '';
$error = '';

// Get all branches for dropdown
$branches_query = mysqli_query($conn, "SELECT branch_id, branch_name FROM branches WHERE is_active = 1 ORDER BY branch_id");
$branches = [];
while ($row = mysqli_fetch_assoc($branches_query)) {
    $branches[] = $row;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_user') {
            $username = mysqli_real_escape_string($conn, $_POST['username']);
            $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
            $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
            $email = mysqli_real_escape_string($conn, $_POST['email']);
            $role = mysqli_real_escape_string($conn, $_POST['role']);
            $branch_id = intval($_POST['branch_id']);
            $is_admin = ($role === 'admin') ? 1 : 0;
            
            // Check if username exists
            $check = mysqli_query($conn, "SELECT user_id FROM users WHERE username = '$username'");
            if (mysqli_num_rows($check) > 0) {
                $error = "Username already exists";
            } else {
                $sql = "INSERT INTO users (username, password, full_name, email, role, branch_id, is_admin, is_active) 
                        VALUES ('$username', '$password', '$full_name', '$email', '$role', $branch_id, $is_admin, 1)";
                if (mysqli_query($conn, $sql)) {
                    $message = "User added successfully";
                } else {
                    $error = "Error: " . mysqli_error($conn);
                }
            }
        } elseif ($_POST['action'] === 'delete_user') {
            $user_id = intval($_POST['user_id']);
            // Don't allow deleting top admin
            $check = mysqli_query($conn, "SELECT is_top_admin FROM users WHERE user_id = $user_id");
            $check_row = mysqli_fetch_assoc($check);
            if ($check_row['is_top_admin']) {
                $error = "Cannot delete Top Admin";
            } else {
                if (mysqli_query($conn, "UPDATE users SET is_active = 0 WHERE user_id = $user_id")) {
                    $message = "User deactivated successfully";
                }
            }
        } elseif ($_POST['action'] === 'reset_password') {
            $user_id = intval($_POST['user_id']);
            $new_password = password_hash($_POST['new_password'], PASSWORD_BCRYPT);
            if (mysqli_query($conn, "UPDATE users SET password = '$new_password' WHERE user_id = $user_id")) {
                $message = "Password changed successfully";
            }
        }
    }
}

// Get filter
$filter_branch = isset($_GET['branch']) ? intval($_GET['branch']) : 0;

// Get all users
$users_query = "SELECT u.*, b.branch_name 
                FROM users u 
                LEFT JOIN branches b ON u.branch_id = b.branch_id 
                WHERE 1=1";
if ($filter_branch > 0) {
    $users_query .= " AND u.branch_id = $filter_branch";
}
$users_query .= " ORDER BY u.is_top_admin DESC, u.branch_id, u.role, u.username";
$users_result = mysqli_query($conn, $users_query);
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Top Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #f0f2f5; }
        
        .navbar {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar-brand { font-size: 24px; font-weight: bold; }
        .navbar-links { display: flex; gap: 15px; }
        .navbar-links a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            background: rgba(255,255,255,0.1);
        }
        .navbar-links a:hover { background: rgba(255,255,255,0.2); }
        .navbar-links a.active { background: rgba(255,255,255,0.3); }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 30px; }
        
        .header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .header h1 { font-size: 28px; margin-bottom: 10px; }
        
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); }
        .card h2 { color: #333; margin-bottom: 20px; border-bottom: 2px solid #e74c3c; padding-bottom: 10px; }
        
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }
        .form-group input:focus, .form-group select:focus { border-color: #e74c3c; outline: none; }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary { background: #e74c3c; color: white; }
        .btn-primary:hover { background: #c0392b; }
        .btn-success { background: #27ae60; color: white; }
        .btn-danger { background: #c0392b; color: white; }
        .btn-sm { padding: 8px 15px; font-size: 12px; }
        
        .filter-bar { display: flex; gap: 15px; margin-bottom: 20px; align-items: center; }
        .filter-bar select { padding: 10px 15px; border-radius: 8px; border: 2px solid #e0e0e0; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; color: #333; }
        tr:hover { background: #f8f9fa; }
        
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-admin { background: #e74c3c; color: white; }
        .badge-manager { background: #667eea; color: white; }
        .badge-cashier { background: #27ae60; color: white; }
        .badge-receiver { background: #f39c12; color: white; }
        .badge-topadmin { background: #2c3e50; color: white; }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-inactive { background: #f8d7da; color: #721c24; }
        
        .user-actions { display: flex; gap: 5px; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal.show { display: flex; justify-content: center; align-items: center; }
        .modal-content { background: white; padding: 30px; border-radius: 15px; width: 400px; max-width: 90%; }
        .modal-header { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .modal-header h3 { color: #333; }
        .modal-close { background: none; border: none; font-size: 24px; cursor: pointer; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">🔝 Top Admin</div>
        <div class="navbar-links">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="users.php" class="active">👥 Users</a>
            <a href="branches.php">🏢 Branches</a>
            <a href="reports.php">📈 Reports</a>
        </div>
        <a href="../logout.php" style="color:white;text-decoration:none;background:rgba(0,0,0,0.2);padding:10px 20px;border-radius:8px;">🚪 Logout</a>
    </nav>

    <div class="container">
        <div class="header">
            <h1>👥 User Management</h1>
            <p>Add and manage users for all branches</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success">✅ <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Add User Form -->
        <div class="card">
            <h2>➕ Add New User</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_user">
                <div class="form-row">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required placeholder="e.g., cashier4">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required placeholder="Strong password">
                    </div>
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" required placeholder="Full name">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required placeholder="email@example.com">
                    </div>
                    <div class="form-group">
                        <label>Branch</label>
                        <select name="branch_id" required>
                            <option value="">-- Select Branch --</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?php echo $branch['branch_id']; ?>">
                                    <?php echo htmlspecialchars($branch['branch_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" required>
                            <option value="">-- Select Role --</option>
                            <option value="admin">Admin</option>
                            <option value="manager">Manager</option>
                            <option value="cashier">Cashier</option>
                            <option value="receiver">Receiver</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">➕ Add User</button>
            </form>
        </div>

        <!-- Users List -->
        <div class="card">
            <h2>📋 Users List</h2>
            
            <div class="filter-bar">
                <label>Filter by Branch:</label>
                <select onchange="window.location.href='?branch='+this.value">
                    <option value="0">All Branches</option>
                    <?php foreach ($branches as $branch): ?>
                        <option value="<?php echo $branch['branch_id']; ?>" <?php echo $filter_branch == $branch['branch_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($branch['branch_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Branch</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($u = mysqli_fetch_assoc($users_result)): ?>
                        <tr>
                            <td><?php echo $u['user_id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                            <td><?php echo $u['is_top_admin'] ? '🔝 All Branches' : htmlspecialchars($u['branch_name'] ?? 'Not Assigned'); ?></td>
                            <td>
                                <?php
                                $role_class = 'badge-' . $u['role'];
                                if ($u['is_top_admin']) $role_class = 'badge-topadmin';
                                $role_name = $u['is_top_admin'] ? 'Top Admin' : ucfirst($u['role']);
                                ?>
                                <span class="badge <?php echo $role_class; ?>"><?php echo $role_name; ?></span>
                            </td>
                            <td>
                                <span class="badge <?php echo $u['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                    <?php echo $u['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td><?php echo $u['last_login'] ? date('Y-m-d H:i', strtotime($u['last_login'])) : 'Never'; ?></td>
                            <td>
                                <div class="user-actions">
                                    <?php if (!$u['is_top_admin']): ?>
                                        <button class="btn btn-sm btn-success" onclick="showResetModal(<?php echo $u['user_id']; ?>, '<?php echo $u['username']; ?>')">🔑</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?')">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $u['user_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#999;">Protected</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div class="modal" id="resetModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>🔑 Reset Password</h3>
                <button class="modal-close" onclick="hideResetModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="reset_user_id">
                <div class="form-group">
                    <label>User: <span id="reset_username"></span></label>
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required minlength="2">
                </div>
                <button type="submit" class="btn btn-primary">💾 Save</button>
            </form>
        </div>
    </div>

    <script>
        function showResetModal(userId, username) {
            document.getElementById('reset_user_id').value = userId;
            document.getElementById('reset_username').textContent = username;
            document.getElementById('resetModal').classList.add('show');
        }
        function hideResetModal() {
            document.getElementById('resetModal').classList.remove('show');
        }
    </script>
</body>
</html>

