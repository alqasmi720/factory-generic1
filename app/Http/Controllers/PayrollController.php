<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Payroll;
use App\Models\Payslip;
use App\Services\AuditLogger;
use App\Services\DocumentNumber;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    public function generate(Request $request, AuditLogger $audit, DocumentNumber $numbers)
    {
        $validated = $request->validate([
            'employee_id' => 'required|string', // numeric employee id or 'all'
            'period_type' => 'required|in:weekly,monthly',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'bonuses' => 'nullable|numeric|min:0|max:999999999999.99|decimal:0,2',
            'deductions' => 'nullable|numeric|min:0|max:999999999999.99|decimal:0,2',
            'notes' => 'nullable|string|max:1000',
        ]);

        $periodType = $validated['period_type'];
        $start = Carbon::parse($validated['period_start'])->startOfDay();
        $end = Carbon::parse($validated['period_end'])->endOfDay();
        $bonuses = number_format((float)($validated['bonuses'] ?? 0), 2, '.', '');
        $deductions = number_format((float)($validated['deductions'] ?? 0), 2, '.', '');

        if ($validated['employee_id'] === 'all') {
            $employees = Employee::where('status', 'active')
                ->where('pay_type', $periodType)
                ->get();
        } else {
            if (!ctype_digit((string)$validated['employee_id'])) {
                return back()->withErrors(['error' => 'Invalid employee selected.']);
            }
            $employees = Employee::where('id', (int)$validated['employee_id'])
                ->where('status', 'active')
                ->get();
        }

        if ($employees->isEmpty()) {
            return back()->withErrors(['error' => "No eligible active employees found for {$periodType} payroll."]);
        }

        $generatedCount = 0;

        DB::transaction(function () use ($employees, $periodType, $start, $end, $bonuses, $deductions, $validated, $numbers, &$generatedCount) {
            foreach ($employees as $employee) {
                $existing = Payroll::where('employee_id', $employee->id)
                    ->whereDate('period_start', $start->toDateString())
                    ->whereDate('period_end', $end->toDateString())
                    ->lockForUpdate()
                    ->first();

                $attendances = EmployeeAttendance::where('employee_id', $employee->id)
                    ->whereDate('work_date', '>=', $start->toDateString())
                    ->whereDate('work_date', '<=', $end->toDateString())
                    ->get();

                $presentDays = $attendances->where('status', 'Present')->count();
                $absentDays = $attendances->where('status', 'Absent')->count();
                $totalHours = (float)$attendances->sum('working_hours');
                $periodDays = $start->diffInDays($end) + 1;

                $attendanceSummary = [
                    'period_days' => $periodDays,
                    'recorded_days' => $attendances->count(),
                    'present_days' => $presentDays,
                    'absent_days' => $absentDays,
                    'total_working_hours' => round($totalHours, 2),
                ];

                $basicPay = number_format((float)$employee->pay_amount, 2, '.', '');
                $grossPay = bcadd($basicPay, $bonuses, 2);
                $netPay = bcsub($grossPay, $deductions, 2);
                if (bccomp($netPay, '0.00', 2) < 0) {
                    $netPay = '0.00';
                }

                if ($existing) {
                    if ($existing->payment_status === 'Paid') {
                        continue;
                    }
                    $existing->update([
                        'basic_pay' => $basicPay,
                        'bonuses' => $bonuses,
                        'deductions' => $deductions,
                        'net_pay' => $netPay,
                        'attendance_summary' => $attendanceSummary,
                        'notes' => $validated['notes'] ?? $existing->notes,
                    ]);
                    $payroll = $existing;
                } else {
                    $payrollNumber = $numbers->next('payroll', 'PAY');

                    $payroll = Payroll::create([
                        'payroll_number' => $payrollNumber,
                        'employee_id' => $employee->id,
                        'period_type' => $periodType,
                        'period_start' => $start->toDateString(),
                        'period_end' => $end->toDateString(),
                        'basic_pay' => $basicPay,
                        'bonuses' => $bonuses,
                        'deductions' => $deductions,
                        'net_pay' => $netPay,
                        'status' => 'Generated',
                        'payment_status' => 'Unpaid',
                        'payment_method' => 'Cash',
                        'attendance_summary' => $attendanceSummary,
                        'notes' => $validated['notes'] ?? null,
                        'generated_by' => auth()->id(),
                    ]);

                    $employee->recordHistory(
                        'payroll_generated',
                        'Payroll Generated',
                        "Payroll {$payroll->payroll_number} for {$start->format('d M')} to {$end->format('d M Y')} (Net: PKR " . number_format((float)$netPay, 2) . ") was generated."
                    );
                }

                $payslip = Payslip::firstOrNew(['payroll_id' => $payroll->id]);
                if (!$payslip->exists) {
                    $payslip->payslip_number = $numbers->next('payslip', 'PSL');
                    $payslip->employee_id = $employee->id;
                    $payslip->generated_at = now();
                }
                $payslip->summary_data = [
                    'basic_pay' => $basicPay,
                    'bonuses' => $bonuses,
                    'deductions' => $deductions,
                    'net_pay' => $netPay,
                    'period' => $start->format('d M Y') . ' – ' . $end->format('d M Y'),
                    'attendance' => $attendanceSummary,
                ];
                $payslip->save();

                $generatedCount++;
            }
        });

        $audit->record('payroll_generated', 'payroll', null, null, [
            'count' => $generatedCount,
            'period' => $start->toDateString() . ' to ' . $end->toDateString()
        ]);

        $message = "Generated payroll for {$generatedCount} " . ($generatedCount === 1 ? 'employee' : 'employees') . ".";
        return redirect('/?page_name=payroll')->with('success', $message);
    }

    public function markPaid(Request $request, int $id, AuditLogger $audit)
    {
        $validated = $request->validate([
            'paid_at' => 'required|date',
            'payment_method' => 'required|string|max:40',
            'notes' => 'nullable|string|max:1000',
        ]);

        $payroll = DB::transaction(function () use ($id, $validated) {
            $payroll = Payroll::with('employee')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_if($payroll->payment_status === 'Paid', 422, 'This payroll record has already been marked as paid.');
            abort_if($payroll->status === 'Cancelled', 422, 'Cancelled payroll cannot be marked as paid.');

            $payroll->update([
                'payment_status' => 'Paid',
                'status' => 'Paid',
                'paid_at' => Carbon::parse($validated['paid_at']),
                'payment_method' => $validated['payment_method'],
                'paid_by' => auth()->id(),
                'notes' => $validated['notes'] ?? $payroll->notes,
            ]);

            DB::table('employee_payments')->insert([
                'employee_id' => $payroll->employee_id,
                'paid_at' => $validated['paid_at'],
                'amount' => $payroll->net_pay,
                'notes' => 'Payroll: ' . $payroll->payroll_number . (!empty($validated['notes']) ? ' - ' . $validated['notes'] : ''),
                'recorded_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $payroll->employee->recordHistory(
                'payment_recorded',
                'Salary Paid',
                "Paid PKR " . number_format((float)$payroll->net_pay, 2) . " via {$validated['payment_method']} for payroll {$payroll->payroll_number}."
            );

            return $payroll;
        });

        $audit->record('payroll_paid', 'payroll', $payroll->id, null, [
            'amount' => $payroll->net_pay,
            'paid_at' => $validated['paid_at']
        ]);

        return back()->with('success', "Payroll {$payroll->payroll_number} marked as Paid.");
    }

    public function viewPayslip(int $id)
    {
        $payroll = Payroll::with(['employee.department', 'payslip', 'generatedBy', 'paidBy'])->findOrFail($id);
        $factoryName = DB::table('business_settings')->where('key', 'factory_name')->value('value') ?: 'FactoryOS Industries';
        $factoryAddress = DB::table('business_settings')->where('key', 'factory_address')->value('value') ?: 'Plot 42, Industrial Estate';
        $factoryPhone = DB::table('business_settings')->where('key', 'factory_phone')->value('value') ?: '+92 42 111 222 333';
        $currency = DB::table('business_settings')->where('key', 'currency')->value('value') ?: 'PKR';

        return view('documents.payslip', compact('payroll', 'factoryName', 'factoryAddress', 'factoryPhone', 'currency'));
    }

    public function downloadPayslipPdf(int $id)
    {
        $payroll = Payroll::with(['employee.department', 'payslip', 'generatedBy', 'paidBy'])->findOrFail($id);
        $factoryName = DB::table('business_settings')->where('key', 'factory_name')->value('value') ?: 'FactoryOS Industries';
        $factoryAddress = DB::table('business_settings')->where('key', 'factory_address')->value('value') ?: 'Plot 42, Industrial Estate';
        $factoryPhone = DB::table('business_settings')->where('key', 'factory_phone')->value('value') ?: '+92 42 111 222 333';
        $currency = DB::table('business_settings')->where('key', 'currency')->value('value') ?: 'PKR';

        $pdf = Pdf::loadView('documents.payslip', compact('payroll', 'factoryName', 'factoryAddress', 'factoryPhone', 'currency'))
            ->setPaper('a4');

        return $pdf->download('payslip-' . $payroll->payroll_number . '.pdf');
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'payroll') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $periodType = $request->query('period_type');
            $status = $request->query('payment_status');
            $empFilter = $request->query('employee_id');
            $deptFilter = $request->query('department_id');

            $payrollQuery = \App\Models\Payroll::with(['employee.department', 'payslip', 'paidBy'])
                ->when($periodType, fn($q, $pt) => $q->where('period_type', $pt))
                ->when($status, fn($q, $st) => $q->where('payment_status', $st))
                ->when($empFilter, fn($q, $eid) => $q->where('employee_id', $eid))
                ->when($deptFilter, function($q, $did) {
                    $q->whereHas('employee', fn($w) => $w->where('department_id', $did));
                })
                ->latest('period_start');

            $data['payrolls'] = $payrollQuery->paginate(15)->withQueryString();
            $data['departments'] = \App\Models\Department::orderBy('name')->get();
            $data['activeEmployees'] = \App\Models\Employee::where('status', 'active')->orderBy('name')->get();

            $data['currentWeekTotal'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')
                ->whereDate('paid_at', '>=', now()->startOfWeek())
                ->whereDate('paid_at', '<=', now()->endOfWeek())
                ->sum('net_pay');

            $data['currentMonthTotal'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')
                ->whereDate('paid_at', '>=', now()->startOfMonth())
                ->whereDate('paid_at', '<=', now()->endOfMonth())
                ->sum('net_pay');

            $data['pendingUnpaidTotal'] = (float)\App\Models\Payroll::where('payment_status', 'Unpaid')->sum('net_pay');
            $data['totalPaidOverall'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')->sum('net_pay');
        }
        return $data;
    }
}
