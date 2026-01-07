# Chapter 1 — Introduction

Date: 2025-12-30

This chapter states the problem we found, explains how the Branch ↔ Warehouse integration addresses it, and lists technology constraints, objectives, scope, problems, and the proposed solution.

## 1.1 Introduction
Modern retail and distribution operations require efficient order handling between sales/branch outlets and warehouse operations. Manual processes, duplicate data entry and lack of real-time visibility cause delays, errors, and extra costs. This project implements a web-based integration between the Branch System (`branch_system`) and the Warehouse System (`warehouse`) to automatically synchronize branch orders into warehouse picking orders and enable posting completed work back to branches.

The integration improves accuracy and throughput while preserving existing branch and warehouse workflows. It demonstrates how a lightweight PHP + MySQL connector-based approach can deliver near real-time synchronization without replacing either system.

## 1.2 Objective
The primary objective of this project is to implement a reliable, low-effort integration that:
- Automatically syncs orders created at branch outlets into warehouse picking orders.
- Ensures deterministic product mapping using a consistent identifier (branch `product_code` ↔ warehouse `item_barcode`).
- Provides visibility in the warehouse dashboard for branch-originated orders (BRANCH badge) and supports posting completed warehouse work back to branches (posted_to_branch workflow).
- Minimizes manual entry and reconciliation effort, speeding fulfillment and improving customer satisfaction.

Secondary objectives:
- Provide simple admin pages for managing products, suppliers and users.
- Include migration SQL and checks to ensure schema compatibility across databases.
- Log and surface sync failures so operations teams can quickly reconcile missing mappings.

## 1.3 Scope
This chapter and the project cover:
- Requirement analysis and modeling of order sync and post-to-branch flows between `branch_system` and `warehouse` databases.
- Implementation details for connectors and sync logic (`grad/branch_connection.php`, `WarehouseAndBosSystem/warehouse_connection.php`, and supporting scripts such as `database_integration_sql.sql`).
- UI indicators and workflow changes in the warehouse dashboard to surface branch orders.
- End-to-end test cases to validate order creation, synchronization, picking, posting to branch, and receiving.

Out of scope:
- Replacing the branch or warehouse applications; the integration is additive.
- Deep auditing/analytics beyond basic reports (future enhancement).
- External third-party shipping or notification services (can be added later).

This integration can be applied to a single local shop with multiple branches or scaled to multi-branch retail networks with minimal changes to connectors and DB credentials.

## 1.4 Technology Constraints
- Platform: Windows / XAMPP for local deployments; PHP 7.4+ or compatible, MySQL 5.7+ / MariaDB.
- Languages & frameworks: PHP, JavaScript (AJAX), HTML, CSS, Bootstrap for UI.
- DB access: Integration relies on cross-database access from the web server to both `branch_system` and `warehouse` schemas. The MySQL user must have appropriate privileges on both databases.
- Libraries: Minimal external libraries; AJAX and Bootstrap are used for UI enhancements.
- Hardware: Typical developer laptop or server; production should run on a secure, monitored server with proper backups.

Operational constraints:
- Both systems must share reachable MySQL instance or allow cross-host connectivity.
- Product identifiers must be standardized (no extra spaces, same case) to avoid mapping failures.

## 1.5 Problem
Retail branches and central warehouses commonly face these problems:
- Duplicate manual entry: Branch orders are entered manually into a separate warehouse system, causing delays and human errors.
- Visibility gaps: Warehouse teams can't reliably see branch orders in real time, delaying picking and shipment.
- SKU mismatches: Different identifiers or inconsistent product codes between systems lead to unmapped items and manual reconciliation.
- Inefficient workflows: Picking and loading are slower because orders are not grouped by optimal warehouse zones or plates.
- Post-work coordination: After warehouse completes work, posting and tracking to branch systems is manual or inconsistent.

These issues increase operational costs, risk incorrect shipments, and slow turnaround times for customers.

## 1.6 Solution
We implemented a connector-based integration with the following features:
- Automatic order synchronization: When a branch creates an order (`order_requests`), the integration creates a `picking_orders` record and corresponding `picking_order_items` in the warehouse DB, preserving the same work ID (e.g., `work1232`).
- Deterministic product mapping: Uses `products.product_code` in branch → `inventory.item_barcode` in warehouse. The integration includes SQL checks and scripts to find unmatched SKUs and report them for admin correction.
- Dashboard visibility: Warehouse UI shows branch orders with a BRANCH badge and includes `is_branch_order` flags in dashboard stats.
- Post-to-branch workflow: Warehouse managers can post completed orders to branches via `grad/post_to_branch.php`; posted orders are created/updated in `branch_system.order_requests` and appear under "Ready for Receiving" at the branch.
- Resiliency & logging: Sync errors are logged; branch order creation is never blocked by sync failures. Admins can run provided SQL queries to detect and fix mapping problems.

Benefits:
- Reduced manual work and human error.
- Faster order processing and better warehouse throughput.
- Centralized visibility for branch-originated work and straightforward reconciliation path.

---

## 1.7 Forecasting

This project also integrates a demand-forecasting component to improve inventory planning and replenishment decisions. Forecasting is used to predict future product demand at branch and warehouse levels so the warehouse can proactively allocate stock, suggest reorder quantities, and prioritize picking for likely high-demand SKUs.

- Source: a forecasting API available at your local path `c:\\Users\\BJ TECH\\Downloads\\demand_api` can be used to provide demand forecasts. The integration approach is:
	- Export historical sales and picking data (from `order_request_items`, `picking_order_items`, `picking_log`).
	- Send aggregated time-series data to the forecasting API and receive per-SKU demand predictions.
	- Use predictions to suggest replenishment quantities in admin pages or as scheduled background updates to `inventory` planning tables.

- Benefits of forecasting:
	- Reduce stockouts by pre-allocating inventory for predicted demand.
	- Lower overstock by suggesting optimized reorder quantities.
	- Improve staffing and picking prioritization for expected busy SKUs.

- Integration notes and requirements:
	- The forecasting API should receive clean historical sales data (date, sku/code, quantity, branch).
	- Schedule prediction jobs (daily/weekly) and cache results to avoid excessive API calls.
	- Validate predictions against actual sales and surface reconciliation reports.
	- Non-functional: API latency should be low for interactive requests; prefer async batch runs for large datasets.

If you want, I can add a short section to the report detailing the exact API payload, example scripts to call the `demand_api`, and a sample job that converts `picking_log` into the required time-series format.

If you want this saved into a different filename or integrated into `FINAL_PROJECT_REPORT.md`, tell me where to place it. I can also expand each subsection with example screenshots, SQL snippets, and links to the exact files in the repository.
