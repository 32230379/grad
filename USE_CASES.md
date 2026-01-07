# Use Case Tables — Branch ↔ Warehouse System

This document lists the use case tables UC-001 through UC-030 for the project.

---

## Table 1 - Login Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-001 |
| Use Case Name | Login to System |
| Actor | All Users (Admin, Manager, Cashier, Picker, Receiver, Loader, QC) |
| Preconditions | User has valid account credentials |
| Main Flow | 1. User navigates to login page  
2. User selects role (if applicable)  
3. User enters username and password  
4. System validates credentials  
5. System creates session  
6. System redirects to role-specific dashboard |
| Alternative Flow | 3a. Invalid credentials: System displays error message, return to step 2  
4a. Account inactive: System displays error, login denied |
| Postconditions | User is logged in and redirected to appropriate dashboard |
| Related Files | `grad/login.php`, `WarehouseAndBosSystem/login_new.php` |

---

## Table 2 - Create Branch Order Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-002 |
| Use Case Name | Create Order from Branch |
| Actor | Branch Manager |
| Preconditions | User is logged in as Branch Manager, products exist in system |
| Main Flow | 1. Manager navigates to order creation page  
2. Manager selects products and quantities  
3. Manager submits order  
4. System generates work_id (format: work1232)  
5. System saves order to `order_requests` table  
6. System automatically syncs to warehouse  
7. System displays success message |
| Alternative Flow | 2a. Product out of stock: System displays warning, manager can proceed or cancel  
6a. Sync fails: Order saved in branch, error logged, admin notified |
| Postconditions | Order created in `branch_system`, `picking_order` created in warehouse |
| Related Files | `WarehouseAndBosSystem/dashboard/order_request.php` |

---

## Table 3 - Sync Order to Warehouse Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-003 |
| Use Case Name | Automatic Order Synchronization |
| Actor | System (Automatic) |
| Preconditions | Branch order created successfully |
| Main Flow | 1. System detects new branch order  
2. System connects to warehouse database  
3. System maps `product_code` to `item_barcode`  
4. System creates `picking_order` with `work_id`  
5. System creates `picking_order_items` for each product  
6. System groups items by warehouse zones  
7. System updates order status |
| Alternative Flow | 3a. Product code mismatch: Item logged as unmapped, order continues with available items  
5a. Item not in warehouse inventory: Item skipped, logged for review |
| Postconditions | Picking order created in warehouse, items ready for picking |
| Related Files | `WarehouseAndBosSystem/warehouse_connection.php` |

---

## Table 4 - Picking Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-004 |
| Use Case Name | Pick Items from Inventory |
| Actor | Picker |
| Preconditions | Picker logged in, picking order exists, items available in inventory |
| Main Flow | 1. Picker views available picking orders  
2. Picker selects `work_id`  
3. System displays items with locations  
4. Picker scans item barcode  
5. System validates barcode matches order  
6. Picker enters quantity picked  
7. System updates `picking_order_items` status  
8. System updates inventory quantity  
9. System logs picking activity  
10. Repeat for all items |
| Alternative Flow | 4a. Wrong barcode: System displays error, picker re-scans  
6a. Quantity exceeds available: System warns, picker adjusts quantity  
9a. All items picked: System marks order as ready for QC |
| Postconditions | Items picked, inventory updated, picking log created |
| Related Files | `grad/pick.php`, `grad/process_picking_item.php` |

---

## Table 5 - Receiving Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-005 |
| Use Case Name | Receive Items from Supplier |
| Actor | Receiver |
| Preconditions | Receiver logged in, purchase order exists |
| Main Flow | 1. Receiver views pending receiving notes  
2. Receiver selects receiving note  
3. Receiver scans item barcode  
4. System validates item against purchase order  
5. Receiver enters quantity received  
6. Receiver enters expiry date (if applicable)  
7. System creates receiving record  
8. System assigns `plate_id`  
9. System updates receiving note status |
| Alternative Flow | 3a. Item not in purchase order: System displays warning, receiver can add or skip  
5a. Quantity mismatch: System flags discrepancy, receiver confirms |
| Postconditions | Items received, ready for putaway |
| Related Files | `grad/receiving.php`, `grad/save_receiving.php` |

