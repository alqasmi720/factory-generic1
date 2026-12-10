<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerReportsTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $name, float $openingBalance = 0): int
    {
        return DB::table('customers')->insertGetId([
            'code' => 'CUS-' . strtoupper(substr(md5($name), 0, 8)),
            'name' => $name,
            'active' => true,
            'opening_balance' => $openingBalance,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function order(int $customerId, string $number, string $date, float $total): int
    {
        return DB::table('orders')->insertGetId([
            'number' => $number,
            'customer_id' => $customerId,
            'ordered_at' => $date,
            'status' => 'Pending',
            'delivery_status' => 'Pending',
            'total' => $total,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function payment(int $customerId, ?int $orderId, float $amount, string $paidAt, ?string $voidedAt = null): int
    {
        $id = DB::table('customer_payments')->insertGetId([
            'customer_id' => $customerId,
            'order_id' => $orderId,
            'paid_at' => $paidAt,
            'amount' => $amount,
            'method' => 'Cash',
            'voided_at' => $voidedAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($orderId) {
            DB::table('customer_payment_allocations')->insert([
                'customer_payment_id' => $id,
                'order_id' => $orderId,
                'amount' => $amount,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $id;
    }

    private function report(array $query = [])
    {
        return $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']))
            ->get('/?' . http_build_query(['page_name' => 'reports', 'report_type' => 'customers', 'period' => 'custom', 'from' => '2026-05-01', 'to' => '2026-05-31'] + $query));
    }

    public function test_customer_totals_include_partial_allocations_and_old_balance_but_exclude_voided_payments(): void
    {
        $customer = $this->customer('Alpha Works', 25);
        $order = $this->order($customer, 'ORD-100', '2026-05-10 09:00:00', 100);
        $this->payment($customer, $order, 30, '2026-06-02 10:00:00'); // Paid later, still counts for this order.
        $this->payment($customer, $order, 20, '2026-05-12 10:00:00', '2026-05-13 10:00:00');
        $this->payment($customer, null, 15, '2026-05-15 10:00:00'); // Advance: not part of order received.

        $this->report()->assertOk()
            ->assertSee('Alpha Works')
            ->assertSee('25.00')
            ->assertSee('100.00')
            ->assertSee('30.00')
            ->assertSee('70.00')
            ->assertSee('95.00');
    }

    public function test_all_customers_lists_each_customer_and_single_customer_filter_shows_only_selected_customer(): void
    {
        $first = $this->customer('Alpha Works');
        $second = $this->customer('Beta Works');
        $this->order($first, 'ORD-201', '2026-05-10 09:00:00', 80);
        $this->order($second, 'ORD-202', '2026-05-11 09:00:00', 40);

        $this->report()->assertOk()->assertSee('Alpha Works')->assertSee('Beta Works');

        $this->report(['customer_id' => $first])->assertOk()
            ->assertSee('Alpha Works')
            ->assertDontSee('<td>Beta Works</td>', false)
            ->assertSee('ORD-201');
    }

    public function test_customer_report_shows_no_records_for_empty_period(): void
    {
        $customer = $this->customer('No Orders Customer');
        $this->order($customer, 'ORD-OLD', '2026-04-30 23:59:59', 100);

        $this->report()->assertOk()->assertSee('No customer orders found for this period.');
    }

    public function test_customer_print_statement_includes_order_items_when_enabled(): void
    {
        $customer = $this->customer('Print Customer');
        $orderId = $this->order($customer, 'ORD-PRINT', '2026-05-10 09:00:00', 100);
        DB::table('order_items')->insert([
            'order_id' => $orderId,
            'product_type' => 'Corrugated carton',
            'product_name' => 'Shipping carton',
            'length' => 20,
            'width' => 15,
            'height' => 10,
            'unit' => 'cm',
            'quantity' => 2,
            'unit_price' => 50,
            'line_total' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']))
            ->get('/reports/print?' . http_build_query([
                'report_type' => 'customers', 'customer_id' => $customer, 'period' => 'custom',
                'from' => '2026-05-01', 'to' => '2026-05-31', 'show_items' => 1,
            ]))
            ->assertOk()
            ->assertSee('Shipping carton')
            ->assertSee('20');

        $this->report(['customer_id' => $customer, 'show_items' => 1])
            ->assertOk()
            ->assertSee('Shipping carton')
            ->assertSee('Qty 2');
    }
}
