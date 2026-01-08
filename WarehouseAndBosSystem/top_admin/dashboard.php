<?php
require_once '../config.php';
require_once '../functions.php';

// Check if user is logged in and is top admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login_branch.php');
    exit();
}

if (!isset($_SESSION['is_top_admin']) || !$_SESSION['is_top_admin']) {
    if ($_SESSION['role'] !== 'top_admin') {
        header('Location: ../dashboard.php');
        exit();
    }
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

// Get sales summary for each branch (today)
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
    
    // Inventory count
    $inv_query = mysqli_query($conn, "SELECT COUNT(DISTINCT product_id) as products, 
                                             COALESCE(SUM(quantity), 0) as inventory,
                                             COALESCE(SUM(on_shelf_quantity), 0) as on_shelf
                                      FROM branch_inventory WHERE branch_id = $branch_id");
    $inventory = mysqli_fetch_assoc($inv_query);
    
    // Low stock count
    $low_stock_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM branch_inventory 
                                            WHERE branch_id = $branch_id AND on_shelf_quantity < 10");
    $low_stock = mysqli_fetch_assoc($low_stock_query);
    
    // Pending orders
    $orders_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM order_requests 
                                         WHERE branch_id = $branch_id AND status = 'pending'");
    $pending_orders = mysqli_fetch_assoc($orders_query);
    
    $sales_by_branch[$branch_id] = [
        'branch' => $branch,
        'today_transactions' => $today_sales['transactions'],
        'today_sales' => $today_sales['total'],
        'month_transactions' => $month_sales['transactions'],
        'month_sales' => $month_sales['total'],
        'products' => $inventory['products'],
        'inventory' => $inventory['inventory'],
        'on_shelf' => $inventory['on_shelf'],
        'low_stock' => $low_stock['count'],
        'pending_orders' => $pending_orders['count']
    ];
}

// Calculate totals
$total_today_sales = array_sum(array_column($sales_by_branch, 'today_sales'));
$total_month_sales = array_sum(array_column($sales_by_branch, 'month_sales'));
$total_today_transactions = array_sum(array_column($sales_by_branch, 'today_transactions'));
$total_products = array_sum(array_column($sales_by_branch, 'products'));
$total_low_stock = array_sum(array_column($sales_by_branch, 'low_stock'));
$total_pending_orders = array_sum(array_column($sales_by_branch, 'pending_orders'));

// Get all users count per branch
$users_by_branch = [];
$users_query = mysqli_query($conn, "SELECT branch_id, COUNT(*) as count FROM users WHERE branch_id IS NOT NULL GROUP BY branch_id");
while ($row = mysqli_fetch_assoc($users_query)) {
    $users_by_branch[$row['branch_id']] = $row['count'];
}

// Get recent transactions across all branches
$recent_transactions = mysqli_query($conn, "SELECT st.*, b.branch_name, u.full_name as cashier_name
                                            FROM sales_transactions st
                                            JOIN branches b ON st.branch_id = b.branch_id
                                            JOIN users u ON st.cashier_id = u.user_id
                                            ORDER BY st.created_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المدير العام - <?php echo SITE_NAME; ?></title>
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
            direction: rtl;
        }
        
        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .navbar {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .navbar-brand h1 {
            font-size: 24px;
            background: linear-gradient(135deg, #ffd700, #ff8c00);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .navbar-menu {
            display: flex;
            gap: 10px;
        }
        
        .navbar-menu a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s;
            background: rgba(255,255,255,0.1);
        }
        
        .navbar-menu a:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .navbar-menu a.active {
            background: linear-gradient(135deg, #ffd700, #ff8c00);
            color: #1a1a2e;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-info .badge {
            background: linear-gradient(135deg, #ffd700, #ff8c00);
            color: #1a1a2e;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 12px;
        }
        
        .btn-logout {
            background: #e74c3c;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-logout:hover {
            background: #c0392b;
        }
        
        .header {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        
        .header h1 {
            font-size: 36px;
            margin-bottom: 10px;
            position: relative;
        }
        
        .header p {
            font-size: 16px;
            opacity: 0.9;
            position: relative;
        }
        
        /* Total Stats Cards */
        .total-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .total-stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .total-stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
        }
        
        .total-stat-card.gold::before { background: linear-gradient(135deg, #ffd700, #ff8c00); }
        .total-stat-card.green::before { background: linear-gradient(135deg, #2ecc71, #27ae60); }
        .total-stat-card.blue::before { background: linear-gradient(135deg, #3498db, #2980b9); }
        .total-stat-card.red::before { background: linear-gradient(135deg, #e74c3c, #c0392b); }
        .total-stat-card.purple::before { background: linear-gradient(135deg, #9b59b6, #8e44ad); }
        
        .total-stat-card h3 {
            font-size: 32px;
            margin-bottom: 5px;
            color: #1a1a2e;
        }
        
        .total-stat-card p {
            color: #666;
            font-size: 14px;
        }
        
        .total-stat-card .icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        
        /* Branch Cards */
        .branches-section h2 {
            font-size: 24px;
            margin-bottom: 20px;
            color: #1a1a2e;
        }
        
        .branches-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .branch-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .branch-card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .branch-card-header h3 {
            font-size: 20px;
        }
        
        .branch-card-header .branch-code {
            background: rgba(255,255,255,0.2);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        
        .branch-card-body {
            padding: 20px;
        }
        
        .branch-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .branch-stat {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }
        
        .branch-stat h4 {
            font-size: 22px;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .branch-stat p {
            font-size: 12px;
            color: #666;
        }
        
        .branch-stat.warning h4 { color: #f39c12; }
        .branch-stat.danger h4 { color: #e74c3c; }
        .branch-stat.success h4 { color: #2ecc71; }
        
        .branch-card-footer {
            border-top: 1px solid #eee;
            padding: 15px 20px;
            display: flex;
            gap: 10px;
        }
        
        .branch-card-footer a {
            flex: 1;
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            color: #667eea;
            text-decoration: none;
            border-radius: 8px;
            font-size: 13px;
            transition: all 0.3s;
        }
        
        .branch-card-footer a:hover {
            background: #667eea;
            color: white;
        }
        
        /* Recent Transactions */
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .card h2 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #1a1a2e;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table thead {
            background: #f8f9fa;
        }
        
        table th, table td {
            padding: 12px 15px;
            text-align: right;
            border-bottom: 1px solid #eee;
        }
        
        table th {
            font-weight: 600;
            color: #1a1a2e;
        }
        
        table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-branch {
            background: #e8f4fd;
            color: #1a73e8;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Navigation -->
        <nav class="navbar">
            <div class="navbar-brand">
                <span style="font-size: 32px;">🔝</span>
                <h1>Top Admin Panel</h1>
            </div>
            
            <div class="navbar-menu">
                <a href="dashboard.php" class="active">📊 لوحة التحكم</a>
                <a href="users.php">👥 المستخدمين</a>
                <a href="branches.php">🏢 الفروع</a>
                <a href="reports.php">📈 التقارير</a>
            </div>
            
            <div class="user-info">
                <span><?php echo htmlspecialchars($user['full_name']); ?></span>
                <span class="badge">TOP ADMIN</span>
                <a href="../logout.php" class="btn-logout">🚪 خروج</a>
            </div>
        </nav>
        
        <!-- Header -->
        <div class="header">
            <h1>🏢 لوحة تحكم المدير العام</h1>
            <p>مرحباً بك! هنا يمكنك متابعة جميع الفروع والمبيعات والمخزون</p>
        </div>
        
        <!-- Total Stats -->
        <div class="total-stats">
            <div class="total-stat-card gold">
                <div class="icon">💰</div>
                <h3>₱<?php echo number_format($total_today_sales, 0); ?></h3>
                <p>مبيعات اليوم (كل الفروع)</p>
            </div>
            
            <div class="total-stat-card green">
                <h3>₱<?php echo number_format($total_month_sales, 0); ?></h3>
                <p>مبيعات الشهر</p>
            </div>
            
            <div class="total-stat-card blue">
                <h3><?php echo $total_today_transactions; ?></h3>
                <p>معاملات اليوم</p>
            </div>
            
            <div class="total-stat-card purple">
                <h3><?php echo count($branches); ?></h3>
                <p>عدد الفروع</p>
            </div>
            
            <div class="total-stat-card red">
                <h3><?php echo $total_low_stock; ?></h3>
                <p>منتجات بحاجة لتعبئة</p>
            </div>
            
            <div class="total-stat-card gold">
                <h3><?php echo $total_pending_orders; ?></h3>
                <p>طلبات معلقة</p>
            </div>
        </div>
        
        <!-- Branches -->
        <div class="branches-section">
            <h2>📊 أداء الفروع</h2>
            
            <div class="branches-grid">
                <?php foreach ($sales_by_branch as $branch_data): ?>
                    <div class="branch-card">
                        <div class="branch-card-header">
                            <h3>🏢 <?php echo htmlspecialchars($branch_data['branch']['branch_name']); ?></h3>
                            <span class="branch-code"><?php echo $branch_data['branch']['branch_code']; ?></span>
                        </div>
                        
                        <div class="branch-card-body">
                            <div class="branch-stats">
                                <div class="branch-stat success">
                                    <h4>₱<?php echo number_format($branch_data['today_sales'], 0); ?></h4>
                                    <p>مبيعات اليوم</p>
                                </div>
                                
                                <div class="branch-stat">
                                    <h4><?php echo $branch_data['today_transactions']; ?></h4>
                                    <p>معاملات اليوم</p>
                                </div>
                                
                                <div class="branch-stat">
                                    <h4><?php echo $branch_data['on_shelf']; ?></h4>
                                    <p>منتجات على الرف</p>
                                </div>
                                
                                <div class="branch-stat <?php echo $branch_data['low_stock'] > 5 ? 'danger' : ($branch_data['low_stock'] > 0 ? 'warning' : ''); ?>">
                                    <h4><?php echo $branch_data['low_stock']; ?></h4>
                                    <p>نقص في المخزون</p>
                                </div>
                                
                                <div class="branch-stat">
                                    <h4><?php echo $users_by_branch[$branch_data['branch']['branch_id']] ?? 0; ?></h4>
                                    <p>موظفين</p>
                                </div>
                                
                                <div class="branch-stat <?php echo $branch_data['pending_orders'] > 0 ? 'warning' : ''; ?>">
                                    <h4><?php echo $branch_data['pending_orders']; ?></h4>
                                    <p>طلبات معلقة</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="branch-card-footer">
                            <a href="branch_details.php?id=<?php echo $branch_data['branch']['branch_id']; ?>">📋 التفاصيل</a>
                            <a href="branch_inventory.php?id=<?php echo $branch_data['branch']['branch_id']; ?>">📦 المخزون</a>
                            <a href="branch_sales.php?id=<?php echo $branch_data['branch']['branch_id']; ?>">💰 المبيعات</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Recent Transactions -->
        <div class="card">
            <h2>🕐 آخر المعاملات (جميع الفروع)</h2>
            
            <?php if (mysqli_num_rows($recent_transactions) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>رقم المعاملة</th>
                            <th>الفرع</th>
                            <th>الكاشير</th>
                            <th>المبلغ</th>
                            <th>طريقة الدفع</th>
                            <th>التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($txn = mysqli_fetch_assoc($recent_transactions)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($txn['transaction_number']); ?></strong></td>
                                <td><span class="badge badge-branch"><?php echo htmlspecialchars($txn['branch_name']); ?></span></td>
                                <td><?php echo htmlspecialchars($txn['cashier_name']); ?></td>
                                <td>₱<?php echo number_format($txn['total_amount'], 2); ?></td>
                                <td><?php echo strtoupper($txn['payment_method']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($txn['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p>لا توجد معاملات حتى الآن</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

