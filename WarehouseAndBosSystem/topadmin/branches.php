<?php
require_once '../config.php';
require_once '../functions.php';

requireLogin();

// Check if user is Top Admin
if (!isset($_SESSION['is_top_admin']) || !$_SESSION['is_top_admin']) {
    header('Location: ../login_branches.php');
    exit();
}

$user = getUserInfo();

// Get all branches
$branches_query = mysqli_query($conn, "SELECT b.*, 
                                       (SELECT COUNT(*) FROM users WHERE branch_id = b.branch_id AND is_active = 1) as users_count,
                                       (SELECT COUNT(DISTINCT product_id) FROM branch_inventory WHERE branch_id = b.branch_id) as products_count
                                       FROM branches b 
                                       ORDER BY b.branch_id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branches Management - Top Admin</title>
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
        .navbar-brand { font-size: 20px; font-weight: bold; }
        .navbar-links { display: flex; gap: 15px; }
        .navbar-links a { color: white; text-decoration: none; padding: 10px 20px; background: rgba(255,255,255,0.1); border-radius: 8px; }
        .navbar-links a:hover, .navbar-links a.active { background: rgba(255,255,255,0.2); }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 30px; }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .header h1 { font-size: 32px; margin-bottom: 10px; }
        
        .branches-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .branch-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        .branch-card:hover { transform: translateY(-5px); }
        
        .branch-card h3 { color: #333; margin-bottom: 15px; font-size: 22px; }
        .branch-info { margin: 10px 0; color: #666; font-size: 14px; }
        .branch-info strong { color: #333; }
        
        .branch-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 20px 0;
        }
        .stat-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        .stat-item .value { font-size: 24px; font-weight: bold; color: #667eea; }
        .stat-item .label { font-size: 12px; color: #666; margin-top: 5px; }
        
        .branch-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .btn {
            flex: 1;
            padding: 10px;
            text-align: center;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover { background: #5568d3; }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #219a52; }
        
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-inactive { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">🔝 Top Admin</div>
        <div class="navbar-links">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="users.php">👥 Users</a>
            <a href="branches.php" class="active">🏢 Branches</a>
            <a href="reports.php">📈 Reports</a>
        </div>
        <a href="../logout.php" style="color:white;text-decoration:none;background:rgba(0,0,0,0.2);padding:10px 20px;border-radius:8px;">🚪 Logout</a>
    </nav>

    <div class="container">
        <div class="header">
            <h1>🏢 Branches Management</h1>
            <p>View and manage all branches</p>
        </div>

        <div class="branches-grid">
            <?php while ($branch = mysqli_fetch_assoc($branches_query)): ?>
                <div class="branch-card">
                    <h3>🏢 <?php echo htmlspecialchars($branch['branch_name']); ?></h3>
                    
                    <div class="branch-info">
                        <strong>Code:</strong> <?php echo htmlspecialchars($branch['branch_code']); ?>
                    </div>
                    <div class="branch-info">
                        <strong>City:</strong> <?php echo htmlspecialchars($branch['city']); ?>
                    </div>
                    <div class="branch-info">
                        <strong>Phone:</strong> <?php echo htmlspecialchars($branch['phone']); ?>
                    </div>
                    <div class="branch-info">
                        <strong>Email:</strong> <?php echo htmlspecialchars($branch['email']); ?>
                    </div>
                    <div class="branch-info">
                        <strong>Status:</strong> 
                        <span class="badge <?php echo $branch['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                            <?php echo $branch['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>
                    
                    <div class="branch-stats">
                        <div class="stat-item">
                            <div class="value"><?php echo $branch['users_count']; ?></div>
                            <div class="label">Users</div>
                        </div>
                        <div class="stat-item">
                            <div class="value"><?php echo $branch['products_count']; ?></div>
                            <div class="label">Products</div>
                        </div>
                    </div>
                    
                    <div class="branch-actions">
                        <a href="branch_details.php?id=<?php echo $branch['branch_id']; ?>" class="btn btn-primary">📊 Details</a>
                        <a href="branch_users.php?id=<?php echo $branch['branch_id']; ?>" class="btn btn-success">👥 Users</a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>

