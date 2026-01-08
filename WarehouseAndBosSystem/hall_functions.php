<?php
// Hall Stock Management Functions

/**
 * Get total quantity (Inventory + Hall) for a product in a branch
 */
function getTotalQuantity($conn, $branch_id, $product_id) {
    $query = "SELECT 
                COALESCE(SUM(quantity), 0) as inventory_qty,
                COALESCE(SUM(on_hall_quantity), 0) as hall_qty,
                COALESCE(SUM(quantity + on_hall_quantity), 0) as total_qty
              FROM branch_inventory 
              WHERE branch_id = ? AND product_id = ?";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $branch_id, $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    return $data;
}

/**
 * Check hall stock levels and send notifications to branch manager
 */
function checkHallStockLevels($conn, $branch_id = null) {
    $where_clause = $branch_id ? "AND bi.branch_id = $branch_id" : "";
    
    $query = "SELECT 
                bi.inventory_id,
                bi.branch_id,
                bi.product_id,
                p.product_name,
                p.product_code,
                bi.on_hall_quantity,
                bi.hall_min_level,
                bi.hall_reorder_level,
                bi.quantity as inventory_qty,
                b.branch_name
              FROM branch_inventory bi
              JOIN products p ON bi.product_id = p.product_id
              JOIN branches b ON bi.branch_id = b.branch_id
              WHERE bi.on_hall_quantity <= bi.hall_reorder_level
              AND p.is_active = TRUE
              $where_clause";
    
    $result = mysqli_query($conn, $query);
    $notifications_sent = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        $alert_type = $row['on_hall_quantity'] <= $row['hall_min_level'] ? 'hall_critical' : 'hall_low_stock';
        $priority = $row['on_hall_quantity'] <= $row['hall_min_level'] ? 'critical' : 'high';
        
        $title = $alert_type == 'hall_critical' ? 
                 "CRITICAL: Hall Stock Empty" : 
                 "LOW: Hall Stock Running Low";
        
        $message = "Product: {$row['product_name']} ({$row['product_code']})\n";
        $message .= "Branch: {$row['branch_name']}\n";
        $message .= "Current Hall Stock: {$row['on_hall_quantity']} units\n";
        $message .= "Minimum Level: {$row['hall_min_level']} units\n";
        $message .= "Available in Inventory: {$row['inventory_qty']} units\n\n";
        $message .= "ACTION REQUIRED: Transfer stock from Inventory to Hall";
        
        // Create alert for branch manager
        if (createHallAlert($conn, $row['branch_id'], $row['product_id'], $alert_type, $title, $message, $priority)) {
            $notifications_sent++;
        }
    }
    
    return $notifications_sent;
}

/**
 * Create hall stock alert for branch manager
 */
function createHallAlert($conn, $branch_id, $product_id, $alert_type, $title, $message, $priority = 'medium') {
    // Check if alert already exists (avoid duplicates within 1 hour)
    $check_query = "SELECT alert_id FROM hall_stock_alerts 
                   WHERE branch_id = ? AND product_id = ? AND alert_type = ? AND is_read = FALSE
                   AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)";
    
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, "iis", $branch_id, $product_id, $alert_type);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    // Only create alert if one doesn't already exist in the last hour
    if (mysqli_num_rows($check_result) == 0) {
        // Get current quantities
        $qty_query = "SELECT on_hall_quantity, quantity, hall_min_level, hall_reorder_level
                     FROM branch_inventory 
                     WHERE branch_id = ? AND product_id = ?
                     LIMIT 1";
        
        $qty_stmt = mysqli_prepare($conn, $qty_query);
        mysqli_stmt_bind_param($qty_stmt, "ii", $branch_id, $product_id);
        mysqli_stmt_execute($qty_stmt);
        $qty_result = mysqli_stmt_get_result($qty_stmt);
        $qty_data = mysqli_fetch_assoc($qty_result);
        mysqli_stmt_close($qty_stmt);
        
        if ($qty_data) {
            $insert_query = "INSERT INTO hall_stock_alerts 
                           (branch_id, product_id, alert_type, priority, title, message, 
                            current_hall_qty, current_inventory_qty, hall_min_level, hall_reorder_level) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = mysqli_prepare($conn, $insert_query);
            mysqli_stmt_bind_param($stmt, "iissssiii", 
                $branch_id, 
                $product_id, 
                $alert_type, 
                $priority, 
                $title, 
                $message,
                $qty_data['on_hall_quantity'],
                $qty_data['quantity'],
                $qty_data['hall_min_level'],
                $qty_data['hall_reorder_level']
            );
            
            $result = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            
            return $result;
        }
    }
    
    mysqli_stmt_close($check_stmt);
    return false;
}

