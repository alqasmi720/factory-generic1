<?php

namespace App\Http\Controllers;

use App\Services\InstallmentScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InstallmentController extends Controller
{
    public function savePlan(Request $request)
    {
        abort_unless($request->user()->role === 'Administrator / Owner', 403);
        $values = $request->validate([
            'id' => 'nullable|integer|exists:installment_plans,id',
            'name' => 'required|string|max:120', 'duration' => 'required|integer|min:1|max:120',
            'additional_charge_percent' => 'required|numeric|min:0|max:1000',
            'down_payment_percent' => 'required|numeric|min:0|max:100',
            'frequency' => 'required|in:monthly,weekly,days',
            'interval_days' => 'nullable|required_if:frequency,days|integer|min:1|max:365',
            'first_due_rule' => 'required|in:from_order,after_one_period',
            'allow_overrides' => 'nullable|boolean', 'active' => 'nullable|boolean',
            'custom_distribution' => 'nullable|array', 'custom_distribution.*' => 'numeric|min:0|max:100',
            'custom_distribution_text' => 'nullable|string|max:4000',
        ]);
        if (!empty($values['custom_distribution_text'])) {
            $values['custom_distribution'] = array_values(array_filter(array_map(
                fn ($value) => is_numeric(trim($value)) ? (float) trim($value) : null,
                preg_split('/\R/', $values['custom_distribution_text'])
            ), fn ($value) => $value !== null));
        }
        unset($values['custom_distribution_text']);
        if (!empty($values['custom_distribution'])) {
            abort_unless(count($values['custom_distribution']) === (int) $values['duration'] && abs(array_sum($values['custom_distribution']) - 100) < 0.0001, 422, 'Installment percentages must add up to 100%.');
        }
        $values['custom_distribution'] = isset($values['custom_distribution']) ? json_encode(array_values($values['custom_distribution'])) : null;
        $values['active'] = $request->boolean('active');
        $values['allow_overrides'] = $request->boolean('allow_overrides');
        if (!empty($values['id'])) {
            DB::table('installment_plans')->where('id', $values['id'])->update(collect($values)->except('id')->all() + ['updated_at' => now()]);
        } else {
            DB::table('installment_plans')->insert($values + ['created_at' => now(), 'updated_at' => now()]);
        }
        return back()->with('success', 'Installment plan saved.');
    }

    public function togglePlan(int $id)
    {
        abort_unless(auth()->user()->role === 'Administrator / Owner', 403);
        DB::table('installment_plans')->where('id', $id)->update(['active' => DB::raw('not active'), 'updated_at' => now()]);
        return back()->with('success', 'Installment plan status updated.');
    }

    public function preview(Request $request, InstallmentScheduleService $schedule)
    {
        $values = $request->validate([
            'total' => 'required|numeric|min:0',
            'plan_id' => 'required|integer|exists:installment_plans,id',
            'order_date' => 'required|date',
            'duration' => 'nullable|integer|min:1|max:120',
            'down_payment_percent' => 'nullable|numeric|min:0|max:100',
            'down_payment_amount' => 'nullable|numeric|min:0',
        ]);
        $plan = (array) DB::table('installment_plans')->where('id', $values['plan_id'])->where('active', true)->first();
        abort_if(!$plan, 422, 'Choose an active installment plan.');
        abort_if((isset($values['duration']) || isset($values['down_payment_percent'])) && !$plan['allow_overrides'], 422, 'This plan does not allow overrides.');
        $overrides = array_filter([
            'duration' => $values['duration'] ?? null,
            'down_payment_percent' => $values['down_payment_percent'] ?? null,
            'down_payment_amount' => $values['down_payment_amount'] ?? null,
        ], fn ($value) => $value !== null);
        return response()->json($schedule->build($values['total'], $plan, $values['order_date'], $overrides));
    }

    public function deletePlan(Request $request, int $id)
    {
        abort_unless($request->user()->role === 'Administrator / Owner', 403);
        $used = DB::table('order_installment_terms')->where('installment_plan_id', $id)->exists();
        if ($used) {
            DB::table('installment_plans')->where('id', $id)->update(['active' => false, 'updated_at' => now()]);
            return back()->with('success', 'Plan is used by existing orders, so it was deactivated instead of deleted.');
        }
        DB::table('installment_plans')->where('id', $id)->delete();
        return back()->with('success', 'Installment plan deleted.');
    }

    public function reschedule(Request $request, int $orderId, InstallmentScheduleService $schedule)
    {
        abort_unless($request->user()->role !== 'Operational Staff', 403);
        $values = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
            'order_date' => 'required|date',
            'duration' => 'nullable|integer|min:1|max:120',
            'down_payment_percent' => 'nullable|numeric|min:0|max:100',
        ]);
        $order = DB::table('orders')->where('id', $orderId)->first() ?? abort(404);
        $paid = DB::table('customer_payment_allocations as a')->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')
            ->where('a.order_id', $orderId)->whereNull('p.voided_at')->sum('a.amount');
        abort_if(bccomp((string) $paid, '0.00', 2) > 0, 422, 'Paid schedules cannot be changed directly. Use reschedule after approval.');

        $terms = DB::table('order_installment_terms')->where('order_id', $orderId)->first() ?? abort(404, 'This order has no installment schedule.');
        $snapshot = json_decode($terms->terms_snapshot, true) ?: [];
        $snapshot = array_merge($snapshot, array_filter([
            'duration' => $values['duration'] ?? null,
            'down_payment_percent' => $values['down_payment_percent'] ?? null,
        ], fn ($value) => $value !== null));
        $result = $schedule->build((string) $terms->original_total, $snapshot, $values['order_date']);

        DB::transaction(function () use ($orderId, $values, $terms, $result, $snapshot) {
            $previous = DB::table('order_installment_schedules')->where('order_id', $orderId)->orderBy('due_date')->orderBy('number')->get()->map(fn ($row) => (array) $row)->all();
            DB::table('installment_reschedule_history')->insert([
                'order_id' => $orderId,
                'user_id' => auth()->id(),
                'reason' => $values['reason'],
                'previous_schedule' => json_encode($previous),
                'new_schedule' => json_encode($result['schedule']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('order_installment_schedules')->where('order_id', $orderId)->delete();
            foreach ($result['schedule'] as $row) {
                DB::table('order_installment_schedules')->insert($row + ['order_id' => $orderId, 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('order_installment_terms')->where('order_id', $orderId)->update([
                'total_payable' => $result['total_payable'],
                'terms_snapshot' => json_encode($snapshot),
                'updated_at' => now(),
            ]);
            DB::table('orders')->where('id', $orderId)->update(['total' => $result['total_payable'], 'updated_at' => now()]);
        });
        return back()->with('success', 'Installment schedule rescheduled.');
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page !== 'installments') return $data;
        abort_unless($request->user()->role !== 'Operational Staff', 403);
        $data['plans'] = DB::table('installment_plans')->orderBy('duration')->get();
        $data['installmentView'] = in_array($request->query('view'), ['due', 'overdue', 'schedules', 'plans'], true) ? $request->query('view') : 'overview';

        $scheduleOrderIds = DB::table('order_installment_schedules')->distinct()->pluck('order_id');
        $paidByOrder = collect();
        if ($scheduleOrderIds->isNotEmpty()) {
            $paidByOrder = DB::table('customer_payment_allocations as a')
                ->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')
                ->whereIn('a.order_id', $scheduleOrderIds)
                ->whereNull('p.voided_at')
                ->select('a.order_id')
                ->selectRaw('sum(a.amount) as paid')
                ->groupBy('a.order_id')
                ->pluck('paid', 'a.order_id');
        }

        $rows = DB::table('order_installment_schedules as s')
            ->join('orders as o', 'o.id', '=', 's.order_id')
            ->join('customers as c', 'c.id', '=', 'o.customer_id')
            ->leftJoin('order_installment_terms as t', 't.order_id', '=', 'o.id')
            ->leftJoin('installment_plans as p', 'p.id', '=', 't.installment_plan_id')
            ->orderBy('s.due_date')
            ->orderBy('s.number')
            ->get(['s.*', 's.number as schedule_number', 'o.number as order_number', 'o.status as order_status', 'o.total as order_total', 'c.id as customer_id', 'c.name as customer', 'p.name as plan']);

        $enriched = $rows->groupBy('order_id')->flatMap(function ($orderRows) use ($paidByOrder) {
            $paid = (string) ($paidByOrder->get($orderRows->first()->order_id) ?? '0.00');
            $states = app(InstallmentScheduleService::class)->applyPayments(
                $orderRows->map(fn ($row) => (array) $row)->all(),
                $paid
            );
            return collect($states)->map(function ($state) use ($orderRows) {
                $base = $orderRows->first(fn ($row) => (int) $row->id === (int) ($state['id'] ?? 0));
                return (object) array_merge((array) $base, $state);
            });
        })->filter();

        $data['dueSoon'] = $enriched->where('type', 'installment')
            ->where('remaining', '!=', '0.00')
            ->where('due_date', '>=', today()->toDateString())
            ->where('due_date', '<=', today()->addDays(30)->toDateString())
            ->sortBy('due_date')->take(10)->values();
        $data['overdueCount'] = $enriched->where('remaining', '!=', '0.00')
            ->where('due_date', '<', today()->toDateString())->count();
        $data['overdueAmount'] = $enriched->where('remaining', '!=', '0.00')
            ->where('due_date', '<', today()->toDateString())->sum(fn ($row) => (float) $row->remaining);
        $data['dueThisWeek'] = $enriched->where('type', 'installment')->where('remaining', '!=', '0.00')
            ->whereBetween('due_date', [today()->startOfWeek()->toDateString(), today()->endOfWeek()->toDateString()])->count();
        $data['dueThisMonth'] = $enriched->where('type', 'installment')->where('remaining', '!=', '0.00')
            ->whereBetween('due_date', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])->count();
        $data['collectedThisMonth'] = (float) DB::table('customer_payment_allocations as a')
            ->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')
            ->whereNull('p.voided_at')
            ->whereBetween('p.paid_at', [today()->startOfMonth()->toDateTimeString(), today()->endOfMonth()->toDateTimeString()])
            ->sum('a.amount');

        $data['dueRows'] = $enriched->where('type', 'installment')
            ->when($request->view_period === 'week', fn ($collection) => $collection->whereBetween('due_date', [today()->startOfWeek()->toDateString(), today()->endOfWeek()->toDateString()]))
            ->when($request->view_period === 'month', fn ($collection) => $collection->whereBetween('due_date', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()]))
            ->when($request->view_period === 'custom', fn ($collection) => $collection->whereBetween('due_date', [$request->query('from', today()->toDateString()), $request->query('to', today()->toDateString())]))
            ->when($request->customer_id, fn ($collection, $customerId) => $collection->where('customer_id', (int) $customerId))
            ->when($request->status, fn ($collection, $status) => $collection->where('status', $status))
            ->sortBy('due_date')->values();

        $data['overdueRows'] = $enriched->where('remaining', '!=', '0.00')
            ->where('due_date', '<', today()->toDateString())
            ->sortBy('due_date')->values();

        $data['scheduleOrders'] = collect($enriched)->groupBy('order_id')->map(function ($schedule) {
            $total = $schedule->sum(fn ($row) => (float) $row->amount);
            $paid = $schedule->sum(fn ($row) => (float) $row->paid);
            $remaining = $schedule->sum(fn ($row) => (float) $row->remaining);
            $next = $schedule->where('remaining', '!=', '0.00')->sortBy('due_date')->first();
            $statuses = $schedule->pluck('status');
            $status = $remaining <= 0.005 ? 'paid' : ($statuses->contains('overdue') ? 'overdue' : ($statuses->contains('partly') ? 'partly paid' : 'pending'));
            return (object) [
                'order_id' => $schedule->first()->order_id,
                'number' => $schedule->first()->order_number,
                'customer' => $schedule->first()->customer,
                'plan' => $schedule->first()->plan,
                'total' => $total,
                'paid' => $paid,
                'remaining' => $remaining,
                'next_due' => $next?->due_date,
                'status' => $status,
            ];
        })->values();
        $data['scheduleSearch'] = trim((string) $request->query('search', ''));
        if ($data['scheduleSearch'] !== '') {
            $data['scheduleOrders'] = $data['scheduleOrders']->filter(fn ($row) => stripos($row->number, $data['scheduleSearch']) !== false || stripos($row->customer, $data['scheduleSearch']) !== false)->values();
        }
        if ($request->status) $data['scheduleOrders'] = $data['scheduleOrders']->where('status', $request->status)->values();

        $data['customersList'] = DB::table('customers')->where('active', true)->orderBy('name')->get();
        return $data;
    }
}
