# Project Audit Report

Audit date: 2026-12-01

Controller decomposition follow-up: the former `FactoryController` has since been removed. Its workspace entry point and module actions/page-data loaders are documented in [PROJECT_ARCHITECTURE_REPORT.md](PROJECT_ARCHITECTURE_REPORT.md). That follow-up preserved public URLs and route middleware; its verification found 28 passing tests and the same guest redirect test setup failure noted below.

## 1. Project Overview

This is Foldline Factory Management, a staff-facing application for factory orders and production status, customer and supplier records, payment allocation, purchases, expenses, products, documents, backups/imports, and employee attendance/payroll.

- Framework: Laravel 12 (`composer.json`), PHP `^8.2`; checked locally with PHP 8.2.12.
- Database: MySQL/MariaDB is the documented deployment choice; SQLite is configured for local development and in-memory feature tests. The checked-in `database/database.sqlite` is present, but its runtime schema/data was not examined as part of the test runs.
- UI: Blade, Bootstrap 5 and Bootstrap Icons from CDNs, vanilla JavaScript, Vite/Tailwind dependencies. The main workspace uses a large Blade shell and page fragments.
- Important packages: `barryvdh/laravel-dompdf` for PDFs, Laravel Tinker, PHPUnit 11, Laravel Pint, Faker, Collision, Sail, Vite 7, Tailwind 4, Axios.
- Financial handling uses DECIMAL columns and BCMath. The README explicitly characterizes the ledger as operational rather than double-entry accounting and records several factory rules as unconfirmed.

## 2. Existing Architecture

Before this refactor, all 29 workspace Blade fragments were stored flat in `resources/views/pages/`. `resources/views/factory.blade.php` is the authenticated workspace shell and selects a fragment with a long `page_name` conditional. `FactoryController@index` handles the root route, role/page gates, queries, and data assembly for most of those fragments. Its write methods also handle customers/suppliers, orders, payments, purchases, expenses, settings, users, and employee payments.

Some responsibilities already had dedicated controllers: authentication, documents, backup, imports, products, employees, attendance, departments, and payroll. There are five service classes for audit logging, backup, document numbering, operational balances, and order pricing. Models are present for users, products, order items, and employee/payroll entities; much of the factory ledger still uses the query builder directly. Database schema is maintained in timestamped migrations. The route file is a single `routes/web.php` file.

Major current flow: `GET /` -> `FactoryController@index` -> role check and page-specific query/data setup -> `factory.blade.php` -> selected module fragment. Form posts go to the existing controller actions; those validate request data and write using DB transactions where present, then redirect to the existing `page_name` URLs. Document routes use `DocumentController` or `PayrollController` and `documents/` templates.

## 3. New Architecture

The workspace fragments are now grouped by business responsibility. The shell’s conditional branches, `page_name` values, request handlers, and fragment contents are preserved; only Blade include paths changed.

```text
app/
├── Console/Commands/       # owner provisioning
├── Http/
│   ├── Controllers/        # existing controllers, unchanged locations
│   └── Middleware/         # role gate
├── Models/                 # product and employee/payroll models
├── Providers/
└── Services/               # pricing, ledger, numbering, audit, backup
database/
├── factories/
├── migrations/
└── seeders/
resources/views/
├── admin/                  # users, settings, audit, imports, backup
├── auth/
├── dashboard/              # dashboard and global search
├── documents/
├── finance/                # expenses, transactions, reports, allocations
├── hr/                     # employees, attendance, departments, payroll
├── orders/                 # orders, detail/form, production queue
├── parties/                # customer/supplier list, form, detail
├── products/
├── purchases/
├── factory.blade.php       # workspace shell
└── factory-theme.blade.php
routes/
└── web.php
```

The controller directories were left in their existing locations because moving the mixed `FactoryController` or extracting individual actions would require broader route/controller wiring changes. Dedicated controllers already exist for several modules; the root controller’s responsibility split remains recommended work.

## 4. Files Moved

All 29 files below moved from `resources/views/pages/` without content edits:

| Old location | New location |
|---|---|
| `pages/dashboard.blade.php`, `pages/search.blade.php` | `dashboard/dashboard.blade.php`, `dashboard/search.blade.php` |
| `pages/customers-suppliers.blade.php`, `pages/customer-supplier.blade.php`, `pages/new-customer-supplier.blade.php` | same filenames under `parties/` |
| `pages/orders.blade.php`, `pages/order.blade.php`, `pages/new-order-edit-order.blade.php`, `pages/production.blade.php` | same filenames under `orders/` |
| `pages/products.blade.php`, `pages/product.blade.php`, `pages/product-form.blade.php` | same filenames under `products/` |
| `pages/purchases.blade.php`, `pages/new-purchase.blade.php` | same filenames under `purchases/` |
| `pages/expenses.blade.php`, `pages/transactions.blade.php`, `pages/reports.blade.php`, `pages/allocate.blade.php` | same filenames under `finance/` |
| `pages/employees.blade.php`, `pages/employee.blade.php`, `pages/attendance.blade.php`, `pages/departments.blade.php`, `pages/payroll.blade.php` | same filenames under `hr/` |
| `pages/users.blade.php`, `pages/settings.blade.php`, `pages/audit.blade.php`, `pages/imports.blade.php`, `pages/backup.blade.php` | same filenames under `admin/` |

