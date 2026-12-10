<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InstallmentWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_installment_preview_save_reschedule_and_lock(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $planId = DB::table('installment_plans')->insertGetId([
            'name' => 'Two months',
            'active' => true,
            'duration' => 2,
            'additional_charge_percent' => 10,
            'down_payment_percent' => 0,
            'frequency' => 'monthly',
            'first_due_rule' => 'after_one_period',
            'allow_overrides' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-INSTALL',
            'name' => 'Installment Customer',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/installments/preview?'.http_build_query([
            'total' => '100.00',
            'plan_id' => $planId,
            'order_date' => '2027-01-31',
        ]))->assertOk()->assertJson([
            'original_total' => '100.00',
            'total_payable' => '110.00',
            'down_payment' => '0.00',
        ]);

        $this->post('/orders', [
            'customer_id' => $customerId,
            'ordered_at' => '2027-01-31',
            'payment_type' => 'installments',
            'installment_plan_id' => $planId,
            'items' => [['description' => 'Service', 'quantity' => 1, 'unit_price' => '100.00']],
        ])->assertRedirect();
        $order = DB::table('orders')->first();

        $this->assertDatabaseHas('order_installment_terms', ['order_id' => $order->id]);
        $this->assertSame(0, bccomp('110.00', (string) DB::table('order_installment_schedules')->where('order_id', $order->id)->sum('amount'), 2));

        $this->post('/installments/orders/'.$order->id.'/reschedule', [
            'reason' => 'Customer requested corrected dates',
            'order_date' => '2027-02-01',
            'duration' => 3,
            'down_payment_percent' => 10,
        ])->assertRedirect();
        $this->assertDatabaseCount('installment_reschedule_history', 1);

        $paymentId = DB::table('customer_payments')->insertGetId([
            'customer_id' => $customerId,
            'order_id' => $order->id,
            'paid_at' => now(),
            'amount' => '11.00',
            'method' => 'Cash',
            'number' => 'CR-TEST',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('customer_payment_allocations')->insert([
            'customer_payment_id' => $paymentId,
            'order_id' => $order->id,
            'amount' => '11.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/installments/orders/'.$order->id.'/reschedule', [
            'reason' => 'Attempted late reschedule',
            'order_date' => '2027-03-01',
        ])->assertStatus(422);
    }

    public function test_installment_workspace_and_plan_delete_safety(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $unusedId = DB::table('installment_plans')->insertGetId([
            'name' => 'Unused',
            'active' => true,
            'duration' => 2,
            'additional_charge_percent' => 0,
            'down_payment_percent' => 0,
            'frequency' => 'monthly',
            'first_due_rule' => 'from_order',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get('/?page_name=installments&view=due')
            ->assertOk()
            ->assertSee('Due');

        $this->delete('/installment-plans/'.$unusedId)->assertRedirect();
        $this->assertDatabaseMissing('installment_plans', ['id' => $unusedId]);

        $usedId = DB::table('installment_plans')->insertGetId([
            'name' => 'Used',
            'active' => true,
            'duration' => 3,
            'additional_charge_percent' => 0,
            'down_payment_percent' => 0,
            'frequency' => 'monthly',
            'first_due_rule' => 'from_order',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-USED',
            'name' => 'Used Plan Customer',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'number' => 'ORD-USED',
            'customer_id' => $customerId,
            'ordered_at' => now(),
            'status' => 'Pending',
            'total' => '100.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_installment_terms')->insert([
            'order_id' => $orderId,
            'installment_plan_id' => $usedId,
            'terms_snapshot' => json_encode(['duration' => 3]),
            'original_total' => '100.00',
            'total_payable' => '100.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->delete('/installment-plans/'.$usedId)->assertRedirect();
        $this->assertDatabaseHas('installment_plans', ['id' => $usedId, 'active' => 0]);

        $operational = User::factory()->create(['role' => 'Operational Staff']);
        $this->actingAs($operational)
            ->get('/?page_name=installments')
            ->assertForbidden();
    }
}
