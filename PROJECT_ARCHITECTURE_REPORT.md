# Controller Architecture Report

Audit date: 2026-12-01

## Before

`FactoryController` combined the root workspace page loader with customer/supplier, order, payment, purchase, expense, settings, user, and employee-related write actions. Its `index()` method also assembled data for nearly every `page_name` view. Dedicated controllers already existed for products, employees, attendance, departments, payroll, backup, imports, and documents, so some module responsibilities were duplicated across the general-purpose controller and those existing controllers.

The root route was `GET /` and the module write routes were in `routes/web.php`. The write endpoints used the existing `auth` group and route-level role middleware.

## FactoryController Breakdown

All 19 original methods were inspected and assigned as follows. The private order-item preparation helper moved with the order write operations that use it.

| Original method | Responsibility / page data | After refactor |
|---|---|---|
| `index()` | Authenticated workspace shell, shared role/page gates, sidebar context, page-data dispatch | `WorkspaceController::index()` |
| `saveEmployee()` | Legacy employee creation action; no route referenced this method | `EmployeeController::saveEmployee()` |
| `markAttendance()` | Legacy attendance action; no route referenced this method | `AttendanceController::markAttendance()` |
| `payEmployee()` | Employee payment record | `Employees\EmployeePaymentController::payEmployee()` |
| `saveExpense()` | Expense creation | `Expenses\ExpenseController::saveExpense()` |
| `saveParty()` | Customer/supplier create or update | `Parties\PartyController::saveParty()` |
| `toggleParty()` | Customer/supplier archive toggle | `Parties\PartyController::toggleParty()` |
| `saveOrder()` | Order creation, item preparation, initial payment/status history | `Orders\OrderController::saveOrder()` |
| `updateOrder()` | Order and delivery status update | `Orders\OrderController::updateOrder()` |
| `updateOrderDetails()` | Pending order edit | `Orders\OrderController::updateOrderDetails()` |
| `prepareOrderItems()` | Private order item snapshot and line-total preparation | `Orders\OrderController::prepareOrderItems()` |
| `payment()` | Customer or supplier payment recording | `Payments\PaymentController::payment()` |
| `savePurchase()` | Purchase creation and initial payment | `Purchases\PurchaseController::savePurchase()` |
| `supplierPayment()` | Supplier payment recording | `Payments\PaymentController::supplierPayment()` |
| `allocatePayment()` | Payment allocation | `Payments\PaymentController::allocatePayment()` |
| `voidPayment()` | Payment voiding | `Payments\PaymentController::voidPayment()` |
| `saveSetting()` | Business setting update | `Settings\SettingsController::saveSetting()` |
| `saveUser()` | Owner-only staff account creation | `Users\UserController::saveUser()` |
| `toggleUserStatus()` | Owner-only staff account status toggle | `Users\UserController::toggleUserStatus()` |

### Workspace page-data ownership

The former `index()` page-query branches were also assigned to module controllers. Their query and validation code was moved without changing its conditions:

| Workspace pages/data | Controller method |
|---|---|
| Dashboard | `Dashboard\DashboardController::prepareDashboard()` |
| Global workspace search | `Search\SearchController::globalResults()` |
| Backup page’s saved-backup list | `BackupController::prepareWorkspace()` |
| Customer and supplier lists, details, and forms | `Parties\PartyController::prepareWorkspace()` |
| Orders, order detail/edit, production queue | `Orders\OrderController::prepareWorkspace()` |
| Purchase list and form | `Purchases\PurchaseController::prepareWorkspace()` |
| Product list, details, and forms | `ProductController::prepareWorkspace()` |
| Employee list and profile | `EmployeeController::prepareWorkspace()` |
| Attendance | `AttendanceController::prepareWorkspace()` |
| Payroll | `PayrollController::prepareWorkspace()` |
| Departments | `DepartmentController::prepareWorkspace()` |
| Expenses | `Expenses\ExpenseController::prepareWorkspace()` |
| Transactions and payment allocation page | `Payments\PaymentController::prepareWorkspace()` |
| Users | `Users\UserController::prepareWorkspace()` |
| Settings | `Settings\SettingsController::prepareWorkspace()` |
| Audit and import preview page data | `AdminWorkspaceController::prepareWorkspace()` |
| Reports | `Reports\ReportController::prepareWorkspace()` |

`WorkspaceController` now owns the root route, shared workspace access checks, shared sidebar context, module-loader orchestration, ledger view data, and final `factory` view response. It no longer contains module-specific writes or page-specific data queries.

## After

```text
app/Http/Controllers/
├── AdminWorkspaceController.php
├── AttendanceController.php
├── BackupController.php
├── Dashboard/
│   └── DashboardController.php
├── DepartmentController.php
├── DocumentController.php
├── EmployeeController.php
├── Employees/
│   └── EmployeePaymentController.php
├── Expenses/
│   └── ExpenseController.php
├── ImportController.php
├── Orders/
│   └── OrderController.php
├── Parties/
│   └── PartyController.php
├── Payments/
│   └── PaymentController.php
├── PayrollController.php
├── ProductController.php
├── Purchases/
│   └── PurchaseController.php
├── Reports/
│   └── ReportController.php
├── Search/
│   └── SearchController.php
├── Settings/
│   └── SettingsController.php
├── Users/
│   └── UserController.php
└── WorkspaceController.php
```

