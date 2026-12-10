<?php

namespace App\Http\Controllers;

use App\Services\InstallmentScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        ]);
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
        $values = $request->validate(['total' => 'required|numeric|min:0', 'plan_id' => 'required|integer|exists:installment_plans,id', 'order_date' => 'required|date']);
        $plan = (array) DB::table('installment_plans')->where('id', $values['plan_id'])->where('active', true)->first();
        abort_if(!$plan, 422, 'Choose an active installment plan.');
        return response()->json($schedule->build($values['total'], $plan, $values['order_date']));
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page !== 'installments') return $data;
        abort_unless($request->user()->role !== 'Operational Staff', 403);
        $data['plans'] = DB::table('installment_plans')->orderBy('duration')->get();
        $data['dueSoon'] = DB::table('order_installment_schedules as s')->join('orders as o', 'o.id', '=', 's.order_id')->join('customers as c', 'c.id', '=', 'o.customer_id')->whereBetween('s.due_date', [today()->toDateString(), today()->addDays(30)->toDateString()])->orderBy('s.due_date')->limit(100)->get(['s.*', 'o.number', 'c.name as customer']);
        $data['overdueCount'] = DB::table('order_installment_schedules')->whereDate('due_date', '<', today())->count();
        return $data;
    }
}
