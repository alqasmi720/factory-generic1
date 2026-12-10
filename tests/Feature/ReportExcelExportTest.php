<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportExcelExportTest extends TestCase
{
    use RefreshDatabase;

    private function setUpReportData(): array
    {
        $customer = DB::table('customers')->insertGetId(['code'=>'CUS-EXCEL','name'=>'Ali Shinwari','active'=>true,'opening_balance'=>20,'created_at'=>now(),'updated_at'=>now()]);
        $supplier = DB::table('suppliers')->insertGetId(['code'=>'SUP-EXCEL','name'=>'Paper House','active'=>true,'opening_balance'=>10,'created_at'=>now(),'updated_at'=>now()]);
        $order = DB::table('orders')->insertGetId(['number'=>'ORD-XLS','customer_id'=>$customer,'ordered_at'=>'2026-01-10 09:00:00','status'=>'Pending','delivery_status'=>'Pending','total'=>100,'created_at'=>now(),'updated_at'=>now()]);
        $purchase = DB::table('purchases')->insertGetId(['number'=>'PUR-XLS','supplier_id'=>$supplier,'purchased_at'=>'2026-01-11 09:00:00','description'=>'Kraft paper','total'=>80,'status'=>'Closed','created_at'=>now(),'updated_at'=>now()]);
        $customerPayment = DB::table('customer_payments')->insertGetId(['customer_id'=>$customer,'order_id'=>$order,'paid_at'=>'2026-02-01 09:00:00','amount'=>25,'method'=>'Cash','created_at'=>now(),'updated_at'=>now()]);
        DB::table('customer_payment_allocations')->insert(['customer_payment_id'=>$customerPayment,'order_id'=>$order,'amount'=>25,'created_at'=>now(),'updated_at'=>now()]);
        $supplierPayment = DB::table('supplier_payments')->insertGetId(['supplier_id'=>$supplier,'purchase_id'=>$purchase,'paid_at'=>'2026-02-02 09:00:00','amount'=>30,'method'=>'Cash','created_at'=>now(),'updated_at'=>now()]);
        DB::table('supplier_payment_allocations')->insert(['supplier_payment_id'=>$supplierPayment,'purchase_id'=>$purchase,'amount'=>30,'created_at'=>now(),'updated_at'=>now()]);
        DB::table('order_items')->insert(['order_id'=>$order,'product_type'=>'Carton','product_name'=>'Shipping carton','length'=>20,'width'=>15,'height'=>10,'unit'=>'cm','quantity'=>2,'unit_price'=>50,'line_total'=>100,'created_at'=>now(),'updated_at'=>now()]);

        return compact('customer', 'supplier', 'order', 'purchase');
    }

    private function download(array $filters): array
    {
        $user = User::factory()->create(['role' => 'Administrator / Owner']);
        $query = ['page_name'=>'reports','period'=>'custom','from'=>'2026-01-01','to'=>'2026-01-31'] + $filters;
        $response = $this->actingAs($user)->get('/reports/excel?' . http_build_query($query));
        $response->assertOk();
        $expectedPrefix = match ($filters['report_type']) {
            'customers' => !empty($filters['customer_id']) ? 'customer-statement-ali-shinwari' : 'all-customers',
            'suppliers' => !empty($filters['supplier_id']) ? 'supplier-statement-paper-house' : 'all-suppliers',
            default => 'overall-summary',
        };
        $this->assertStringContainsString($expectedPrefix . '-2026-01-01_to_2026-01-31.xlsx', $response->headers->get('content-disposition'));

        $path = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($path);

        return [$spreadsheet, $response];
    }

    public function test_summary_download_has_expected_sheet_and_same_figures_as_screen(): void
    {
        $this->setUpReportData();
        $user = User::factory()->create(['role'=>'Administrator / Owner']);
        $screen = $this->actingAs($user)->get('/?page_name=reports&report_type=summary&period=custom&from=2026-01-01&to=2026-01-31')->assertOk();
        $screen->assertSee('100.00')->assertSee('25.00')->assertSee('75.00');

        [$book] = $this->download(['report_type'=>'summary']);
        $this->assertSame(['Summary'], $book->getSheetNames());
        $sheet = $book->getSheetByName('Summary');
        $this->assertSame('Total sales', $sheet->getCell('B5')->getValue());
        $this->assertEquals(100, $sheet->getCell('C5')->getValue());
        $this->assertSame('Still to receive', $sheet->getCell('B7')->getValue());
        $this->assertEquals(75, $sheet->getCell('C7')->getValue());
        $this->assertSame('=SUM(C5,C9)', $sheet->getCell('C13')->getValue());
    }

    public function test_all_customer_download_has_totals_matching_screen(): void
    {
        $this->setUpReportData();
        $this->actingAs(User::factory()->create(['role'=>'Administrator / Owner']))
            ->get('/?page_name=reports&report_type=customers&period=custom&from=2026-01-01&to=2026-01-31')->assertOk()->assertSee('100.00')->assertSee('75.00');
        [$book] = $this->download(['report_type'=>'customers']);
        $this->assertSame(['Customers'], $book->getSheetNames());
        $sheet = $book->getSheetByName('Customers');
        $this->assertSame('Ali Shinwari', $sheet->getCell('A5')->getValue());
        $this->assertEquals(100, $sheet->getCell('C5')->getValue());
        $this->assertEquals(75, $sheet->getCell('E5')->getValue());
        $this->assertSame('=SUM(C5:C5)', $sheet->getCell('C6')->getValue());
    }

    public function test_customer_statement_download_has_statement_and_optional_items_sheets(): void
    {
        $data = $this->setUpReportData();
        $this->actingAs(User::factory()->create(['role'=>'Administrator / Owner']))
            ->get('/?page_name=reports&report_type=customers&customer_id='.$data['customer'].'&period=custom&from=2026-01-01&to=2026-01-31&show_items=1')->assertOk()->assertSee('Shipping carton');
        [$book] = $this->download(['report_type'=>'customers','customer_id'=>$data['customer'],'show_items'=>1]);
        $this->assertSame(['Statement','Items'], $book->getSheetNames());
        $statement = $book->getSheetByName('Statement');
        $items = $book->getSheetByName('Items');
        $this->assertSame('ORD-XLS', $statement->getCell('B5')->getValue());
        $this->assertEquals(100, $statement->getCell('C5')->getValue());
        $this->assertEquals(25, $statement->getCell('D5')->getValue());
        $this->assertSame('Shipping carton', $items->getCell('C5')->getValue());
        $this->assertEquals(100, $items->getCell('G5')->getValue());
        [$withoutItems] = $this->download(['report_type'=>'customers','customer_id'=>$data['customer'],'show_items'=>0]);
        $this->assertSame(['Statement'], $withoutItems->getSheetNames());
    }

    public function test_all_supplier_download_includes_closed_purchase_totals(): void
    {
        $this->setUpReportData();
        $this->actingAs(User::factory()->create(['role'=>'Administrator / Owner']))
            ->get('/?page_name=reports&report_type=suppliers&period=custom&from=2026-01-01&to=2026-01-31')->assertOk()->assertSee('80.00')->assertSee('50.00');
        [$book] = $this->download(['report_type'=>'suppliers']);
        $this->assertSame(['Suppliers'], $book->getSheetNames());
        $sheet = $book->getSheetByName('Suppliers');
        $this->assertSame('Paper House', $sheet->getCell('A5')->getValue());
        $this->assertEquals(80, $sheet->getCell('C5')->getValue());
        $this->assertEquals(50, $sheet->getCell('E5')->getValue());
    }

    public function test_supplier_statement_download_has_matching_purchase_totals(): void
    {
        $data = $this->setUpReportData();
        $this->actingAs(User::factory()->create(['role'=>'Administrator / Owner']))
            ->get('/?page_name=reports&report_type=suppliers&supplier_id='.$data['supplier'].'&period=custom&from=2026-01-01&to=2026-01-31')->assertOk()->assertSee('PUR-XLS')->assertSee('50.00');
        [$book] = $this->download(['report_type'=>'suppliers','supplier_id'=>$data['supplier']]);
        $this->assertSame(['Statement'], $book->getSheetNames());
        $sheet = $book->getSheetByName('Statement');
        $this->assertSame('PUR-XLS', $sheet->getCell('B5')->getValue());
        $this->assertSame('Closed', $sheet->getCell('D5')->getValue());
        $this->assertEquals(80, $sheet->getCell('E5')->getValue());
        $this->assertEquals(30, $sheet->getCell('F5')->getValue());
        $this->assertEquals(50, $sheet->getCell('G5')->getValue());
    }
}
