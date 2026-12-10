<?php

namespace Tests\Feature;

use App\Models\Purchase;
use App\Models\User;
use App\Services\DocumentNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PurchaseReceiptUploadTest extends TestCase
{
    use RefreshDatabase;

    private function createSupplier(): int
    {
        return DB::table('suppliers')->insertGetId([
            'code' => 'SUP-0001',
            'name' => 'Pak Kraft Paper Mills',
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_authorized_staff_can_upload_and_view_purchase_receipt_with_initial_payment(): void
    {
        Storage::fake('local');

        $accounts = User::factory()->create(['role' => 'Accounts Staff', 'active' => true]);
        $this->actingAs($accounts);
        $supplierId = $this->createSupplier();

        $file = UploadedFile::fake()->create('mill-bill-001.jpg', 250, 'image/jpeg');

        $response = $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Kraft Liner Rolls 150 GSM',
            'total' => '45000.00',
            'initial_payment' => '15000.00',
            'notes' => 'Received at Gate 2',
            'receipt' => $file,
        ]);

        $purchase = Purchase::first();
        $this->assertNotNull($purchase);
        $response->assertRedirect('/?page_name=purchase&id=' . $purchase->id);

        $this->assertNotNull($purchase->receipt_path);
        $this->assertSame('local', $purchase->receipt_disk);
        $this->assertSame('mill-bill-001.jpg', $purchase->receipt_original_name);
        $this->assertSame('image/jpeg', $purchase->receipt_mime_type);
        $this->assertGreaterThan(0, $purchase->receipt_size);
        Storage::disk('local')->assertExists($purchase->receipt_path);

        // Purchase detail page displays PKR figures and receipt preview link
        $this->get('/?page_name=purchase&id=' . $purchase->id)
            ->assertOk()
            ->assertSee($purchase->number)
            ->assertSee('45,000.00')
            ->assertSee('15,000.00')
            ->assertSee('30,000.00')
            ->assertSee('mill-bill-001.jpg')
            ->assertSee('Download PDF / Print')
            ->assertSee(route('purchases.receipt', $purchase->id));

        $this->get(route('purchases.print', $purchase->id))
            ->assertOk()
            ->assertSee('Purchase record')
            ->assertSee('Kraft Liner Rolls 150 GSM')
            ->assertSee('Choose “Save as PDF” as the printer.')
            ->assertSee('15,000.00');

        // Receipt view & download endpoints serve stored file to authorized user
        $this->get(route('purchases.receipt', $purchase->id))->assertOk();
        $this->get(route('purchases.receipt', ['id' => $purchase->id, 'download' => 1]))
            ->assertOk()
            ->assertDownload('mill-bill-001.jpg');
    }

    public function test_purchase_without_receipt_succeeds_and_shows_empty_receipt_state(): void
    {
        $manager = User::factory()->create(['role' => 'Manager', 'active' => true]);
        $this->actingAs($manager);
        $supplierId = $this->createSupplier();

        $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Stitching Wire Coils',
            'total' => '8500.00',
            'initial_payment' => '0',
        ])->assertRedirect();

        $purchase = Purchase::first();
        $this->assertNull($purchase->receipt_path);

        $this->get('/?page_name=purchase&id=' . $purchase->id)
            ->assertOk()
            ->assertSee('No receipt attached');

        $this->get(route('purchases.receipt', $purchase->id))->assertNotFound();
    }

    public function test_purchase_detail_payment_button_records_only_against_that_purchase(): void
    {
        $accounts = User::factory()->create(['role' => 'Accounts Staff', 'active' => true]);
        $this->actingAs($accounts);
        $supplierId = $this->createSupplier();

        foreach (['First purchase', 'Second purchase'] as $description) {
            $this->post('/purchases', [
                'supplier_id' => $supplierId,
                'purchased_at' => '2026-12-08',
                'description' => $description,
                'total' => '1000.00',
                'initial_payment' => '0',
            ])->assertRedirect();
        }

        $purchases = Purchase::orderBy('id')->get();
        $target = $purchases[0];
        $other = $purchases[1];

        $this->get('/?page_name=purchase&id=' . $target->id)
            ->assertOk()
            ->assertSee('Record payment')
            ->assertSee('name="purchase_id" value="' . $target->id . '"', false)
            ->assertSee('id="purchasePaymentModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="false" style="z-index: 2000;"', false)
            ->assertSee('value="' . now()->format('Y-m-d\\TH:i') . '"', false)
            ->assertDontSee('Supplier account');

        $this->post('/supplier-payments', [
            'supplier_id' => $supplierId,
            'purchase_id' => $target->id,
            'paid_at' => '2026-12-10 10:30:00',
            'amount' => '375.00',
            'method' => 'Cash',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $payment = DB::table('supplier_payments')->first();
        $this->assertSame($target->id, (int) $payment->purchase_id);
        $this->assertSame(1, DB::table('supplier_payment_allocations')->where('purchase_id', $target->id)->count());
        $this->assertSame(0, DB::table('supplier_payment_allocations')->where('purchase_id', $other->id)->count());
        $this->assertSame(0, bccomp('375.00', (string) DB::table('supplier_payment_allocations')->where('purchase_id', $target->id)->sum('amount'), 2));

        $this->from('/?page_name=purchase&id=' . $target->id)->post('/supplier-payments', [
            '_payment_form' => '1',
            'supplier_id' => $supplierId,
            'purchase_id' => $target->id,
            'paid_at' => '2026-12-10 10:30:00',
            'amount' => '700.00',
            'method' => 'Cash',
        ])->assertRedirect('/?page_name=purchase&id=' . $target->id)->assertSessionHasErrors('amount');

        $this->get('/?page_name=purchase&id=' . $target->id)
            ->assertOk()
            ->assertSee("const modal = document.getElementById('purchasePaymentModal')", false)
            ->assertDontSee("const modal = document.getElementById('purchaseEditModal')", false)
            ->assertSee('Payment exceeds the outstanding balance.')
            ->assertSee('value="700.00"', false);
    }

    public function test_purchase_detail_allows_editing_purchase_fields_and_protects_recorded_payments(): void
    {
        $accounts = User::factory()->create(['role' => 'Accounts Staff', 'active' => true]);
        $this->actingAs($accounts);
        $supplierId = $this->createSupplier();

        $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Original description',
            'total' => '1000.00',
            'initial_payment' => '0',
            'notes' => 'Original notes',
        ])->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->get('/?page_name=purchase&id=' . $purchase->id)
            ->assertOk()
            ->assertSee('Edit purchase')
            ->assertSee(route('purchases.update', $purchase->id));

        $this->post(route('purchases.update', $purchase->id), [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-09',
            'description' => 'Updated description',
            'total' => '1250.00',
            'notes' => 'Updated notes',
        ])->assertRedirect('/?page_name=purchase&id=' . $purchase->id);

        $this->assertDatabaseHas('purchases', [
            'id' => $purchase->id,
            'purchased_at' => '2026-12-09 00:00:00',
            'description' => 'Updated description',
            'total' => '1250.00',
            'notes' => 'Updated notes',
        ]);

        $this->post('/supplier-payments', [
            'supplier_id' => $supplierId,
            'purchase_id' => $purchase->id,
            'paid_at' => '2026-12-10 10:30:00',
            'amount' => '200.00',
            'method' => 'Cash',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->from('/?page_name=purchase&id=' . $purchase->id)->post(route('purchases.update', $purchase->id), [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-09',
            'description' => 'Updated description',
            'total' => '150.00',
            'notes' => 'Updated notes',
        ])->assertRedirect()->assertSessionHasErrors('total');

        $this->assertDatabaseHas('purchases', ['id' => $purchase->id, 'total' => '1250.00']);
    }

    public function test_receipt_validation_and_initial_payment_bounds_are_enforced(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);
        $supplierId = $this->createSupplier();

        // Invalid extension
        $badFile = UploadedFile::fake()->create('script.txt', 20, 'text/plain');
        $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Invalid upload test',
            'total' => '1000.00',
            'receipt' => $badFile,
        ])->assertSessionHasErrors('receipt');

        // Exceeds 10 MB
        $tooBig = UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf');
        $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Large PDF upload test',
            'total' => '1000.00',
            'receipt' => $tooBig,
        ])->assertSessionHasErrors('receipt');

        // Payment made now exceeds total
        $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Overpayment check',
            'total' => '1000.00',
            'initial_payment' => '1200.00',
        ])->assertSessionHasErrors('initial_payment');

        $this->assertSame(0, Purchase::count());
        $this->assertEmpty(Storage::disk('local')->allFiles('purchase-receipts'));
    }

    public function test_failed_transaction_rolls_back_and_deletes_uploaded_receipt_file(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);
        $supplierId = $this->createSupplier();

        $this->mock(DocumentNumber::class, function ($mock) {
            $mock->shouldReceive('next')->andThrow(new \RuntimeException('Sequence failure'));
        });

        $file = UploadedFile::fake()->create('invoice.pdf', 150, 'application/pdf');

        $response = $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Should rollback receipt',
            'total' => '2500.00',
            'receipt' => $file,
        ]);

        $response->assertStatus(500);
        $this->assertSame(0, Purchase::count());
        $this->assertEmpty(Storage::disk('local')->allFiles('purchase-receipts'));
    }

    public function test_operational_staff_cannot_access_purchase_or_receipt_endpoints(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $staff = User::factory()->create(['role' => 'Operational Staff', 'active' => true]);
        $supplierId = $this->createSupplier();

        $this->actingAs($owner)->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Confidential Supplier Bill',
            'total' => '9900.00',
            'receipt' => UploadedFile::fake()->create('secret.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $purchase = Purchase::first();

        $this->actingAs($staff);
        $this->get('/?page_name=new-purchase')->assertForbidden();
        $this->get('/?page_name=purchase&id=' . $purchase->id)->assertForbidden();
        $this->get(route('purchases.receipt', $purchase->id))->assertForbidden();
        $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Unauthorized',
            'total' => '500.00',
        ])->assertForbidden();
    }

    public function test_deleting_purchase_cleans_up_receipt_unless_payments_exist(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => 'Administrator / Owner', 'active' => true]);
        $this->actingAs($owner);
        $supplierId = $this->createSupplier();

        // Purchase with payment cannot be deleted
        $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Paid purchase',
            'total' => '5000.00',
            'initial_payment' => '1000.00',
            'receipt' => UploadedFile::fake()->create('paid.pdf', 90, 'application/pdf'),
        ])->assertRedirect();

        $paidPurchase = Purchase::first();
        $this->delete(route('purchases.delete', $paidPurchase->id))->assertStatus(422);
        Storage::disk('local')->assertExists($paidPurchase->receipt_path);

        // Purchase without payments can be deleted along with its receipt file
        $this->post('/purchases', [
            'supplier_id' => $supplierId,
            'purchased_at' => '2026-12-08',
            'description' => 'Unpaid purchase',
            'total' => '3000.00',
            'receipt' => UploadedFile::fake()->create('unpaid.pdf', 90, 'application/pdf'),
        ])->assertRedirect();

        $unpaidPurchase = Purchase::where('description', 'Unpaid purchase')->first();
        $receiptPath = $unpaidPurchase->receipt_path;
        Storage::disk('local')->assertExists($receiptPath);

        $this->delete(route('purchases.delete', $unpaidPurchase->id))
            ->assertRedirect('/?page_name=purchases');

        $this->assertDatabaseMissing('purchases', ['id' => $unpaidPurchase->id]);
        Storage::disk('local')->assertMissing($receiptPath);
    }
}