`resources/views/factory.blade.php` was updated to reference these new include paths. Its existing navigation and page selection branches remain intact. Existing uncommitted changes in the order form/detail fragments and `tests/Feature/FactoryWorkflowTest.php` were preserved.

## 5. Problems Discovered

These findings are audit notes only; no business logic or schema fixes were applied.

| Severity | Module | File | Problem | Potential impact | Recommended fix |
|---|---|---|---|---|---|
| HIGH | Access control | `app/Http/Controllers/DocumentController.php:13-60`; `app/Http/Controllers/PayrollController.php:190-215`; `routes/web.php` | Document handlers look up records by supplied IDs and routes gate by broad role, but no per-record authorization or party scoping is visible. | A permitted staff member may view another customer’s invoice/statement or another employee’s payslip if that is outside their intended access. | Define intended row-level access, then add policies/scoped queries and feature tests for cross-record access. |
| HIGH | Balances | `app/Http/Controllers/FactoryController.php` (dashboard, orders, purchases); `app/Http/Controllers/DocumentController.php:25-52`; `app/Services/OperationalLedger.php` | Some aggregate receivable/payable and statement calculations subtract/include all non-voided party payments, while document allocations and `OperationalLedger` distinguish payments allocated to a specific order/purchase. Opening balances are also treated as a lump sum without transaction-level allocation. | Unallocated advances or payments against cancelled/closed documents can make aggregate summaries disagree with per-document balances or statements. | Confirm the factory’s advance/cancellation policy; centralize balance semantics and add fixtures covering allocated/unallocated/voided and cancelled/closed documents. |
| HIGH | Payroll | `app/Http/Controllers/PayrollController.php:18-145` | Generation accepts any employee ID without requiring active status or matching `pay_type`; the “all” path falls back to all active employees if no pay-type matches. Existing-period lookup is not protected by a database unique constraint. | Ineligible or wrong-period payroll may be generated; concurrent submissions can create duplicates; compensation rules may produce incorrect amounts. | Confirm payroll policy, validate eligibility/period uniqueness, add a unique key, and use a transaction-safe upsert/locking strategy with concurrency tests. |
| HIGH | Payroll | `app/Http/Controllers/PayrollController.php:150-177` | Mark-paid flow does not check/lock that the payroll is still unpaid before inserting an `employee_payments` row. | Repeated or concurrent submissions may create duplicate salary ledger entries even if the payroll ends as Paid. | Make the transition conditional and atomic, add an idempotency/unique reference for the ledger row, and test retries. |
| HIGH | Backup/restore | `app/Http/Controllers/BackupController.php`; `app/Services/DatabaseBackupService.php` | Restore uses uploaded SQL and applies it to the configured database after a weak content marker check; the code itself warns about transaction context, and restore is a destructive full-database operation. | A crafted, malformed, incompatible, or interrupted SQL restore could damage the live database. Role gating helps, but operational validation and recovery remain critical. | Review SQL parsing/import strategy, enforce size/engine compatibility, test restore on a disposable clone, and require a documented verified recovery procedure. |
| MEDIUM | Authentication | `bootstrap/app.php`; `tests/TestCase.php`; `tests/Feature/FactoryWorkflowTest.php:124-126` | There is no explicit guest redirect configuration in bootstrap; the test base authenticates an owner for every test, while the guest redirect test does not clear that authentication. The observed test gets 403 instead of its expected redirect. | The test currently does not exercise a guest request; unauthenticated navigation may not match the stated UX expectation. | Clear the test session in the guest test and explicitly configure/verify guest redirect behavior for HTML requests. |
| MEDIUM | Attendance | `app/Http/Controllers/AttendanceController.php`; `database/migrations/2026_11_23_000001_create_employee_management_tables.php` | The original migration has a unique `(employee_id, work_date)` constraint, but the later idempotent enhancement checks table/column presence and does not visibly add that unique constraint when upgrading a pre-existing attendance table. Several check-in/out and bulk operations use read-then-write logic. | Existing deployments upgraded through the conditional migration may permit duplicate day rows; concurrent requests can overwrite or race attendance state. | Inspect deployed schema state, add a safe deduplication/unique-index migration if absent, and serialize attendance transitions. |
| MEDIUM | Payroll calculations | `app/Http/Controllers/PayrollController.php:26-30, 87-90` | Bonuses, deductions, and pay are converted to floats and `basic_pay` is the full configured period amount; attendance summary is recorded but does not affect net pay. | Floating point rounding or unconfirmed proration/attendance policy can produce incorrect payroll. | Use decimal arithmetic and confirm compensation/proration rules with the business before changing calculations. |
| MEDIUM | Import | `app/Http/Controllers/ImportController.php` | Preview duplicate detection and later commit are separate; rows marked unique during preview may conflict with concurrent or repeated imports. Duplicate matching uses exact name and, only when provided, phone; there is no matching unique constraint for that business rule. | Duplicate contacts/opening balances can be imported under concurrent changes or alternate spellings. | Decide a canonical duplicate key and enforce it transactionally with database support and conflict reporting. |
| MEDIUM | Persistence/concurrency | `app/Http/Controllers/FactoryController.php` and `app/Http/Controllers/PayrollController.php` | Party/customer, payroll, and similar document numbers are sometimes derived from `MAX(id)+1`; document sequences are used for other document types. Locks on aggregate/max queries are engine-dependent and do not provide a portable sequence guarantee. | Concurrent creation may collide or fail on some supported engines/configurations. | Use the existing sequence service consistently and test concurrent creation on the production DB engine. |
| MEDIUM | Structure/maintenance | `app/Http/Controllers/FactoryController.php` (624 lines) | One controller combines dashboard/list queries and writes for many business modules. | Changes in unrelated workflows are coupled; authorization and regression review become harder. | Extract module controllers/query services incrementally with route and response parity tests. |
| LOW | Query performance | `app/Http/Controllers/DocumentController.php:25-52`; report/list queries in `FactoryController@index` | Customer/supplier statements load all historical orders and payments into PHP collections before filtering and rendering; several large list views compute broad aggregates. | Memory and response time can grow with ledger history and customer count. | Paginate or aggregate in SQL with appropriate composite indexes after measuring realistic data volumes. |
| LOW | Test coverage | `tests/` | The suite has 29 tests and covers core workflows, but the observed run has one setup-related failure; no concurrency, broad IDOR, production database engine, or end-to-end browser tests were run. | Regression gaps may miss cross-role, race, and engine-specific behaviors. | Correct the guest test setup separately, then add targeted authorization, duplicate submission, and production-engine coverage. |

