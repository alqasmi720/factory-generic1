# Foldline Factory Management — Feature Inventory

This document describes features found in the current source code. It is an implementation inventory, not a claim that factory-specific accounting or production rules have been validated. The main application is a Laravel 12 / PHP 8.2 server-rendered app. Most workspace screens are branches in [`resources/views/factory.blade.php`](resources/views/factory.blade.php), selected with the `page_name` query parameter and populated by [`FactoryController`](app/Http/Controllers/FactoryController.php).

## Workspace and navigation

- Authenticated staff land on a dashboard with active customer and supplier counts, active and ready orders, receivable/payable totals, today's customer receipts and supplier payments, recent orders, and recent payments.
- Sidebar navigation covers Dashboard, Customers, Orders, Production, Suppliers, Purchases, Payments & Transactions, Reports, Audit history, CSV import/opening balances, User Management, and Business settings.
- The responsive workspace includes success and validation feedback, pagination on several lists, search/filter forms, and a print action on the reports screen.
- Lists support customer/supplier text search, order search and filters, purchase search and filters, and date ranges for transactions and statements.

## Customers and suppliers

- Create and edit contacts with name, business name, phone, address, and notes. New contacts receive generated codes (`CUS-...` / `SUP-...`).
- Browse paginated customer or supplier lists and open a party profile.
- Profiles show current account metrics, order or purchase history, associated non-voided payments, and balances. Contacts can be archived/reactivated; records are retained.
- Opening balances can be assigned through the owner-only import process. The ordinary contact form does not edit opening balances.

## Customer orders

- Create orders for an active customer, with expected date, notes, and one or more product lines. Lines capture product type, optional paper grade and dimensions, unit, quantity, manually entered unit price, and notes.
- The server calculates line totals and the order total with two-decimal decimal arithmetic. Client-side JavaScript previews line and order totals. Numbered orders use a yearly sequence (`ORD-YYYY-######`).
- View order details, items, current status, delivery status, payment allocations, and outstanding balance.
- Edit order details only while status is `Pending`. The revised total cannot fall below payments already allocated to the order.
- Search and filter orders by number/customer, customer, status, payment status, outstanding balance, and order date range.
- The production queue lists Pending, In Production, and Ready for Delivery orders, ordered by expected date.
- Staff with operational access can update an order's production/delivery workflow. Delivery fields include method, dispatch timestamp, and notes; status history is recorded.

## Customer receipts and account balances

- Record customer payments with date, amount, method, reference, and notes, optionally attached to an order at entry. Payment numbers use a yearly sequence (`CP-YYYY-######`).
- Record a payment as an unallocated advance, then allocate it across one or more eligible orders later.
- Validate that allocations do not exceed either the remaining payment amount or an order's outstanding amount, and that each order belongs to the payment's customer. Cancelled orders cannot receive allocations.
- Void a customer or supplier payment with a required reason. The original row remains stored with void actor/time/reason, is excluded from balances, and the action is audited.
- Party/order balances and payment summaries exclude voided payments. The operational ledger is a receivable/payable tracker, not double-entry accounting.

## Supplier purchases and payments

- Record a supplier purchase with date, description, one total, notes, and an optional initial payment. Initial payment is recorded as Cash and allocated to that purchase.
- Purchase numbers use a yearly sequence (`PUR-YYYY-######`). Purchases are represented as a single total and have Open status.
- Browse/filter purchases by number, description, supplier, and date range; view supplier purchase and payment activity.
- Record supplier payments with date, method, reference, and notes, optionally allocating to a purchase at entry. Payment numbers use a yearly sequence (`SP-YYYY-######`).
- Allocate a payment later to one or multiple open purchases, subject to payment and purchase outstanding balances and supplier ownership.

## Reports and statements

