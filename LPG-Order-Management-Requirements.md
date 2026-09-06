# Order Management System — Requirement Document
### Small Private LPG Cylinder Business

**Version:** 0.3 (Draft for review — items master + generalized stock added)
**Prepared for:** Internal build
**Status:** Step 3 — items master table incorporated, stock generalized across item types. To be refined iteratively.

---

## 1. Purpose & Scope

This document defines the functional and data requirements for an **Order Management System** for a small private LPG (cooking gas) cylinder distribution business. The system will let **admin** and **employees** log in to manage customers, orders, cylinder deposits, and stock for an **items master** (cylinders, regulators, pipes/hoses, wires, etc.), with full historical tracking of price changes.

Out of scope for this version:
- Customer-facing login/app (explicitly deferred — "user" exists as a record only, not a login role)
- Payment gateway integration
- Selling non-cylinder items (regulator, wire, etc.) through Orders — for now these are tracked as stock only, not billed items (assumed — flagged as open question in §9)

---

## 2. User Roles

| Role | Login? | Description |
|---|---|---|
| **Admin** | Yes | Full access. Owner/manager of the business. Manages employees, permissions, prices, items, and views all data. |
| **Employee** | Yes | Restricted access based on permissions granted by admin (e.g., booking orders, collecting deposits, recording stock). |
| **User (Customer)** | No (for now) | A customer record used to link orders and deposits. No login capability in this version — data entered on their behalf by admin/employee. |

---

## 3. Functional Requirements

### 3.1 Authentication & Access
- FR-1: Admin and Employee log in with email/phone + password.
- FR-2: No login screen/flow for Users (customers) in this version.
- FR-3: Session-based or token-based auth (see §8 for stack suggestion).
- FR-4: Password reset for admin/employee (assumed standard requirement).

### 3.2 Employee & Permission Management (Admin only)
- FR-5: Admin can create, edit, deactivate employee accounts.
- FR-6: Admin can assign granular permissions per employee, e.g.:
  - `manage_orders` (create/edit/view orders)
  - `manage_deposits` (create/edit/view deposits)
  - `manage_customers` (create/edit customer records)
  - `manage_items` (add/edit items in the items master)
  - `manage_stock` (record stock in/out, adjustments)
  - `view_dashboard`
  - `view_reports`
  - `manage_prices` (likely admin-only — flagged in §9)
- FR-7: Permission changes take effect immediately; employee UI shows only permitted modules/actions.
- FR-8: Audit log of which admin changed which employee's permissions and when (recommended, not explicitly requested — see §9).

### 3.3 Customer (User) Management
- FR-9: Admin/Employee can create a customer record: name, phone number, address (assumed minimum fields — confirm in next step).
- FR-10: Customer record is required before an order or deposit can be created (orders/deposits reference `user_id`).
- FR-11: Search/list customers by name or phone.

### 3.4 Cylinder Price (MRP) Management — with History
- FR-12: Admin can set/update the current cylinder price (MRP).
- FR-13: On update, the **previous price record is never deleted or overwritten** — it is closed off (end-dated) and a new record starts. This gives a full audit trail of what the MRP was at any point in time.
- FR-14: Every order stores the price that applied **at the time of that order**, so historical orders remain accurate even after future price changes.
- FR-15: Admin can view a price-history table (price, effective from, effective to, changed by, changed on).

### 3.5 Deposit Amount Management — with History
- FR-16: Admin can set/update the deposit amount charged **per cylinder**.
- FR-17: Same history-tracking rule as cylinder price (FR-13/14): old deposit-rate records are closed off, not overwritten, and each deposit transaction stores the rate that applied at the time.
- FR-18: Admin can view a deposit-rate history table.

### 3.6 Order Management
- FR-19: Create an order with: customer (`user_id`), quantity (`qty`), amount, order date.
- FR-20: `amount` is calculated as `qty × cylinder price (current MRP at order time)` — with the option for admin/employee to override the amount manually (assumed; confirm in §9).
- FR-21: Order status field (assumed: Pending → Delivered / Cancelled), since a private cylinder business typically has a booking-to-delivery gap.
- FR-22: View/search/filter orders by date range, customer, or status.
- FR-23: Track which employee/admin created each order.

### 3.7 Deposit Management
- FR-24: Record a deposit transaction with: customer (`user_id`), number of cylinders (`no_of_cylinders`), amount.
- FR-25: `amount` is calculated as `no_of_cylinders × deposit rate (current at time of transaction)`, with manual override option (assumed).
- FR-26: Track which employee/admin recorded each deposit.
- FR-27 *(flagged assumption — see §9)*: Support a "refund/return" transaction type for when a customer returns a cylinder and gets their deposit back, since this is standard in LPG deposit models. Not explicitly requested — needs confirmation.

