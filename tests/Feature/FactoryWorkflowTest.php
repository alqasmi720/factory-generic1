<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FactoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_installment_order_saves_plan_snapshot_and_due_schedule(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']));
        $this->post('/parties/customer', ['name' => 'Schedule Customer'])->assertRedirect();
        $customer = DB::table('customers')->first();
        $plan = DB::table('installment_plans')->insertGetId([
            'name' => 'Three payments', 'active' => true, 'duration' => 3,
            'additional_charge_percent' => 30, 'down_payment_percent' => 27,
            'frequency' => 'monthly', 'first_due_rule' => 'after_one_period',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->post('/orders', [
            'customer_id' => $customer->id, 'payment_type' => 'installments', 'installment_plan_id' => $plan,
            'items' => [['product_type' => 'Work item', 'unit' => 'pcs', 'quantity' => 1, 'unit_price' => '100.00']],
        ])->assertRedirect('/?page_name=order&id=1');

        $this->assertDatabaseHas('orders', ['id' => 1, 'total' => '130.00']);
        $this->assertDatabaseHas('order_installment_terms', ['order_id' => 1, 'original_total' => '100.00', 'total_payable' => '130.00']);
        $this->assertSame(0, bccomp('35.10', (string) DB::table('customer_payments')->where('order_id', 1)->value('amount'), 2));
        $this->assertSame(0, bccomp('130.00', (string) DB::table('order_installment_schedules')->where('order_id', 1)->sum('amount'), 2));
    }

    public function test_custom_item_field_is_validated_saved_and_does_not_change_money_total(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']));
        $this->post('/parties/customer', ['name' => 'Custom Field Customer'])->assertRedirect();
        $customer = DB::table('customers')->first();
        DB::table('field_definitions')->insert([
            'scope' => 'order_item', 'key' => 'material_code', 'label' => 'Material code', 'type' => 'text',
            'required' => true, 'column_width' => 'half', 'sort_order' => 1, 'show_on_form' => true,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_type' => 'Generic service', 'unit' => 'unit', 'quantity' => 3, 'unit_price' => '12.50', 'custom_fields' => ['material_code' => 'ABC-1']]],
        ])->assertRedirect('/?page_name=order&id=1');

        $item = DB::table('order_items')->where('order_id', 1)->first();
        self::assertSame('ABC-1', json_decode($item->custom_fields, true)['material_code']);
        self::assertSame(0, bccomp('37.50', (string) DB::table('orders')->where('id', 1)->value('total'), 2));
    }

    public function test_staff_can_create_customer_order_and_initial_payment_with_allocation(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'Administrator / Owner']));
        $this->post('/parties/customer',['name'=>'Crescent Cartons'])->assertRedirect();
        $customer=DB::table('customers')->first();
        $this->post('/orders',[
            'customer_id'=>$customer->id,'initial_payment'=>'25.00','payment_method'=>'Cash',
            'items'=>[
                ['product_type'=>'Shipping carton','paper_grade'=>'Kraft','length'=>'300','width'=>'200','height'=>'150','unit'=>'mm','quantity'=>'2','unit_price'=>'50.00'],
                ['product_type'=>'Divider','paper_grade'=>'Kraft','length'=>'100','width'=>'100','height'=>'20','unit'=>'mm','quantity'=>'5','unit_price'=>'10.00'],
            ],
        ])->assertRedirect();
        $order=DB::table('orders')->first();
        $this->assertSame(0,bccomp('150.00',(string)$order->total,2));
        $this->assertSame(0,bccomp('25.00',(string)DB::table('customer_payment_allocations')->sum('amount'),2));
        $this->assertSame('CR-'.now()->year.'-000001',DB::table('customer_payments')->value('number'));
        $this->get('/documents/orders/'.$order->id.'/invoice')->assertOk()->assertSee('Crescent Cartons');
        $this->get('/documents/orders/'.$order->id.'/invoice.pdf')
            ->assertOk()
            ->assertHeader('content-type','text/html; charset=utf-8')
            ->assertSee('Print / Save as PDF')
            ->assertSee('window.print()');
        $this->get('/documents/customers/'.$customer->id.'/statement')->assertOk()->assertSee('Opening balance');
        $statementPdf=$this->get('/documents/customers/'.$customer->id.'/statement.pdf')->assertOk()->assertHeader('content-type','application/pdf');
        $this->assertStringStartsWith('%PDF',$statementPdf->getContent());
        $paymentId=DB::table('customer_payments')->value('id');
        $this->get('/documents/payments/customer/'.$paymentId.'/receipt')->assertOk()->assertSee('RECEIPT');
        $receiptPdf=$this->get('/documents/payments/customer/'.$paymentId.'/receipt.pdf')->assertOk()->assertHeader('content-type','application/pdf');
        $this->assertStringStartsWith('%PDF',$receiptPdf->getContent());
        $this->get('/?page_name=edit-order&id='.$order->id)->assertOk()->assertSee('Edit order');
        $this->post('/orders/'.$order->id.'/edit',[
            'customer_id'=>$customer->id,'items'=>[['product_type'=>'Revised carton','paper_grade'=>'Kraft','unit'=>'mm','quantity'=>2,'unit_price'=>'100.00']],
        ])->assertRedirect('/?page_name=order&id='.$order->id);
        $this->assertSame(0,bccomp('200.00',(string)DB::table('orders')->where('id',$order->id)->value('total'),2));
    }

    public function test_order_form_can_create_a_customer_inline_even_when_no_customers_exist(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'Administrator / Owner']));

        $this->get('/?page_name=new-order')
            ->assertOk()
            ->assertSee('class="form-control item-product-search"', false)
            ->assertSee('name="items[__INDEX__][product_id]"', false)
            ->assertSee('name="items[__INDEX__][product_type]"', false)
            ->assertSee('name="items[__INDEX__][unit_price]"', false)
            ->assertSee('enter a custom item name below')
            ->assertDontSee('Choose a product')
            ->assertSee('Save order');

        $this->post('/orders',[
            'new_customer'=>['name'=>'Walk-in Customer','business_name'=>'Walk-in Business','phone'=>'03001234567'],
            'items'=>[['product_type'=>'Shipping carton','unit'=>'mm','quantity'=>2,'unit_price'=>'50.00']],
        ])->assertRedirect('/?page_name=order&id=1');

        $customer=DB::table('customers')->where('name','Walk-in Customer')->first();
        $this->assertNotNull($customer);
        $this->assertSame('CUS-0001',$customer->code);
        $this->assertDatabaseHas('orders',['customer_id'=>$customer->id,'total'=>'100.00']);
        $this->assertDatabaseHas('audit_logs',['action'=>'created','record_type'=>'customer']);
    }

    public function test_order_payment_modal_is_above_the_page_and_reopens_after_validation_errors(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']));
        $this->post('/parties/customer', ['name' => 'Modal Customer'])->assertRedirect();
        $customer = DB::table('customers')->firstOrFail();
        $this->post('/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_type' => 'Test box', 'unit' => 'mm', 'quantity' => 1, 'unit_price' => '100.00']],
        ])->assertRedirect();
        $order = DB::table('orders')->firstOrFail();

        $this->get('/?page_name=order&id=' . $order->id)
            ->assertOk()
            ->assertSee('id="paymentModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="false" style="z-index: 2000;"', false);

        $url = '/?page_name=order&id=' . $order->id;
        $this->from($url)->post('/payments/customer', [
            '_payment_form' => '1',
            'party_id' => $customer->id,
            'order_id' => $order->id,
            'amount' => '150.00',
            'paid_at' => now()->format('Y-m-d H:i:s'),
            'method' => 'Cash',
        ])->assertRedirect($url)->assertSessionHasErrors('amount');

        $this->get($url)
            ->assertOk()
            ->assertSee("const modal = document.getElementById('paymentModal')", false)
            ->assertSee('Payment exceeds the outstanding balance.')
            ->assertSee('value="150.00"', false);
    }

    public function test_active_dimension_formulas_calculate_and_persist_per_order_item(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'Administrator / Owner']));
        $this->post('/parties/customer',['name'=>'Formula Customer']);
        $customer=DB::table('customers')->first();
        $this->post('/settings/dimension-formula',['kind'=>'nali','name'=>'Nali sample','expression'=>'(Length + Height) / 2','active'=>'1'])->assertRedirect();
        $this->post('/settings/dimension-formula',['kind'=>'kat','name'=>'Kat sample','expression'=>'(Width + Height) * 2','active'=>'1'])->assertRedirect();
        $this->get('/?page_name=new-order')->assertOk()->assertSee('item-nali-result')->assertSee('dimensionFormulas');
        $this->post('/orders',['customer_id'=>$customer->id,'items'=>[
            ['product_type'=>'Box A','length'=>'100','width'=>'50','height'=>'20','unit'=>'mm','quantity'=>1,'unit_price'=>'10.00'],
            ['product_type'=>'Box B','length'=>'40','width'=>'30','height'=>'10','unit'=>'mm','quantity'=>1,'unit_price'=>'10.00'],
        ]])->assertRedirect();
        $rows=DB::table('order_items')->orderBy('id')->get();
        $this->assertEquals(60,(float)$rows[0]->nali);
        $this->assertEquals(140,(float)$rows[0]->kat);
        $this->assertEquals(25,(float)$rows[1]->nali);
        $this->assertEquals(80,(float)$rows[1]->kat);
        $this->get('/?page_name=order&id=1')->assertOk()->assertSee('Nali / Kat');
    }

    public function test_settings_page_renders_formula_configuration(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'Administrator / Owner']));
        $this->get('/?page_name=settings')->assertOk()->assertSee('Nali & Kat Formula Configuration')->assertSee('Formula Expression');
    }

    public function test_dashboard_order_kpis_link_to_the_matching_order_lists(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'Administrator / Owner']));
        $customer=DB::table('customers')->insertGetId([
            'code'=>'CUS-0001','name'=>'KPI Customer','active'=>true,'created_at'=>now(),'updated_at'=>now(),
        ]);
        foreach ([
            ['ORD-TODAY-1','Pending',now()],
            ['ORD-TODAY-2','Ready for Delivery',now()],
            ['ORD-TODAY-3','Delivered',now()],
            ['ORD-YESTERDAY','In Production',today()->subDay()],
        ] as [$number,$status,$orderedAt]) {
            DB::table('orders')->insert([
                'number'=>$number,'customer_id'=>$customer,'ordered_at'=>$orderedAt,'status'=>$status,
                'delivery_status'=>'Pending','total'=>'100.00','created_at'=>now(),'updated_at'=>now(),
            ]);
        }

        $today=today()->toDateString();
        $this->get('/?page_name=dashboard')
            ->assertOk()
            ->assertSee('FactoryOS')
            ->assertSee('Welcome back')
            ->assertSee('Factory at a glance')
            ->assertSee('Pending supplier & order invoices',false)
            ->assertSee('Overdue shipments & critical alerts',false)
            ->assertSee('Order value overview')
            ->assertSee('Order status distribution')
            ->assertDontSee('Active Machinery')
            ->assertDontSee('Raw Materials')
            ->assertSee('href="/?page_name=orders&amp;from='.$today.'&amp;to='.$today.'"',false)
            ->assertSee('href="/?page_name=orders&amp;active=1"',false);

        $this->get('/?page_name=dashboard&chart_period=weekly')
            ->assertOk()->assertSee('href="/?page_name=dashboard&chart_period=weekly"',false);
        $this->get('/?page_name=dashboard&chart_period=yearly')->assertNotFound();
        $this->get('/?page_name=orders&from='.$today.'&to='.$today)
            ->assertOk()->assertSee('ORD-TODAY-1')->assertSee('ORD-TODAY-2')->assertSee('ORD-TODAY-3')
            ->assertDontSee('ORD-YESTERDAY');
        $this->get('/?page_name=orders&active=1')
            ->assertOk()->assertSee('ORD-TODAY-1')->assertSee('ORD-TODAY-2')
            ->assertSee('ORD-YESTERDAY')->assertDontSee('ORD-TODAY-3');
    }

    public function test_operational_staff_cannot_record_financial_transactions(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'Operational Staff']));
        $this->post('/payments/customer',['party_id'=>1,'amount'=>10,'method'=>'Cash','paid_at'=>now()])->assertForbidden();
    }

    public function test_guest_is_sent_to_staff_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_owner_can_download_database_backup_and_staff_cannot_open_backup_page(): void
    {
        $owner = User::factory()->create(['role'=>'Administrator / Owner']);
        $this->actingAs($owner)->get('/?page_name=backup')->assertOk()->assertSee('Download a backup');
        $download = $this->get('/backup/download')->assertOk()->assertHeader('content-type','application/sql; charset=UTF-8');
        $this->assertStringContainsString('Factory database backup', $download->getContent());
        $this->actingAs(User::factory()->create(['role'=>'Manager']))->get('/?page_name=backup')->assertForbidden();
        $this->get('/backup/download')->assertForbidden();
    }

    public function test_owner_can_restore_a_backup_and_a_safety_copy_is_saved_first(): void
    {
        $owner = User::factory()->create(['role'=>'Administrator / Owner']);
        $service = app(\App\Services\DatabaseBackupService::class);
        $backup = $service->create();
        $file = UploadedFile::fake()->createWithContent('factory-backup.sql', $backup['content']);
        $this->actingAs($owner)->post('/backup/restore',['backup_file'=>$file,'confirmation'=>'RESTORE'])->assertRedirect('/?page_name=backup');
        $this->assertDatabaseHas('users',['id'=>$owner->id]);
        $this->assertNotEmpty(\Illuminate\Support\Facades\Storage::disk('local')->files('backups'));
        $this->assertStringContainsString('source factory-backup.sql', \Illuminate\Support\Facades\Storage::disk('local')->get('backups/restore-history.log'));
        $this->assertNotEmpty(\Illuminate\Support\Facades\Storage::disk('local')->files('backups'));
    }

    public function test_one_payment_can_be_allocated_across_two_orders(): void
    {
        $user=User::factory()->create(['role'=>'Accounts Staff']);$this->actingAs($user);
        $customer=DB::table('customers')->insertGetId(['code'=>'CUS-0001','name'=>'Split Allocation Customer','active'=>true,'created_at'=>now(),'updated_at'=>now()]);
        $orders=[];foreach([100,150] as $i=>$total)$orders[]=DB::table('orders')->insertGetId(['number'=>'ORD-'.now()->year.'-'.str_pad((string)($i+1),6,'0',STR_PAD_LEFT),'customer_id'=>$customer,'ordered_at'=>now(),'status'=>'Pending','delivery_status'=>'Pending','total'=>$total,'created_at'=>now(),'updated_at'=>now()]);
        $payment=DB::table('customer_payments')->insertGetId(['number'=>'CR-'.now()->year.'-000001','customer_id'=>$customer,'paid_at'=>now(),'amount'=>125,'method'=>'Bank transfer','recorded_by'=>$user->id,'created_at'=>now(),'updated_at'=>now()]);
        $this->post('/payments/customer/'.$payment.'/allocations',['allocations'=>[['document_id'=>$orders[0],'amount'=>'75.00'],['document_id'=>$orders[1],'amount'=>'50.00']]])->assertRedirect();
        $this->assertSame(2,DB::table('customer_payment_allocations')->where('customer_payment_id',$payment)->count());
        $this->assertSame(0,bccomp('125.00',(string)DB::table('customer_payment_allocations')->where('customer_payment_id',$payment)->sum('amount'),2));
    }

    public function test_owner_can_preview_and_commit_opening_balance_csv(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'Administrator / Owner']));
        $file=UploadedFile::fake()->createWithContent('customers.csv',"name,business_name,phone,address,notes,opening_balance\nPaper Town,Paper Town,03001234567,Lahore,Opening import,450.75\n");
        $this->post('/imports/customer/preview',['file'=>$file])->assertRedirect();
        $this->assertSame(1,count(session('factory_import_customer')['rows']));
        $this->post('/imports/customer/commit')->assertRedirect('/?page_name=customers');
        $this->assertSame('450.75',(string)DB::table('customers')->where('name','Paper Town')->value('opening_balance'));
        $this->assertDatabaseHas('audit_logs',['action'=>'imported','record_type'=>'customer']);
    }
}
