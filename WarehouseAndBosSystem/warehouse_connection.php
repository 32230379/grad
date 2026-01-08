<?php
/**
 * Warehouse Database Connection Helper
 * Connects to the warehouse database for order synchronization
 */

// Warehouse database configuration
define('WAREHOUSE_DB_HOST', 'localhost');
define('WAREHOUSE_DB_USER', 'root');
define('WAREHOUSE_DB_PASS', '');
define('WAREHOUSE_DB_NAME', 'warehouse');

/**
 * Get warehouse database connection
 * @return mysqli|null Connection object or null on failure
 */
function getWarehouseConnection() {
    static $warehouse_conn = null;
    
    if ($warehouse_conn === null) {
        $warehouse_conn = @mysqli_connect(
            WAREHOUSE_DB_HOST,
            WAREHOUSE_DB_USER,
            WAREHOUSE_DB_PASS,
            WAREHOUSE_DB_NAME
        );
        
        if (!$warehouse_conn) {
            error_log("Warehouse connection failed: " . mysqli_connect_error());
            return null;
        }
        
        mysqli_set_charset($warehouse_conn, 'utf8mb4');
    }
    
    return $warehouse_conn;
}

/**
 * Create picking order in warehouse from branch order
 * @param int $order_id Branch order ID
 * @param string $work_id Work ID (from order_number/barcode)
 * @param int $branch_id Branch ID
 * @param string $branch_name Branch name
 * @param array $items Array of items with product_id and quantity
 * @param object $branch_conn Branch database connection
 * @return array Result with success status and message
 */
