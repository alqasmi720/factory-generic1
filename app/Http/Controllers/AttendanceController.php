<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function mark(Request $request, int $id, AuditLogger $audit)
    {
        $employee = Employee::findOrFail($id);
        $validated = $request->validate([
            'action' => 'required|in:present,absent,check_in,check_out,custom_time,clear',
            'work_date' => 'nullable|date_format:Y-m-d',
            'status' => 'nullable|in:Present,Absent',
            'check_in' => 'nullable|date_format:H:i',
            'check_out' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string|max:1000',
        ]);

        $workDate = $validated['work_date'] ?? today()->toDateString();
        $actionType = $validated['action'];

        if ($actionType === 'custom_time' && !empty($validated['check_in']) && !empty($validated['check_out'])) {
            abort_if($validated['check_out'] < $validated['check_in'], 422, 'Check-out time cannot be earlier than check-in time.');
        }

        if ($actionType === 'clear') {
            DB::transaction(function () use ($employee, $workDate, $audit) {
                $row = EmployeeAttendance::where('employee_id', $employee->id)
                    ->whereDate('work_date', $workDate)
                    ->lockForUpdate()
                    ->first();
                if ($row) {
                    $before = $row->toArray();
                    $row->delete();
                    $audit->record('attendance_cleared', 'employee', $employee->id, $before, null);
                }
            });
            return back()->with('success', "Attendance record removed for {$employee->name} on {$workDate}.");
        }

        $saved = DB::transaction(function () use ($employee, $workDate, $actionType, $validated, $request) {
            $row = EmployeeAttendance::where('employee_id', $employee->id)
                ->whereDate('work_date', $workDate)
                ->lockForUpdate()
                ->first();

            if (!$row) {
                $row = new EmployeeAttendance();
                $row->employee_id = $employee->id;
                $row->work_date = $workDate;
            }

            $row->recorded_by = auth()->id();
            if ($request->filled('notes')) {
                $row->notes = $validated['notes'];
            }

            if ($actionType === 'present') {
                $row->status = 'Present';
            } elseif ($actionType === 'absent') {
                $row->status = 'Absent';
                $row->checked_in_at = null;
                $row->checked_out_at = null;
                $row->working_hours = 0.00;
            } elseif ($actionType === 'check_in') {
                $row->status = 'Present';
                $row->checked_in_at = now();
                if ($row->checked_out_at && Carbon::parse($row->checked_out_at)->lt(now())) {
                    $row->checked_out_at = null;
                }
                $row->working_hours = $row->calculateWorkingHours();
            } elseif ($actionType === 'check_out') {
                $row->status = 'Present';
                if (!$row->checked_in_at) {
                    $defaultStart = DB::table('business_settings')->where('key', 'work_start_time')->value('value') ?: '08:00';
                    $row->checked_in_at = Carbon::parse($workDate . ' ' . $defaultStart);
                }
                $row->checked_out_at = now();
                $row->working_hours = $row->calculateWorkingHours();
            } elseif ($actionType === 'custom_time') {
                $status = $validated['status'] ?? 'Present';
                $row->status = $status;
                if ($status === 'Absent') {
                    $row->checked_in_at = null;
                    $row->checked_out_at = null;
                    $row->working_hours = 0.00;
                } else {
                    $checkIn = $validated['check_in'] ?? null;
                    $checkOut = $validated['check_out'] ?? null;

                    $row->checked_in_at = $checkIn ? Carbon::createFromFormat('Y-m-d H:i', $workDate . ' ' . $checkIn) : null;
                    $row->checked_out_at = $checkOut ? Carbon::createFromFormat('Y-m-d H:i', $workDate . ' ' . $checkOut) : null;
                    $row->working_hours = $row->calculateWorkingHours();
                }
            }

            $row->save();
            return $row;
        });

        $audit->record('attendance_' . $actionType, 'employee', $employee->id, null, $saved->toArray());

        return back()->with('success', "Attendance updated for {$employee->name}.");
    }

    public function markBulk(Request $request, AuditLogger $audit)
    {
        $validated = $request->validate([
            'work_date' => 'required|date_format:Y-m-d',
            'action' => 'required|in:all_present,save_batch',
            'records' => 'nullable|array',
            'records.*.employee_id' => 'required_with:records|exists:employees,id',
            'records.*.status' => 'required_with:records|in:Present,Absent,Unmarked',
            'records.*.check_in' => 'nullable|date_format:H:i',
            'records.*.check_out' => 'nullable|date_format:H:i',
            'records.*.notes' => 'nullable|string|max:1000',
        ]);

        $workDate = $validated['work_date'];

        if ($validated['action'] === 'all_present') {
            $activeEmployees = Employee::where('status', 'active')->get();
            $defaultStart = DB::table('business_settings')->where('key', 'work_start_time')->value('value') ?: '08:00';
            $defaultEnd = DB::table('business_settings')->where('key', 'work_end_time')->value('value') ?: '17:00';
            $attMethod = DB::table('business_settings')->where('key', 'attendance_method')->value('value') ?: 'check_in_out';

            DB::transaction(function () use ($activeEmployees, $workDate, $attMethod, $defaultStart, $defaultEnd) {
                foreach ($activeEmployees as $emp) {
                    $row = EmployeeAttendance::where('employee_id', $emp->id)
                        ->whereDate('work_date', $workDate)
                        ->lockForUpdate()
                        ->first();
                    if (!$row) {
                        $row = new EmployeeAttendance([
                            'employee_id' => $emp->id,
                            'work_date' => $workDate,
                        ]);
                    }

                    $row->status = 'Present';
                    $row->recorded_by = auth()->id();

                    if ($attMethod === 'check_in_out' && !$row->checked_in_at) {
                        $row->checked_in_at = Carbon::parse($workDate . ' ' . $defaultStart);
                        $row->checked_out_at = Carbon::parse($workDate . ' ' . $defaultEnd);
                        $row->working_hours = $row->calculateWorkingHours();
                    }

                    $row->save();
                }
            });

            $audit->record('attendance_bulk_present', 'attendance', null, null, ['date' => $workDate, 'count' => $activeEmployees->count()]);
            return back()->with('success', "All active employees marked as Present for {$workDate}.");
        }

        if (!empty($validated['records'])) {
            DB::transaction(function () use ($validated, $workDate) {
                foreach ($validated['records'] as $item) {
                    $status = $item['status'] ?? 'Present';
                    if ($status === 'Unmarked') {
                        EmployeeAttendance::where('employee_id', $item['employee_id'])
                            ->whereDate('work_date', $workDate)
                            ->delete();
                        continue;
                    }

                    $row = EmployeeAttendance::where('employee_id', $item['employee_id'])
                        ->whereDate('work_date', $workDate)
                        ->lockForUpdate()
                        ->first();
                    if (!$row) {
                        $row = new EmployeeAttendance([
                            'employee_id' => $item['employee_id'],
                            'work_date' => $workDate,
                        ]);
                    }

                    $row->status = $status;
                    $row->recorded_by = auth()->id();
                    $row->notes = $item['notes'] ?? null;

                    if ($status === 'Absent') {
                        $row->checked_in_at = null;
                        $row->checked_out_at = null;
                        $row->working_hours = 0.00;
                    } else {
                        $in = !empty($item['check_in']) ? Carbon::createFromFormat('Y-m-d H:i', $workDate . ' ' . $item['check_in']) : null;
                        $out = !empty($item['check_out']) ? Carbon::createFromFormat('Y-m-d H:i', $workDate . ' ' . $item['check_out']) : null;
                        $row->checked_in_at = $in;
                        $row->checked_out_at = $out;
                        $row->working_hours = $row->calculateWorkingHours();
                    }

                    $row->save();
                }
            });

            $audit->record('attendance_batch_saved', 'attendance', null, null, ['date' => $workDate]);
            return back()->with('success', "Attendance saved for {$workDate}.");
        }

        return back()->with('success', 'Attendance updated.');
    }

    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'attendance') {
            $rawDate = (string)$request->query('date', today()->toDateString());
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) && strtotime($rawDate) !== false
                ? Carbon::createFromFormat('Y-m-d', $rawDate)->toDateString()
                : today()->toDateString();
            $viewMode = $request->query('view', 'daily');
            $viewMode = in_array($viewMode, ['daily', 'history'], true) ? $viewMode : 'daily';
            $deptFilter = $request->query('department_id');
            $search = trim((string)$request->query('search', ''));

            $data['selectedDate'] = $date;
            $data['viewMode'] = $viewMode;
            $data['departments'] = \App\Models\Department::orderBy('name')->get();
            $data['attendanceMethod'] = DB::table('business_settings')->where('key', 'attendance_method')->value('value') ?: 'check_in_out';
            $data['standardHours'] = DB::table('business_settings')->where('key', 'standard_working_hours')->value('value') ?: '9';

            if ($viewMode === 'daily') {
                $empQuery = \App\Models\Employee::with('department')
                    ->where('status', 'active')
                    ->when($deptFilter, fn($q, $d) => $q->where('department_id', $d))
                    ->when($search !== '', fn($q) => $q->where(fn($w) => $w->where('name', 'like', "%{$search}%")->orWhere('employee_code', 'like', "%{$search}%")))
                    ->orderBy('name');

                $data['dailyEmployees'] = $empQuery->get();
                $data['dateAttendances'] = \App\Models\EmployeeAttendance::whereDate('work_date', $date)->get()->keyBy('employee_id');

                $data['dailyTotalActive'] = \App\Models\Employee::where('status', 'active')->count();
                $data['dailyPresent'] = $data['dateAttendances']->where('status', 'Present')->count();
                $data['dailyAbsent'] = $data['dateAttendances']->where('status', 'Absent')->count();
                $data['dailyCheckedIn'] = $data['dateAttendances']->filter(fn($a) => $a->checked_in_at && !$a->checked_out_at)->count();
                $data['dailyNotMarked'] = max(0, $data['dailyEmployees']->count() - $data['dateAttendances']->count());
            } else {
                $rawMonth = (string)$request->query('month', now()->format('Y-m'));
                $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth) ? $rawMonth : now()->format('Y-m');
                $empId = $request->query('employee_id');
                $status = $request->query('status');

                $histQuery = \App\Models\EmployeeAttendance::with(['employee.department', 'recordedBy'])
                    ->when($month, function($q, $m) {
                        $start = \Carbon\Carbon::createFromFormat('Y-m', $m)->startOfMonth()->toDateString();
                        $end = \Carbon\Carbon::createFromFormat('Y-m', $m)->endOfMonth()->toDateString();
                        $q->whereDate('work_date', '>=', $start)->whereDate('work_date', '<=', $end);
                    })
                    ->when($empId, fn($q, $id) => $q->where('employee_id', $id))
                    ->when($status, fn($q, $st) => $q->where('status', $st))
                    ->when($deptFilter, function($q, $d) {
                        $q->whereHas('employee', fn($w) => $w->where('department_id', $d));
                    })
                    ->latest('work_date');

                $data['historyRecords'] = $histQuery->paginate(25)->withQueryString();
                $data['allEmployeesList'] = \App\Models\Employee::orderBy('name')->get();
                $data['historyMonth'] = $month;
            }
        }
        return $data;
    }
}
