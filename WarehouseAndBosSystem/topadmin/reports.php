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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Top Admin</title>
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
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        .header h1 { font-size: 32px; margin-bottom: 10px; }
        
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .report-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s;
        }
        .report-card:hover { transform: translateY(-5px); }
        
        .report-card .icon { font-size: 60px; margin-bottom: 20px; }
        .report-card h3 { color: #333; margin-bottom: 15px; font-size: 20px; }
        .report-card p { color: #666; font-size: 14px; margin-bottom: 20px; }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn:hover { background: #5568d3; }
        
        .coming-soon {
            background: #f8f9fa;
            color: #999;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">🔝 Top Admin</div>
        <div class="navbar-links">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="users.php">👥 Users</a>
            <a href="branches.php">🏢 Branches</a>
            <a href="reports.php" class="active">📈 Reports</a>
        </div>
        <a href="../logout.php" style="color:white;text-decoration:none;background:rgba(0,0,0,0.2);padding:10px 20px;border-radius:8px;">🚪 Logout</a>
    </nav>

    <div class="container">
        <div class="header">
            <h1>📈 Reports & Analytics</h1>
            <p>Comprehensive reports across all branches</p>
        </div>

        <div class="reports-grid">
            <div class="report-card">
                <div class="icon">💰</div>
                <h3>Sales Report</h3>
                <p>View sales performance by branch, period, and product</p>
                <a href="#" class="btn">View Report</a>
            </div>
            
            <div class="report-card">
                <div class="icon">📦</div>
                <h3>Inventory Report</h3>
                <p>Stock levels, movements, and valuation across branches</p>
                <a href="#" class="btn">View Report</a>
            </div>
            
            <div class="report-card">
                <div class="icon">👥</div>
                <h3>Users Activity</h3>
                <p>User login history and activity logs</p>
                <a href="#" class="btn">View Report</a>
            </div>
            
            <div class="report-card">
                <div class="icon">📊</div>
                <h3>Branch Comparison</h3>
                <p>Compare performance metrics across all branches</p>
                <a href="#" class="btn">View Report</a>
            </div>
            
            <div class="report-card">
                <div class="icon">🏆</div>
                <h3>Top Products</h3>
                <p>Best selling products by branch and overall</p>
                <a href="#" class="btn">View Report</a>
            </div>
            
            <div class="report-card">
                <div class="icon">⚠️</div>
                <h3>Alerts & Issues</h3>
                <p>Low stock alerts and system issues</p>
                <a href="#" class="btn">View Report</a>
            </div>
        </div>

        <div class="coming-soon">
            <h2 style="color:#667eea;margin-bottom:15px;">📊 Advanced Reports Coming Soon</h2>
            <p>Detailed analytics and custom report builder will be available in the next update</p>
        </div>
    </div>
</body>
</html>

