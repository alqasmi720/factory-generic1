<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CleanOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_order_and_item_fields_are_saved_and_money_is_preserved(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']));

        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-0001',
            'name' => 'Example Customer',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/orders', [
            'customer_id' => $customerId,
            'ordered_at' => '2026-12-11',
            'items' => [
                ['description' => 'General service', 'quantity' => 3, 'unit_price' => '12.50'],
            ],
        ])->assertRedirect();

        $order = DB::table('orders')->first();
        $item = DB::table('order_items')->first();

        self::assertSame(0, bccomp('37.50', (string) $order->total, 2));
        self::assertSame('General service', $item->description);
        self::assertSame(3, (int) $item->quantity);
        self::assertSame(0, bccomp('12.50', (string) $item->unit_price, 2));
        self::assertSame(0, bccomp('37.50', (string) $item->line_total, 2));
    }

    public function test_configurable_item_fields_do_not_change_order_total(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']));

        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-0001',
            'name' => 'Example Customer',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('field_definitions')->insert([
            'scope' => 'order_item',
            'key' => 'reference_code',
            'label' => 'Reference code',
            'type' => 'text',
            'required' => false,
            'column_width' => 'half',
            'sort_order' => 1,
            'show_on_form' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/orders', [
            'customer_id' => $customerId,
            'items' => [[
                'description' => 'Example item',
                'quantity' => 2,
                'unit_price' => '15.25',
                'custom_fields' => ['reference_code' => 'ABC-1'],
            ]],
        ])->assertRedirect();

        $order = DB::table('orders')->first();
        $item = DB::table('order_items')->first();

        self::assertSame(0, bccomp('30.50', (string) $order->total, 2));
        self::assertSame('ABC-1', json_decode($item->custom_fields, true)['reference_code']);
    }

    public function test_order_and_item_tables_keep_the_clean_core_schema(): void
    {
        self::assertTrue(Schema::hasColumns('orders', [
            'id', 'number', 'customer_id', 'ordered_at', 'status', 'total', 'custom_fields',
        ]));
        self::assertTrue(Schema::hasColumns('order_items', [
            'id', 'order_id', 'description', 'quantity', 'unit_price', 'line_total', 'custom_fields',
        ]));
    }
}