function createWarehousePickingOrder($order_id, $work_id, $branch_id, $branch_name, $items, $branch_conn) {
    $warehouse_conn = getWarehouseConnection();
    
    if (!$warehouse_conn) {
        return [
            'success' => false,
            'message' => 'Failed to connect to warehouse database'
        ];
    }
    
    // Start transaction
    mysqli_begin_transaction($warehouse_conn);
    
    try {
        // Get branch name if not provided
        if (empty($branch_name)) {
            $branch_query = mysqli_query($branch_conn, "SELECT branch_name FROM branches WHERE branch_id = $branch_id");
            if ($branch_row = mysqli_fetch_assoc($branch_query)) {
                $branch_name = $branch_row['branch_name'];
            } else {
                $branch_name = "Branch #$branch_id";
            }
        }
        
        // Check if picking order already exists
        $check_query = "SELECT id FROM picking_orders WHERE work_id = '" . mysqli_real_escape_string($warehouse_conn, $work_id) . "'";
        $check_result = mysqli_query($warehouse_conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Order already exists, update it
            $update_query = "UPDATE picking_orders SET branch = '" . mysqli_real_escape_string($warehouse_conn, $branch_name) . "', status = 'pending', updated_at = NOW() WHERE work_id = '" . mysqli_real_escape_string($warehouse_conn, $work_id) . "'";
            mysqli_query($warehouse_conn, $update_query);
        } else {
            // Create new picking order
            $insert_query = "INSERT INTO picking_orders (work_id, branch, status, created_at, updated_at) 
                            VALUES ('" . mysqli_real_escape_string($warehouse_conn, $work_id) . "', 
                                    '" . mysqli_real_escape_string($warehouse_conn, $branch_name) . "', 
                                    'pending', NOW(), NOW())";
            
            if (!mysqli_query($warehouse_conn, $insert_query)) {
                throw new Exception("Failed to create picking order: " . mysqli_error($warehouse_conn));
            }
        }
        
        // Get product codes from branch database (product_code = item_barcode in warehouse)
        $product_ids = array_column($items, 'product_id');
        if (empty($product_ids)) {
            throw new Exception("No products found in order");
        }
        
        $product_ids_str = implode(',', array_map('intval', $product_ids));
        $products_query = "SELECT product_id, product_code, product_name FROM products WHERE product_id IN ($product_ids_str)";
        $products_result = mysqli_query($branch_conn, $products_query);
        
        $product_map = [];
        while ($product = mysqli_fetch_assoc($products_result)) {
            // Use product_code as the item_barcode (must match warehouse inventory.item_barcode)
            $product_map[$product['product_id']] = [
                'item_barcode' => $product['product_code'], // product_code = item_barcode
                'product_code' => $product['product_code'],
                'product_name' => $product['product_name']
            ];
        }
        
        // Delete existing items for this work_id (in case of update)
        mysqli_query($warehouse_conn, "DELETE FROM picking_order_items WHERE work_id = '" . mysqli_real_escape_string($warehouse_conn, $work_id) . "'");
        
        // Insert picking order items
        $items_inserted = 0;
        $items_by_zone = []; // Group items by zone for better organization
        
        foreach ($items as $item) {
            $product_id = intval($item['product_id']);
            $quantity = intval($item['quantity']);
            
            if (!isset($product_map[$product_id])) {
                continue; // Skip if product not found
            }
            
            // Use product_code as item_barcode (must match warehouse inventory.item_barcode)
            $item_barcode = $product_map[$product_id]['item_barcode'];
            
            // Find best location for this item in warehouse
            // PRIORITY ORDER:
            //   1. Locations with shelf_number <= 2 (low shelf) - EXCEPT 'rec'
            //   2. Other locations (shelf_number > 2) - EXCEPT 'rec'
            //   3. 'rec' location (last priority - only if no other locations available)
            // Extract shelf_number from location_code (format: rack-shelf)
            $location_query = "SELECT 
                                i.location_code, 
                                i.zone, 
                                i.quantity,
                                CASE 
                                    WHEN i.location_code = 'rec' THEN COALESCE(loc.shelf_number, 999)
                                    WHEN i.location_code REGEXP '^[0-9]+-[0-9]+$' THEN CAST(SUBSTRING_INDEX(i.location_code, '-', -1) AS UNSIGNED)
                                    ELSE COALESCE(loc.shelf_number, 999)
                                END as shelf_number
                              FROM inventory i
                              LEFT JOIN locations loc ON i.location_code = loc.location_code
                              WHERE i.item_barcode = '" . mysqli_real_escape_string($warehouse_conn, $item_barcode) . "' 
                              AND i.quantity > 0 
                              ORDER BY 
                                CASE 
                                    WHEN i.location_code = 'rec' THEN 2
                                    WHEN CASE 
                                        WHEN i.location_code = 'rec' THEN COALESCE(loc.shelf_number, 999)
                                        WHEN i.location_code REGEXP '^[0-9]+-[0-9]+$' THEN CAST(SUBSTRING_INDEX(i.location_code, '-', -1) AS UNSIGNED)
                                        ELSE COALESCE(loc.shelf_number, 999)
                                    END <= 2 THEN 0
                                    ELSE 1
                                END ASC,
                                CASE 
                                    WHEN i.location_code = 'rec' THEN COALESCE(loc.shelf_number, 999)
                                    WHEN i.location_code REGEXP '^[0-9]+-[0-9]+$' THEN CAST(SUBSTRING_INDEX(i.location_code, '-', -1) AS UNSIGNED)
                                    ELSE COALESCE(loc.shelf_number, 999)
                                END ASC,
                                i.quantity DESC 
                              LIMIT 1";
            
            $location_result = mysqli_query($warehouse_conn, $location_query);
            $location_code = null;
            $zone = null;
            
            if ($location_result && $location_row = mysqli_fetch_assoc($location_result)) {
                $location_code = $location_row['location_code'];
                $zone = $location_row['zone'] ?? 'UNKNOWN';
            }
            
            // Group by zone
            if (!isset($items_by_zone[$zone])) {
                $items_by_zone[$zone] = [];
            }
            
            $items_by_zone[$zone][] = [
                'item_barcode' => $item_barcode,
                'location_code' => $location_code,
                'quantity_required' => $quantity,
                'zone' => $zone
            ];
        }
        
        // Insert items grouped by zone
        $sequence = 1;
        foreach ($items_by_zone as $zone => $zone_items) {
            foreach ($zone_items as $zone_item) {
                $insert_item_query = "INSERT INTO picking_order_items 
                                     (work_id, item_barcode, location_code, quantity_required, status, sequence, created_at) 
                                     VALUES (
                                         '" . mysqli_real_escape_string($warehouse_conn, $work_id) . "',
                                         '" . mysqli_real_escape_string($warehouse_conn, $zone_item['item_barcode']) . "',
                                         " . ($zone_item['location_code'] ? "'" . mysqli_real_escape_string($warehouse_conn, $zone_item['location_code']) . "'" : "NULL") . ",
                                         " . intval($zone_item['quantity_required']) . ",
                                         'pending',
                                         $sequence,
                                         NOW()
                                     )";
                
                if (mysqli_query($warehouse_conn, $insert_item_query)) {
                    $items_inserted++;
                    $sequence++;
                } else {
                    error_log("Failed to insert picking order item: " . mysqli_error($warehouse_conn));
                }
            }
        }
        
        if ($items_inserted == 0) {
            throw new Exception("No items were inserted into picking order");
        }
        
        // Commit transaction
        mysqli_commit($warehouse_conn);
        
        return [
            'success' => true,
            'message' => "Picking order created successfully with $items_inserted items",
            'work_id' => $work_id,
            'items_count' => $items_inserted
        ];
        
    } catch (Exception $e) {
        mysqli_rollback($warehouse_conn);
        error_log("Warehouse order creation error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

/**
 * Update warehouse picking order status
 * @param string $work_id Work ID
 * @param string $status New status
 * @return bool Success status
 */
function updateWarehouseOrderStatus($work_id, $status) {
    $warehouse_conn = getWarehouseConnection();
    
    if (!$warehouse_conn) {
        return false;
    }
    
    $work_id = mysqli_real_escape_string($warehouse_conn, $work_id);
    $status = mysqli_real_escape_string($warehouse_conn, $status);
    
    $query = "UPDATE picking_orders SET status = '$status', updated_at = NOW() WHERE work_id = '$work_id'";
    return mysqli_query($warehouse_conn, $query);
}

/**
 * Get warehouse order status
 * @param string $work_id Work ID
 * @return array|null Order data or null
 */
function getWarehouseOrderStatus($work_id) {
    $warehouse_conn = getWarehouseConnection();
    
    if (!$warehouse_conn) {
        return null;
    }
    
    $work_id = mysqli_real_escape_string($warehouse_conn, $work_id);
    
    $query = "SELECT work_id, branch, status, created_at, updated_at,
              (SELECT COUNT(*) FROM picking_order_items WHERE work_id = po.work_id) as item_count,
              (SELECT COUNT(*) FROM picking_order_items WHERE work_id = po.work_id AND status = 'picked') as picked_count
              FROM picking_orders po
              WHERE work_id = '$work_id'";
    
    $result = mysqli_query($warehouse_conn, $query);
    
    if ($result && $row = mysqli_fetch_assoc($result)) {
        return $row;
    }
    
    return null;
}
?>