---

## Table 6 - Putaway Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-006 |
| Use Case Name | Put Away Received Items |
| Actor | Putaway Staff |
| Preconditions | Items received, putaway staff logged in |
| Main Flow | 1. Putaway staff views received items  
2. Staff selects `plate_id`  
3. System displays items on plate  
4. Staff scans item barcode  
5. Staff scans or enters target location code  
6. System validates location exists  
7. Staff enters quantity to put away  
8. System creates putaway record  
9. System updates inventory at target location  
10. System updates receiving status to 'stored' |
| Alternative Flow | 5a. Invalid location: System displays error, staff re-enters  
7a. Location full: System suggests alternative location |
| Postconditions | Items stored in inventory, location updated |
| Related Files | `grad/putaway.php`, `grad/saveItem.php` |

---

## Table 7 - Quality Control Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-007 |
| Use Case Name | Quality Control Check |
| Actor | Quantity Controller (QC) |
| Preconditions | Items picked, QC staff logged in |
| Main Flow | 1. QC views orders ready for QC  
2. QC selects `work_id`  
3. System displays picked items  
4. QC verifies each item  
5. QC scans item barcode  
6. QC verifies quantity matches  
7. QC marks item as verified  
8. System updates QC status  
9. Repeat for all items  
10. System marks order as QC complete |
| Alternative Flow | 6a. Quantity mismatch: QC enters actual quantity, system flags discrepancy  
7a. Item damaged: QC marks as damaged, system creates replacement order |
| Postconditions | Order verified, ready for loading |
| Related Files | `grad/qc_check.php`, `grad/view_qc_details.php` |

---

## Table 8 - Loading Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-008 |
| Use Case Name | Load Items for Shipment |
| Actor | Loader |
| Preconditions | Order QC complete, loader logged in |
| Main Flow | 1. Loader views orders ready for loading  
2. Loader selects `work_id`  
3. System displays verified items  
4. Loader scans `plate_id`  
5. System validates plate matches order  
6. Loader confirms loading  
7. System updates order status to 'loaded'  
8. System marks order as ready for posting |
| Alternative Flow | 5a. Wrong plate: System displays error, loader scans correct plate |
| Postconditions | Order loaded, ready to post to branch |
| Related Files | `grad/loader.php`, `grad/confirm_loading.php` |

---

## Table 9 - Post to Branch Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-009 |
| Use Case Name | Post Completed Order to Branch |
| Actor | Warehouse Manager |
| Preconditions | Order completed and loaded, manager logged in |
| Main Flow | 1. Manager views completed orders  
2. Manager selects order to post  
3. Manager clicks "Post to Branch" button  
4. System connects to branch database  
5. System updates `picking_order` status to 'posted_to_branch'  
6. System updates branch `order_requests` status  
7. System sets `posted_at` timestamp  
8. System displays success message |
| Alternative Flow | 4a. Connection fails: System displays error, manager retries  
6a. Branch order not found: System logs error, admin notified |
| Postconditions | Order posted to branch, branch can receive order |
| Related Files | `grad/post_to_branch.php`, `grad/transfer_orders.php` |

---

## Table 10 - View Dashboard Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-010 |
| Use Case Name | View Warehouse Dashboard |
| Actor | Warehouse Manager |
| Preconditions | Manager logged in |
| Main Flow | 1. Manager navigates to dashboard  
2. System displays order statistics  
3. System displays pending orders  
4. System displays branch orders with BRANCH badge  
5. System displays order status breakdown  
6. Manager can filter by status or branch |
| Alternative Flow | 2a. No orders: System displays "No orders" message |
| Postconditions | Manager views current warehouse status |
| Related Files | `grad/warehouseM.php`, `grad/get_dashboard_stats.php` |

---

