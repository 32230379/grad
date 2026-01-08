<?php
require_once 'config.php';
require_once 'functions.php';
require_once 'hall_functions.php';

requireLogin();
requireManager();

$user = getUserInfo();
$branch_id = $user['branch_id'];

$message = '';
$error = '';
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

// Get branch info
$branch_query = mysqli_query($conn, "SELECT * FROM branches WHERE branch_id = $branch_id");
$branch = mysqli_fetch_assoc($branch_query);

// Handle transfer
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['transfer'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    
    $result = transferToHall($conn, $branch_id, $product_id, $quantity, $user['user_id'], $notes);
    
    if ($result['success']) {
        $message = $result['message'];
    } else {
        $error = $result['message'];
    }
}

// Get products with low hall stock
$products_query = mysqli_query($conn, "SELECT 
                                        bi.*,
                                        p.product_name,
                                        p.product_code,
                                        p.unit,
                                        (bi.quantity + bi.on_hall_quantity) as total_qty
                                       FROM branch_inventory bi
                                       JOIN products p ON bi.product_id = p.product_id
                                       WHERE bi.branch_id = $branch_id
                                       AND p.is_active = TRUE
                                       ORDER BY bi.on_hall_quantity ASC, p.product_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer to Hall - Manager</title>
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
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .header h1 { font-size: 32px; margin-bottom: 10px; }
        
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        .card h2 { color: #333; margin-bottom: 20px; border-bottom: 2px solid #27ae60; padding-bottom: 10px; }
        
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; position: sticky; top: 0; }
        tr:hover { background: #f8f9fa; }
        
        .status-low { color: #e74c3c; font-weight: bold; }
        .status-ok { color: #27ae60; font-weight: bold; }
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            font-size: 13px;
        }
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover { background: #5568d3; }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #219a52; }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        .modal.show {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            width: 500px;
            max-width: 90%;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .modal-header h3 { color: #333; }
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }
        .form-group input:focus, .form-group textarea:focus {
            border-color: #27ae60;
            outline: none;
        }
        
        .stock-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .stock-info div {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">🏢 <?php echo htmlspecialchars($branch['branch_name']); ?> - Manager</div>
        <div>
            <a href="manager_hall_alerts.php" style="margin-right:10px;">🔔 Alerts</a>
            <a href="dashboard.php">← Dashboard</a>
        </div>
    </nav>

    <div class="container">
        <div class="header">
            <h1>📦 Transfer to Hall</h1>
            <p>Move products from Inventory to Hall (Sales Floor)</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success">✅ <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Products Table -->
        <div class="card">
            <h2>Products Inventory</h2>
            <div style="max-height: 600px; overflow-y: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Code</th>
                            <th>Unit</th>
                            <th>Inventory</th>
                            <th>Hall</th>
                            <th>Total</th>
                            <th>Hall Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($product = mysqli_fetch_assoc($products_query)): ?>
                            <?php
                            $hall_status = 'OK';
                            $status_class = 'status-ok';
                            if ($product['on_hall_quantity'] <= $product['hall_min_level']) {
                                $hall_status = 'CRITICAL';
                                $status_class = 'status-low';
                            } elseif ($product['on_hall_quantity'] <= $product['hall_reorder_level']) {
                                $hall_status = 'LOW';
                                $status_class = 'status-low';
                            }
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($product['product_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($product['product_code']); ?></td>
                                <td><?php echo htmlspecialchars($product['unit']); ?></td>
                                <td><?php echo number_format($product['quantity']); ?></td>
                                <td class="<?php echo $status_class; ?>"><?php echo number_format($product['on_hall_quantity']); ?></td>
                                <td><strong><?php echo number_format($product['total_qty']); ?></strong></td>
                                <td class="<?php echo $status_class; ?>"><?php echo $hall_status; ?></td>
                                <td>
                                    <?php if ($product['quantity'] > 0): ?>
                                        <button class="btn btn-success" onclick="showTransferModal(<?php echo $product['product_id']; ?>, '<?php echo addslashes($product['product_name']); ?>', <?php echo $product['quantity']; ?>, <?php echo $product['on_hall_quantity']; ?>)">
                                            📦 Transfer
                                        </button>
                                    <?php else: ?>
                                        <span style="color:#999;">No Stock</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Transfer Modal -->
    <div class="modal" id="transferModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📦 Transfer to Hall</h3>
                <button class="modal-close" onclick="hideTransferModal()">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="product_id" id="modal_product_id">
                
                <div class="stock-info">
                    <div>
                        <strong>Product:</strong>
                        <span id="modal_product_name"></span>
                    </div>
                    <div>
                        <strong>Available in Inventory:</strong>
                        <span id="modal_inventory_qty"></span> units
                    </div>
                    <div>
                        <strong>Current Hall Stock:</strong>
                        <span id="modal_hall_qty"></span> units
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Quantity to Transfer *</label>
                    <input type="number" name="quantity" min="1" required id="modal_quantity">
                </div>
                
                <div class="form-group">
                    <label>Notes (Optional)</label>
                    <textarea name="notes" rows="3" placeholder="Add any notes about this transfer..."></textarea>
                </div>
                
                <button type="submit" name="transfer" class="btn btn-success" style="width:100%;padding:15px;font-size:16px;">
                    ✓ Confirm Transfer
                </button>
            </form>
        </div>
    </div>

    <script>
        function showTransferModal(productId, productName, inventoryQty, hallQty) {
            document.getElementById('modal_product_id').value = productId;
            document.getElementById('modal_product_name').textContent = productName;
            document.getElementById('modal_inventory_qty').textContent = inventoryQty;
            document.getElementById('modal_hall_qty').textContent = hallQty;
            document.getElementById('modal_quantity').max = inventoryQty;
            document.getElementById('modal_quantity').value = Math.min(10, inventoryQty);
            document.getElementById('transferModal').classList.add('show');
        }
        
        function hideTransferModal() {
            document.getElementById('transferModal').classList.remove('show');
        }
    </script>
</body>
</html>

