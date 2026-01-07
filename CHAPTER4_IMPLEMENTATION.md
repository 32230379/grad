Chapter 4

This chapter describes the whole view of the Branch ↔ Warehouse web system: the user interface, the pages, primary controls and the role of each page or button. It also summarizes implementation decisions, accessibility and deployment notes.

4.1 - Introduction

The implementation of the Branch ↔ Warehouse system demonstrates how the application interface supports the operational workflows (order creation at branch, automatic sync to warehouse, picking, receiving, putaway, QC, loading and posting back). The goal is a simple, role-focused UI that minimizes training for warehouse and branch staff, provides fast keyboard-forward workflows for scanners, and surfaces clear actions and status information for managers.

Design principles
- Role-driven views: each user sees pages and actions relevant to their role (Picker, Receiver, Loader, Warehouse Manager, Branch Manager, Admin).
- Fast workflow paths: barcode-first interactions, minimal clicks, immediate feedback on scans and transactions.
- Responsive layout: pages render on tablets and desktop terminals used in warehouses and branch POS systems.
- Clear state and error handling: each page shows status, pending actions, and actionable error messages.
- Accessibility and contrast: readable fonts, sufficient contrast, and large tappable buttons for warehouse devices.

4.2 - Main Pages and Purpose

- Login Page
  - Purpose: authenticate users and select role/branch (if user has multiple assignments).
  - Key controls: username, password, role selector, `Login` button, `Forgot password` link.
  - Notes: after login the user is redirected to a role-specific dashboard.

- Dashboard (Warehouse Manager)
  - Purpose: provide an at-a-glance operational summary (pending picks, receivings, loadings, low stock alerts, sync errors).
  - Key controls: filter by branch/status, quick links to pending picking orders, `Post to Branch` action, links to reports.
  - Widgets: order counts, recent sync logs, upcoming deliveries, quick search.

- Branch Dashboard (Branch Manager)
  - Purpose: create orders, view branch inventory and sales summary.
  - Key controls: `Create Order`, `View Orders`, product search, `Sync status` indicator.

- Create Order / Order Request Page
  - Purpose: branch creates an order request which becomes a warehouse `picking_order` after sync.
  - Key controls: product search, add quantity, `Save Order`, `Submit / Sync` button, work_id display.
  - Notes: validate requested quantities, show unmapped products and allow manual mapping or notes.

- Order Requests / Order Details (Branch & Warehouse)
  - Purpose: view request header and lines; branch sees request status, warehouse sees picking status.
  - Key controls: `Print`, `Cancel`, `Sync Log`, `Map Product`.

- Picking Orders List (Picker)
  - Purpose: list assigned picks or available picks grouped by zone.
  - Key controls: `Start Pick`, select `work_id`, `Scan Item` input, `Complete Item`, `Pause`.
  - UI behavior: scanner-focused input, auto-advance to next line, explicit `Confirm` button for discrepancies.

- Picking Order Details (All Staff)
  - Purpose: show items, locations, quantities to pick, picker assignment and progress bar.
  - Key controls: `Scan Item`, `Enter Quantity`, `Mark Item Picked`, `Print Pick List`.

- Receiving Notes / Receiving Page (Receiver)
  - Purpose: receive POs, assign plates, record quantity and expiry dates.
  - Key controls: select PO, `Scan Item`, `Enter Qty`, `Assign Plate`, `Complete Receiving`.

- Putaway / Locations Page (Putaway Staff)
  - Purpose: move received plates to target locations and update inventory per-location.
  - Key controls: select `plate_id`, target `location_code`, `Confirm Putaway`, `Suggest Location`.

- QC Check Page (QC Staff)
  - Purpose: verify picked items before loading.
  - Key controls: `Verify Item`, `Enter Verified Qty`, `Flag Damage`, `Create Replacement Order`.

- Loading Page (Loader)
  - Purpose: confirm plate loading against order, mark order as loaded and ready to post.
  - Key controls: `Scan Plate`, `Confirm Load`, `Generate Loading Report`.

