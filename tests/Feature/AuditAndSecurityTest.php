<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\User;
use App\Services\OperationalLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_authentication_inactive_users_and_role_boundaries(): void
    {
        // Guest access redirects to login
        $this->get('/')->assertRedirect('/login');
        $this->get('/products/search')->assertRedirect('/login');

        // Inactive user cannot log in or use an existing session
        $inactive = User::factory()->create(['role' => 'Administrator / Owner', 'active' => false]);
        $this->post('/login', ['email' => $inactive->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->actingAs($inactive)->get('/')->assertForbidden();
        $this->actingAs($inactive)->get('/products/search')->assertForbidden();

        // Operational Staff role restrictions
        $op = User::factory()->create(['role' => 'Operational Staff', 'active' => true]);
        $this->actingAs($op);

        foreach ([
            'customers', 'new-customer', 'suppliers', 'new-supplier',
            'products', 'new-product', 'new-order', 'purchases', 'new-purchase',
            'reports', 'transactions', 'expenses', 'departments', 'payroll',
            'users', 'settings', 'audit', 'imports', 'backup',
        ] as $restrictedPage) {
            $this->get('/?page_name=' . $restrictedPage)->assertForbidden();
        }
        $this->get('/products/search')->assertForbidden();

        // Operational Staff cannot view employee payroll tab
        $emp = Employee::create([
            'employee_code' => 'EMP-9001',
            'name' => 'Test Worker',
            'status' => 'active',
            'pay_type' => 'weekly',
            'pay_amount' => '10000.00',
        ]);
        $this->get('/?page_name=employee&id=' . $emp->id . '&tab=payroll')->assertForbidden();

        // Operational Staff search does not leak customers or suppliers, and orders list hides financials
        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-0001',
            'name' => 'SecretBuyer',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'number' => 'ORD-2026-000001',
            'customer_id' => $customerId,
            'ordered_at' => now(),
            'status' => 'Pending',
            'delivery_status' => 'Pending',
            'total' => '98765.43',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/?page_name=search&search=SecretBuyer')
            ->assertOk()
            ->assertSee('No matching customers.');

        $this->get('/?page_name=orders')
            ->assertOk()
            ->assertSee('ORD-2026-000001')
            ->assertDontSee('98,765.43');

        $this->get('/?page_name=order&id=' . $orderId)
            ->assertOk()
            ->assertDontSee('98,765.43')
            ->assertDontSee('Download invoice PDF');

        // Operational Staff cannot cancel an order
        $this->post('/orders/' . $orderId, [
            'status' => 'Cancelled',
            'delivery_status' => 'Pending',
        ])->assertForbidden();

        // Accounts Staff boundaries
        $accounts = User::factory()->create(['role' => 'Accounts Staff', 'active' => true]);
        $this->actingAs($accounts);
        foreach (['departments', 'users', 'settings', 'audit', 'imports', 'backup', 'new-product', 'new-order'] as $blockedForAccounts) {
            $this->get('/?page_name=' . $blockedForAccounts)->assertForbidden();
        }
        $this->get('/?page_name=transactions')->assertOk();
        $this->get('/?page_name=expenses')->assertOk();
        $this->get('/?page_name=reports')->assertOk();

        // Manager boundaries
        $manager = User::factory()->create(['role' => 'Manager', 'active' => true]);
        $this->actingAs($manager);
        foreach (['users', 'settings', 'audit', 'imports', 'backup'] as $ownerOnly) {
            $this->get('/?page_name=' . $ownerOnly)->assertForbidden();
        }
    }

    public function test_payment_validation_cancellation_voiding_and_supplier_statement_consistency(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);

        // Nonexistent party payment rejected cleanly via validation
        $this->post('/payments/customer', [
            'party_id' => 99999,
            'amount' => '50.00',
            'method' => 'Cash',
            'paid_at' => now()->toDateTimeString(),
        ])->assertSessionHasErrors('party_id');

        // Edit nonexistent party returns 404 (not silent redirect)
        $this->post('/parties/customer', [
            'id' => 99999,
            'name' => 'Ghost Customer',
        ])->assertNotFound();

        $customerId = DB::table('customers')->insertGetId([
            'code' => 'CUS-0001',
            'name' => 'Alpha Cartons',
            'opening_balance' => '100.00',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Order creation with initial payment and reference
        $this->post('/orders', [
            'customer_id' => $customerId,
            'initial_payment' => '150.00',
            'payment_method' => 'Bank Transfer',
            'payment_reference' => 'TXN-7788',
            'items' => [
                ['product_type' => 'Carton', 'unit' => 'pcs', 'quantity' => 5, 'unit_price' => '100.00'],
            ],
        ])->assertRedirect();

        $order = DB::table('orders')->first();
        $this->assertSame('500.00', number_format((float)$order->total, 2, '.', ''));
        $payment = DB::table('customer_payments')->first();
        $this->assertSame('TXN-7788', $payment->reference);

        // Overpayment rejected
        $this->post('/payments/customer', [
            'party_id' => $customerId,
            'order_id' => $order->id,
            'amount' => '350.01',
            'method' => 'Cash',
            'paid_at' => now()->toDateTimeString(),
        ])->assertStatus(422);

        // Cannot cancel order with allocated payment
        $this->post('/orders/' . $order->id, [
            'status' => 'Cancelled',
            'delivery_status' => 'Pending',
        ])->assertStatus(422);

        // Void payment and verify balance & double-void prevention
        $this->post('/payments/customer/' . $payment->id . '/void', ['reason' => 'Cheque bounced at bank'])->assertRedirect();
        $this->post('/payments/customer/' . $payment->id . '/void', ['reason' => 'Duplicate void attempt'])->assertNotFound();

        $ledger = app(OperationalLedger::class);
        $this->assertSame('0.00', number_format((float)$ledger->orderPaid($order->id), 2, '.', ''));
        $this->assertSame('600.00', number_format((float)$ledger->customerBalance($customerId), 2, '.', ''));

        // Order can now be cancelled; after cancellation, direct payment to it is blocked
        $this->post('/orders/' . $order->id, [
            'status' => 'Cancelled',
            'delivery_status' => 'Pending',
        ])->assertRedirect();
        $this->post('/payments/customer', [
            'party_id' => $customerId,
            'order_id' => $order->id,
            'amount' => '10.00',
            'method' => 'Cash',
            'paid_at' => now()->toDateTimeString(),
        ])->assertStatus(422);

        // Supplier statement excludes closed purchases, matching OperationalLedger
        $supplierId = DB::table('suppliers')->insertGetId([
            'code' => 'SUP-0001',
            'name' => 'Paper Mills Ltd',
            'opening_balance' => '50.00',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('purchases')->insert([
            [
                'number' => 'PUR-2026-000001',
                'supplier_id' => $supplierId,
                'purchased_at' => now(),
                'description' => 'Open Kraft Rolls',
                'total' => '200.00',
                'status' => 'Open',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'number' => 'PUR-2026-000002',
                'supplier_id' => $supplierId,
                'purchased_at' => now(),
                'description' => 'Cancelled Draft Purchase',
                'total' => '999.00',
                'status' => 'Closed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->assertSame('250.00', $ledger->supplierBalance($supplierId));
        $this->get('/documents/suppliers/' . $supplierId . '/statement')
            ->assertOk()
            ->assertSee('Open Kraft Rolls')
            ->assertDontSee('Cancelled Draft Purchase')
            ->assertSee('PKR 250.00');
    }

    public function test_payroll_idempotency_pay_type_filtering_and_xss_escaping(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);

        $dept = Department::create(['name' => "O'Reilly & \"Quote\" Dept"]);
        $weeklyEmp = Employee::create([
            'employee_code' => 'EMP-9101',
            'name' => "Ali 'Test' <script>alert(1)</script>",
            'department_id' => $dept->id,
            'status' => 'active',
            'pay_type' => 'weekly',
            'pay_amount' => '10000.00',
        ]);
        $monthlyEmp = Employee::create([
            'employee_code' => 'EMP-9102',
            'name' => 'Monthly Staff',
            'department_id' => $dept->id,
            'status' => 'active',
            'pay_type' => 'monthly',
            'pay_amount' => '45000.00',
        ]);

        // XSS check: raw script tag must be escaped on employee list and departments
        $this->get('/?page_name=employees')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/?page_name=departments')
            ->assertOk()
            ->assertSee('O&#039;Reilly', false);

        // Invalid attendance dates/months in query params must not throw 500
        $this->get('/?page_name=attendance&date=not-a-date')->assertOk();
        $this->get('/?page_name=attendance&view=history&month=invalid')->assertOk();
        $this->get('/?page_name=employee&id=' . $weeklyEmp->id . '&tab=attendance&month=bad')->assertOk();

        // Attendance validation rejects malformed time or check_out < check_in
        $this->post('/employees/' . $weeklyEmp->id . '/attendance', [
            'action' => 'custom_time',
            'work_date' => today()->toDateString(),
            'status' => 'Present',
            'check_in' => 'bad-time',
        ])->assertSessionHasErrors('check_in');

        $this->post('/employees/' . $weeklyEmp->id . '/attendance', [
            'action' => 'custom_time',
            'work_date' => today()->toDateString(),
            'status' => 'Present',
            'check_in' => '17:00',
            'check_out' => '08:00',
        ])->assertStatus(422);

        // Settings validation enforces valid attendance_method and work times
        $this->post('/settings', ['key' => 'attendance_method', 'value' => 'invalid_mode'])
            ->assertSessionHasErrors('value');
        $this->post('/settings', ['key' => 'work_start_time', 'value' => 'not-a-time'])
            ->assertSessionHasErrors('value');

        // Payroll generate 'all' for weekly only generates for weekly employee (not monthly)
        $start = now()->startOfWeek()->toDateString();
        $end = now()->endOfWeek()->toDateString();
        $this->post('/payroll/generate', [
            'employee_id' => 'all',
            'period_type' => 'weekly',
            'period_start' => $start,
            'period_end' => $end,
            'bonuses' => '500.00',
            'deductions' => '100.00',
        ])->assertRedirect('/?page_name=payroll');

        $this->assertDatabaseHas('payrolls', ['employee_id' => $weeklyEmp->id, 'net_pay' => '10400.00']);
        $this->assertDatabaseMissing('payrolls', ['employee_id' => $monthlyEmp->id]);

        // Double markPaid is blocked and creates only one employee_payments entry
        $payroll = Payroll::where('employee_id', $weeklyEmp->id)->firstOrFail();
        $this->post('/payroll/' . $payroll->id . '/paid', [
            'paid_at' => today()->toDateString(),
            'payment_method' => 'Cash',
        ])->assertRedirect();

        $this->post('/payroll/' . $payroll->id . '/paid', [
            'paid_at' => today()->toDateString(),
            'payment_method' => 'Cash',
        ])->assertStatus(422);

        $this->assertSame(1, DB::table('employee_payments')->where('employee_id', $weeklyEmp->id)->count());

        // Expense creation and user toggle work cleanly
        $this->post('/expenses', [
            'spent_at' => today()->toDateString(),
            'description' => 'Generator Diesel',
            'category' => 'Utilities',
            'amount' => '3500.50',
        ])->assertRedirect();
        $this->assertDatabaseHas('expenses', ['description' => 'Generator Diesel', 'amount' => '3500.50']);

        $staff = User::factory()->create(['role' => 'Manager', 'active' => true]);
        $this->post('/users/' . $staff->id . '/toggle-status')->assertRedirect();
        $this->assertFalse((bool)$staff->fresh()->active);
    }
}
