<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeHistory;
use App\Services\AuditLogger;
use App\Services\CompanySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    private function currencyLabel(): string
    {
        $symbol = trim((string) app(CompanySettings::class)->all()['currency_symbol']);
        if ($symbol !== '') return $symbol;
        return (string) app(CompanySettings::class)->all()['currency_code'];
    }
    public function save(Request $request, AuditLogger $audit)
    {
        $id = $request->input('id');
        $validated = $request->validate([
            'id' => 'nullable|integer|exists:employees,id',
            'employee_code' => 'nullable|string|max:50|unique:employees,employee_code' . ($id ? ',' . $id : ''),
            'name' => 'required|string|max:160',
            'father_name' => 'nullable|string|max:160',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'cnic' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:2000',
            'position' => 'nullable|string|max:120',
            'department_id' => 'nullable|exists:departments,id',
            'joining_date' => 'nullable|date',
            'status' => 'required|in:active,inactive',
            'pay_type' => 'required|in:weekly,monthly',
            'pay_amount' => 'required|numeric|min:0|max:999999999999.99|decimal:0,2',
            'notes' => 'nullable|string|max:4000',
        ]);

        if ($id) {
            $employee = Employee::findOrFail($id);
            $before = $employee->toArray();
            $oldPhoto = $employee->photo;
            $newPhotoPath = $request->hasFile('photo') ? $request->file('photo')->store('employees', 'public') : null;

            DB::transaction(function () use ($employee, $validated, $newPhotoPath, $audit, $before) {
                if ($newPhotoPath) {
                    $employee->photo = $newPhotoPath;
                }

                $historyEvents = [];
                $newDeptId = $validated['department_id'] ?? null;
                if ($employee->department_id != $newDeptId) {
                    $oldDept = $employee->department?->name ?: 'None';
                    $newDept = $newDeptId ? Department::find($newDeptId)?->name : 'None';
                    $historyEvents[] = ['department_change', 'Department Transfer', "Department changed from {$oldDept} to {$newDept}"];
                }
                $newPos = $validated['position'] ?? null;
                if ($employee->position != $newPos) {
                    $oldPos = $employee->position ?: 'None';
                    $historyEvents[] = ['position_change', 'Position / Role Updated', "Position updated from {$oldPos} to " . ($newPos ?: 'None')];
                }
                if (bccomp((string)$employee->pay_amount, (string)$validated['pay_amount'], 2) !== 0 || $employee->pay_type !== $validated['pay_type']) {
                    $historyEvents[] = [
                        'salary_change',
                        'Pay Rate Changed',
                        "Pay updated from {$this->currencyLabel()} {$employee->pay_amount} ({$employee->pay_type}) to {$this->currencyLabel()} {$validated['pay_amount']} ({$validated['pay_type']})"
                    ];
                }
                if ($employee->status != $validated['status']) {
                    $historyEvents[] = [
                        'status_change',
                        'Employment Status Changed',
                        "Employee marked as " . ucfirst($validated['status'])
                    ];
                }

                $employee->fill([
                    'employee_code' => $validated['employee_code'] ?: $employee->employee_code,
                    'name' => $validated['name'],
                    'father_name' => $validated['father_name'] ?? null,
                    'cnic' => $validated['cnic'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'position' => $validated['position'] ?? null,
                    'role' => $validated['position'] ?? null,
                    'department_id' => $validated['department_id'] ?? null,
                    'joining_date' => $validated['joining_date'] ?? null,
                    'joined_at' => $validated['joining_date'] ?? null,
                    'status' => $validated['status'],
                    'active' => ($validated['status'] === 'active'),
                    'pay_type' => $validated['pay_type'],
                    'pay_amount' => $validated['pay_amount'],
                    'weekly_pay' => ($validated['pay_type'] === 'weekly' ? $validated['pay_amount'] : 0),
                    'notes' => $validated['notes'] ?? null,
                ]);
                $employee->save();

                foreach ($historyEvents as [$type, $title, $desc]) {
                    $employee->recordHistory($type, $title, $desc);
                }

                $audit->record('updated', 'employee', $employee->id, $before, $validated);
            });

            if ($newPhotoPath && $oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }

            return redirect('/?page_name=employee&id=' . $employee->id)->with('success', 'Employee profile updated successfully.');
        }

        // New employee
        $employee = DB::transaction(function () use ($request, $validated) {
            $code = $validated['employee_code'] ?? null;
            if (empty($code)) {
                $next = (int)DB::table('employees')->lockForUpdate()->max('id') + 1;
                $code = 'EMP-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
                while (Employee::where('employee_code', $code)->exists()) {
                    $next++;
                    $code = 'EMP-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
                }
            }

            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('employees', 'public');
            }

            $emp = Employee::create([
                'employee_code' => $code,
                'name' => $validated['name'],
                'father_name' => $validated['father_name'] ?? null,
                'photo' => $photoPath,
                'cnic' => $validated['cnic'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'position' => $validated['position'] ?? null,
                'role' => $validated['position'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'joining_date' => $validated['joining_date'] ?? null,
                'joined_at' => $validated['joining_date'] ?? null,
                'status' => $validated['status'],
                'active' => ($validated['status'] === 'active'),
                'pay_type' => $validated['pay_type'],
                'pay_amount' => $validated['pay_amount'],
                'weekly_pay' => ($validated['pay_type'] === 'weekly' ? $validated['pay_amount'] : 0),
                'notes' => $validated['notes'] ?? null,
            ]);

            $deptName = $emp->department?->name ?: 'Unassigned';
            $emp->recordHistory('created', 'Employee Added', "Employee registered with ID {$code} in {$deptName} department.");

            return $emp;
        });

        $audit->record('created', 'employee', $employee->id, null, $validated);

        return redirect('/?page_name=employee&id=' . $employee->id)->with('success', "Employee {$employee->name} ({$employee->employee_code}) added successfully.");
    }

    public function toggleStatus(Request $request, int $id, AuditLogger $audit)
    {
        $employee = Employee::findOrFail($id);
        $newStatus = ($employee->status === 'active') ? 'inactive' : 'active';
        $oldStatus = $employee->status;

        $employee->status = $newStatus;
        $employee->active = ($newStatus === 'active');
        $employee->save();

        $employee->recordHistory(
            'status_change',
            $newStatus === 'active' ? 'Employee Activated' : 'Employee Deactivated',
            "Employment status changed from {$oldStatus} to {$newStatus}."
        );

        $audit->record('status_toggle', 'employee', $employee->id, ['status' => $oldStatus], ['status' => $newStatus]);

        $message = "Employee {$employee->name} is now " . ucfirst($newStatus) . ".";
        return back()->with('success', $message);
    }

    public function delete(Request $request, int $id, AuditLogger $audit)
    {
        $employee = Employee::findOrFail($id);

        if ($employee->hasRecords()) {
            return back()->withErrors([
                'error' => "Cannot permanently delete employee '{$employee->name}' because attendance or payroll records exist. Deactivate the employee to preserve company history."
            ]);
        }

        $before = $employee->toArray();
        if ($employee->photo && Storage::disk('public')->exists($employee->photo)) {
            Storage::disk('public')->delete($employee->photo);
        }

        $employee->delete();
        $audit->record('deleted', 'employee', $id, $before, null);

        return redirect('/?page_name=employees')->with('success', "Employee '{$employee->name}' deleted.");
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'employees') {
            $search = trim((string)$request->query('search', ''));
            $deptFilter = $request->query('department_id');
            $statusFilter = $request->query('status', 'all');

            $empQuery = \App\Models\Employee::with('department')
                ->when($search !== '', function($q) use ($search) {
                    $q->where(function($w) use ($search) {
                        $w->where('name', 'like', "%{$search}%")
                          ->orWhere('employee_code', 'like', "%{$search}%")
                          ->orWhere('phone', 'like', "%{$search}%")
                          ->orWhere('position', 'like', "%{$search}%");
                    });
                })
                ->when($deptFilter, fn($q, $d) => $q->where('department_id', $d))
                ->when($statusFilter !== 'all', fn($q) => $q->where('status', $statusFilter))
                ->orderBy('name');

            $data['employees'] = $empQuery->paginate(12)->withQueryString();
            $data['departments'] = \App\Models\Department::orderBy('name')->get();
            $data['attendance'] = \App\Models\EmployeeAttendance::whereDate('work_date', today())->get()->keyBy('employee_id');

            // Dashboard KPI metrics
            $data['totalEmployees'] = \App\Models\Employee::count();
            $data['activeEmployees'] = \App\Models\Employee::where('status', 'active')->count();
            $data['inactiveEmployees'] = \App\Models\Employee::where('status', 'inactive')->count();
            $data['presentToday'] = \App\Models\EmployeeAttendance::whereDate('work_date', today())->where('status', 'Present')->count();
            $data['absentToday'] = \App\Models\EmployeeAttendance::whereDate('work_date', today())->where('status', 'Absent')->count();
            $markedCount = \App\Models\EmployeeAttendance::whereDate('work_date', today())->distinct('employee_id')->count('employee_id');
            $data['notMarkedToday'] = max(0, $data['activeEmployees'] - $markedCount);

            $data['currentWeekPayroll'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')
                ->whereDate('paid_at', '>=', now()->startOfWeek())
                ->whereDate('paid_at', '<=', now()->endOfWeek())
                ->sum('net_pay') + (float)DB::table('employee_payments')
                ->whereDate('paid_at', '>=', now()->startOfWeek())
                ->whereDate('paid_at', '<=', now()->endOfWeek())
                ->whereNotExists(function($q) {
                    $q->select(DB::raw(1))->from('payrolls')->whereColumn('payrolls.employee_id', 'employee_payments.employee_id')->whereDate('payrolls.paid_at', 'employee_payments.paid_at');
                })->sum('amount');

            $data['currentMonthPayroll'] = (float)\App\Models\Payroll::where('payment_status', 'Paid')
                ->whereDate('paid_at', '>=', now()->startOfMonth())
                ->whereDate('paid_at', '<=', now()->endOfMonth())
                ->sum('net_pay') + (float)DB::table('employee_payments')
                ->whereDate('paid_at', '>=', now()->startOfMonth())
                ->whereDate('paid_at', '<=', now()->endOfMonth())
                ->whereNotExists(function($q) {
                    $q->select(DB::raw(1))->from('payrolls')->whereColumn('payrolls.employee_id', 'employee_payments.employee_id')->whereDate('payrolls.paid_at', 'employee_payments.paid_at');
                })->sum('amount');

            $data['employeePayments'] = DB::table('employee_payments')->join('employees','employees.id','=','employee_payments.employee_id')->select('employee_payments.*','employees.name as employee')->whereDate('paid_at','>=',now()->startOfWeek())->whereDate('paid_at','<=',now()->endOfWeek())->latest('paid_at')->limit(30)->get();
            $data['paidThisWeek'] = $data['currentWeekPayroll'];

            $nextId = (int)DB::table('employees')->max('id') + 1;
            $data['nextEmployeeCode'] = 'EMP-' . str_pad((string)$nextId, 4, '0', STR_PAD_LEFT);
                }
        if ($page === 'employee') {
            $id = $request->query('id');
            $employee = \App\Models\Employee::with('department')->where('id', $id)->first() ?? abort(404);
            $tab = $request->query('tab', 'overview');
            abort_if($tab === 'payroll' && $request->user()->role === 'Operational Staff', 403);
            $data['employee'] = $employee;
            $data['tab'] = $tab;
            $data['departments'] = \App\Models\Department::orderBy('name')->get();

            if ($tab === 'attendance') {
                $rawMonth = (string)$request->query('month', now()->format('Y-m'));
                $monthStr = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth) ? $rawMonth : now()->format('Y-m');
                $monthDate = \Carbon\Carbon::createFromFormat('Y-m', $monthStr)->startOfMonth();
                $monthStart = $monthDate->copy()->startOfMonth();
                $monthEnd = $monthDate->copy()->endOfMonth();

                $attendances = \App\Models\EmployeeAttendance::where('employee_id', $employee->id)
                    ->whereDate('work_date', '>=', $monthStart->toDateString())
                    ->whereDate('work_date', '<=', $monthEnd->toDateString())
                    ->orderBy('work_date')
                    ->get()
                    ->keyBy(fn($r) => $r->work_date->toDateString());

                $data['selectedMonth'] = $monthStr;
                $data['monthLabel'] = $monthDate->format('F Y');
                $data['prevMonth'] = $monthDate->copy()->subMonth()->format('Y-m');
                $data['nextMonth'] = $monthDate->copy()->addMonth()->format('Y-m');
                $data['monthAttendances'] = $attendances;

                $data['monthWorkingDays'] = $monthStart->diffInDays($monthEnd->copy()->min(today())) + 1;
                $data['monthPresentDays'] = $attendances->where('status', 'Present')->count();
                $data['monthAbsentDays'] = $attendances->where('status', 'Absent')->count();
                $data['monthTotalHours'] = (float)$attendances->sum('working_hours');
            } elseif ($tab === 'payroll') {
                $data['employeePayrolls'] = \App\Models\Payroll::with('payslip')
                    ->where('employee_id', $employee->id)
                    ->latest('period_start')
                    ->get();
                $data['totalPaidToEmployee'] = $data['employeePayrolls']->where('payment_status', 'Paid')->sum('net_pay');
                $data['totalPendingPayroll'] = $data['employeePayrolls']->where('payment_status', 'Unpaid')->sum('net_pay');
            } elseif ($tab === 'history') {
                $data['historyTimeline'] = \App\Models\EmployeeHistory::with('user')
                    ->where('employee_id', $employee->id)
                    ->latest('created_at')
                    ->get();
            }
                }
        return $data;
    }
}
