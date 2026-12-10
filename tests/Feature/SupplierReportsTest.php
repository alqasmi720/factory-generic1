<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupplierReportsTest extends TestCase
{
    use RefreshDatabase;

    private function supplier(string $name, float $opening = 0): int
    {
        return DB::table('suppliers')->insertGetId([
            'code' => 'SUP-' . strtoupper(substr(md5($name), 0, 8)), 'name' => $name,
            'active' => true, 'opening_balance' => $opening, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function purchase(int $supplierId, string $number, string $date, float $total, string $status = 'Open'): int
    {
        return DB::table('purchases')->insertGetId([
            'number' => $number, 'supplier_id' => $supplierId, 'purchased_at' => $date,
            'description' => 'Packaging paper stock', 'total' => $total, 'status' => $status,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function payment(int $supplierId, int $purchaseId, float $amount, string $paidAt, ?string $voidedAt = null): void
    {
        $paymentId = DB::table('supplier_payments')->insertGetId([
            'supplier_id' => $supplierId, 'purchase_id' => $purchaseId, 'paid_at' => $paidAt,
            'amount' => $amount, 'method' => 'Cash', 'voided_at' => $voidedAt,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('supplier_payment_allocations')->insert([
            'supplier_payment_id' => $paymentId, 'purchase_id' => $purchaseId,
            'amount' => $amount, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function report(array $query = [])
    {
        return $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']))
            ->get('/?' . http_build_query(['page_name' => 'reports', 'report_type' => 'suppliers', 'period' => 'custom', 'from' => '2026-05-01', 'to' => '2026-05-31'] + $query));
    }

    public function test_supplier_totals_include_closed_purchases_and_allocated_payments_but_exclude_voided_and_cancelled(): void
    {
        $supplier = $this->supplier('Paper Traders', 40);
        $closedPurchase = $this->purchase($supplier, 'PUR-CLOSED', '2026-05-10 10:00:00', 100, 'Closed');
        $this->payment($supplier, $closedPurchase, 25, '2026-06-01 09:00:00');
        $this->payment($supplier, $closedPurchase, 15, '2026-05-12 09:00:00', '2026-05-13 09:00:00');
        $this->purchase($supplier, 'PUR-CANCELLED', '2026-05-11 10:00:00', 500, 'Cancelled');

        $this->report()->assertOk()
            ->assertSee('Paper Traders')
            ->assertSee('100.00')
            ->assertSee('25.00')
            ->assertSee('75.00')
            ->assertSee('115.00');

        $this->report(['supplier_id' => $supplier])->assertOk()
            ->assertSee('PUR-CLOSED')
            ->assertSee('Closed')
            ->assertDontSee('PUR-CANCELLED')
            ->assertSee('Packaging paper stock');
    }

    public function test_single_supplier_report_shows_purchase_description_and_totals(): void
    {
        $first = $this->supplier('Paper Traders');
        $second = $this->supplier('Second Supplier');
        $this->purchase($first, 'PUR-A', '2026-05-10 10:00:00', 90);
        $this->purchase($second, 'PUR-B', '2026-05-11 10:00:00', 60);

        $this->report(['supplier_id' => $first])->assertOk()
            ->assertSee('PUR-A')->assertSee('Packaging paper stock')
            ->assertDontSee('<td>Second Supplier</td>', false)
            ->assertDontSee('PUR-B');
    }

    public function test_supplier_print_view_uses_selected_supplier_and_purchase_data(): void
    {
        $supplier = $this->supplier('Print Supplier');
        $this->purchase($supplier, 'PUR-PRINT', '2026-05-10 10:00:00', 125, 'Closed');

        $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']))
            ->get('/reports/print?' . http_build_query([
                'report_type' => 'suppliers', 'supplier_id' => $supplier, 'period' => 'custom',
                'from' => '2026-05-01', 'to' => '2026-05-31',
            ]))
            ->assertOk()
            ->assertSee('Print Supplier')
            ->assertSee('PUR-PRINT')
            ->assertSee('Closed');
    }
}
