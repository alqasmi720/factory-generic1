<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\DocumentNumber;
use App\Services\InstallmentScheduleService;
use App\Services\OrderFieldService;
use App\Services\OrderPricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function saveOrder(Request $request, OrderPricingService $pricing, AuditLogger $audit, DocumentNumber $numbers, InstallmentScheduleService $schedules, OrderFieldService $fields)
    {
        $v = $request->validate([
            'customer_id' => 'nullable|required_without:new_customer.name|exists:customers,id',
            'new_customer.name' => 'nullable|required_without:customer_id|string|max:160',
            'new_customer.business_name' => 'nullable|string|max:160',
            'new_customer.phone' => 'nullable|string|max:60',
            'new_customer.address' => 'nullable|string|max:2000',
            'ordered_at' => 'nullable|date',
            'initial_payment' => 'nullable|numeric|min:0|max:999999999999.99|decimal:0,2',
            'payment_method' => 'nullable|string|max:40', 'payment_reference' => 'nullable|string|max:120',
            'payment_type' => 'nullable|in:full,installments',
            'installment_plan_id' => 'nullable|required_if:payment_type,installments|integer|exists:installment_plans,id',
            'installment_duration' => 'nullable|integer|min:1|max:120',
            'down_payment_percent' => 'nullable|numeric|min:0|max:100',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1|max:10000000',
            'items.*.unit_price' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
        ]);
        $request->validate($fields->rules('order') + $fields->rules('order_item'));
        $v['custom_fields'] = $fields->values((array) $request->input('custom_fields', []), 'order');
        foreach ($v['items'] as $index => $item) {
            $v['items'][$index]['custom_fields'] = $fields->values((array) $request->input("items.$index.custom_fields", []), 'order_item');
            $v['items'][$index]['line_total'] = $pricing->lineTotal($item['quantity'], $item['unit_price']);
        }
        $originalTotal = $pricing->orderTotal($v['items']);
        $plan = null;
        $schedule = null;
        $total = $originalTotal;
        if (($v['payment_type'] ?? 'full') === 'installments') {
            $plan = DB::table('installment_plans')->where('id', $v['installment_plan_id'])->where('active', true)->first() ?? abort(422, 'Choose an active installment plan.');
            $overrides = [];
            if (!empty($v['installment_duration']) || isset($v['down_payment_percent'])) {
                abort_unless((bool) $plan->allow_overrides, 422, 'This plan does not allow overrides.');
                if (!empty($v['installment_duration'])) $overrides['duration'] = (int) $v['installment_duration'];
                if (isset($v['down_payment_percent']) && $v['down_payment_percent'] !== '') $overrides['down_payment_percent'] = $v['down_payment_percent'];
            }
            $schedule = $schedules->build($originalTotal, (array) $plan, (string) ($v['ordered_at'] ?? now()->toDateString()), $overrides);
            $total = $schedule['total_payable'];
            $v['initial_payment'] = $schedule['down_payment'];
        }
        $initialPayment = (string) ($v['initial_payment'] ?? '0.00');
        abort_if(bccomp($initialPayment, $total, 2) > 0, 422, 'Initial payment cannot exceed the order total.');

        $created = DB::transaction(function () use ($v, $total, $originalTotal, $plan, $schedule, $numbers, $initialPayment) {
            $customerId = $v['customer_id'] ?? null;
            $newCustomer = null;
            if (!$customerId) {
                $newCustomer = $v['new_customer'];
                $next = (int) DB::table('customers')->lockForUpdate()->max('id') + 1;
                $code = 'CUS-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
                while (DB::table('customers')->where('code', $code)->exists()) $code = 'CUS-' . str_pad((string) ++$next, 4, '0', STR_PAD_LEFT);
                $customerId = DB::table('customers')->insertGetId([
                    'code' => $code, 'name' => $newCustomer['name'], 'business_name' => $newCustomer['business_name'] ?? null,
                    'phone' => $newCustomer['phone'] ?? null, 'address' => $newCustomer['address'] ?? null,
                    'active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $orderId = DB::table('orders')->insertGetId([
                'number' => $numbers->next('order', 'ORD'), 'customer_id' => $customerId,
                'ordered_at' => $v['ordered_at'] ?? now(), 'status' => 'Pending', 'total' => $total,
                'custom_fields' => json_encode($v['custom_fields']), 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($v['items'] as $item) DB::table('order_items')->insert([
                'order_id' => $orderId, 'description' => $item['description'], 'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'], 'line_total' => $item['line_total'],
                'custom_fields' => json_encode($item['custom_fields']), 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($schedule) {
                DB::table('order_installment_terms')->insert([
                    'order_id' => $orderId, 'installment_plan_id' => $plan->id, 'terms_snapshot' => json_encode((array) $plan),
                    'original_total' => $originalTotal, 'total_payable' => $total, 'created_at' => now(), 'updated_at' => now(),
                ]);
                foreach ($schedule['schedule'] as $row) DB::table('order_installment_schedules')->insert($row + ['order_id' => $orderId, 'created_at' => now(), 'updated_at' => now()]);
            }
            if (bccomp($initialPayment, '0.00', 2) > 0) {
                $paymentId = DB::table('customer_payments')->insertGetId([
                    'customer_id' => $customerId, 'order_id' => $orderId, 'paid_at' => now(), 'amount' => $initialPayment,
                    'method' => $v['payment_method'] ?? 'Cash', 'reference' => $v['payment_reference'] ?? null,
                    'number' => $numbers->next('customer_payment', 'CR'), 'recorded_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('customer_payment_allocations')->insert(['customer_payment_id' => $paymentId, 'order_id' => $orderId, 'amount' => $initialPayment, 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('order_status_histories')->insert(['order_id' => $orderId, 'from_status' => null, 'to_status' => 'Pending', 'changed_at' => now(), 'changed_by' => auth()->user()?->name, 'created_at' => now(), 'updated_at' => now()]);
            return compact('orderId', 'customerId', 'newCustomer');
        });
        if ($created['newCustomer']) $audit->record('created', 'customer', $created['customerId'], null, $created['newCustomer']);
        $audit->record('created', 'order', $created['orderId'], null, ['total' => $total, 'customer_id' => $created['customerId']]);
        return redirect('/?page_name=order&id=' . $created['orderId'])->with('success', 'Order created.');
    }

    public function updateOrder(Request $request, int $id)
    {
        $v = $request->validate(['status' => 'required|in:Pending,In Production,Ready for Delivery,Delivered,Cancelled']);
        abort_if(auth()->user()->role === 'Operational Staff' && $v['status'] === 'Cancelled', 403);
        $old = DB::table('orders')->where('id', $id)->first() ?? abort(404);
        if ($v['status'] === 'Cancelled') {
            $paid = DB::table('customer_payment_allocations as a')->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')->where('a.order_id', $id)->whereNull('p.voided_at')->sum('a.amount');
            abort_if(bccomp((string) $paid, '0.00', 2) > 0, 422, 'Reallocate or refund order payments before cancellation.');
        }
        DB::transaction(function () use ($id, $v, $old) {
            DB::table('orders')->where('id', $id)->update($v + ['updated_at' => now()]);
            if ($old->status !== $v['status']) DB::table('order_status_histories')->insert(['order_id' => $id, 'from_status' => $old->status, 'to_status' => $v['status'], 'changed_at' => now(), 'changed_by' => auth()->user()->name, 'created_at' => now(), 'updated_at' => now()]);
        });
        app(AuditLogger::class)->record('updated', 'order', $id, (array) $old, $v);
        return back()->with('success', 'Order status updated.');
    }

    public function updateOrderDetails(Request $request, int $id, OrderPricingService $pricing, AuditLogger $audit, OrderFieldService $fields)
    {
        abort_if(DB::table('order_installment_terms')->where('order_id', $id)->exists(), 422, 'Installment orders must be rescheduled using the Reschedule action.');
        $v = $request->validate(['customer_id' => 'required|exists:customers,id', 'ordered_at' => 'required|date', 'items' => 'required|array|min:1', 'items.*.description' => 'required|string|max:255', 'items.*.quantity' => 'required|integer|min:1|max:10000000', 'items.*.unit_price' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2']);
        $request->validate($fields->rules('order') + $fields->rules('order_item'));
        $v['custom_fields'] = $fields->values((array) $request->input('custom_fields', []), 'order');
        foreach ($v['items'] as $i => $item) {
            $v['items'][$i]['custom_fields'] = $fields->values((array) $request->input("items.$i.custom_fields", []), 'order_item');
            $v['items'][$i]['line_total'] = $pricing->lineTotal($item['quantity'], $item['unit_price']);
        }
        $total = $pricing->orderTotal($v['items']);
        DB::transaction(function () use ($id, $v, $total, $audit) {
            $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            abort_unless($order->status === 'Pending', 403, 'Only pending orders can be edited.');
            $paid = DB::table('customer_payment_allocations as a')->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')->where('a.order_id', $id)->whereNull('p.voided_at')->sum('a.amount');
            abort_if(bccomp((string) $paid, $total, 2) > 0, 422, 'Revised total cannot be less than allocated payments.');
            $before = ['customer_id' => $order->customer_id, 'total' => $order->total, 'items' => DB::table('order_items')->where('order_id', $id)->get()->toArray()];
            DB::table('orders')->where('id', $id)->update(['customer_id' => $v['customer_id'], 'ordered_at' => $v['ordered_at'], 'total' => $total, 'custom_fields' => json_encode($v['custom_fields']), 'updated_at' => now()]);
            DB::table('order_items')->where('order_id', $id)->delete();
            foreach ($v['items'] as $item) DB::table('order_items')->insert(['order_id' => $id, 'description' => $item['description'], 'quantity' => $item['quantity'], 'unit_price' => $item['unit_price'], 'line_total' => $item['line_total'], 'custom_fields' => json_encode($item['custom_fields']), 'created_at' => now(), 'updated_at' => now()]);
            $audit->record('edited', 'order', $id, $before, ['customer_id' => $v['customer_id'], 'total' => $total, 'items' => $v['items']]);
        });
        return redirect('/?page_name=order&id=' . $id)->with('success', 'Order details updated.');
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'orders') {
            $query = DB::table('orders')->join('customers', 'customers.id', '=', 'orders.customer_id')->select('orders.*', 'customers.name as customer')
                ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where('number', 'like', "%$s%")->orWhere('customers.name', 'like', "%$s%")))
                ->when($request->active, fn ($q) => $q->whereIn('orders.status', ['Pending', 'In Production', 'Ready for Delivery']))
                ->when($request->customer_id, fn ($q, $id) => $q->where('orders.customer_id', $id))
                ->when($request->status, fn ($q, $status) => $q->where('orders.status', $status))
                ->when($request->from, fn ($q, $date) => $q->whereDate('ordered_at', '>=', $date))
                ->when($request->to, fn ($q, $date) => $q->whereDate('ordered_at', '<=', $date))->latest('ordered_at');
            $data['rows'] = $query->paginate(12)->withQueryString();
            $ids = collect($data['rows']->items())->pluck('id');
            $data['paidByOrder'] = DB::table('customer_payment_allocations as a')->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')->whereIn('a.order_id', $ids)->whereNull('p.voided_at')->select('a.order_id')->selectRaw('sum(a.amount) as paid')->groupBy('a.order_id')->pluck('paid', 'a.order_id')->all();
            $data['customersList'] = DB::table('customers')->where('active', true)->orderBy('name')->get();
            $data['orderReceivables'] = DB::table('customers')->sum('opening_balance') + DB::table('orders')->whereNotIn('status', ['Cancelled'])->sum('total') - DB::table('customer_payments')->whereNull('voided_at')->sum('amount');
            $data['periodPayments'] = DB::table('customer_payments')->whereNull('voided_at')->when($request->from, fn ($q, $d) => $q->whereDate('paid_at', '>=', $d))->when($request->to, fn ($q, $d) => $q->whereDate('paid_at', '<=', $d))->sum('amount');
            $data['listFields'] = DB::table('field_definitions')->where('scope', 'order')->where('is_active', true)->where('show_on_list', true)->orderBy('sort_order')->get();
        }
        if (in_array($page, ['new-order', 'edit-order'], true)) {
            $data['customersList'] = DB::table('customers')->where('active', true)->orderBy('name')->get();
            $data['installmentPlans'] = DB::table('installment_plans')->where('active', true)->orderBy('duration')->get();
            $data['orderFields'] = app(OrderFieldService::class)->definitions('order');
            $data['itemFields'] = app(OrderFieldService::class)->definitions('order_item');
            $data['coreFields'] = collect(app(OrderFieldService::class)->coreDefinitions())->keyBy('key');
            $data['editing'] = $page === 'edit-order';
            $data['selectedCustomer'] = $request->customer_id;
            if ($data['editing']) {
                $data['record'] = DB::table('orders')->where('id', $request->id)->first() ?? abort(404);
                abort_unless($data['record']->status === 'Pending', 403, 'Only pending orders can be edited.');
                $data['selectedCustomer'] = $data['record']->customer_id;
                $data['editItems'] = DB::table('order_items')->where('order_id', $request->id)->get();
            }
        }
        if ($page === 'order') {
            $data['record'] = DB::table('orders')->join('customers', 'customers.id', '=', 'orders.customer_id')->select('orders.*', 'customers.name as customer', 'customers.code as customer_code')->where('orders.id', $request->id)->first() ?? abort(404);
            $data['items'] = DB::table('order_items')->where('order_id', $request->id)->get();
            $data['payments'] = DB::table('customer_payments')->join('customer_payment_allocations', 'customer_payment_allocations.customer_payment_id', '=', 'customer_payments.id')->where('customer_payment_allocations.order_id', $request->id)->whereNull('customer_payments.voided_at')->select('customer_payments.*', 'customer_payment_allocations.amount as allocated_amount')->latest('paid_at')->get();
            $data['paid'] = DB::table('customer_payment_allocations')->join('customer_payments', 'customer_payments.id', '=', 'customer_payment_allocations.customer_payment_id')->where('customer_payment_allocations.order_id', $request->id)->whereNull('customer_payments.voided_at')->sum('customer_payment_allocations.amount');
            $data['orderFields'] = DB::table('field_definitions')->where('scope', 'order')->where('is_active', true)->where('show_on_form', true)->orderBy('sort_order')->get();
            $data['itemFields'] = DB::table('field_definitions')->where('scope', 'order_item')->where('is_active', true)->where('show_on_form', true)->orderBy('sort_order')->get();
            $data['coreFields'] = collect(app(OrderFieldService::class)->coreDefinitions())->keyBy('key');
            if (DB::table('order_installment_terms')->where('order_id', $request->id)->exists()) {
                $rows = DB::table('order_installment_schedules')->where('order_id', $request->id)->orderBy('due_date')->orderBy('number')->get()->map(fn ($row) => (array) $row)->all();
                $data['installmentSchedule'] = app(InstallmentScheduleService::class)->applyPayments($rows, (string) $data['paid']);
                $data['installmentTerms'] = DB::table('order_installment_terms')->where('order_id', $request->id)->first();
            }
        }
        if ($page === 'production') $data['orders'] = DB::table('orders')->join('customers', 'customers.id', '=', 'orders.customer_id')->select('orders.*', 'customers.name as customer')->whereIn('orders.status', ['Pending', 'In Production', 'Ready for Delivery'])->orderBy('ordered_at')->paginate(20)->withQueryString();
        return $data;
    }
}
