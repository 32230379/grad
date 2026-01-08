<?php
require_once '../config.php';
require_once '../functions.php';

requireLogin();

// Check if user is Top Admin
if (!isset($_SESSION['is_top_admin']) || !$_SESSION['is_top_admin']) {
    header('Location: ../login_branches.php');
    exit();
}

$branch_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($branch_id == 0) {
    header('Location: dashboard.php');
    exit();
}

// Get branch info
$branch_query = mysqli_query($conn, "SELECT * FROM branches WHERE branch_id = $branch_id");
$branch = mysqli_fetch_assoc($branch_query);

if (!$branch) {
    die("Branch not found");
}

$user = getUserInfo();
$today = date('Y-m-d');
$month_start = date('Y-m-01');

// Get detailed statistics
$today_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as transactions, COALESCE(SUM(total_amount), 0) as total 
                                                       FROM sales_transactions 
                                                       WHERE branch_id = $branch_id AND sale_date = '$today'"));

$month_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as transactions, COALESCE(SUM(total_amount), 0) as total 
                                                       FROM sales_transactions 
                                                       WHERE branch_id = $branch_id AND sale_date BETWEEN '$month_start' AND '$today'"));

// Get top products
$top_products = mysqli_query($conn, "SELECT p.product_name, p.product_code, SUM(si.quantity) as qty_sold, SUM(si.subtotal) as revenue
                                     FROM sales_items si
                                     JOIN products p ON si.product_id = p.product_id
                                     JOIN sales_transactions st ON si.transaction_id = st.transaction_id
                                     WHERE st.branch_id = $branch_id AND st.sale_date BETWEEN '$month_start' AND '$today'
                                     GROUP BY p.product_id
                                     ORDER BY qty_sold DESC
                                     LIMIT 10");

// Get recent transactions
$recent_sales = mysqli_query($conn, "SELECT st.*, u.full_name as cashier_name
                                     FROM sales_transactions st
                                     JOIN users u ON st.cashier_id = u.user_id
                                     WHERE st.branch_id = $branch_id
                                     ORDER BY st.created_at DESC
                                     LIMIT 10");

// Get low stock items
$low_stock = mysqli_query($conn, "SELECT p.product_name, p.product_code, bi.on_shelf_quantity, bi.quantity as inventory
                                  FROM branch_inventory bi
                                  JOIN products p ON bi.product_id = p.product_id
                                  WHERE bi.branch_id = $branch_id AND bi.on_shelf_quantity < 10
                                  ORDER BY bi.on_shelf_quantity ASC
                                  LIMIT 10");

// Get users count by role
$users_by_role = mysqli_query($conn, "SELECT role, COUNT(*) as count
                                      FROM users
                                      WHERE branch_id = $branch_id AND is_active = 1
                                      GROUP BY role");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($branch['branch_name']); ?> - Details</title>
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
        .navbar a { color: white; text-decoration: none; padding: 10px 20px; background: rgba(255,255,255,0.1); border-radius: 8px; }
        .navbar a:hover { background: rgba(255,255,255,0.2); }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 30px; }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .header h1 { font-size: 32px; margin-bottom: 10px; }
        .header p { opacity: 0.9; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        .stat-card .icon { font-size: 40px; margin-bottom: 15px; }
        .stat-card h3 { font-size: 28px; color: #667eea; margin-bottom: 5px; }
        .stat-card p { color: #666; font-size: 14px; }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        .card h2 { color: #333; margin-bottom: 20px; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; }
        tr:hover { background: #f8f9fa; }
        
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px; }
        
        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">🔝 Top Admin - Branch Details</div>
        <a href="dashboard.php">← Back to Dashboard</a>
    </nav>

    <div class="container">
        <div class="header">
            <h1>🏢 <?php echo htmlspecialchars($branch['branch_name']); ?></h1>
            <p><?php echo htmlspecialchars($branch['address']); ?>, <?php echo htmlspecialchars($branch['city']); ?></p>
            <p>📞 <?php echo htmlspecialchars($branch['phone']); ?> | 📧 <?php echo htmlspecialchars($branch['email']); ?></p>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">💰</div>
                <h3>₱<?php echo number_format($today_sales['total'], 2); ?></h3>
                <p>Today's Sales</p>
            </div>
            <div class="stat-card">
                <div class="icon">🧾</div>
                <h3><?php echo $today_sales['transactions']; ?></h3>
                <p>Today's Transactions</p>
            </div>
            <div class="stat-card">
                <div class="icon">📊</div>
                <h3>₱<?php echo number_format($month_sales['total'], 2); ?></h3>
                <p>This Month's Sales</p>
            </div>
            <div class="stat-card">
                <div class="icon">📈</div>
                <h3><?php echo $month_sales['transactions']; ?></h3>
                <p>Month's Transactions</p>
            </div>
        </div>

        <div class="grid-2">
            <!-- Top Products -->
            <div class="card">
                <h2>🏆 Top Selling Products (This Month)</h2>
                <?php if (mysqli_num_rows($top_products) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Qty Sold</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($product = mysqli_fetch_assoc($top_products)): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($product['product_name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($product['product_code']); ?></small>
                                    </td>
                                    <td><?php echo $product['qty_sold']; ?> units</td>
                                    <td>₱<?php echo number_format($product['revenue'], 2); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align:center;color:#999;padding:20px;">No sales this month</p>
                <?php endif; ?>
            </div>

            <!-- Low Stock -->
            <div class="card">
                <h2>⚠️ Low Stock Items</h2>
                <?php if (mysqli_num_rows($low_stock) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>On Shelf</th>
                                <th>Inventory</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($item = mysqli_fetch_assoc($low_stock)): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($item['product_name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($item['product_code']); ?></small>
                                    </td>
                                    <td><span style="color:#e74c3c;font-weight:bold;"><?php echo $item['on_shelf_quantity']; ?></span></td>
                                    <td><?php echo $item['inventory']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align:center;color:#27ae60;padding:20px;">✅ All items well stocked</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="card">
            <h2>🧾 Recent Transactions</h2>
            <?php if (mysqli_num_rows($recent_sales) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Transaction #</th>
                            <th>Date</th>
                            <th>Cashier</th>
                            <th>Amount</th>
                            <th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($sale = mysqli_fetch_assoc($recent_sales)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($sale['transaction_number']); ?></strong></td>
                                <td><?php echo date('M d, Y H:i', strtotime($sale['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                                <td>₱<?php echo number_format($sale['total_amount'], 2); ?></td>
                                <td><?php echo strtoupper($sale['payment_method']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align:center;color:#999;padding:20px;">No transactions yet</p>
            <?php endif; ?>
        </div>

        <!-- Users by Role -->
        <div class="card">
            <h2>👥 Users by Role</h2>
            <table>
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($role = mysqli_fetch_assoc($users_by_role)): ?>
                        <tr>
                            <td><strong><?php echo ucfirst($role['role']); ?></strong></td>
                            <td><?php echo $role['count']; ?> users</td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

