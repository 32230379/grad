Chapter 3

This chapter describes the system design, including the database of our project, the related tables and the relations between them.

3.1 - System Design

3.1.1 - ER-Diagram

This ER (Entity Relationship) Diagram represents the model of the Branch ↔ Warehouse integration system. It shows the database tables and the relations between them. The main entities of the system are: users, roles, branches, products, product_mapping, suppliers, purchase_orders, receivings, plates, locations, inventory, order_requests, picking_orders, and supporting audit/sync tables (see figure — `ERD.puml`).

System entities and their attributes:

- Users (`users`):
  - id (PK), username, password, email, role_id (FK -> `roles.id`), branch_id (FK -> `branches.id`), full_name

- Roles (`roles`):
  - id (PK), name, description

- Branches (`branches`):
  - id (PK), code, name, connection_info

- Products (`products`):
  - id (PK), item_barcode, sku, name, description, unit, brand

- Product Mapping (`product_mapping`):
  - id (PK), branch_product_code, warehouse_product_id (FK -> `products.id`)

- Suppliers (`suppliers`):
  - id (PK), name, contact, address

- Purchase Orders (`purchase_orders`):
  - id (PK), po_number, supplier_id (FK -> `suppliers.id`), expected_date, status

- Purchase Order Items (`purchase_order_items`):
  - id (PK), purchase_order_id (FK -> `purchase_orders.id`), product_id (FK -> `products.id`), qty_ordered, qty_received

- Receivings (`receivings`):
  - id (PK), receiving_no, purchase_order_id (FK -> `purchase_orders.id`), received_at, user_id (FK -> `users.id`)

- Receiving Items (`receiving_items`):
  - id (PK), receiving_id (FK -> `receivings.id`), product_id (FK -> `products.id`), qty_received, expiry_date, plate_id (FK -> `plates.id`)

- Plates (`plates`):
  - id (PK), plate_id, status, assigned_work_id

- Plate Items (`plate_items`):
  - id (PK), plate_id (FK -> `plates.id`), product_id (FK -> `products.id`), qty

- Zones (`zones`):
  - id (PK), name, description

- Locations (`locations`):
  - id (PK), code, zone_id (FK -> `zones.id`), capacity

- Inventory (`inventory`):
  - id (PK), product_id (FK -> `products.id`), total_qty, reserved_qty, available_qty

- Inventory by Location (`inventory_locations`):
  - id (PK), product_id (FK -> `products.id`), location_id (FK -> `locations.id`), qty, lot, expiry_date

- Order Requests (Branch Orders) (`order_requests`):
  - id (PK), work_id, branch_id (FK -> `branches.id`), created_at, status

- Order Request Items (`order_request_items`):
  - id (PK), order_request_id (FK -> `order_requests.id`), product_id (FK -> `products.id`), qty

- Picking Orders (`picking_orders`):
  - id (PK), work_id, order_request_id (FK -> `order_requests.id`), status, assigned_picker_id (FK -> `users.id`)

- Picking Order Items (`picking_order_items`):
  - id (PK), picking_order_id (FK -> `picking_orders.id`), product_id (FK -> `products.id`), location_id (FK -> `locations.id`), qty_to_pick, qty_picked

- Picking Log (`picking_log`):
  - id (PK), picking_order_item_id (FK -> `picking_order_items.id`), user_id (FK -> `users.id`), qty, picked_at, duration_seconds

- QC Records (`qc_records`):
  - id (PK), picking_order_item_id (FK -> `picking_order_items.id`), user_id (FK -> `users.id`), verified_qty, status, notes

- Loadings (`loadings`):
  - id (PK), picking_order_id (FK -> `picking_orders.id`), plate_id (FK -> `plates.id`), loaded_by (FK -> `users.id`), loaded_at

- Postings (`postings`):
  - id (PK), picking_order_id (FK -> `picking_orders.id`), posted_at, status, response

- Putaways (`putaways`):
  - id (PK), receiving_item_id (FK -> `receiving_items.id`), to_location_id (FK -> `locations.id`), qty, putaway_by (FK -> `users.id`), putaway_at

- Lowering Orders (`lowering_orders`):
  - id (PK), created_by (FK -> `users.id`), status

- Lowering Order Items (`lowering_order_items`):
  - id (PK), lowering_order_id (FK -> `lowering_orders.id`), product_id (FK -> `products.id`), from_location_id (FK -> `locations.id`), to_location_id (FK -> `locations.id`), qty

- Transfer Orders (`transfer_orders`):
  - id (PK), from_location_id (FK -> `locations.id`), to_location_id (FK -> `locations.id`), created_by (FK -> `users.id`), status

- Sync Logs (`sync_logs`):
  - id (PK), source, target, event, details, created_at

- Audit Log (`audit_log`):
  - id (PK), entity, entity_id, action, user_id (FK -> `users.id`), created_at

Figure: ER-Diagram

The ER diagram groups master/reference entities (e.g., `products`, `suppliers`, `zones`, `locations`, `branches`, `roles`, `users`), transaction entities (e.g., `purchase_orders`, `purchase_order_items`, `receivings`, `receiving_items`, `order_requests`, `picking_orders`, `picking_order_items`), operational/logging entities (`picking_log`, `qc_records`, `loadings`, `postings`, `putaways`), and integration/audit entities (`product_mapping`, `sync_logs`, `audit_log`). Primary keys (PK) are indicated per table and foreign keys (FK) point to related parent entities to enforce referential integrity and support the workflows described in Chapter 2 (order creation, sync, picking, QC, loading, posting to branch).

(See `ERD.puml` in the repository for the diagram source. Render with PlantUML to produce an image for inclusion in the report.)
