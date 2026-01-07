# Post to Branch System - Complete Guide

## Overview
This system allows warehouse managers to post completed work orders to branches, making them available for receiving at the branch level.

## Features

### 1. Warehouse Manager Side
- **Post Button**: Appears on completed work orders in `transfer_orders.php`
- **Status Update**: Changes work order status to `posted_to_branch`
- **Branch Linking**: Links work order to specific branch in branch system
- **Status Display**: Shows "Posted to Branch: [Branch Name]" in warehouse manager dashboard

### 2. Branch Side
- **Receiver Dashboard**: Shows posted orders in "Ready for Receiving" section
- **Branch Manager**: Can view posted orders in order history
- **Branch Admin**: Can view posted orders in order history
- **Status Badge**: Posted orders show "Ready for Receiving" status

## Files Created/Modified

### New Files
1. **`grad/post_to_branch.php`**
   - Handles posting work orders to branches
   - Updates warehouse database
   - Creates/updates orders in branch system
   - Returns JSON response

2. **`grad/update_posting_system.sql`**
   - Database migration script
   - Adds `posted_to_branch` status
   - Adds `posted_at` timestamp
   - Adds `posted_to_branch_id` for linking

### Modified Files
1. **`grad/transfer_orders.php`**
   - Added "Post to Branch" button for completed orders
   - Added JavaScript function `postToBranch()`
   - Shows posted status with branch name

2. **`WarehouseAndBosSystem/receiver/dashboard.php`**
   - Updated to show `posted_to_branch` orders
   - Changed section title to "Ready for Receiving"
   - Shows warehouse badge for posted orders

3. **`grad/get_dashboard_stats.php`**
   - Added `posted_to_branch` count to stats
   - Includes posted orders in recent orders query

4. **`grad/warehouseM.php`**
   - Updated to show posted status with branch name
   - Displays "Posted to Branch: [Branch Name]"

## Database Changes

### Warehouse Database (`warehouse`)
```sql
-- Add new status
ALTER TABLE picking_orders 
MODIFY COLUMN status ENUM('pending','in_progress','completed','cancelled','posted_to_branch');

-- Add posted timestamp
ALTER TABLE picking_orders 
ADD COLUMN posted_at DATETIME NULL AFTER updated_at;

-- Add branch ID link
ALTER TABLE picking_orders 
ADD COLUMN posted_to_branch_id INT NULL AFTER branch;
```

### Branch Database (`branch_system`)
```sql
-- Update order_requests status to include posted_to_branch
-- (Handled automatically by post_to_branch.php)
```

## Workflow

### Step 1: Warehouse Manager Posts Order
1. Manager goes to `transfer_orders.php`
2. Finds a completed work order
3. Clicks "📤 Post to Branch" button
4. System:
   - Updates status to `posted_to_branch`
   - Records `posted_at` timestamp
   - Links to branch via `posted_to_branch_id`
   - Creates/updates order in branch system

### Step 2: Order Appears in Branch
1. Order appears in branch `order_requests` table
2. Status is set to `posted_to_branch`
3. Branch ID matches the posted branch

### Step 3: Branch Receivers See Order
1. Receiver logs into branch system
2. Goes to receiver dashboard
3. Sees order in "Ready for Receiving" section
4. Order shows:
   - Work ID/Order Number
   - "📤 Warehouse" badge
   - "Ready for Receiving" status
   - Receive button

### Step 4: Receiver Processes Order
1. Clicks "📥 Receive" button
2. Goes to `receive_order.php`
3. Processes the order normally
4. Order status changes from `posted_to_branch` to `received`

## Setup Instructions

### Step 1: Run Database Migration
```sql
-- Execute the SQL script
SOURCE grad/update_posting_system.sql;
```

Or import `grad/update_posting_system.sql` in phpMyAdmin.

### Step 2: Verify Files
- ✅ `grad/post_to_branch.php` exists
- ✅ `grad/transfer_orders.php` has Post button
- ✅ `WarehouseAndBosSystem/receiver/dashboard.php` updated

### Step 3: Test the System
1. Complete a work order in warehouse
2. Click "Post to Branch" button
3. Check branch receiver dashboard
4. Verify order appears in "Ready for Receiving"

## API Endpoint

### POST `/grad/post_to_branch.php`

**Request:**
```javascript
POST /grad/post_to_branch.php
Content-Type: application/x-www-form-urlencoded

work_id=work123
```

**Response (Success):**
```json
{
  "success": true,
  "message": "Work order posted successfully to branch: Hasbaya",
  "work_id": "work123",
  "branch_id": 1,
  "branch_name": "Hasbaya"
}
```

**Response (Error):**
```json
{
  "success": false,
  "message": "Error message here"
}
```

## Status Flow

```
pending → in_progress → completed → posted_to_branch → (branch receives) → received
```

## Permissions

- **Warehouse Manager**: Can post orders to branches
- **Branch Receiver**: Can see and receive posted orders
- **Branch Manager**: Can view posted orders in history
- **Branch Admin**: Can view posted orders in history

## Troubleshooting

### Order Not Appearing in Branch
1. Check branch name matches exactly in both systems
2. Verify branch exists in `branch_system.branches` table
3. Check `posted_to_branch_id` is set correctly
4. Verify order status is `posted_to_branch`

### Post Button Not Showing
1. Ensure work order status is `completed`
2. Check JavaScript console for errors
3. Verify `post_to_branch.php` is accessible

### Status Not Updating
1. Check database migration was run
2. Verify `posted_to_branch` is in status enum
3. Check for JavaScript errors in browser console

## Notes

- Posted orders are linked by `work_id` (barcode) between systems
- Branch receivers see orders filtered by their `branch_id`
- Warehouse manager sees all posted orders with branch names
- Posted orders maintain link to original warehouse work order

