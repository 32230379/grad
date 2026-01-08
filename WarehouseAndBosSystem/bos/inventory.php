<?php
require_once '../config.php';
require_once '../functions.php';

requireLogin();
requireCashierOrManager();

$user = getUserInfo();
$branch_id = $user['branch_id'];

if (!$branch_id) {
    die("Error: User not assigned to a branch");
}

// Get branch info
$branch_query = mysqli_query($conn, "SELECT * FROM branches WHERE branch_id = $branch_id");
$branch = mysqli_fetch_assoc($branch_query);

if (!$branch) {
    die("Branch not found");
}

// Get inventory for this branch only
$inventory_query = mysqli_query($conn, "SELECT bi.*, p.product_name, p.product_code, p.unit
                                        FROM branch_inventory bi
                                        JOIN products p ON bi.product_id = p.product_id
                                        WHERE bi.branch_id = $branch_id
                                        ORDER BY p.product_name");

// Get inventory summary for this branch only
$summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
                                                    COUNT(DISTINCT product_id) as total_products,
                                                    SUM(quantity) as total_inventory,
                                                    SUM(on_shelf_quantity) as total_shelf,
                                                    SUM(quantity * cost_price) as total_cost,
                                                    SUM(on_shelf_quantity * selling_price) as shelf_value
                                                    FROM branch_inventory 
                                                    WHERE branch_id = $branch_id"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - <?php echo htmlspecialchars($branch['branch_name']); ?></title>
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
        
        .container { max-width: 1400px; margin: 0 auto; padding: 30px; }
        
        .header {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .header h1 { font-size: 32px; margin-bottom: 10px; }
        
        .stats-grid {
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
        .stat-card h3 { font-size: 28px; color: #f39c12; margin-bottom: 5px; }
        .stat-card p { color: #666; font-size: 14px; }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        .card h2 { color: #333; margin-bottom: 20px; border-bottom: 2px solid #f39c12; padding-bottom: 10px; }
        
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; position: sticky; top: 0; }
        tr:hover { background: #f8f9fa; }
        
        .low-stock { color: #e74c3c; font-weight: bold; }
        .good-stock { color: #27ae60; font-weight: bold; }
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #f39c12;
            box-shadow: 0 0 0 3px rgba(243, 156, 18, 0.1);
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">🏢 <?php echo htmlspecialchars($branch['branch_name']); ?> - Inventory</div>
        <a href="<?php echo isAdmin() ? '../admin/dashboard.php' : (isManager() ? '../dashboard.php' : 'index.php'); ?>">← Back to Dashboard</a>
    </nav>

    <div class="container">
        <div class="header">
            <h1>📦 <?php echo htmlspecialchars($branch['branch_name']); ?> - Inventory</h1>
            <p>View all inventory items for your branch</p>
        </div>

        <!-- Summary Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $summary['total_products'] ?? 0; ?></h3>
                <p>Total Products</p>
            </div>
            <div class="stat-card">
                <h3><?php echo number_format($summary['total_inventory'] ?? 0); ?></h3>
                <p>Total Inventory Units</p>
            </div>
            <div class="stat-card">
                <h3><?php echo number_format($summary['total_shelf'] ?? 0); ?></h3>
                <p>Total On Shelf</p>
            </div>
            <div class="stat-card">
                <h3>₱<?php echo number_format($summary['total_cost'] ?? 0, 2); ?></h3>
                <p>Inventory Cost Value</p>
            </div>
            <div class="stat-card">
                <h3>₱<?php echo number_format($summary['shelf_value'] ?? 0, 2); ?></h3>
                <p>Shelf Value</p>
            </div>
        </div>

        <!-- Inventory Table -->
        <div class="card">
            <h2>Inventory Items</h2>
            
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Search by product name or code..." onkeyup="filterTable()">
            </div>
            
            <div style="max-height: 600px; overflow-y: auto;">
                <table id="inventoryTable">
                    <thead>
                        <tr>
                            <th>Product Code</th>
                            <th>Product Name</th>
                            <th>Unit</th>
                            <th>Inventory</th>
                            <th>On Shelf</th>
                            <th>Cost Price</th>
                            <th>Selling Price</th>
                            <th>Location</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($inventory_query) > 0): ?>
                            <?php while ($item = mysqli_fetch_assoc($inventory_query)): ?>
                                <?php 
                                $shelf_qty = $item['on_shelf_quantity'];
                                $status_class = $shelf_qty < 5 ? 'low-stock' : 'good-stock';
                                $status_text = $shelf_qty < 5 ? '⚠️ Low' : '✅ Good';
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($item['product_code']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                    <td><?php echo htmlspecialchars($item['unit']); ?></td>
                                    <td><?php echo number_format($item['quantity']); ?></td>
                                    <td class="<?php echo $status_class; ?>"><?php echo number_format($shelf_qty); ?></td>
                                    <td>₱<?php echo number_format($item['cost_price'], 2); ?></td>
                                    <td>₱<?php echo number_format($item['selling_price'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($item['location']); ?></td>
                                    <td class="<?php echo $status_class; ?>"><?php echo $status_text; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align:center;color:#999;padding:40px;">
                                    No inventory items found for this branch
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function filterTable() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const table = document.getElementById('inventoryTable');
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

            for (let row of rows) {
                const code = row.cells[0].textContent.toLowerCase();
                const name = row.cells[1].textContent.toLowerCase();
                
                if (code.includes(searchTerm) || name.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        }
    </script>
</body>
</html>