## Table 11 - Search Item Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-011 |
| Use Case Name | Search Inventory Item |
| Actor | All Users, Warehouse Manager |
| Preconditions | User logged in |
| Main Flow | 1. User navigates to inventory search  
2. User enters barcode or item name  
3. System searches `inventory` table  
4. System displays matching items with locations  
5. System displays available quantities  
6. User can view item details |
| Alternative Flow | 2a. No results: System displays "Item not found"  
4a. Multiple locations: System displays all locations with quantities |
| Postconditions | User views item information |
| Related Files | `grad/get_item.php`, `grad/inv.php` |

---

## Table 12 - Manage Suppliers Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-012 |
| Use Case Name | Manage Suppliers |
| Actor | Warehouse Manager, Admin |
| Preconditions | User logged in with appropriate role |
| Main Flow | 1. Manager navigates to supplier management  
2. Manager views list of suppliers  
3. Manager can add new supplier  
4. Manager can edit existing supplier  
5. Manager can delete supplier  
6. System validates supplier data  
7. System saves changes |
| Alternative Flow | 6a. Invalid data: System displays validation errors  
5a. Supplier has active orders: System prevents deletion, displays warning |
| Postconditions | Supplier data updated |
| Related Files | `grad/supplier_management.php`, `grad/save_supplier.php` |

---

## Table 13 - Create Purchase Order Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-013 |
| Use Case Name | Create Purchase Order |
| Actor | Warehouse Manager |
| Preconditions | Manager logged in, supplier exists |
| Main Flow | 1. Manager navigates to purchase orders  
2. Manager clicks "Create PO"  
3. Manager selects supplier  
4. Manager adds items and quantities  
5. Manager sets expected delivery date  
6. Manager submits PO  
7. System generates PO number  
8. System creates `purchase_order` record  
9. System creates `purchase_order_items` |
| Alternative Flow | 4a. Item not in system: Manager can add new item  
6a. Validation fails: System displays errors |
| Postconditions | Purchase order created, ready for receiving |
| Related Files | `grad/purchase_orders.php`, `grad/save_purchase_order.php` |

---

## Table 14 - View Order Details Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-014 |
| Use Case Name | View Picking Order Details |
| Actor | Warehouse Manager, All Warehouse Staff |
| Preconditions | User logged in, order exists |
| Main Flow | 1. User selects order from list  
2. System displays order header information  
3. System displays all items in order  
4. System displays item locations  
5. System displays picking progress  
6. System displays picker information  
7. User can print order details |
| Alternative Flow | 1a. Order not found: System displays error |
| Postconditions | User views complete order information |
| Related Files | `grad/view_order_details.php`, `grad/get_picking_order.php` |

---

## Table 15 - Employee Productivity Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-015 |
| Use Case Name | View Employee Productivity Report |
| Actor | Warehouse Manager, Admin |
| Preconditions | Manager logged in |
| Main Flow | 1. Manager navigates to productivity report  
2. Manager selects date range  
3. Manager selects employee (optional)  
4. System queries `picking_log` and work data  
5. System calculates productivity metrics  
6. System displays report with:  
 - Orders completed  
 - Items picked  
 - Average time per order  
 - Productivity ranking |
| Alternative Flow | 2a. No data: System displays "No data available" |
| Postconditions | Manager views productivity statistics |
| Related Files | `grad/employee_productivity.php`, `grad/get_employee_productivity.php` |

---

## Table 16 - Manage Inventory Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-016 |
| Use Case Name | Manage Inventory |
| Actor | Warehouse Manager |
| Preconditions | Manager logged in |
| Main Flow | 1. Manager navigates to inventory management  
2. Manager views inventory by location  
3. Manager can search by barcode  
4. Manager can edit item quantity  
5. Manager can adjust location  
6. System validates changes  
7. System updates inventory table  
8. System logs adjustment |
| Alternative Flow | 6a. Invalid quantity: System displays error  
5a. Location doesn't exist: System suggests valid locations |
| Postconditions | Inventory updated, adjustment logged |
| Related Files | `grad/edit_inv.php`, `grad/inv.php` |

---

