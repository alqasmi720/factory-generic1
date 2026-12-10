<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Reports\ReportData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportPhaseGTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_numbers_separate_allocated_received_advance_and_voided_payment(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-G', 'name' => 'Report Customer', 'opening_balance' => '20.00',
            'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $supplierId = DB::table('suppliers')->insertGetId([
            'code' => 'SUP-G', 'name' => 'Report Supplier', 'opening_balance' => '10.00',
            'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'number' => 'ORD-G', 'customer_id' => $customerId, 'ordered_at' => '2027-01-10 10:00:00',
            'status' => 'Pending', 'total' => '100.00', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $purchaseId = DB::table('purchases')->insertGetId([
            'number' => 'PUR-G', 'supplier_id' => $supplierId, 'purchased_at' => '2027-01-11 10:00:00',
            'description' => 'General supply', 'total' => '80.00', 'status' => 'Open',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $paidId = DB::table('customer_payments')->insertGetId([
            'customer_id' => $customerId, 'order_id' => $orderId, 'paid_at' => '2027-01-12 10:00:00',
            'amount' => '50.00', 'method' => 'Cash', 'number' => 'CR-G', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('customer_payment_allocations')->insert([
            'customer_payment_id' => $paidId, 'order_id' => $orderId, 'amount' => '50.00',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $voidId = DB::table('customer_payments')->insertGetId([
            'customer_id' => $customerId, 'order_id' => $orderId, 'paid_at' => '2027-01-13 10:00:00',
            'amount' => '20.00', 'method' => 'Cash', 'number' => 'CR-G-VOID',
            'voided_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('customer_payment_allocations')->insert([
            'customer_payment_id' => $voidId, 'order_id' => $orderId, 'amount' => '20.00',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $advanceId = DB::table('customer_payments')->insertGetId([
            'customer_id' => $customerId, 'order_id' => null, 'paid_at' => '2027-01-14 10:00:00',
            'amount' => '30.00', 'method' => 'Cash', 'number' => 'CR-G-ADV',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertNotEmpty($advanceId);

        $supplierPaidId = DB::table('supplier_payments')->insertGetId([
            'supplier_id' => $supplierId, 'purchase_id' => $purchaseId, 'paid_at' => '2027-01-15 10:00:00',
            'amount' => '25.00', 'method' => 'Cash', 'number' => 'SP-G',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('supplier_payment_allocations')->insert([
            'supplier_payment_id' => $supplierPaidId, 'purchase_id' => $purchaseId, 'amount' => '25.00',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $filters = [
            'period' => 'custom', 'preset' => 'custom', 'from' => '2027-01-01',
            'to' => '2027-01-31', 'report_type' => 'summary', 'customer_id' => '',
            'supplier_id' => '', 'show_items' => true,
        ];
        $summary = app(ReportData::class)->summaryReport($filters);

        self::assertSame(100.0, $summary['sales_owed']);
        self::assertSame(50.0, $summary['sales_received']);
        self::assertSame(50.0, $summary['sales_remaining']);
        self::assertSame(80.0, $summary['purchases_owed']);
        self::assertSame(25.0, $summary['purchases_paid']);
        self::assertSame(55.0, $summary['purchases_remaining']);
        self::assertSame(30.0, $summary['customer_advances']);

        $this->get('/?page_name=reports&report_type=summary&period=custom&from=2027-01-01&to=2027-01-31')
            ->assertOk()
            ->assertSee('Unallocated advance payments');

        $this->get('/reports/print?'.http_build_query([
            'report_type' => 'summary', 'period' => 'custom',
            'from' => '2027-01-01', 'to' => '2027-01-31',
        ]))->assertOk()->assertSee('Overall summary');
    }

    public function test_empty_period_and_custom_invoice_fields_remain_valid(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-G2', 'name' => 'Customer Urdu', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'number' => 'ORD-G2', 'customer_id' => $customerId,
            'ordered_at' => '2027-02-01 10:00:00', 'status' => 'Pending',
            'total' => '12.50', 'custom_fields' => json_encode(['note' => 'Test value']),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('order_items')->insert([
            'order_id' => $orderId, 'description' => 'Item',
            'quantity' => 1, 'unit_price' => '12.50', 'line_total' => '12.50',
            'custom_fields' => '[]', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $filters = [
            'period' => 'custom', 'preset' => 'custom', 'from' => '2028-01-01',
            'to' => '2028-01-31', 'report_type' => 'summary', 'customer_id' => '',
            'supplier_id' => '', 'show_items' => true,
        ];
        $summary = app(ReportData::class)->summaryReport($filters);
        self::assertSame(0.0, $summary['sales_owed']);
        self::assertSame(0.0, $summary['sales_received']);

        $this->get('/documents/orders/'.$orderId.'/invoice')
            ->assertOk()->assertSee('ORD-G2');
    }

    public function test_excel_export_is_available_when_zip_is_enabled(): void
    {
        if (!extension_loaded('zip')) {
            $this->markTestSkipped('PHP zip extension is unavailable.');
        }
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-G3', 'name' => 'Excel Customer', 'active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('orders')->insert([
            'number' => 'ORD-G3', 'customer_id' => $customerId,
            'ordered_at' => '2027-01-10 10:00:00', 'status' => 'Pending',
            'total' => '25.00', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get('/reports/excel?'.http_build_query([
            'period' => 'custom', 'from' => '2027-01-01', 'to' => '2027-01-31',
            'report_type' => 'summary',
        ]))->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
