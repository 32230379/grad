<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'hall_functions.php';

requireLogin();
requireManager();

$user = getUserInfo();
$branch_id = $user['branch_id'];

// Get branch info
$branch_query = mysqli_query($conn, "SELECT * FROM branches WHERE branch_id = $branch_id");
$branch = mysqli_fetch_assoc($branch_query);

// Check for new alerts
checkHallStockLevels($conn, $branch_id);

// Get all alerts
$alerts = getHallAlertsForManager($conn, $branch_id);

// Handle mark as read
if (isset($_POST['mark_read'])) {
    $alert_id = intval($_POST['alert_id']);
    markHallAlertAsRead($conn, $alert_id, $user['user_id']);
    header("Location: manager_hall_alerts.php");
    exit();
}

// Get unread count
$unread_count = 0;
foreach ($alerts as $alert) {
    if (!$alert['is_read']) $unread_count++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hall Stock Alerts - Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background: #f0f2f5; }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar-brand { font-size: 20px; font-weight: bold; }
        .navbar a { color: white; text-decoration: none; padding: 10px 20px; background: rgba(255,255,255,0.1); border-radius: 8px; }
        .navbar a:hover { background: rgba(255,255,255,0.2); }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 30px; }
        
        .header {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .header h1 { font-size: 32px; margin-bottom: 10px; }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        .stat-card h3 { font-size: 36px; color: #e74c3c; margin-bottom: 5px; }
        .stat-card p { color: #666; font-size: 14px; }
        
        .alert-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            border-left: 5px solid #f39c12;
        }
        
        .alert-card.critical { border-left-color: #e74c3c; }
        .alert-card.high { border-left-color: #f39c12; }
        .alert-card.read { opacity: 0.6; background: #f8f9fa; }
        
        .alert-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .alert-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
        }
        
        .alert-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-critical { background: #e74c3c; color: white; }
        .badge-high { background: #f39c12; color: white; }
        .badge-medium { background: #3498db; color: white; }
        
        .alert-body {
            color: #666;
            line-height: 1.6;
            white-space: pre-line;
        }
        
        .alert-footer {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .alert-time {
            font-size: 12px;
            color: #999;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover { background: #5568d3; }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #219a52; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        
        .no-alerts {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 15px;
            color: #999;
        }
        .no-alerts .icon { font-size: 80px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">🏢 <?php echo htmlspecialchars($branch['branch_name']); ?> - Manager</div>
        <a href="dashboard.php">← Back to Dashboard</a>
    </nav>

    <div class="container">
        <div class="header">
            <h1>🔔 Hall Stock Alerts</h1>
            <p>Monitor and manage hall stock levels</p>
        </div>

        <!-- Statistics -->
        <div class="stats">
            <div class="stat-card">
                <h3><?php echo count($alerts); ?></h3>
                <p>Total Alerts</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $unread_count; ?></h3>
                <p>Unread Alerts</p>
            </div>
            <div class="stat-card">
                <h3><?php 
                    $critical_count = 0;
                    foreach ($alerts as $a) {
                        if ($a['priority'] == 'critical') $critical_count++;
                    }
                    echo $critical_count;
                ?></h3>
                <p>Critical Alerts</p>
            </div>
        </div>

        <!-- Alerts List -->
        <?php if (count($alerts) > 0): ?>
            <?php foreach ($alerts as $alert): ?>
                <div class="alert-card <?php echo $alert['priority']; ?> <?php echo $alert['is_read'] ? 'read' : ''; ?>">
                    <div class="alert-header">
                        <div class="alert-title">
                            <?php echo $alert['is_read'] ? '✓ ' : '🔔 '; ?>
                            <?php echo htmlspecialchars($alert['title']); ?>
                        </div>
                        <span class="alert-badge badge-<?php echo $alert['priority']; ?>">
                            <?php echo strtoupper($alert['priority']); ?>
                        </span>
                    </div>
                    
                    <div class="alert-body">
                        <?php echo htmlspecialchars($alert['message']); ?>
                    </div>
                    
                    <div class="alert-footer">
                        <span class="alert-time">
                            📅 <?php echo date('M d, Y H:i', strtotime($alert['created_at'])); ?>
                        </span>
                        
                        <div>
                            <a href="hall_transfer.php?product_id=<?php echo $alert['product_id']; ?>" class="btn btn-success">
                                📦 Transfer to Hall
                            </a>
                            
                            <?php if (!$alert['is_read']): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="alert_id" value="<?php echo $alert['alert_id']; ?>">
                                    <button type="submit" name="mark_read" class="btn btn-secondary">
                                        ✓ Mark as Read
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-alerts">
                <div class="icon">✅</div>
                <h2 style="color:#27ae60;margin-bottom:10px;">All Good!</h2>
                <p>No hall stock alerts at the moment</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