## Table 17 - Lowering Order Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-017 |
| Use Case Name | Create Lowering Order |
| Actor | Warehouse Manager, System (Automatic) |
| Preconditions | Items in high locations, need to be moved to lower shelves |
| Main Flow | 1. System identifies items in high locations  
2. System creates lowering order  
3. Putaway staff views lowering orders  
4. Staff moves items to lower shelves  
5. Staff confirms lowering  
6. System updates inventory locations  
7. System marks lowering order complete |
| Alternative Flow | 1a. Manual creation: Manager creates lowering order manually |
| Postconditions | Items moved to lower locations |
| Related Files | `grad/lowering_orders.php`, `grad/process_lowering.php` |

---

## Table 18 - Manage Zones and Locations Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-018 |
| Use Case Name | Manage Warehouse Zones and Locations |
| Actor | Warehouse Manager, Admin |
| Preconditions | Manager logged in |
| Main Flow | 1. Manager navigates to zone management  
2. Manager views all zones (A, B, C, etc.)  
3. Manager can add new zone  
4. Manager can add locations to zone  
5. Manager can edit location details  
6. Manager can assign area to location  
7. System validates location codes  
8. System saves changes |
| Alternative Flow | 7a. Duplicate location code: System displays error |
| Postconditions | Zones and locations updated |
| Related Files | `grad/manage_zones_locations.php`, `grad/assign_zone.php` |

---

## Table 19 - View Receiving Notes Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-019 |
| Use Case Name | View Receiving Notes |
| Actor | Receiver, Warehouse Manager |
| Preconditions | User logged in |
| Main Flow | 1. User navigates to receiving notes  
2. System displays list of receiving notes  
3. User can filter by status or date  
4. User selects receiving note  
5. System displays receiving note details  
6. System displays items on note  
7. User can view received items |
| Alternative Flow | 2a. No receiving notes: System displays "No notes found" |
| Postconditions | User views receiving note information |
| Related Files | `grad/receiving_notes.php`, `grad/view_rn.php` |

---

## Table 20 - Branch Cashier Sales Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-020 |
| Use Case Name | Process Sales Transaction |
| Actor | Cashier |
| Preconditions | Cashier logged in to BOS system |
| Main Flow | 1. Cashier navigates to sales page  
2. Cashier scans or enters product barcode  
3. System displays product information  
4. Cashier enters quantity  
5. System calculates total  
6. Cashier adds more items (repeat 2-5)  
7. Cashier processes payment  
8. System creates sales transaction  
9. System updates branch inventory  
10. System prints receipt |
| Alternative Flow | 2a. Product not found: System displays error  
4a. Insufficient stock: System warns cashier |
| Postconditions | Sale completed, inventory updated, receipt printed |
| Related Files | `WarehouseAndBosSystem/bos/sales.php` |

---

## Table 21 - View Branch Inventory Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-021 |
| Use Case Name | View Branch Inventory |
| Actor | Branch Manager, Cashier |
| Preconditions | User logged in to branch system |
| Main Flow | 1. User navigates to inventory page  
2. System displays branch inventory  
3. User can search by product code or name  
4. System displays product details  
5. System displays available quantity  
6. System displays low stock alerts |
| Alternative Flow | 3a. No results: System displays "No products found" |
| Postconditions | User views branch inventory status |
| Related Files | `WarehouseAndBosSystem/bos/inventory.php` |

---

## Table 22 - Manage Users Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-022 |
| Use Case Name | Manage System Users |
| Actor | Admin |
| Preconditions | Admin logged in |
| Main Flow | 1. Admin navigates to user management  
2. Admin views all users  
3. Admin can add new user  
4. Admin assigns role and branch  
5. Admin sets password  
6. System creates user account  
7. Admin can edit user details  
8. Admin can activate/deactivate users  
9. Admin can delete users (except main admin) |
| Alternative Flow | 5a. Weak password: System enforces password policy  
8a. User has active sessions: System warns before deactivation |
| Postconditions | User account created/updated |
| Related Files | `grad/user_management.php`, `grad/add_user.php` |

---

## Table 23 - View Sales History Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-023 |
| Use Case Name | View Sales History |
| Actor | Branch Manager, Cashier |
| Preconditions | User logged in to branch system |
| Main Flow | 1. User navigates to sales history  
2. User selects date range  
3. System displays sales transactions  
4. System shows transaction details  
5. User can filter by cashier or payment method  
6. User can view receipt details |
| Alternative Flow | 2a. No sales: System displays "No transactions found" |
| Postconditions | User views sales history |
| Related Files | `WarehouseAndBosSystem/bos/sales_history.php` |