- Post to Branch Page (Warehouse Manager)
  - Purpose: send completed order status to branch system and record posting results.
  - Key controls: `Select Orders`, `Post to Branch` (shows response/time), manual retry for failures.

- Inventory Management Page (Warehouse Manager)
  - Purpose: view and adjust inventory, relocate stock, and reconcile counts.
  - Key controls: `Search item`, `Adjust Qty`, `Move Location`, `Stocktake`.

- Supplier & Purchase Order Pages (Procurement)
  - Purpose: create POs, view supplier items, and track expected receipts.
  - Key controls: `Create PO`, `Add Items`, `Send to Supplier`, `Mark Received`.

- Zones & Locations Management (Admin / Manager)
  - Purpose: create zones, define locations and capacities, map locations to zones.
  - Key controls: `Add Zone`, `Add Location`, `Assign Capacity`, `Bulk Import`.

- User Management (Admin)
  - Purpose: create and manage user accounts, assign roles and branches.
  - Key controls: `Add User`, `Set Role`, `Assign Branch`, `Deactivate`.

- Reports & Productivity (Manager)
  - Purpose: view productivity metrics, pick rates, and generate operational reports.
  - Key controls: date range picker, employee filter, export CSV/PDF.

4.3 - Page / Button Behavior and Feedback
- Immediate feedback: scan/submit actions return success/error messages with short descriptions and call-to-action for fixes.
- Modal confirmations: destructive actions (delete, cancel order, post to branch) require modal confirmation.
- Inline validation: forms validate required fields and show contextual messages.

4.4 - Implementation Details
- Stack: PHP 7/8 + MySQL, AJAX endpoints in the `grad/` folder, Bootstrap for layout, jQuery for DOM/AJAX helper functions. The system is designed to run on XAMPP / LAMP during development and can be deployed to a standard PHP hosting environment.
- Client interactions: scanner inputs are keyboard events routed into focused inputs. AJAX calls return JSON; front-end updates DOM on success or opens an error dialog on failure.
- Data integrity: transactional operations (receiving → putaway, picking → inventory decrement) use DB transactions where available; server-side validation mirrors client checks.

4.5 - Accessibility and Responsiveness
- Responsive layout: pages use Bootstrap grid to support tablets and desktop workstations; large buttons and high-contrast colors for warehouse devices.
- Keyboard-first flows: most operational pages support keyboard-only workflows for barcode scanners and terminals.
- Accessibility: semantic HTML, form labels, ARIA attributes for dynamic status regions, and color-contrast checks.

4.6 - Security and Permissions
- Role-based access control: server-side checks enforce actions per user role; UI hides unauthorized controls.
- Input validation: all endpoints validate and sanitize inputs; parameterized queries prevent SQL injection.
- Audit trails: key actions (inventory adjustments, postings, user changes) are logged to `audit_log` for traceability.

4.7 - Deployment and Testing Notes
- Local dev: run on XAMPP with the provided SQL schema (`database_integration_sql.sql`).
- Tests: manual test scenarios for each use case (UC-001..UC-030); regression checks for sync flows and integrity after import/post operations.
- Backups: schedule DB dumps and export of `sync_logs` and `postings` for troubleshooting.

4.8 - Maintenance and Extensibility
- Modular endpoints: AJAX endpoints in `grad/` are grouped by feature (picking, receiving, inventory) to simplify additions.
- Forecasting and integrations: `product_mapping` and `sync_logs` enable adding forecasting ingestion or additional branch connectors without schema changes.
- Documentation: keep `INTEGRATION_GUIDE.md` and `INTEGRATION_SUMMARY.md` updated with connection strings and mapping rules.

4.9 - Screenshots and Mockups (placeholders)
- Insert screenshots or UI mockups here (Dashboard, Picking screen, Receiving screen, Order Request form).

4.10 - Conclusion
The implementation prioritizes fast, error-tolerant workflows for warehouse operations and clear managerial views for monitoring and reporting. The UI and API designs support extensibility (additional branches, forecasting ingestion) and operational reliability when deployed in typical XAMPP / PHP hosting environments.
