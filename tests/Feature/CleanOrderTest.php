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

    private function fieldPayload(array $overrides = []): array
    {
        return array_merge([
            'scope' => 'order',
            'key' => 'reference',
            'label' => 'Reference',
            'label_alt' => 'حوالہ',
            'help_text' => 'Enter a reference',
            'placeholder' => 'ABC-123',
            'type' => 'text',
            'options' => '',
            'unit' => '',
            'default_value' => '',
            'required' => '1',
            'min' => '',
            'max' => '',
            'max_length' => '80',
            'section' => 'Order details',
            'column_width' => 'half',
            'sort_order' => '10',
            'show_on_form' => '1',
            'show_on_list' => '1',
            'show_on_invoice' => '1',
            'show_in_statements' => '1',
            'show_in_reports' => '1',
            'show_in_export' => '1',
        ], $overrides);
    }

    public function test_field_create_edit_reorder_hide_and_delete_safety(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $this->post('/settings/order-fields', $this->fieldPayload())->assertRedirect();
        $field = DB::table('field_definitions')->where('key', 'reference')->first();
        self::assertNotNull($field);

        $update = $this->fieldPayload([
            'label' => 'Updated reference',
            'sort_order' => '20',
        ]);
        unset($update['scope'], $update['key']);
        $this->post('/settings/order-fields/'.$field->id, $update)->assertRedirect();
        $field = DB::table('field_definitions')->where('id', $field->id)->first();
        self::assertSame('Updated reference', $field->label);

        $second = DB::table('field_definitions')->insertGetId($this->fieldPayload([
            'scope' => 'order',
            'key' => 'second',
            'label' => 'Second',
            'required' => false,
            'sort_order' => 5,
        ]) + ['created_at' => now(), 'updated_at' => now()]);
        $this->post('/settings/order-fields/'.$field->id.'/move/up')->assertRedirect();

        $this->delete('/settings/order-fields/'.$second)->assertRedirect();
        $this->assertDatabaseMissing('field_definitions', ['id' => $second]);

        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-ORDER-FIELD',
            'name' => 'Field Customer',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'number' => 'ORD-FIELD',
            'customer_id' => $customerId,
            'ordered_at' => now(),
            'status' => 'Pending',
            'total' => '10.00',
            'custom_fields' => json_encode(['reference' => 'OLD-1']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->post('/settings/order-fields/'.$field->id.'/toggle')->assertRedirect();
        $this->delete('/settings/order-fields/'.$field->id)->assertRedirect();
        $this->assertDatabaseHas('field_definitions', ['id' => $field->id, 'is_active' => 0]);
        self::assertSame('OLD-1', json_decode(DB::table('orders')->where('id', $orderId)->value('custom_fields'), true)['reference']);
    }

    public function test_manager_cannot_open_or_change_field_settings(): void
    {
        $manager = User::factory()->create(['role' => 'Manager']);
        $this->actingAs($manager);
        $this->get('/?page_name=settings')->assertForbidden();
        $this->post('/settings/order-fields', $this->fieldPayload())->assertForbidden();
    }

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

    public function test_creating_an_inline_customer_also_saves_the_order(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']));

        $this->post('/orders', [
            'new_customer' => [
                'name' => 'New Walk-in Customer',
                'business_name' => 'Walk-in Ltd',
                'phone' => '03001234567',
                'address' => 'Main Market',
            ],
            'ordered_at' => '2026-12-11',
            'items' => [
                ['description' => 'General service', 'quantity' => 2, 'unit_price' => '25.00'],
            ],
        ])->assertRedirect();

        $customer = DB::table('customers')->where('name', 'New Walk-in Customer')->first();
        self::assertNotNull($customer);
        self::assertSame('Walk-in Ltd', $customer->business_name);
        self::assertSame('03001234567', $customer->phone);
        self::assertSame('Main Market', $customer->address);

        $order = DB::table('orders')->first();
        self::assertSame((int) $customer->id, (int) $order->customer_id);
        self::assertSame(0, bccomp('50.00', (string) $order->total, 2));

        $this->get('/?page_name=order&id=' . $order->id)
            ->assertOk()
            ->assertSee('New Walk-in Customer')
            ->assertSee('General service');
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