---

## Table 24 - Logout Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-024 |
| Use Case Name | Logout from System |
| Actor | All Users |
| Preconditions | User is logged in |
| Main Flow | 1. User clicks logout button  
2. System destroys session  
3. System clears session variables  
4. System redirects to login page |
| Alternative Flow | None |
| Postconditions | User logged out, session cleared |
| Related Files | `grad/logout.php` |

---

## Table 25 - View Plate Details Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-025 |
| Use Case Name | View License Plate Details |
| Actor | Loader, Warehouse Manager |
| Preconditions | User logged in, plate exists |
| Main Flow | 1. User navigates to plate details  
2. User enters or scans `plate_id`  
3. System displays plate information  
4. System displays all items on plate  
5. System displays plate status  
6. System displays associated `work_id` |
| Alternative Flow | 2a. Plate not found: System displays error |
| Postconditions | User views plate contents |
| Related Files | `grad/view_plate_details.php`, `grad/get_plate_data.php` |

---

## Table 26 - Verify Plate Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-026 |
| Use Case Name | Verify License Plate |
| Actor | Loader, QC |
| Preconditions | User logged in, plate exists |
| Main Flow | 1. User scans `plate_id`  
2. System validates plate exists  
3. System displays plate contents  
4. User verifies items match order  
5. User confirms verification  
6. System updates plate status |
| Alternative Flow | 2a. Invalid plate: System displays error  
4a. Mismatch: User flags discrepancy |
| Postconditions | Plate verified |
| Related Files | `grad/verify_plate.php` |

---

## Table 27 - Complete Zone Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-027 |
| Use Case Name | Complete Picking Zone |
| Actor | Picker |
| Preconditions | Picker logged in, items in zone picked |
| Main Flow | 1. Picker completes all items in zone  
2. Picker marks zone as complete  
3. System validates all items picked  
4. System updates zone status  
5. System moves to next zone (if applicable) |
| Alternative Flow | 3a. Items remaining: System displays warning, prevents completion |
| Postconditions | Zone marked complete |
| Related Files | `grad/complete_zone.php` |

---

## Table 28 - Mark Ready for Load Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-028 |
| Use Case Name | Mark Order Ready for Loading |
| Actor | QC Staff, Warehouse Manager |
| Preconditions | Order QC complete, user logged in |
| Main Flow | 1. User views QC complete orders  
2. User selects order  
3. User clicks "Ready for Load"  
4. System validates QC status  
5. System updates order status  
6. System notifies loader |
| Alternative Flow | 4a. QC not complete: System displays error |
| Postconditions | Order ready for loading |
| Related Files | `grad/mark_ready_for_load.php` |

---

## Table 29 - View Purchase Order Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-029 |
| Use Case Name | View Purchase Order Details |
| Actor | Warehouse Manager, Receiver |
| Preconditions | User logged in, PO exists |
| Main Flow | 1. User navigates to purchase orders  
2. User selects PO  
3. System displays PO header  
4. System displays all items  
5. System displays expected quantities  
6. System displays received quantities  
7. User can view receiving status |
| Alternative Flow | 2a. PO not found: System displays error |
| Postconditions | User views PO information |
| Related Files | `grad/view_po.php`, `grad/get_po_details.php` |

---

## Table 30 - Print Work Order Use Case
| Field | Description |
|---|---|
| Use Case ID | UC-030 |
| Use Case Name | Print Work Order |
| Actor | All Warehouse Staff |
| Preconditions | User logged in, order exists |
| Main Flow | 1. User views order details  
2. User clicks "Print" button  
3. System generates print view  
4. System displays order in print format  
5. User prints document |
| Alternative Flow | None |
| Postconditions | Order printed |
| Related Files | `grad/print_all_work.php`, `grad/view_order_details.php` |

---

*End of use case tables (UC-001 .. UC-030).*
