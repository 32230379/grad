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

// Get all branches
$branches_query = mysqli_query($conn, "SELECT * FROM branches WHERE is_active = 1 ORDER BY branch_id");
$branches = [];
while ($row = mysqli_fetch_assoc($branches_query)) {
    $branches[] = $row;
}

// Get today's date
$today = date('Y-m-d');
$month_start = date('Y-m-01');

// Get sales summary for all branches
$sales_by_branch = [];
foreach ($branches as $branch) {
    $branch_id = $branch['branch_id'];
    
    // Today's sales
    $today_query = mysqli_query($conn, "SELECT COUNT(*) as transactions, COALESCE(SUM(total_amount), 0) as total 
                                        FROM sales_transactions 
                                        WHERE branch_id = $branch_id AND sale_date = '$today'");
    $today_sales = mysqli_fetch_assoc($today_query);
    
    // Month sales
    $month_query = mysqli_query($conn, "SELECT COUNT(*) as transactions, COALESCE(SUM(total_amount), 0) as total 
                                        FROM sales_transactions 
                                        WHERE branch_id = $branch_id AND sale_date BETWEEN '$month_start' AND '$today'");
    $month_sales = mysqli_fetch_assoc($month_query);
    
    // Inventory summary
    $inv_query = mysqli_query($conn, "SELECT COUNT(DISTINCT product_id) as products, 
                                             COALESCE(SUM(quantity), 0) as inventory,
                                             COALESCE(SUM(on_shelf_quantity), 0) as on_shelf
                                      FROM branch_inventory WHERE branch_id = $branch_id");
    $inventory = mysqli_fetch_assoc($inv_query);
    
    // Low stock count
    $low_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM branch_inventory 
                                      WHERE branch_id = $branch_id AND on_shelf_quantity < 5");
    $low_stock = mysqli_fetch_assoc($low_query);
    
    // Pending orders
    $orders_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM order_requests 
                                         WHERE branch_id = $branch_id AND status = 'pending'");
    $pending_orders = mysqli_fetch_assoc($orders_query);
    
    // Users count
    $users_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM users 
                                        WHERE branch_id = $branch_id AND is_active = 1");
    $users_count = mysqli_fetch_assoc($users_query);
    
    $sales_by_branch[$branch_id] = [
        'branch' => $branch,
        'today_sales' => $today_sales,
        'month_sales' => $month_sales,
        'inventory' => $inventory,
        'low_stock' => $low_stock['count'],
        'pending_orders' => $pending_orders['count'],
        'users_count' => $users_count['count']
    ];
}

// Total summary
$total_today_sales = mysqli_query($conn, "SELECT COUNT(*) as transactions, COALESCE(SUM(total_amount), 0) as total 
                                          FROM sales_transactions WHERE sale_date = '$today'");
$total_today = mysqli_fetch_assoc($total_today_sales);

$total_month_sales = mysqli_query($conn, "SELECT COUNT(*) as transactions, COALESCE(SUM(total_amount), 0) as total 
                                          FROM sales_transactions WHERE sale_date BETWEEN '$month_start' AND '$today'");
$total_month = mysqli_fetch_assoc($total_month_sales);

$total_products = mysqli_query($conn, "SELECT COUNT(*) as count FROM products WHERE is_active = 1");
$products_count = mysqli_fetch_assoc($total_products)['count'];

$total_users = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE is_active = 1");
$users_total = mysqli_fetch_assoc($total_users)['count'];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Top Admin Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            background: #f0f2f5;
            color: #333;
        }

        .navbar {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 24px;
            font-weight: bold;
        }

        .navbar-brand .icon {
            font-size: 32px;
        }

        .navbar-links {
            display: flex;
            gap: 15px;
        }

        .navbar-links a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s;
            background: rgba(255,255,255,0.1);
        }

        .navbar-links a:hover {
            background: rgba(255,255,255,0.2);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-info .name {
            font-weight: 600;
        }

        .btn-logout {
            background: rgba(0,0,0,0.2);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: rgba(0,0,0,0.3);
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 30px;
        }

        .header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(231, 76, 60, 0.3);
        }

        .header h1 {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 18px;
            opacity: 0.9;
        }

        .total-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .total-stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            border-top: 4px solid #e74c3c;
        }

        .total-stat-card .icon {
            font-size: 40px;
            margin-bottom: 15px;
        }

        .total-stat-card h3 {
            font-size: 32px;
            color: #e74c3c;
            margin-bottom: 5px;
        }

        .total-stat-card p {
            color: #666;
            font-size: 14px;
        }

        .branches-section h2 {
            font-size: 24px;
            margin-bottom: 25px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .branches-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 25px;
        }

        .branch-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .branch-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .branch-header h3 {
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .branch-header .branch-code {
            background: rgba(255,255,255,0.2);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .branch-stats {
            padding: 25px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .branch-stat {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .branch-stat .value {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }

        .branch-stat .label {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }

        .branch-stat.highlight {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
        }

        .branch-stat.highlight .value,
        .branch-stat.highlight .label {
            color: white;
        }

        .branch-stat.warning {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
        }

        .branch-stat.warning .value,
        .branch-stat.warning .label {
            color: white;
        }

        .branch-stat.danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
        }

        .branch-stat.danger .value,
        .branch-stat.danger .label {
            color: white;
        }

        .branch-actions {
            padding: 0 25px 25px;
            display: flex;
            gap: 10px;
        }

        .branch-actions a {
            flex: 1;
            padding: 12px;
            text-align: center;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .branch-actions .btn-view {
            background: #667eea;
            color: white;
        }

        .branch-actions .btn-view:hover {
            background: #5568d3;
        }

        .branch-actions .btn-users {
            background: #27ae60;
            color: white;
        }

        .branch-actions .btn-users:hover {
            background: #219a52;
        }

        .branch-actions .btn-inventory {
            background: #f39c12;
            color: white;
        }

        .branch-actions .btn-inventory:hover {
            background: #d68910;
        }

        @media (max-width: 768px) {
            .branches-grid {
                grid-template-columns: 1fr;
            }
            
            .branch-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">
            <span class="icon">🔝</span>
            <span>Top Admin Dashboard</span>
        </div>
        <div class="navbar-links">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="users.php">👥 Users</a>
            <a href="branches.php">🏢 Branches</a>
            <a href="reports.php">📈 Reports</a>
            <a href="http://127.0.0.1:8000/dashboard">📈 Forecasting System</a>
        </div>
        <div class="user-info">
            <span class="name"><?php echo htmlspecialchars($user['full_name']); ?></span>
            <a href="../logout.php" class="btn-logout">🚪 Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="header">
            <h1>🔝 Top Admin Dashboard</h1>
            <p>Welcome <?php echo htmlspecialchars($user['full_name']); ?>! Here's an overview of all branches</p>
        </div>

        <!-- Total Statistics -->
        <div class="total-stats">
            <div class="total-stat-card">
                <div class="icon">🏢</div>
                <h3><?php echo count($branches); ?></h3>
                <p>Total Branches</p>
            </div>
            <div class="total-stat-card">
                <div class="icon">💰</div>
                <h3>₱<?php echo number_format($total_today['total'], 0); ?></h3>
                <p>Today's Sales</p>
            </div>
            <div class="total-stat-card">
                <div class="icon">📊</div>
                <h3>₱<?php echo number_format($total_month['total'], 0); ?></h3>
                <p>Month's Sales</p>
            </div>
            <div class="total-stat-card">
                <div class="icon">🧾</div>
                <h3><?php echo $total_today['transactions']; ?></h3>
                <p>Today's Transactions</p>
            </div>
            <div class="total-stat-card">
                <div class="icon">📦</div>
                <h3><?php echo $products_count; ?></h3>
                <p>Total Products</p>
            </div>
            <div class="total-stat-card">
                <div class="icon">👥</div>
                <h3><?php echo $users_total; ?></h3>
                <p>Total Users</p>
            </div>
        </div>

        <!-- Branches Section -->
        <div class="branches-section">
            <h2>🏢 Branches Overview</h2>
            
            <div class="branches-grid">
                <?php foreach ($sales_by_branch as $branch_id => $data): ?>
                    <div class="branch-card">
                        <div class="branch-header">
                            <h3>
                                <span>🏢</span>
                                <?php echo htmlspecialchars($data['branch']['branch_name']); ?>
                            </h3>
                            <span class="branch-code"><?php echo htmlspecialchars($data['branch']['branch_code']); ?></span>
                        </div>
                        
                        <div class="branch-stats">
                            <div class="branch-stat highlight">
                                <div class="value">₱<?php echo number_format($data['today_sales']['total'], 0); ?></div>
                                <div class="label">Today's Sales</div>
                            </div>
                            <div class="branch-stat">
                                <div class="value"><?php echo $data['today_sales']['transactions']; ?></div>
                                <div class="label">Today's Transactions</div>
                            </div>
                            <div class="branch-stat">
                                <div class="value">₱<?php echo number_format($data['month_sales']['total'], 0); ?></div>
                                <div class="label">Month's Sales</div>
                            </div>
                            <div class="branch-stat">
                                <div class="value"><?php echo $data['inventory']['inventory']; ?></div>
                                <div class="label">Inventory</div>
                            </div>
                            <div class="branch-stat <?php echo $data['low_stock'] > 0 ? 'danger' : ''; ?>">
                                <div class="value"><?php echo $data['low_stock']; ?></div>
                                <div class="label">Low Stock</div>
                            </div>
                            <div class="branch-stat <?php echo $data['pending_orders'] > 0 ? 'warning' : ''; ?>">
                                <div class="value"><?php echo $data['pending_orders']; ?></div>
                                <div class="label">Pending Orders</div>
                            </div>
                        </div>
                        
                        <div class="branch-actions">
                            <a href="branch_details.php?id=<?php echo $branch_id; ?>" class="btn-view">📊 Details</a>
                            <a href="branch_users.php?id=<?php echo $branch_id; ?>" class="btn-users">👥 Users</a>
                            <a href="branch_inventory.php?id=<?php echo $branch_id; ?>" class="btn-inventory">📦 Inventory</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>