## 6. Critical Risks

- **Security:** Broad role checks on invoice, receipt, statement, and payslip endpoints may permit cross-record access if staff should be restricted by customer, supplier, or employee ownership. Verify the intended access model.
- **Financial correctness:** Aggregate party balances include payments differently from allocated document balances; payroll uses floats and does not apply attendance to pay. Confirm business rules before relying on reports or payroll as authoritative.
- **Duplicate financial records:** Payroll paid transitions and payroll generation are not visibly idempotent under repeated/concurrent requests.
- **Data recovery:** SQL restore is destructive and must be tested against a disposable clone and verified backup before production use.
- **Availability/performance:** Unbounded statement history and the large root controller can become slow and difficult to change as records and modules grow.

No critical finding was confirmed as an exploitable vulnerability or demonstrated data-loss event in this static audit. The HIGH items describe plausible paths requiring policy and production-context confirmation.

## 7. Recommended Future Work

### Immediate

- Confirm intended per-record access for statements, invoices, receipts, and payslips; add scoped authorization tests.
- Have factory staff confirm balance, cancellation, advance, payroll proration, and attendance rules before changing calculations.
- Test database restore against a disposable copy using the production DB engine and document recovery steps.
- Correct the guest redirect test setup so it truly executes as a guest, then configure the intended behavior explicitly.

### Short Term

- Make payroll generation and payment transitions idempotent and enforce period uniqueness in the database.
- Verify attendance uniqueness on existing installations and guard simultaneous state updates.
- Define import duplicate identity and handle commit-time conflicts.
- Add transaction-safe document numbering to all generated records.
- Extract query/action responsibilities from `FactoryController` in small parity-tested steps.

### Long Term

- Add measured indexes and SQL aggregation/pagination for growing statements and reports.
- Expand tests for authorization boundaries, repeated submissions, concurrency, and production database compatibility.
- Establish automated encrypted off-device backups and scheduled restore drills.
- Validate pricing, inventory, tax, refunds, delivery, and accounting policies with factory staff before extending the operational ledger.

## 8. Verification Results

| Check | Result |
|---|---|
| Laravel route registration | PASS — `php artisan route:list --except-vendor` resolved 48 routes; route URLs and actions were not changed. |
| Blade compilation | PASS — `php artisan view:cache` compiled templates, including moved fragments. |
| View/config/application cache clearing | PASS — `view:clear`, `config:clear`, and `cache:clear` succeeded. |
| Existing tests | PARTIAL — `php artisan test`: 28 passed, 1 failed (guest redirect test receives 403 because shared test setup authenticates a user). No application/test fix was made for this unrelated issue. |
| PHP / Laravel runtime | PASS — PHP 8.2.12; Laravel 12 from project requirements. |
| Feature behavior after moves | PARTIAL — the full suite exercised dashboard, employee, payroll, product, backup, and order fragments; no standalone manual browser session or production database run was performed. |
| Controller/model/relationship loading | PARTIAL — route registration and feature tests load exercised controllers/models; not every model relationship was independently traversed. |
| Production database migration/constraints | NOT VERIFIED — local tests use in-memory SQLite; production MySQL/MariaDB schema and upgrade history were not available. |
| Existing working tree changes | PRESERVED — pre-existing changes to the order form/detail and workflow test remain present. |

The structural refactor changes Blade view locations and include references only. It does not claim that unverified production or business rules are correct.