/**
 * Transfer stock from Inventory to Hall
 */
function transferToHall($conn, $branch_id, $product_id, $quantity, $user_id, $notes = '') {
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Check if enough inventory
        $check_query = "SELECT inventory_id, quantity, on_hall_quantity 
                       FROM branch_inventory 
                       WHERE branch_id = ? AND product_id = ? 
                       LIMIT 1";
        
        $stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($stmt, "ii", $branch_id, $product_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $stock = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if (!$stock) {
            throw new Exception("Product not found in inventory");
        }
        
        if ($stock['quantity'] < $quantity) {
            throw new Exception("Insufficient inventory stock. Available: {$stock['quantity']}, Requested: $quantity");
        }
        
        // Update inventory: reduce inventory, increase hall
        $update_query = "UPDATE branch_inventory 
                        SET quantity = quantity - ?, 
                            on_hall_quantity = on_hall_quantity + ?
                        WHERE branch_id = ? AND product_id = ?";
        
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "iiii", $quantity, $quantity, $branch_id, $product_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to update inventory");
        }
        mysqli_stmt_close($stmt);
        
        // Record transfer in hall_transfers
        $transfer_query = "INSERT INTO hall_transfers 
                          (branch_id, product_id, quantity_transferred, from_location, to_location, transferred_by, notes)
                          VALUES (?, ?, ?, 'Inventory', 'Hall', ?, ?)";
        
        $stmt = mysqli_prepare($conn, $transfer_query);
        mysqli_stmt_bind_param($stmt, "iiiss", $branch_id, $product_id, $quantity, $user_id, $notes);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to record transfer");
        }
        mysqli_stmt_close($stmt);
        
        // Record in history
        $old_inventory = $stock['quantity'];
        $old_hall = $stock['on_hall_quantity'];
        $new_inventory = $old_inventory - $quantity;
        $new_hall = $old_hall + $quantity;
        
        $history_query = "INSERT INTO hall_stock_history 
                         (branch_id, product_id, action, quantity_change, old_hall_qty, new_hall_qty, 
                          old_inventory_qty, new_inventory_qty, performed_by, notes)
                         VALUES (?, ?, 'transfer_to_hall', ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($conn, $history_query);
        mysqli_stmt_bind_param($stmt, "iisiiiis", 
            $branch_id, $product_id, $quantity, 
            $old_hall, $new_hall, $old_inventory, $new_inventory, 
            $user_id, $notes
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        // Commit transaction
        mysqli_commit($conn);
        
        return [
            'success' => true,
            'message' => "Successfully transferred $quantity units to Hall",
            'new_inventory' => $new_inventory,
            'new_hall' => $new_hall
        ];
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

/**
 * Get hall alerts for a branch manager
 */
function getHallAlertsForManager($conn, $branch_id, $unread_only = false) {
    $where_clause = $unread_only ? "AND is_read = FALSE" : "";
    
    $query = "SELECT ha.*, p.product_name, p.product_code
              FROM hall_stock_alerts ha
              JOIN products p ON ha.product_id = p.product_id
              WHERE ha.branch_id = ? $where_clause
              ORDER BY ha.priority DESC, ha.created_at DESC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $branch_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $alerts = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $alerts[] = $row;
    }
    
    mysqli_stmt_close($stmt);
    return $alerts;
}

/**
 * Mark hall alert as read
 */
function markHallAlertAsRead($conn, $alert_id, $user_id) {
    $query = "UPDATE hall_stock_alerts 
              SET is_read = TRUE, acknowledged_by = ?, acknowledged_at = NOW() 
              WHERE alert_id = ?";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $alert_id);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    return $result;
}
?>

