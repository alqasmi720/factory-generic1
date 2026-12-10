<div class="heading">
    <div>
        <h1>Payroll & Compensation</h1>
        <p>Generate period payroll, compute attendance hours, disburse salaries, and print payslips.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']))
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generatePayrollModal">
                <i class="bi bi-calculator me-1"></i>Generate Payroll
            </button>
        @endif
    </div>
</div>

{{-- Payroll Summary KPIs --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <x-soft.kpi label="This Week's Disbursements" :value="$currencyCode . ' ' . number_format($currentWeekTotal, 0)" note="Cleared weekly payroll" icon="bi-wallet2" gradient="emerald" />
    </div>
    <div class="col-6 col-md-3">
        <x-soft.kpi label="This Month's Disbursements" :value="$currencyCode . ' ' . number_format($currentMonthTotal, 0)" note="Cleared monthly payroll" icon="bi-cash-stack" gradient="info" />
    </div>
    <div class="col-6 col-md-3">
        <x-soft.kpi label="Unpaid / Pending Salaries" :value="$currencyCode . ' ' . number_format($pendingUnpaidTotal, 0)" note="Generated & awaiting payment" icon="bi-clock-history" gradient="amber" :valueClass="$pendingUnpaidTotal > 0 ? 'text-warning' : ''" />
    </div>
    <div class="col-6 col-md-3">
        <x-soft.kpi label="Cumulative Paid Overall" :value="$currencyCode . ' ' . number_format($totalPaidOverall, 0)" note="Historical payroll records" icon="bi-check-circle-fill" gradient="indigo" valueClass="text-success" />
    </div>
</div>

{{-- Filters Card --}}
<div class="card mb-4">
    <form method="get" action="/" class="filters d-flex flex-wrap align-items-end gap-2">
        <input type="hidden" name="page_name" value="payroll">

        <div style="min-width: 140px;">
            <label class="form-label mb-1">Pay Frequency</label>
            <select name="period_type" class="form-select" onchange="this.form.submit()">
                <option value="">All Types</option>
                <option value="weekly" {{ request('period_type') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                <option value="monthly" {{ request('period_type') === 'monthly' ? 'selected' : '' }}>Monthly</option>
            </select>
        </div>
        <div style="min-width: 150px;">
            <label class="form-label mb-1">Payment Status</label>
            <select name="payment_status" class="form-select" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="Unpaid" {{ request('payment_status') === 'Unpaid' ? 'selected' : '' }}>Unpaid Only</option>
                <option value="Paid" {{ request('payment_status') === 'Paid' ? 'selected' : '' }}>Paid Only</option>
            </select>
        </div>
        <div style="min-width: 180px;">
            <label class="form-label mb-1">Department</label>
            <select name="department_id" class="form-select" onchange="this.form.submit()">
                <option value="">All Departments</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" {{ request('department_id') == $d->id ? 'selected' : '' }}>
                        {{ $d->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div style="min-width: 200px;">
            <label class="form-label mb-1">Employee</label>
            <select name="employee_id" class="form-select" onchange="this.form.submit()">
                <option value="">All Employees</option>
                @foreach($activeEmployees as $ae)
                    <option value="{{ $ae->id }}" {{ request('employee_id') == $ae->id ? 'selected' : '' }}>
                        {{ $ae->name }} ({{ $ae->employee_code ?: ('EMP-' . $ae->id) }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Filter</button>
            @if(request('period_type') || request('payment_status') || request('department_id') || request('employee_id'))
                <a href="/?page_name=payroll" class="btn btn-outline-secondary">Reset</a>
            @endif
        </div>
    </form>
</div>

{{-- Payroll Table --}}
<div class="card">
    <div class="card-head">
        <div>
            <h2 class="section-title">Payroll Records</h2>
            <p class="section-sub">Generated payroll registers, attendance summaries, and individual payslips.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Payroll #</th>
                    <th>Employee</th>
                    <th>Department</th>
                    <th>Pay Period</th>
                    <th>Basic Pay</th>
                    <th>Attendance Summary</th>
                    <th>Bonuses / Deductions</th>
                    <th>Net Pay</th>
                    <th>Status</th>
                    <th>Paid Date</th>
                    <th>Payslip & Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payrolls as $pay)
                    <tr>
                        <td>
                            <strong class="font-monospace text-primary" style="font-size:13px">{{ $pay->payroll_number }}</strong>
                        </td>
                        <td>
                            <a href="/?page_name=employee&id={{ $pay->employee_id }}" class="fw-bold text-dark text-decoration-none">
                                {{ $pay->employee?->name ?? 'Staff #' . $pay->employee_id }}
                            </a>
                            <small class="d-block text-secondary font-monospace">{{ $pay->employee?->employee_code ?: ('EMP-' . $pay->employee_id) }}</small>
                        </td>
                        <td>{{ $pay->employee?->department?->name ?: 'General' }}</td>
                        <td>
                            <strong>{{ $pay->period_start->format('d M') }}</strong>
                            <span class="text-secondary">to</span>
                            <strong>{{ $pay->period_end->format('d M Y') }}</strong>
                            <small class="d-block text-secondary text-capitalize">{{ $pay->period_type }}</small>
                        </td>
                        <td>{{ $currencyCode }} {{ number_format($pay->basic_pay, 2) }}</td>
                        <td>
                            @php($summary = $pay->attendance_summary ?? [])
                            <div class="small">
                                <span class="text-success"><i class="bi bi-check-circle me-1"></i>{{ $summary['present_days'] ?? 0 }} Present</span><br>
                                <span class="text-danger"><i class="bi bi-x-circle me-1"></i>{{ $summary['absent_days'] ?? 0 }} Absent</span>
                                @if(!empty($summary['total_working_hours']))
                                    <span class="text-muted d-block">{{ $summary['total_working_hours'] }} hrs</span>
                                @endif
                            </div>
                        </td>
                        <td class="small">
                            @if($pay->bonuses > 0)
                                <span class="text-success d-block">+ {{ $currencyCode }} {{ number_format($pay->bonuses, 2) }}</span>
                            @endif
                            @if($pay->deductions > 0)
                                <span class="text-danger d-block">- {{ $currencyCode }} {{ number_format($pay->deductions, 2) }}</span>
                            @endif
                            @if($pay->bonuses == 0 && $pay->deductions == 0)
                                <span class="text-secondary">—</span>
                            @endif
                        </td>
                        <td>
                            <strong class="text-dark" style="font-size:14px">{{ $currencyCode }} {{ number_format($pay->net_pay, 2) }}</strong>
                        </td>
                        <td>
                            <span class="status {{ $pay->payment_status === 'Paid' ? 'Delivered' : 'Pending' }}">
                                {{ $pay->payment_status }}
                            </span>
                        </td>
                        <td class="text-secondary small">
                            {{ $pay->paid_at ? $pay->paid_at->format('d M Y') : 'Unpaid' }}
                        </td>
                        <td>
                            <div class="d-flex gap-1 align-items-center">
                                <a href="/documents/payroll/{{ $pay->id }}/payslip" target="_blank" class="btn btn-sm btn-outline-secondary" title="View Printable Payslip">
                                    <i class="bi bi-printer me-1"></i>Payslip
                                </a>
                                <a href="/documents/payroll/{{ $pay->id }}/payslip.pdf" class="btn btn-sm btn-outline-primary" title="Download PDF Payslip">
                                    <i class="bi bi-download"></i>
                                </a>
                                @if($pay->payment_status !== 'Paid' && in_array(auth()->user()->role, ['Administrator / Owner', 'Manager', 'Accounts Staff']))
                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#markPaidModal_{{ $pay->id }}">
                                        Mark Paid
                                    </button>

                                    {{-- Mark Paid Modal --}}
                                    <div class="modal fade" id="markPaidModal_{{ $pay->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <form method="post" action="/payroll/{{ $pay->id }}/paid" class="modal-content">
                                                @csrf
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Record Salary Payment</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="mb-3">
                                                        Marking payroll <strong>{{ $pay->payroll_number }}</strong> (Amount: <strong>{{ $currencyCode }} {{ number_format($pay->net_pay, 2) }}</strong>) as Paid for <strong>{{ $pay->employee?->name }}</strong>.
                                                    </p>
                                                    <div class="mb-3">
                                                        <label class="form-label">Payment Date *</label>
                                                        <input type="date" name="paid_at" value="{{ today()->toDateString() }}" class="form-control" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Payment Method *</label>
                                                        <select name="payment_method" class="form-select" required>
                                                            <option value="Cash">Cash</option>
                                                            <option value="Bank Transfer">Bank Transfer</option>
                                                            <option value="Cheque">Cheque</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Notes</label>
                                                        <input type="text" name="notes" class="form-control" placeholder="Optional transaction note">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-success">Confirm Payment</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="p-0">
                            <x-soft.empty icon="bi-cash-stack" title="No payroll records found" message="Click &quot;Generate Payroll&quot; to calculate period earnings." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">
        {{ $payrolls->links() }}
    </div>
</div>

{{-- Generate Payroll Modal --}}
<div class="modal fade" id="generatePayrollModal" tabindex="-1" aria-labelledby="generateModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="/payroll/generate" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="generateModalTitle"><i class="bi bi-calculator me-2 text-primary"></i>Generate Period Payroll</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Pay Period Frequency *</label>
                        <select name="period_type" id="genPeriodType" class="form-select" onchange="adjustDates(this.value)" required>
                            <option value="monthly">Monthly</option>
                            <option value="weekly">Weekly</option>
                        </select>
                        <div class="form-text">Pulls eligible active staff on this pay cycle</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Target Employee(s) *</label>
                        <select name="employee_id" class="form-select" required>
                            <option value="all">All Active Staff (on selected pay type)</option>
                            @foreach($activeEmployees as $emp)
                                <option value="{{ $emp->id }}">
                                    {{ $emp->name }} ({{ $emp->employee_code ?: ('EMP-' . $emp->id) }} · {{ ucfirst($emp->pay_type) }} · {{ $currencyCode }} {{ number_format($emp->pay_amount ?: $emp->weekly_pay, 0) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Period Start Date *</label>
                        <input type="date" name="period_start" id="genStartDate" class="form-control" value="{{ now()->startOfMonth()->toDateString() }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Period End Date *</label>
                        <input type="date" name="period_end" id="genEndDate" class="form-control" value="{{ now()->endOfMonth()->toDateString() }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Bonus / Production Incentive ({{ $currencyCode }})</label>
                        <input type="number" step="0.01" min="0" name="bonuses" value="0" class="form-control" placeholder="0.00">
                        <div class="form-text">Added to net pay (e.g. attendance bonus, overtime)</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Agreed Deductions / Advances ({{ $currencyCode }})</label>
                        <input type="number" step="0.01" min="0" name="deductions" value="0" class="form-control" placeholder="0.00">
                        <div class="form-text">Subtracted from basic salary (e.g. cash advances)</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Payroll Notes / Remarks</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Regular monthly payroll run for floor staff">
                    </div>
                </div>

                <div class="notice mt-3">
                    <i class="bi bi-info-circle me-1"></i>
                    <strong>Important Factory Rule:</strong> Base pay rates are snapshotted onto each generated record. Future salary changes will never affect historical payroll. Attendance days and working hours are automatically compiled from the shift register.
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Generate Payroll Records</button>
            </div>
        </form>
    </div>
</div>

<script>
function adjustDates(type) {
    const start = document.getElementById('genStartDate');
    const end = document.getElementById('genEndDate');
    const now = new Date();
    const fmtDate = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    if (type === 'weekly') {
        const day = now.getDay();
        const diffToMonday = day === 0 ? -6 : 1 - day;
        const first = new Date(now.getFullYear(), now.getMonth(), now.getDate() + diffToMonday);
        const last = new Date(first.getFullYear(), first.getMonth(), first.getDate() + 6);
        start.value = fmtDate(first);
        end.value = fmtDate(last);
    } else {
        const first = new Date(now.getFullYear(), now.getMonth(), 1);
        const last = new Date(now.getFullYear(), now.getMonth() + 1, 0);
        start.value = fmtDate(first);
        end.value = fmtDate(last);
    }
}
</script>
