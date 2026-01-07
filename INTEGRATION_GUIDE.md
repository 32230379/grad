# Branch-Warehouse Integration Guide

## Overview
This integration connects the Branch System (`branch_system` database) with the Warehouse System (`warehouse` database) to automatically sync orders from branches to the warehouse.

## How It Works

### 1. Order Creation Flow

**When a branch creates an order:**
1. Branch manager creates an order in `order_requests` table (branch_system database)
2. Order gets a unique `barcode`/`order_number` in format: `work1232` (work + number)
3. Order items are stored in `order_request_items` table
4. **Automatically**, the system:
   - Connects to warehouse database
   - Creates a `picking_order` with the same `work_id` (barcode)
   - Creates `picking_order_items` for each product
   - Maps branch `products.barcode` to warehouse `inventory.item_barcode`
   - Groups items by warehouse zones for efficient picking

### 2. Database Structure

#### Branch System (branch_system)
- **order_requests**: Main order table
  - `order_id`, `order_number`, `barcode` (work_id), `branch_id`, `status`
- **order_request_items**: Order line items
  - `item_id`, `order_id`, `product_id`, `quantity`
- **products**: Product master
  - `product_id`, `product_code`, `product_name`, `barcode` (maps to warehouse)

#### Warehouse System (warehouse)
- **picking_orders**: Picking orders (includes branch orders)
  - `work_id` (matches branch order barcode), `branch`, `status`
- **picking_order_items**: Items to pick
  - `work_id`, `item_barcode`, `quantity_required`, `location_code`

### 3. Product Mapping

**Critical:** Product codes must match item barcodes between systems:
- Branch: `products.product_code` → Warehouse: `inventory.item_barcode`
- **The product_code in branch system MUST match the item_barcode in warehouse system**
- **Action Required:** Ensure all products have matching product_code (branch) = item_barcode (warehouse)

### 4. Identifying Branch Orders

Branch orders can be identified by:
- Work ID format: `work1232` (no zone suffix like `-A`, `-B`)
- Warehouse internal orders: `workid-123-A` (with zone suffix)
- SQL check: `work_id LIKE 'work%' AND work_id NOT LIKE 'work%-%'`

## Files Created/Modified

### New Files
1. **WarehouseAndBosSystem/warehouse_connection.php**
   - Connects to warehouse database
   - Function: `createWarehousePickingOrder()` - Syncs branch order to warehouse
   - Function: `updateWarehouseOrderStatus()` - Updates order status
   - Function: `getWarehouseOrderStatus()` - Gets order status

2. **grad/branch_connection.php**
   - Connects to branch database (for warehouse system)
   - Function: `getBranchOrderDetails()` - Gets branch order info
   - Function: `getBranchOrderItems()` - Gets branch order items

3. **database_integration_sql.sql**
   - SQL script to ensure all tables exist
   - Adds missing columns if needed
   - Run this script to set up integration

### Modified Files
1. **WarehouseAndBosSystem/dashboard/order_request.php**
   - Added automatic warehouse sync after order creation
   - Shows sync status in success message

2. **grad/get_dashboard_stats.php**
   - Added `is_branch_order` flag to identify branch orders
   - Branch orders now appear in warehouse dashboard

3. **grad/warehouseM.php**
   - Shows "BRANCH" badge for branch orders in dashboard

## Setup Instructions

### Step 1: Run SQL Script
```sql
-- Run this script to ensure all tables are set up correctly
SOURCE database_integration_sql.sql;
```

Or execute the SQL file in your MySQL client.

### Step 2: Verify Product Code Mapping
```sql
-- Check if product codes match warehouse item barcodes
SELECT p.product_id, p.product_code, p.product_name,
       CASE WHEN i.item_barcode IS NOT NULL THEN 'MATCHED' ELSE 'NOT FOUND IN WAREHOUSE' END as status
FROM branch_system.products p
LEFT JOIN warehouse.inventory i ON p.product_code = i.item_barcode
WHERE p.is_active = 1;

-- Verify products exist in warehouse
SELECT DISTINCT item_barcode 
FROM warehouse.inventory 
WHERE item_barcode IN (SELECT product_code FROM branch_system.products WHERE is_active = 1);
```

### Step 3: Test Integration
1. Create an order in branch system (as branch manager)
2. Check warehouse dashboard - order should appear automatically
3. Verify order appears in `picking_orders` table in warehouse database

## Configuration

### Database Credentials
Both systems use the same MySQL credentials:
- Host: `localhost`
- User: `root`
- Password: `` (empty)
- Databases: `branch_system` and `warehouse`

To change credentials, edit:
- `WarehouseAndBosSystem/warehouse_connection.php` (lines 6-9)
- `grad/branch_connection.php` (lines 6-9)

## Troubleshooting

### Order Not Appearing in Warehouse
1. Check warehouse connection in `warehouse_connection.php`
2. Verify product barcodes match between systems
3. Check error logs: `error_log()` messages in PHP
4. Verify `picking_orders` table exists in warehouse database

### Products Not Mapping
1. Ensure `products.product_code` in branch matches `inventory.item_barcode` in warehouse
2. Check if products exist in warehouse inventory with matching item_barcode
3. Verify product_code format (no extra spaces, case-sensitive)
4. Run this query to check matches:
   ```sql
   SELECT p.product_code, i.item_barcode 
   FROM branch_system.products p
   LEFT JOIN warehouse.inventory i ON p.product_code = i.item_barcode
   WHERE p.is_active = 1 AND i.item_barcode IS NULL;
   ```

### Connection Errors
1. Verify both databases exist
2. Check MySQL user has access to both databases
3. Test connection manually:
   ```php
   $conn = mysqli_connect('localhost', 'root', '', 'warehouse');
   var_dump($conn);
   ```

## Status Mapping

| Branch Status | Warehouse Status |
|--------------|------------------|
| pending      | pending          |
| approved     | in_progress      |
| completed    | completed        |
| cancelled    | cancelled        |

## Future Enhancements

Possible improvements:
1. Real-time status updates from warehouse to branch
2. Order tracking page showing full order journey
3. Automatic notifications when order is ready
4. Order history and reporting
5. API endpoints for better integration

## Support

For issues or questions:
1. Check error logs in PHP error_log
2. Verify database connections
3. Ensure all SQL scripts have been run
4. Check product barcode mappings