### 3.8 Items Master & Inventory / Stock Management
- FR-28: Admin can maintain an **Items master list** — add, edit, or deactivate items such as cylinders, regulators, gas pipes/hoses, safety wires, stoves, etc. Each item has a name, category, and unit.
- FR-29 *(assumed, confirm)*: **Cylinder-type** items track stock as **full vs empty**; other item categories (regulator, pipe, wire, etc.) track a **single stock count** with no full/empty split.
- FR-30: System maintains a running stock balance per item (and per status — full/empty — for cylinder-type items).
- FR-31: Admin/Employee can record a **Stock In** transaction for any item (item, qty, date, notes) — e.g., new cylinders from the bottling plant, or new regulators/wires from a supplier.
- FR-32: When an order's status is set to **Delivered**, the full-cylinder stock for the relevant cylinder item automatically decreases by the order `qty`.
- FR-33 *(flagged assumption — see §9)*: If the standard LPG exchange model applies, delivering an order also increases empty-cylinder stock for that item by the same qty. Needs confirmation.
- FR-34: Admin/Employee can record a **Stock Out** transaction for any item — e.g., empty cylinders sent back to the plant for refilling, or accessories issued out.
- FR-35: Admin can make a **manual stock adjustment** for any item (e.g., damaged, leaking, lost), with a mandatory reason/notes field.
- FR-36: A dedicated stock screen lists every item with its current stock (showing the full/empty split where applicable).
- FR-37 *(assumed, confirm need)*: Optional low-stock alert/threshold, configurable **per item**.
- FR-38: Full audit trail of every stock movement, per item — type, qty, linked order/deposit if any, who recorded it, and when.

### 3.9 Admin Dashboard
- FR-39: Summary cards — e.g., today's orders, today's revenue, total deposits currently held, total active customers.
- FR-40: Stock summary card — current full/empty cylinder counts plus low-stock flags on other items, with a shortcut to the stock screen.
- FR-41: Recent orders list and recent deposits list.
- FR-42: Quick view of current cylinder price and current deposit rate, with a shortcut to update them.
- FR-43: Basic charts (assumed): orders/revenue trend over time.

### 3.10 Reports (assumed — confirm need)
- FR-44: Exportable order report by date range.
- FR-45: Exportable deposit report by date range.
- FR-46: Price-change / deposit-rate history report.
- FR-47: Stock movement report by date range (stock in, out, adjustments), filterable by item.
- FR-48: Items list report with current stock per item.

---

## 4. Data Model (Draft Entities)

### `admins`
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| name | string | |
| email | string, unique | |
| password | hashed | |
| created_at / updated_at | timestamps | |

### `employees`
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| name | string | |
| email / phone | string | login identifier |
| password | hashed | |
| status | enum(active, inactive) | |
| created_by | FK → admins.id | |
| created_at / updated_at | timestamps | |

### `permissions`
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| name | string | e.g. "Manage Orders" |
| slug | string, unique | e.g. `manage_orders` |

### `employee_permissions` (pivot)
| Field | Type | Notes |
|---|---|---|
| employee_id | FK → employees.id | |
| permission_id | FK → permissions.id | |

### `customers` (the "User" role, no login)
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| name | string | |
| phone | string | |
| address | text | assumed |
| created_by | FK → admins.id / employees.id | |
| created_at / updated_at | timestamps | |

### `cylinder_price_history`
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| price | decimal | the MRP |
| effective_from | datetime | |
| effective_to | datetime, nullable | null = currently active |
| changed_by | FK → admins.id | |
| created_at | timestamp | |

*Open question (§9): if multiple cylinder sizes are added later as separate items, this table may need an `item_id` FK to track price per item instead of one global price.*

### `deposit_rate_history`
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| amount | decimal | deposit amount per cylinder |
| effective_from | datetime | |
| effective_to | datetime, nullable | null = currently active |
| changed_by | FK → admins.id | |
| created_at | timestamp | |

### `orders`
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| user_id | FK → customers.id | |
| qty | integer | |
| amount | decimal | snapshot at order time |
| cylinder_price_id | FK → cylinder_price_history.id | which price applied |
| order_date | date/datetime | |
| status | enum | pending/delivered/cancelled (assumed) |
| created_by | FK → admins.id / employees.id | |
| created_at / updated_at | timestamps | |

### `deposits`
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| user_id | FK → customers.id | |
| no_of_cylinders | integer | |
| amount | decimal | snapshot at transaction time |
| deposit_rate_id | FK → deposit_rate_history.id | which rate applied |
| type | enum | deposit / refund (assumed, see FR-27) |
| created_by | FK → admins.id / employees.id | |
| created_at / updated_at | timestamps | |

### `items` (NEW — items master)
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| name | string | e.g. "14.2kg Cylinder", "Regulator", "Safety Wire" |
| category | enum/string | e.g. cylinder, accessory, spare_part (assumed — confirm categories in §9) |
| unit | string | e.g. piece (assumed) |
| tracks_full_empty | boolean | true only for cylinder-type items (FR-29) |
| status | enum(active, inactive) | |
| created_by | FK → admins.id | |
| created_at / updated_at | timestamps | |