- Dashboard and reports summarize order counts/value by status, party balances, and recent payment activity.
- Payments & Transactions lists customer receipts and supplier payments, with date filtering and pagination.
- Generate customer and supplier statements, optionally bounded by start/end dates. Statements include opening balance and dated charges/payments.
- Generate order invoices and payment receipts. Each document is available as print-friendly HTML and downloadable A4 PDF using Dompdf.
- The report screen has a browser print action. The report set does not calculate profit, cash flow, inventory valuation, or a full accounting period close.

## CSV contacts and opening balances

- Owners can upload a CSV (up to 5 MB) for customers or suppliers. Recognized columns are `name`, `business_name`, `phone`, `address`, `notes`, and `opening_balance`; `name` is required.
- Preview checks row column counts, required names, and non-negative opening balances with at most two decimal places. It marks matching name/phone records as duplicates.
- Commit is tied to the owner's session, refuses previews with row errors, skips marked duplicates, creates new contacts, and audits imported rows.
- Imported opening balances establish current receivable/payable amounts; imports do not create historical orders, purchases, or payments.

## Users, access, and audit

- Staff login supports a remember-me option, inactive-account rejection, session regeneration, logout invalidation, and throttling of login submissions (5 attempts per minute).
- Roles are Administrator / Owner, Manager, Accounts Staff, and Operational Staff. Route middleware protects writes and documents; page access is also restricted by role.
- Owners can create staff accounts with a name, email, role, and confirmed password of at least 12 characters. The `factory:create-owner` Artisan command prompts for a first owner's password and stores a hash.
- Owners can view audit history. Audited actions include party changes, order create/edit/status updates, payment and purchase activity, voids, allocations, setting changes, user creation, and imports.
- Owners can update factory name, address, phone, currency, timezone, and document footer settings.

## Runtime and data handling

- Supports MySQL/MariaDB and SQLite (including in-memory SQLite for automated tests); the configured default timezone is Asia/Karachi.
- Money is stored in decimal columns and computed with BCMath. Generated document IDs are sequenced by series and year.
- Standard Laravel cache, queue, session, and job tables are present. The current business workflows are synchronous; there is no application queue feature exposed in the UI.

## Implemented schema without a user-facing workflow

- An `expenses` table exists with category, description, amount, method, reference, recorded-by and voiding fields, but there are no expense routes or screens. Expense entry/reporting is therefore not currently available through the application.

## Scope limits and unfinished business rules

- No inventory, stock movement, material consumption, purchase line items, or expense management UI.
- Order pricing is manual. Product dimensions and paper grade are captured as descriptive fields; there is no verified factory pricing formula, unit conversion, paper rate, wastage, discount, or tax calculation.
- No payment refunds or compensating cash entries. Voiding retains history, but cancellation treatment for advances needs a confirmed business policy.
- No cheque clearance workflow, configurable fine-grained permissions, password reset, or MFA.
- Purchases have one description and total per record. Reports do not provide profit or cash-flow results, and statements are party-level operational statements rather than a complete accounting ledger.
- PDF responses have feature-test coverage according to the project README; visual page rendering is not documented as verified in the current environment.

## Source map

- Routes and role gates: [`routes/web.php`](routes/web.php), [`RoleMiddleware`](app/Http/Middleware/RoleMiddleware.php)
- Main screens and write workflows: [`FactoryController`](app/Http/Controllers/FactoryController.php), [`factory.blade.php`](resources/views/factory.blade.php)
- CSV import: [`ImportController`](app/Http/Controllers/ImportController.php)
- Invoices, receipts, and statements: [`DocumentController`](app/Http/Controllers/DocumentController.php), [`documents`](resources/views/documents)
- Ledger, pricing, numbering, audit: [`OperationalLedger`](app/Services/OperationalLedger.php), [`OrderPricingService`](app/Services/OrderPricingService.php), [`DocumentNumber`](app/Services/DocumentNumber.php), [`AuditLogger`](app/Services/AuditLogger.php)
- Database schema: [`database/migrations`](database/migrations)
- Existing workflow coverage: [`FactoryWorkflowTest.php`](tests/Feature/FactoryWorkflowTest.php)