The existing Product, Employee, Attendance, Department, Payroll, Backup, Import, and Document controllers were reused. `AdminWorkspaceController` owns only the shared audit/import page data that did not have an existing display controller; the existing `ImportController` continues to own preview/commit actions.

## Route Changes

The public paths, HTTP methods, authentication group, and role middleware were retained. Controller targets changed for the following routes:

| Method and URL | Previous action | New action |
|---|---|---|
| `GET /` | `FactoryController@index` | `WorkspaceController@index` |
| `POST /employees/{id}/pay` | `FactoryController@payEmployee` | `Employees\EmployeePaymentController@payEmployee` |
| `POST /expenses` | `FactoryController@saveExpense` | `Expenses\ExpenseController@saveExpense` |
| `POST /parties/{type}` | `FactoryController@saveParty` | `Parties\PartyController@saveParty` |
| `POST /parties/{type}/{id}/archive` | `FactoryController@toggleParty` | `Parties\PartyController@toggleParty` |
| `POST /orders` | `FactoryController@saveOrder` | `Orders\OrderController@saveOrder` |
| `POST /orders/{id}/edit` | `FactoryController@updateOrderDetails` | `Orders\OrderController@updateOrderDetails` |
| `POST /orders/{id}` | `FactoryController@updateOrder` | `Orders\OrderController@updateOrder` |
| `POST /payments/{type}` | `FactoryController@payment` | `Payments\PaymentController@payment` |
| `POST /purchases` | `FactoryController@savePurchase` | `Purchases\PurchaseController@savePurchase` |
| `POST /supplier-payments` | `FactoryController@supplierPayment` | `Payments\PaymentController@supplierPayment` |
| `POST /payments/{type}/{id}/void` | `FactoryController@voidPayment` | `Payments\PaymentController@voidPayment` |
| `POST /payments/{type}/{id}/allocations` | `FactoryController@allocatePayment` | `Payments\PaymentController@allocatePayment` |
| `POST /settings` | `FactoryController@saveSetting` | `Settings\SettingsController@saveSetting` |
| `POST /users` | `FactoryController@saveUser` | `Users\UserController@saveUser` |
| `POST /users/{id}/toggle-status` | `FactoryController@toggleUserStatus` | `Users\UserController@toggleUserStatus` |

The employee and attendance methods `saveEmployee()` and `markAttendance()` had no route references; they were moved to their existing domain controllers. The active employee and attendance routes continue to target `EmployeeController@save` and `AttendanceController@mark` respectively.

## Files Changed

### Created

- `app/Http/Controllers/WorkspaceController.php`
- `app/Http/Controllers/Dashboard/DashboardController.php`
- `app/Http/Controllers/Search/SearchController.php`
- `app/Http/Controllers/Parties/PartyController.php`
- `app/Http/Controllers/Orders/OrderController.php`
- `app/Http/Controllers/Payments/PaymentController.php`
- `app/Http/Controllers/Purchases/PurchaseController.php`
- `app/Http/Controllers/Expenses/ExpenseController.php`
- `app/Http/Controllers/Settings/SettingsController.php`
- `app/Http/Controllers/Users/UserController.php`
- `app/Http/Controllers/Employees/EmployeePaymentController.php`
- `app/Http/Controllers/AdminWorkspaceController.php`
- `app/Http/Controllers/Reports/ReportController.php`

### Modified

- `routes/web.php` — changed controller targets while preserving endpoints and middleware.
- Existing `EmployeeController`, `AttendanceController`, `ProductController`, `DepartmentController`, `PayrollController`, and `BackupController` — added moved legacy actions and/or module page-data preparation methods.
- Existing `PartyController`, `OrderController`, `PaymentController`, `PurchaseController`, `ExpenseController`, `SettingsController`, and `UserController` — own both their extracted actions and page-data preparation where applicable.

### Removed

- `app/Http/Controllers/FactoryController.php` — its routed actions and `index()` responsibility moved to the workspace and module controllers.

No Blade templates, JavaScript, CSS, migrations, models, business calculations, or route URLs were changed in this controller refactor.

## Verification

| Check | Result |
|---|---|
| Route registration | PASS — `php artisan route:list --except-vendor` resolves 48 routes. |
| Public URLs / methods | PASS — route paths and HTTP verbs remain unchanged. |
| Middleware | PASS — route middleware declarations were retained. |
| Blade compilation | PASS — `php artisan view:cache` succeeds. |
| PHP syntax | PASS — all controller files pass `php -l`. |
| Stale `FactoryController` references | PASS — no references remain in app, routes, views, or tests. |
| Existing tests | PARTIAL — 28 pass; one pre-existing guest redirect test fails because `Tests\TestCase::setUp()` authenticates an owner and the test does not clear authentication (403 received instead of redirect). |
| Database behavior | PARTIAL — feature tests use in-memory SQLite; no production MySQL/MariaDB run was available. |
| FactoryController status | REMOVED — original 624-line controller no longer exists. The replacement workspace controller is a page compositor; module-specific queries and writes now live in their owning controllers. |

The implementation preserves the original query, validation, transaction, redirect, and authorization code while moving it to its assigned controller. The single failing test is unrelated to controller routing and was not changed.
