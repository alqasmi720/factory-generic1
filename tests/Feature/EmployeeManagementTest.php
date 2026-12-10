<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Payroll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed default settings and departments if needed
        (new \Database\Seeders\DatabaseSeeder())->run();
    }

    public function test_owner_can_create_employee_with_auto_generated_code(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $dept = Department::first();

        $response = $this->post('/employees', [
            'name' => 'Muhammad Imran',
            'father_name' => 'Abdul Rasheed',
            'cnic' => '35201-1234567-1',
            'phone' => '0300 1234567',
            'address' => 'Factory Colony, Street 4',
            'position' => 'Senior Machine Operator',
            'department_id' => $dept->id,
            'joining_date' => '2026-01-15',
            'status' => 'active',
            'pay_type' => 'monthly',
            'pay_amount' => '45000.00',
            'notes' => 'Experienced corrugated box folding technician',
        ]);

        $employee = Employee::where('name', 'Muhammad Imran')->first();
        $this->assertNotNull($employee);
        $this->assertNotEmpty($employee->employee_code);
        $this->assertSame('45000.00', (string)$employee->pay_amount);
        $this->assertSame('monthly', $employee->pay_type);
        $this->assertTrue($employee->active);
        $this->assertSame($dept->id, $employee->department_id);

        $response->assertRedirect('/?page_name=employee&id=' . $employee->id);

        // Verify history event was created
        $this->assertDatabaseHas('employee_histories', [
            'employee_id' => $employee->id,
            'event_type' => 'created',
        ]);
    }

    public function test_owner_can_edit_employee_and_photo_upload(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $emp = Employee::create([
            'employee_code' => 'EMP-0100',
            'name' => 'Tariq Mehmood',
            'status' => 'active',
            'pay_type' => 'weekly',
            'pay_amount' => '12000.00',
        ]);

        $file = UploadedFile::fake()->create('profile.jpg', 50, 'image/jpeg');

        $this->post('/employees', [
            'id' => $emp->id,
            'employee_code' => 'EMP-0100',
            'name' => 'Tariq Mehmood Khan',
            'position' => 'Packaging Supervisor',
            'status' => 'active',
            'pay_type' => 'weekly',
            'pay_amount' => '15000.00',
            'photo' => $file,
        ])->assertRedirect('/?page_name=employee&id=' . $emp->id);

        $emp->refresh();
        $this->assertSame('Tariq Mehmood Khan', $emp->name);
        $this->assertSame('Packaging Supervisor', $emp->position);
        $this->assertSame('15000.00', (string)$emp->pay_amount);
        $this->assertNotNull($emp->photo);
        Storage::disk('public')->assertExists($emp->photo);

        // Verify salary change history was recorded
        $this->assertDatabaseHas('employee_histories', [
            'employee_id' => $emp->id,
            'event_type' => 'salary_change',
        ]);
    }

    public function test_employee_status_can_be_toggled_active_and_inactive(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $emp = Employee::create([
            'employee_code' => 'EMP-0101',
            'name' => 'Rashid Ali',
            'status' => 'active',
            'active' => true,
            'pay_type' => 'weekly',
            'pay_amount' => '10000.00',
        ]);

        // Toggle to inactive
        $this->post('/employees/' . $emp->id . '/toggle-status')->assertRedirect();
        $emp->refresh();
        $this->assertSame('inactive', $emp->status);
        $this->assertFalse($emp->active);

        // Toggle back to active
        $this->post('/employees/' . $emp->id . '/toggle-status')->assertRedirect();
        $emp->refresh();
        $this->assertSame('active', $emp->status);
        $this->assertTrue($emp->active);
    }

    public function test_cannot_permanently_delete_employee_with_attendance_or_payroll(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $emp = Employee::create([
            'employee_code' => 'EMP-0102',
            'name' => 'Naveed Akhtar',
            'status' => 'active',
            'pay_type' => 'monthly',
            'pay_amount' => '35000.00',
        ]);

        // Add attendance record
        EmployeeAttendance::create([
            'employee_id' => $emp->id,
            'work_date' => today(),
            'status' => 'Present',
        ]);

        $this->post('/employees/' . $emp->id . '/delete')->assertSessionHasErrors(['error']);
        $this->assertDatabaseHas('employees', ['id' => $emp->id]);
    }

    public function test_department_management_and_deletion_protection(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        // Add department
        $this->post('/departments', [
            'name' => 'Die Cutting & Slitting',
            'description' => 'Heavy machine rotary die cutting unit',
        ])->assertRedirect('/?page_name=departments');

        $dept = Department::where('name', 'Die Cutting & Slitting')->first();
        $this->assertNotNull($dept);

        // Assign employee to department
        $emp = Employee::create([
            'employee_code' => 'EMP-0201',
            'name' => 'Operator Saleem',
            'department_id' => $dept->id,
            'status' => 'active',
            'pay_type' => 'weekly',
            'pay_amount' => '11000.00',
        ]);

        // Trying to delete department with assigned employees must fail
        $this->post('/departments/' . $dept->id . '/delete')->assertSessionHasErrors(['error']);
        $this->assertDatabaseHas('departments', ['id' => $dept->id]);

        // Unassign employee
        $emp->update(['department_id' => null]);

        // Now deletion succeeds
        $this->post('/departments/' . $dept->id . '/delete')->assertRedirect('/?page_name=departments');
        $this->assertDatabaseMissing('departments', ['id' => $dept->id]);
    }

    public function test_attendance_mode_a_and_mode_b_workflow(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $emp = Employee::create([
            'employee_code' => 'EMP-0301',
            'name' => 'Zahid Shah',
            'status' => 'active',
            'pay_type' => 'monthly',
            'pay_amount' => '40000.00',
        ]);

        $today = today()->toDateString();

        // 1. Mark Present (Mode A)
        $this->post('/employees/' . $emp->id . '/attendance', [
            'work_date' => $today,
            'action' => 'present',
        ])->assertRedirect();

        $att = EmployeeAttendance::where('employee_id', $emp->id)->whereDate('work_date', $today)->first();
        $this->assertNotNull($att);
        $this->assertSame('Present', $att->status);

        // 2. Custom Check-in and Check-out calculation (Mode B)
        // 08:00 to 17:00 = 9.00 hours
        $this->post('/employees/' . $emp->id . '/attendance', [
            'work_date' => $today,
            'action' => 'custom_time',
            'status' => 'Present',
            'check_in' => '08:00',
            'check_out' => '17:00',
        ])->assertRedirect();

        $att->refresh();
        $this->assertSame('9.00', (string)$att->working_hours);
        $this->assertSame('9h 00m', $att->formatted_working_hours);

        // 3. Prevent duplicate: ensure only 1 row exists for this employee on this date
        $count = EmployeeAttendance::where('employee_id', $emp->id)->whereDate('work_date', $today)->count();
        $this->assertSame(1, $count);

        // 4. Mark Absent
        $this->post('/employees/' . $emp->id . '/attendance', [
            'work_date' => $today,
            'action' => 'absent',
        ])->assertRedirect();

        $att->refresh();
        $this->assertSame('Absent', $att->status);
        $this->assertNull($att->checked_in_at);
    }

    public function test_attendance_bulk_marking_all_present(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $emp1 = Employee::create(['employee_code' => 'EMP-0401', 'name' => 'Staff 1', 'status' => 'active', 'pay_type' => 'weekly', 'pay_amount' => 8000]);
        $emp2 = Employee::create(['employee_code' => 'EMP-0402', 'name' => 'Staff 2', 'status' => 'active', 'pay_type' => 'weekly', 'pay_amount' => 8000]);
        $inactive = Employee::create(['employee_code' => 'EMP-0403', 'name' => 'Inactive Staff', 'status' => 'inactive', 'pay_type' => 'weekly', 'pay_amount' => 8000]);

        $today = today()->toDateString();

        $this->post('/attendance/bulk', [
            'work_date' => $today,
            'action' => 'all_present',
        ])->assertRedirect();

        $this->assertDatabaseHas('employee_attendance', ['employee_id' => $emp1->id, 'status' => 'Present']);
        $this->assertDatabaseHas('employee_attendance', ['employee_id' => $emp2->id, 'status' => 'Present']);
        $this->assertStringContainsString($today, (string)EmployeeAttendance::where('employee_id', $emp1->id)->value('work_date'));
        // Inactive employee must not be automatically marked
        $this->assertDatabaseMissing('employee_attendance', ['employee_id' => $inactive->id]);
    }

    public function test_payroll_generation_and_payslip_pdf(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $emp = Employee::create([
            'employee_code' => 'EMP-0501',
            'name' => 'Akram Bhatti',
            'status' => 'active',
            'pay_type' => 'monthly',
            'pay_amount' => '50000.00',
        ]);

        $start = now()->startOfMonth()->toDateString();
        $end = now()->endOfMonth()->toDateString();

        // Record 5 days of attendance for test
        for ($i = 0; $i < 5; $i++) {
            EmployeeAttendance::create([
                'employee_id' => $emp->id,
                'work_date' => now()->startOfMonth()->addDays($i)->toDateString(),
                'status' => 'Present',
                'working_hours' => 9.00,
            ]);
        }

        // Generate monthly payroll with 2000 bonus and 1000 deduction
        $this->post('/payroll/generate', [
            'employee_id' => (string)$emp->id,
            'period_type' => 'monthly',
            'period_start' => $start,
            'period_end' => $end,
            'bonuses' => '2000.00',
            'deductions' => '1000.00',
            'notes' => 'November salary with performance incentive',
        ])->assertRedirect('/?page_name=payroll');

        $payroll = Payroll::where('employee_id', $emp->id)->first();
        $this->assertNotNull($payroll);
        $this->assertSame('50000.00', (string)$payroll->basic_pay);
        $this->assertSame('2000.00', (string)$payroll->bonuses);
        $this->assertSame('1000.00', (string)$payroll->deductions);
        // Net pay: 50,000 + 2,000 - 1,000 = 51,000.00
        $this->assertSame('51000.00', (string)$payroll->net_pay);
        $this->assertSame('Unpaid', $payroll->payment_status);

        // Verify attendance summary was captured
        $this->assertSame(5, $payroll->attendance_summary['present_days']);

        // Test Business Rule 9: Changing current employee salary does NOT alter old payroll record
        $emp->update(['pay_amount' => '65000.00']);
        $payroll->refresh();
        $this->assertSame('50000.00', (string)$payroll->basic_pay);
        $this->assertSame('51000.00', (string)$payroll->net_pay);

        // Mark as paid
        $this->post('/payroll/' . $payroll->id . '/paid', [
            'paid_at' => today()->toDateString(),
            'payment_method' => 'Bank Transfer',
            'notes' => 'Transferred to Meezan Bank',
        ])->assertRedirect();

        $payroll->refresh();
        $this->assertSame('Paid', $payroll->payment_status);
        $this->assertSame('Paid', $payroll->status);
        $this->assertNotNull($payroll->paid_at);

        // Verify employee_payments has the record for financial reports
        $this->assertDatabaseHas('employee_payments', [
            'employee_id' => $emp->id,
            'amount' => '51000.00',
        ]);

        // Test Payslip HTML view and PDF generation
        $payslipView = $this->get('/documents/payroll/' . $payroll->id . '/payslip');
        $payslipView->assertOk()->assertSee('Akram Bhatti')->assertSee('51,000.00');

        $pdfResponse = $this->get('/documents/payroll/' . $payroll->id . '/payslip.pdf');
        $pdfResponse->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());
    }

    public function test_role_based_security_for_employee_and_payroll_features(): void
    {
        // Operational staff cannot open payroll page or generate payroll
        $operational = User::factory()->create(['role' => 'Operational Staff']);
        $this->actingAs($operational);

        $this->get('/?page_name=payroll')->assertForbidden();
        $this->post('/payroll/generate', [
            'employee_id' => 'all',
            'period_type' => 'monthly',
            'period_start' => today()->toDateString(),
            'period_end' => today()->toDateString(),
        ])->assertForbidden();

        // Operational staff can mark attendance
        $emp = Employee::create(['employee_code' => 'EMP-0601', 'name' => 'Floor Worker', 'status' => 'active', 'pay_type' => 'weekly', 'pay_amount' => 7000]);
        $this->post('/employees/' . $emp->id . '/attendance', [
            'work_date' => today()->toDateString(),
            'action' => 'present',
        ])->assertRedirect();
        $this->assertDatabaseHas('employee_attendance', ['employee_id' => $emp->id, 'status' => 'Present']);

        // Accounts Staff can view payroll and payslips
        $accounts = User::factory()->create(['role' => 'Accounts Staff']);
        $this->actingAs($accounts);
        $this->get('/?page_name=payroll')->assertOk();
    }

    public function test_employee_list_search_and_filter_views(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $prodDept = Department::where('name', 'Production')->first();
        $adminDept = Department::where('name', 'Administration')->first();

        $emp1 = Employee::create([
            'employee_code' => 'EMP-0701',
            'name' => 'Faisal Ali',
            'department_id' => $prodDept?->id,
            'status' => 'active',
            'pay_type' => 'monthly',
            'pay_amount' => 40000,
        ]);

        $emp2 = Employee::create([
            'employee_code' => 'EMP-0702',
            'name' => 'Bilal Hassan',
            'department_id' => $adminDept?->id,
            'status' => 'inactive',
            'pay_type' => 'weekly',
            'pay_amount' => 12000,
        ]);

        // 1. Search by name
        $this->get('/?page_name=employees&search=Faisal')
            ->assertOk()
            ->assertSee('Faisal Ali')
            ->assertDontSee('Bilal Hassan');

        // 2. Search by employee ID
        $this->get('/?page_name=employees&search=EMP-0702')
            ->assertOk()
            ->assertSee('Bilal Hassan')
            ->assertDontSee('Faisal Ali');

        // 3. Filter by department
        if ($prodDept) {
            $this->get('/?page_name=employees&department_id=' . $prodDept->id)
                ->assertOk()
                ->assertSee('Faisal Ali')
                ->assertDontSee('Bilal Hassan');
        }

        // 4. Filter by active/inactive status
        $this->get('/?page_name=employees&status=active')
            ->assertOk()
            ->assertSee('Faisal Ali')
            ->assertDontSee('Bilal Hassan');

        $this->get('/?page_name=employees&status=inactive')
            ->assertOk()
            ->assertSee('Bilal Hassan')
            ->assertDontSee('Faisal Ali');
    }

    public function test_employee_profile_tabs_render_properly(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $emp = Employee::create([
            'employee_code' => 'EMP-0801',
            'name' => 'Shahid Mehmood',
            'position' => 'Quality Inspector',
            'status' => 'active',
            'pay_type' => 'monthly',
            'pay_amount' => 48000,
        ]);

        // Overview tab
        $this->get('/?page_name=employee&id=' . $emp->id . '&tab=overview')
            ->assertOk()
            ->assertSee('Shahid Mehmood')
            ->assertSee('Quality Inspector')
            ->assertSee('48,000.00');

        // Attendance tab
        $this->get('/?page_name=employee&id=' . $emp->id . '&tab=attendance')
            ->assertOk()
            ->assertSee('Attendance History')
            ->assertSee('Days Present');

        // Payroll tab
        $this->get('/?page_name=employee&id=' . $emp->id . '&tab=payroll')
            ->assertOk()
            ->assertSee('Payroll Records');

        // History tab
        $this->get('/?page_name=employee&id=' . $emp->id . '&tab=history')
            ->assertOk()
            ->assertSee('Employment Timeline');
    }

    public function test_weekly_payroll_generation_workflow(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        $emp = Employee::create([
            'employee_code' => 'EMP-0901',
            'name' => 'Weekly Worker',
            'status' => 'active',
            'pay_type' => 'weekly',
            'pay_amount' => '15000.00',
        ]);

        $start = now()->startOfWeek()->toDateString();
        $end = now()->endOfWeek()->toDateString();

        $this->post('/payroll/generate', [
            'employee_id' => (string)$emp->id,
            'period_type' => 'weekly',
            'period_start' => $start,
            'period_end' => $end,
            'bonuses' => '500.00',
            'deductions' => '0.00',
        ])->assertRedirect('/?page_name=payroll');

        $payroll = Payroll::where('employee_id', $emp->id)->where('period_type', 'weekly')->first();
        $this->assertNotNull($payroll);
        $this->assertSame('15000.00', (string)$payroll->basic_pay);
        $this->assertSame('15500.00', (string)$payroll->net_pay);
        $this->assertSame('Unpaid', $payroll->payment_status);
    }

    public function test_owner_can_configure_attendance_settings(): void
    {
        $owner = User::factory()->create(['role' => 'Administrator / Owner']);
        $this->actingAs($owner);

        // Switch attendance mode to present_absent
        $this->post('/settings', [
            'key' => 'attendance_method',
            'value' => 'present_absent',
        ])->assertRedirect();

        $this->assertSame('present_absent', DB::table('business_settings')->where('key', 'attendance_method')->value('value'));

        // Update standard working hours
        $this->post('/settings', [
            'key' => 'standard_working_hours',
            'value' => '8.5',
        ])->assertRedirect();

        $this->assertSame('8.5', DB::table('business_settings')->where('key', 'standard_working_hours')->value('value'));
    }
}
