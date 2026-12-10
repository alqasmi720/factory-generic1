<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function prepareDashboard(Request $request, string $page, array $data): array
    {
        if ($page === 'dashboard') {
            $data += [
                'customers' => DB::table('customers')->where('active', 1)->count(), 'suppliers' => DB::table('suppliers')->where('active', 1)->count(),
                'activeOrders' => DB::table('orders')->whereIn('status', ['Pending','In Production','Ready for Delivery'])->count(),
                'ready' => DB::table('orders')->where('status','Ready for Delivery')->count(),
                'todayOrders' => DB::table('orders')->whereDate('ordered_at', today())->count(),
                'scheduledDeliveries' => DB::table('orders')->whereNotIn('status',['Delivered','Cancelled'])->whereDate('expected_at','>=',today())->count(),
                'todayUnitsOrdered' => DB::table('order_items')->join('orders','orders.id','=','order_items.order_id')->whereNotIn('orders.status',['Cancelled'])->whereDate('orders.ordered_at',today())->sum('order_items.quantity'),
                'orderValue' => DB::table('orders')->whereNotIn('status',['Cancelled'])->sum('total'),
                'pendingOrders' => DB::table('orders')->where('status','Pending')->count(),
                'inProductionOrders' => DB::table('orders')->where('status','In Production')->count(),
                'todayExpenses' => DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at', today())->sum('amount'),
                'todayExpenseCount' => DB::table('expenses')->whereNull('voided_at')->whereDate('spent_at',today())->count(),
                'todayCustomerPaymentCount' => DB::table('customer_payments')->whereNull('voided_at')->whereDate('paid_at',today())->count(),
                'presentEmployees' => DB::table('employee_attendance')->whereDate('work_date',today())->where('status','Present')->count(),
                'checkedInEmployees' => DB::table('employee_attendance')->whereDate('work_date',today())->whereNotNull('checked_in_at')->whereNull('checked_out_at')->count(),
                'receivable' => DB::table('customers')->sum('opening_balance') + DB::table('orders')->whereNotIn('status',['Cancelled'])->sum('total') - DB::table('customer_payments')->whereNull('voided_at')->sum('amount'),
                'payable' => DB::table('suppliers')->sum('opening_balance') + DB::table('purchases')->where('status','Open')->sum('total') - DB::table('supplier_payments')->whereNull('voided_at')->sum('amount'),
                'receivedToday' => DB::table('customer_payments')->whereNull('voided_at')->whereDate('paid_at', today())->sum('amount'), 'paidToday' => DB::table('supplier_payments')->whereNull('voided_at')->whereDate('paid_at', today())->sum('amount'),
                'recentOrders' => DB::table('orders')->join('customers','customers.id','=','orders.customer_id')->select('orders.*','customers.name as customer')->latest('orders.ordered_at')->limit(7)->get(),
                'recentCustomerPayments' => DB::table('customer_payments')->whereNull('voided_at')->join('customers','customers.id','=','customer_payments.customer_id')->select('customer_payments.*','customers.name as party')->latest('paid_at')->limit(5)->get(),
                'recentSupplierPayments' => DB::table('supplier_payments')->whereNull('voided_at')->join('suppliers','suppliers.id','=','supplier_payments.supplier_id')->select('supplier_payments.*','suppliers.name as party')->latest('paid_at')->limit(5)->get(),
                'pendingOrderInvoices' => DB::table('orders')->join('customers','customers.id','=','orders.customer_id')
                    ->select('orders.*','customers.name as party_name')
                    ->whereNotIn('orders.status',['Cancelled'])
                    ->whereRaw('orders.total > (select coalesce(sum(a.amount),0) from customer_payment_allocations a join customer_payments p on p.id=a.customer_payment_id where a.order_id=orders.id and p.voided_at is null)')
                    ->orderBy('orders.ordered_at')->limit(4)->get(),
                'pendingPurchaseInvoices' => DB::table('purchases')->join('suppliers','suppliers.id','=','purchases.supplier_id')
                    ->select('purchases.*','suppliers.name as party_name')
                    ->where('purchases.status','Open')
                    ->whereRaw('purchases.total > (select coalesce(sum(a.amount),0) from supplier_payment_allocations a join supplier_payments p on p.id=a.supplier_payment_id where a.purchase_id=purchases.id and p.voided_at is null)')
                    ->orderBy('purchases.purchased_at')->limit(4)->get(),
                'overdueOrders' => DB::table('orders')->join('customers','customers.id','=','orders.customer_id')
                    ->select('orders.*','customers.name as customer')
                    ->whereNotIn('orders.status',['Delivered','Cancelled'])->whereDate('orders.expected_at','<',today())
                    ->orderBy('orders.expected_at')->limit(4)->get(),
                'orderStatusBreakdown' => DB::table('orders')->select('status',DB::raw('count(*) as count'))->groupBy('status')->get(),
            ];
            $chartPeriod = $request->query('chart_period','monthly');
            abort_unless(in_array($chartPeriod,['monthly','weekly','daily'],true),404);
            $periodCount = $chartPeriod === 'daily' ? 7 : 6;
            $periods = [];
            for ($offset = $periodCount - 1; $offset >= 0; $offset--) {
                $start = match ($chartPeriod) {
                    'daily' => today()->copy()->subDays($offset),
                    'weekly' => now()->startOfWeek()->subWeeks($offset),
                    default => now()->startOfMonth()->subMonths($offset),
                };
                $end = match ($chartPeriod) {
                    'daily' => $start->copy(),
                    'weekly' => $start->copy()->endOfWeek(),
                    default => $start->copy()->endOfMonth(),
                };
                $periods[] = [
                    'start' => $start->toDateString(),
                    'end' => $end->toDateString(),
                    'label' => $chartPeriod === 'daily' ? $start->format('D') : ($chartPeriod === 'weekly' ? $start->format('M j') : $start->format('M')),
                ];
            }
            $chartOrders = DB::table('orders')->whereNotIn('status',['Cancelled'])
                ->whereDate('ordered_at','>=',$periods[0]['start'])->whereDate('ordered_at','<=',$periods[count($periods)-1]['end'])
                ->get(['ordered_at','total']);
            $data['chartPeriod'] = $chartPeriod;
            $data['orderValueChart'] = collect($periods)->map(fn($period) => [
                'label' => $period['label'],
                'value' => $chartOrders->filter(fn($order) => $order->ordered_at >= $period['start'].' 00:00:00' && $order->ordered_at <= $period['end'].' 23:59:59')->sum('total'),
            ]);
        }
        return $data;
    }
}
