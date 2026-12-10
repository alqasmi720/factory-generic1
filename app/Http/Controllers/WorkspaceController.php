<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\OperationalLedger;

class WorkspaceController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user() && $request->user()->active, 403, 'Your staff account is inactive.');
        $page = $request->query('page_name', 'dashboard');
        if ($request->user()->role==='Operational Staff' && in_array($page,['customers','customer','new-customer','suppliers','supplier','new-supplier','new-order','edit-order','reports','transactions','allocate','purchases','purchase','new-purchase','audit','settings','users','imports','expenses','departments','payroll'])) abort(403);
        if ($request->user()->role==='Accounts Staff' && in_array($page,['departments','users','settings','audit','imports','backup','new-product','edit-product','new-order','edit-order'])) abort(403);
        if (in_array($page,['users','settings']) && $request->user()->role !== 'Administrator / Owner') abort(403);
        if (in_array($page,['reports','transactions']) && $request->user()->role === 'Operational Staff') abort(403);
        $data = [
            'page' => $page,
            'query' => $request->query(),
            'editing' => false,
            'editItems' => collect(),
            'sidebarActiveOrders' => DB::table('orders')->whereIn('status',['Pending','In Production','Ready for Delivery'])->count(),
            'sidebarOverdueOrders' => 0,
            'sidebarPaymentCount' => $request->user()->role === 'Operational Staff' ? 0
                : DB::table('customer_payments')->whereNull('voided_at')->whereDate('paid_at',today())->count()
                    + DB::table('supplier_payments')->whereNull('voided_at')->whereDate('paid_at',today())->count(),
            'sidebarOverdueInstallments' => $request->user()->role === 'Operational Staff' ? 0 : (function () {
                $count = 0;
                foreach (DB::table('order_installment_schedules')->distinct()->pluck('order_id') as $orderId) {
                    foreach (app(\App\Services\InstallmentScheduleService::class)->scheduleForOrder((int) $orderId) as $row) {
                        if (bccomp((string) $row['remaining'], '0.00', 2) > 0 && $row['due_date'] < today()->toDateString()) $count++;
                    }
                }
                return $count;
            })(),
        ];
        $data = app(\App\Http\Controllers\BackupController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\Search\SearchController::class)->globalResults($request, $page, $data);
        $data = app(\App\Http\Controllers\Dashboard\DashboardController::class)->prepareDashboard($request, $page, $data);
        $data = app(\App\Http\Controllers\Parties\PartyController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\Orders\OrderController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\Purchases\PurchaseController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\EmployeeController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\AttendanceController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\PayrollController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\DepartmentController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\Expenses\ExpenseController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\Payments\PaymentController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\Users\UserController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\Settings\SettingsController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\AdminWorkspaceController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\Reports\ReportController::class)->prepareWorkspace($request, $page, $data);
        $data = app(\App\Http\Controllers\InstallmentController::class)->prepareWorkspace($request, $page, $data);
        $data['ledger'] = app(OperationalLedger::class);
        return view('factory', $data);
    }

}