### `item_stock` (current balance — NEW, generalizes the earlier `cylinder_stock`)
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| item_id | FK → items.id | |
| status_variant | enum, nullable | `full` / `empty` for cylinder items; null/`available` for others |
| qty_available | integer | running balance, updated by every movement |
| updated_at | timestamp | |

### `stock_movements` (movement log — NEW, generalizes the earlier version)
| Field | Type | Notes |
|---|---|---|
| id | PK | |
| item_id | FK → items.id | |
| type | enum | stock_in / order_out / return_in / stock_out / adjustment |
| status_affected | enum, nullable | full / empty / available |
| qty | integer | positive or signed, depending on implementation |
| reference_type | enum, nullable | order / deposit / manual |
| reference_id | integer, nullable | FK to orders.id or deposits.id if linked |
| notes | text, nullable | required for adjustments (FR-35) |
| created_by | FK → admins.id / employees.id | |
| created_at | timestamp | |

---

## 5. Key Business Rules

1. **Never overwrite price/rate history** — every change to cylinder price or deposit rate closes the old record (`effective_to`) and opens a new one. This is the core requirement behind FR-13 and FR-17.
2. Every order and deposit transaction **snapshots the amount and links to the price/rate record** that was active at that moment — so historical financial records stay accurate even if prices change later.
3. Only Admin can change cylinder price and deposit rate (assumed — confirm if any employee should ever be allowed this).
4. Employees can only see/do what their assigned permissions allow.
5. Customers have no login; all their records are entered by staff.
6. **Every stock movement is logged** — no direct edits to `item_stock.qty_available`; it only changes as a result of a row in `stock_movements` (keeps the audit trail trustworthy).
7. Marking an order **Delivered** automatically creates a `stock_movements` row for the cylinder item (full stock decreases) — and, if the exchange model is confirmed (FR-33), a second row for empty stock increasing.
8. Whether an item tracks full/empty vs. a single count is determined by its `tracks_full_empty` flag in the `items` master — this keeps cylinders and accessories on the same stock engine without forcing full/empty onto items that don't need it.

---

## 6. Non-Functional Requirements

- **Security:** Role-based access control (RBAC), hashed passwords, permission checks on every restricted action.
- **Audit trail:** Who created/edited each order, deposit, price change, item, and stock movement, and when.
- **Data integrity:** Price/rate history must be immutable once closed (no editing past records); stock balance must only move via logged transactions.
- **Usability:** Employees likely use this on mobile phones day-to-day — UI should be mobile-responsive.
- **Backup:** Regular database backups (financial and stock data).

---

## 7. Suggested Tech Stack (optional — based on your usual stack)

Since this looks like the kind of build you'd do yourself:
- **Backend:** Laravel (PHP) — REST API or Blade-based admin panel
- **Frontend:** Next.js/React for a dedicated dashboard, or Laravel Blade + Livewire if you want to keep it single-stack and lighter for a small business
- **Database:** MySQL
- **Auth:** Laravel Breeze/Sanctum for admin+employee login, with a custom `permissions` pivot table for RBAC

This is a suggestion, not a requirement — happy to adjust if you have a different stack in mind for this project.

---

## 8. Assumptions Made (please confirm/correct)

These were assumed to keep this draft moving — flag any that are wrong and we'll revise:

1. Orders have a status field (pending/delivered/cancelled) — not stated explicitly.
2. Order/deposit `amount` can be manually overridden by staff, not strictly forced to `qty × price`.
3. Deposits may need a **refund/return** flow when a customer gives back a cylinder — not stated, but common in this business model.
4. Only Admin (not employees) can change cylinder price or deposit rate.
5. Customer minimum fields: name, phone, address.
6. Only cylinder-category items track full/empty stock; other items (regulator, wire, etc.) track a single stock count.
7. The business follows the standard LPG **exchange model** (empty-for-full swap at delivery) — this drives the auto stock-movement rule in FR-33.
8. Non-cylinder items (regulator, wire, etc.) are tracked as stock only — not sold/billed through Orders in this version.
9. Reports/export functionality is wanted but not detailed.

---

## 9. Open Questions for Next Step

- Do orders need delivery address / delivery person assignment, or is this purely a booking + billing record?
- Should there be an invoice/receipt generation feature?
- Any GST/tax fields needed on orders?
- Should non-cylinder items (regulator, wire, etc.) ever be **sold/billed via Orders** (multi-item orders), or are they purely internal stock (e.g., given free with a new connection, used for repairs)?
- What item **categories** are actually needed (cylinder, accessory, spare part, safety equipment...)?
- If multiple cylinder sizes are introduced later as separate items, should price and deposit-rate history move to being **per-item** (`item_id`) instead of the current single global tables?
- Should low-stock alerts (FR-37) be included, and if so, what threshold per item?
- Does the exchange model (FR-33) actually apply, or does the customer keep the cylinder and only the deposit/refund cycle governs ownership?

---

*This is a working draft meant to be refined step by step. Once you confirm or correct the assumptions above, the next step can be a detailed API/screen-level spec or a database schema/ER diagram.*
