<?php

namespace Tests\Feature;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_crud_search_filter_and_status_toggle_with_audit(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);

        // 1. Create product type
        $this->post('/product-types', ['name' => 'Shopping Bag'])->assertRedirect();
        $type = ProductType::where('name', 'Shopping Bag')->first();
        $this->assertNotNull($type);

        // 2. Validation: duplicate code & required fields
        $this->post('/products', [
            'product_code' => '',
            'name' => '',
            'product_type_id' => '',
        ])->assertSessionHasErrors(['product_code', 'name', 'product_type_id']);

        // 3. Create product
        $this->post('/products', [
            'product_code' => 'FB-001',
            'name' => 'Kraft Shopping Bag',
            'product_type_id' => $type->id,
            'paper_grade' => '80 GSM',
            'paper_type' => 'Kraft',
            'description' => 'Standard retail shopping bag',
            'status' => 'active',
        ])->assertRedirect();

        $product = Product::where('product_code', 'FB-001')->first();
        $this->assertNotNull($product);
        $this->assertTrue($product->active);
        $this->assertSame('Shopping Bag', $product->product_type);
        $this->assertDatabaseHas('audit_logs', ['action' => 'created', 'record_type' => 'product', 'record_id' => $product->id]);

        // Duplicate product_code rejected
        $this->post('/products', [
            'product_code' => 'FB-001',
            'name' => 'Duplicate Bag',
            'product_type_id' => $type->id,
        ])->assertSessionHasErrors(['product_code']);

        // 4. Verify it appears in Products list & search/filter
        $this->get('/?page_name=products')
            ->assertOk()
            ->assertSee('FB-001')
            ->assertSee('Kraft Shopping Bag')
            ->assertSee('80 GSM')
            ->assertSee('Kraft');

        $this->get('/?page_name=products&search=80+GSM')
            ->assertOk()
            ->assertSee('FB-001');

        // 5. Edit product
        $this->post('/products', [
            'id' => $product->id,
            'product_code' => 'FB-001',
            'name' => 'Kraft Shopping Bag Updated',
            'product_type_id' => $type->id,
            'paper_grade' => '100 GSM',
            'paper_type' => 'Kraft',
            'description' => 'Heavy duty retail bag',
            'status' => 'active',
        ])->assertRedirect('/?page_name=product&id=' . $product->id);

        $product->refresh();
        $this->assertSame('Kraft Shopping Bag Updated', $product->name);
        $this->assertSame('100 GSM', $product->paper_grade);
        $this->assertDatabaseHas('audit_logs', ['action' => 'updated', 'record_type' => 'product', 'record_id' => $product->id]);

        // 6. Deactivate product
        $this->post('/products/' . $product->id . '/toggle-status')->assertRedirect();
        $product->refresh();
        $this->assertFalse($product->active);
        $this->assertSame('inactive', $product->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'deactivated', 'record_type' => 'product', 'record_id' => $product->id]);

        // 7. Reactivate product
        $this->post('/products/' . $product->id . '/toggle-status')->assertRedirect();
        $product->refresh();
        $this->assertTrue($product->active);
        $this->assertSame('active', $product->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'activated', 'record_type' => 'product', 'record_id' => $product->id]);
    }

    public function test_product_search_excludes_inactive_products(): void
    {
        $manager = User::factory()->create(['role' => 'Manager', 'active' => true]);
        $this->actingAs($manager);

        $type = ProductType::create(['name' => 'Shopping Bag', 'active' => true]);
        $activeProduct = Product::create([
            'product_code' => 'FB-101',
            'name' => 'Active Shopping Bag',
            'product_type_id' => $type->id,
            'product_type' => $type->name,
            'paper_grade' => '80 GSM',
            'paper_type' => 'Kraft',
            'status' => 'active',
        ]);
        $inactiveProduct = Product::create([
            'product_code' => 'FB-102',
            'name' => 'Archived Shopping Bag',
            'product_type_id' => $type->id,
            'product_type' => $type->name,
            'paper_grade' => '100 GSM',
            'paper_type' => 'Kraft',
            'status' => 'inactive',
        ]);

        $response = $this->getJson('/products/search?q=Shopping')
            ->assertOk()
            ->assertJsonFragment(['product_code' => 'FB-101'])
            ->assertJsonMissing(['product_code' => 'FB-102']);

        $this->assertCount(1, $response->json());
    }

    public function test_customer_order_uses_product_master_and_preserves_historical_snapshot(): void
    {
        $manager = User::factory()->create(['role' => 'Manager', 'active' => true]);
        $this->actingAs($manager);

        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-0001',
            'name' => 'Green Mart',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $type = ProductType::create(['name' => 'Shopping Bag', 'active' => true]);
        $product = Product::create([
            'product_code' => 'FB-001',
            'name' => 'Retail Shopping Bag',
            'product_type_id' => $type->id,
            'product_type' => $type->name,
            'paper_grade' => '80 GSM',
            'paper_type' => 'Kraft',
            'status' => 'active',
        ]);

        // Create order selecting the product
        $this->post('/orders', [
            'customer_id' => $customerId,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit' => 'pcs',
                    'quantity' => 1000,
                    'unit_price' => '25.00',
                    'notes' => 'Printed logo',
                ],
            ],
        ])->assertRedirect();

        $order = DB::table('orders')->first();
        $this->assertNotNull($order);
        $this->assertSame(0, bccomp('25000.00', (string) $order->total, 2));

        $item = OrderItem::where('order_id', $order->id)->first();
        $this->assertNotNull($item);
        $this->assertSame($product->id, $item->product_id);
        $this->assertSame('FB-001', $item->product_code);
        $this->assertSame('Retail Shopping Bag', $item->product_name);
        $this->assertSame('Shopping Bag', $item->product_type);
        $this->assertSame('80 GSM', $item->paper_grade);
        $this->assertSame('Kraft', $item->paper_type);
        $this->assertSame(0, bccomp('25000.00', (string) $item->line_total, 2));

        // Verify order detail & invoice & PDF
        $this->get('/?page_name=order&id=' . $order->id)
            ->assertOk()
            ->assertSee('FB-001')
            ->assertSee('Retail Shopping Bag')
            ->assertSee('80 GSM')
            ->assertSee('Kraft');

        $this->get('/documents/orders/' . $order->id . '/invoice')
            ->assertOk()
            ->assertSee('FB-001')
            ->assertSee('Retail Shopping Bag')
            ->assertSee('80 GSM');

        $this->get('/documents/orders/' . $order->id . '/invoice.pdf')
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=utf-8')
            ->assertSee('Print / Save as PDF')
            ->assertSee('window.print()');

        // Now change product from 80 GSM to 100 GSM and deactivate it
        $product->update([
            'paper_grade' => '100 GSM',
            'status' => 'inactive',
            'active' => false,
        ]);

        // Historical order must still show 80 GSM and remain viewable
        $item->refresh();
        $this->assertSame('80 GSM', $item->paper_grade);
        $this->get('/?page_name=order&id=' . $order->id)
            ->assertOk()
            ->assertSee('80 GSM')
            ->assertDontSee('100 GSM');

        // Inactive product cannot be selected on a new order
        $this->post('/orders', [
            'customer_id' => $customerId,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit' => 'pcs',
                    'quantity' => 10,
                    'unit_price' => '25.00',
                ],
            ],
        ])->assertStatus(422);
    }

    public function test_legacy_orders_without_product_id_remain_compatible(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);

        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-0001',
            'name' => 'Legacy Customer',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $orderId = DB::table('orders')->insertGetId([
            'number' => 'ORD-2026-000001',
            'customer_id' => $customerId,
            'ordered_at' => now()->subDays(10),
            'status' => 'Pending',
            'delivery_status' => 'Pending',
            'total' => '500.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('order_items')->insert([
            'order_id' => $orderId,
            'product_id' => null,
            'product_type' => 'Legacy Carton',
            'paper_grade' => 'Kraft',
            'length' => 200,
            'width' => 150,
            'height' => 100,
            'unit' => 'mm',
            'quantity' => 10,
            'unit_price' => '50.00',
            'line_total' => '500.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/?page_name=order&id=' . $orderId)
            ->assertOk()
            ->assertSee('Legacy Carton')
            ->assertSee('Kraft')
            ->assertSee('500.00');

        $this->get('/documents/orders/' . $orderId . '/invoice')
            ->assertOk()
            ->assertSee('Legacy Carton')
            ->assertSee('500.00');

        $this->get('/documents/orders/' . $orderId . '/invoice.pdf')
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=utf-8')
            ->assertSee('Print / Save as PDF')
            ->assertSee('window.print()');
    }

    public function test_role_permissions_for_product_management(): void
    {
        $opStaff = User::factory()->create(['role' => 'Operational Staff', 'active' => true]);
        $this->actingAs($opStaff);

        $this->get('/?page_name=products')->assertForbidden();
        $this->post('/products', ['product_code' => 'X1', 'name' => 'X'])->assertForbidden();

        $accounts = User::factory()->create(['role' => 'Accounts Staff', 'active' => true]);
        $this->actingAs($accounts);

        $this->get('/?page_name=products')->assertOk();
        $this->get('/?page_name=new-product')->assertForbidden();
        $this->post('/products', ['product_code' => 'X1', 'name' => 'X'])->assertForbidden();
    }
}
