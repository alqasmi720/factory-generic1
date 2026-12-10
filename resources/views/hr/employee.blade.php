<div class="heading">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <a href="/?page_name=employees" class="text-secondary text-decoration-none small">
                <i class="bi bi-arrow-left me-1"></i>Back to Employees
            </a>
            <span class="text-secondary small">/</span>
            <span class="text-secondary small font-monospace">{{ $employee->employee_code ?: ('EMP-' . $employee->id) }}</span>
        </div>
        <h1>{{ $employee->name }}</h1>
        <p>{{ $employee->position ?: ($employee->role ?: 'Factory Staff') }} · {{ $employee->department?->name ?: 'Unassigned Department' }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                <i class="bi bi-pencil me-1"></i>Edit Profile
            </button>
            <form method="post" action="/employees/{{ $employee->id }}/toggle-status" data-confirm="{{ 'Change status of ' . $employee->name . ' to ' . ($employee->status === 'active' ? 'Inactive' : 'Active') . '?' }}" onsubmit="return confirm(this.dataset.confirm)">
                @csrf
                <button type="submit" class="btn {{ $employee->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}">
                    <i class="bi {{ $employee->status === 'active' ? 'bi-person-x' : 'bi-person-check' }} me-1"></i>
                    {{ $employee->status === 'active' ? 'Deactivate' : 'Activate' }}
                </button>
            </form>
            @if(!$employee->hasRecords())
                <form method="post" action="/employees/{{ $employee->id }}/delete" data-confirm="{{ 'Permanently delete ' . $employee->name . '? This cannot be undone.' }}" onsubmit="return confirm(this.dataset.confirm)">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger" title="Delete employee">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
            @endif
        @endif
    </div>
</div>

{{-- Profile Summary Card --}}
<div class="card p-4 mb-4">
    <div class="d-flex flex-column flex-md-row gap-4 align-items-md-center">
        <div>
            @if($employee->photo && file_exists(public_path('storage/' . $employee->photo)))
                <img src="{{ asset('storage/' . $employee->photo) }}" alt="{{ $employee->name }}" class="rounded-4 shadow-sm" style="width: 88px; height: 88px; object-fit: cover;">
            @else
                <div class="rounded-4 d-flex align-items-center justify-content-center text-white fw-bold" style="width: 88px; height: 88px; background: var(--grad-indigo); font-size: 30px; box-shadow: 0 8px 18px rgba(121,40,202,0.22);">
                    {{ strtoupper(substr($employee->name, 0, 1)) }}{{ strtoupper(substr(strrchr($employee->name, ' ') ?: $employee->name, 1, 1)) }}
                </div>
            @endif
        </div>
        <div class="flex-grow-1">
            <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                <h2 class="h4 mb-0 fw-bold" style="color: var(--soft-heading)">{{ $employee->name }}</h2>
                <span class="badge bg-light text-secondary font-monospace px-2 py-1">
                    {{ $employee->employee_code ?: ('EMP-' . str_pad($employee->id, 4, '0', STR_PAD_LEFT)) }}
                </span>
                <span class="status {{ $employee->status === 'active' ? 'Delivered' : 'Cancelled' }}">
                    {{ ucfirst($employee->status) }}
                </span>
                @if($employee->department)
                    <span class="badge rounded-pill bg-light px-3 py-1" style="color: var(--soft-heading)">
                        <i class="bi bi-diagram-3 me-1 text-primary"></i>{{ $employee->department->name }}
                    </span>
                @endif
            </div>
            <div class="row g-2 small" style="color: var(--soft-muted)">
                <div class="col-sm-6 col-md-3">
                    <span class="d-block">Phone</span>
                    <strong class="tabular-nums" style="color: var(--soft-heading)">{{ $employee->phone ?: 'Not provided' }}</strong>
                </div>
                <div class="col-sm-6 col-md-3">
                    <span class="d-block">CNIC</span>
                    <strong class="tabular-nums" style="color: var(--soft-heading)">{{ $employee->cnic ?: 'Not recorded' }}</strong>
                </div>
                <div class="col-sm-6 col-md-3">
                    <span class="d-block">Compensation</span>
                    <strong class="tabular-nums" style="color: var(--soft-heading)">{{ $currencyCode }} {{ number_format($employee->pay_amount ?: $employee->weekly_pay, 0) }} / {{ $employee->pay_type }}</strong>
                </div>
                <div class="col-sm-6 col-md-3">
                    <span class="d-block">Joined</span>
                    <strong style="color: var(--soft-heading)">{{ $employee->joining_date?->format('d M Y') ?? $employee->joined_at?->format('d M Y') ?? '—' }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Navigation Tabs --}}
<ul class="nav nav-pills gap-2 mb-4 p-2 bg-white rounded-4" style="box-shadow: var(--soft-shadow-sm);">
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'overview' ? 'active' : '' }}" href="/?page_name=employee&id={{ $employee->id }}&tab=overview">
            <i class="bi bi-card-list me-1"></i>Overview
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'attendance' ? 'active' : '' }}" href="/?page_name=employee&id={{ $employee->id }}&tab=attendance">
            <i class="bi bi-calendar-check me-1"></i>Attendance History
        </a>
    </li>
    @if(auth()->user()->role !== 'Operational Staff')
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'payroll' ? 'active' : '' }}" href="/?page_name=employee&id={{ $employee->id }}&tab=payroll">
            <i class="bi bi-cash-stack me-1"></i>Payroll & Payslips
        </a>
    </li>
    @endif
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'history' ? 'active' : '' }}" href="/?page_name=employee&id={{ $employee->id }}&tab=history">
            <i class="bi bi-clock-history me-1"></i>Career History
        </a>
    </li>
</ul>

{{-- Tab 1: OVERVIEW --}}
@if($tab === 'overview')
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-head">
                    <h2 class="section-title">Personal & Employment Information</h2>
                </div>
                <div class="p-3">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <span class="detail-label">Full Name</span>
                            <div class="detail-value">{{ $employee->name }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Father / Husband Name</span>
                            <div class="detail-value">{{ $employee->father_name ?: '—' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Employee Code</span>
                            <div class="detail-value font-monospace">{{ $employee->employee_code ?: ('EMP-' . $employee->id) }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">National ID (CNIC)</span>
                            <div class="detail-value">{{ $employee->cnic ?: '—' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Phone Number</span>
                            <div class="detail-value">{{ $employee->phone ?: '—' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Department</span>
                            <div class="detail-value">{{ $employee->department?->name ?: 'Unassigned' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Position / Role</span>
                            <div class="detail-value">{{ $employee->position ?: ($employee->role ?: '—') }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Joining Date</span>
                            <div class="detail-value">{{ $employee->joining_date?->format('d M Y') ?? $employee->joined_at?->format('d M Y') ?? '—' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Pay Frequency</span>
                            <div class="detail-value text-capitalize">{{ $employee->pay_type }}</div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Agreed Base Pay</span>
                            <div class="detail-value">{{ $currencyCode }} {{ number_format($employee->pay_amount ?: $employee->weekly_pay, 2) }}</div>
                        </div>
                        <div class="col-12">
                            <span class="detail-label">Residential Address</span>
                            <div class="detail-value">{{ $employee->address ?: '—' }}</div>
                        </div>
                        <div class="col-12">
                            <span class="detail-label">Internal Notes / Skills</span>
                            <div class="detail-value text-secondary">{{ $employee->notes ?: 'No special notes recorded.' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-head">
                    <h2 class="section-title">Quick Actions</h2>
                </div>
                <div class="p-3 d-flex flex-column gap-2">
                    <a href="/?page_name=employee&id={{ $employee->id }}&tab=attendance" class="btn btn-outline-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-calendar3 me-2 text-primary"></i>View Monthly Attendance</span>
                        <i class="bi bi-chevron-right text-secondary"></i>
                    </a>
                    @if(auth()->user()->role !== 'Operational Staff')
                    <a href="/?page_name=employee&id={{ $employee->id }}&tab=payroll" class="btn btn-outline-secondary text-start d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-file-earmark-text me-2 text-primary"></i>View Payroll History</span>
                        <i class="bi bi-chevron-right text-secondary"></i>
                    </a>
                    @endif
                    @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
                        <button type="button" class="btn btn-outline-primary text-start" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                            <i class="bi bi-pencil me-2"></i>Update Employee Details
                        </button>
                    @endif
                </div>
            </div>
            <div class="card">
                <div class="card-head">
                    <h2 class="section-title">Recent Career Milestones</h2>
                </div>
                <div class="p-3">
                    @forelse($employee->histories()->limit(4)->get() as $hist)
                        <div class="d-flex gap-3 mb-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-primary bg-light" style="width:32px; height:32px; font-size:14px; flex-shrink:0;">
                                <i class="bi bi-dot" style="font-size:24px"></i>
                            </div>
                            <div>
                                <strong class="d-block text-dark small">{{ $hist->title }}</strong>
                                <span class="text-secondary small d-block">{{ $hist->description }}</span>
                                <small class="text-muted">{{ $hist->created_at->diffForHumans() }}</small>
                            </div>
                        </div>
                    @empty
                        <div class="text-secondary small py-2">No historical events recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

{{-- Tab 2: ATTENDANCE HISTORY --}}
@elseif($tab === 'attendance')
    <div class="card mb-4">
        <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <a href="/?page_name=employee&id={{ $employee->id }}&tab=attendance&month={{ $prevMonth }}" class="btn btn-sm btn-outline-secondary" title="Previous Month">
                    <i class="bi bi-chevron-left"></i>
                </a>
                <h2 class="h5 mb-0 fw-bold">{{ $monthLabel }}</h2>
                <a href="/?page_name=employee&id={{ $employee->id }}&tab=attendance&month={{ $nextMonth }}" class="btn btn-sm btn-outline-secondary" title="Next Month">
                    <i class="bi bi-chevron-right"></i>
                </a>
            </div>
            <form method="get" action="/" class="d-flex gap-2 align-items-center">
                <input type="hidden" name="page_name" value="employee">
                <input type="hidden" name="id" value="{{ $employee->id }}">
                <input type="hidden" name="tab" value="attendance">
                <label class="form-label small mb-0 me-1 text-secondary" for="monthPicker">Select Month:</label>
                <input type="month" name="month" id="monthPicker" value="{{ $selectedMonth }}" class="form-control form-control-sm" onchange="this.form.submit()">
            </form>
        </div>

        {{-- Monthly Statistics Cards --}}
        <div class="p-3 border-bottom bg-light">
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <div class="card p-3 text-center bg-white border">
                        <span class="text-secondary small">Days in Period</span>
                        <strong class="h4 mb-0 mt-1">{{ $monthWorkingDays }}</strong>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card p-3 text-center bg-white border">
                        <span class="text-success small fw-semibold">Days Present</span>
                        <strong class="h4 mb-0 mt-1 text-success">{{ $monthPresentDays }}</strong>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card p-3 text-center bg-white border">
                        <span class="text-danger small fw-semibold">Days Absent</span>
                        <strong class="h4 mb-0 mt-1 text-danger">{{ $monthAbsentDays }}</strong>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card p-3 text-center bg-white border">
                        <span class="text-primary small fw-semibold">Total Working Hours</span>
                        <strong class="h4 mb-0 mt-1 text-primary">{{ number_format($monthTotalHours, 1) }} hrs</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Day</th>
                        <th>Status</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Working Hours</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $startDay = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
                        $endDay = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->endOfMonth();
                        $daysInMonth = $startDay->diffInDays($endDay) + 1;
                    @endphp
                    @for($d = 1; $d <= $daysInMonth; $d++)
                        @php
                            $currDate = $startDay->copy()->addDays($d - 1);
                            $dateStr = $currDate->toDateString();
                            $record = $monthAttendances->get($dateStr);
                            $isFuture = $currDate->gt(today());
                            $isSunday = $currDate->isSunday();
                        @endphp
                        <tr class="{{ $isSunday ? 'bg-light' : '' }}">
                            <td>
                                <strong>{{ $currDate->format('d M Y') }}</strong>
                            </td>
                            <td class="{{ $isSunday ? 'text-danger fw-semibold' : 'text-secondary' }}">
                                {{ $currDate->format('l') }}
                            </td>
                            <td>
                                @if($record)
                                    <span class="status {{ $record->status === 'Present' ? 'Delivered' : 'Cancelled' }}">
                                        {{ $record->status }}
                                    </span>
                                @elseif($isFuture)
                                    <span class="text-muted small">—</span>
                                @else
                                    <span class="badge bg-light text-muted border">Not Marked</span>
                                @endif
                            </td>
                            <td>
                                {{ $record?->checked_in_at ? \Carbon\Carbon::parse($record->checked_in_at)->format('h:i A') : '—' }}
                            </td>
                            <td>
                                {{ $record?->checked_out_at ? \Carbon\Carbon::parse($record->checked_out_at)->format('h:i A') : '—' }}
                            </td>
                            <td>
                                @if($record && $record->working_hours > 0)
                                    <strong>{{ $record->formatted_working_hours }}</strong>
                                    <small class="text-secondary">({{ $record->working_hours }} hrs)</small>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td class="text-secondary small">
                                {{ $record?->notes ?: '—' }}
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    </div>

{{-- Tab 3: PAYROLL & PAYSLIPS --}}
@elseif($tab === 'payroll')
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <x-soft.kpi label="Total Salary Paid to Date" :value="$currencyCode . ' ' . number_format($totalPaidToEmployee ?? 0, 0)" note="Cleared disbursements" icon="bi-cash-stack" gradient="emerald" valueClass="text-success" />
        </div>
        <div class="col-6 col-md-4">
            <x-soft.kpi label="Pending / Unpaid Payroll" :value="$currencyCode . ' ' . number_format($totalPendingPayroll ?? 0, 0)" note="Awaiting payment settlement" icon="bi-clock-history" gradient="amber" :valueClass="($totalPendingPayroll ?? 0) > 0 ? 'text-warning' : ''" />
        </div>
        <div class="col-12 col-md-4">
            <x-soft.kpi label="Current Base Rate" :value="$currencyCode . ' ' . number_format($employee->pay_amount ?: $employee->weekly_pay, 0)" :note="ucfirst($employee->pay_type) . ' agreed salary'" icon="bi-wallet2" gradient="indigo" />
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="section-title">Payroll Records & Payslips</h2>
                <p class="section-sub">Historical salary computations, attendance summaries, and downloadable PDF payslips.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Payroll #</th>
                        <th>Pay Period</th>
                        <th>Type</th>
                        <th>Basic Pay</th>
                        <th>Bonuses</th>
                        <th>Deductions</th>
                        <th>Net Payable</th>
                        <th>Payment Status</th>
                        <th>Paid Date</th>
                        <th>Payslip & Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employeePayrolls as $pay)
                        <tr>
                            <td>
                                <strong class="font-monospace text-primary">{{ $pay->payroll_number }}</strong>
                            </td>
                            <td>
                                <strong>{{ $pay->period_start->format('d M') }}</strong>
                                <span class="text-secondary">to</span>
                                <strong>{{ $pay->period_end->format('d M Y') }}</strong>
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border text-capitalize">{{ $pay->period_type }}</span>
                            </td>
                            <td>{{ $currencyCode }} {{ number_format($pay->basic_pay, 2) }}</td>
                            <td class="{{ $pay->bonuses > 0 ? 'text-success' : 'text-secondary' }}">
                                {{ $pay->bonuses > 0 ? '+ ' . $currencyCode . ' ' . number_format($pay->bonuses, 2) : '—' }}
                            </td>
                            <td class="{{ $pay->deductions > 0 ? 'text-danger' : 'text-secondary' }}">
                                {{ $pay->deductions > 0 ? '- ' . $currencyCode . ' ' . number_format($pay->deductions, 2) : '—' }}
                            </td>
                            <td>
                                <strong class="text-dark">{{ $currencyCode }} {{ number_format($pay->net_pay, 2) }}</strong>
                            </td>
                            <td>
                                <span class="status {{ $pay->payment_status === 'Paid' ? 'Delivered' : 'Pending' }}">
                                    {{ $pay->payment_status }}
                                </span>
                            </td>
                            <td class="text-secondary small">
                                {{ $pay->paid_at ? $pay->paid_at->format('d M Y') : 'Pending' }}
                            </td>
                            <td>
                                <div class="d-flex gap-1 align-items-center">
                                    <a href="/documents/payroll/{{ $pay->id }}/payslip" target="_blank" class="btn btn-sm btn-outline-secondary" title="View Printable Payslip">
                                        <i class="bi bi-printer me-1"></i>View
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
                                                            Marking salary of <strong>{{ $currencyCode }} {{ number_format($pay->net_pay, 2) }}</strong> as paid for <strong>{{ $employee->name }}</strong>.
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
                            <td colspan="10" class="p-0">
                                <x-soft.empty icon="bi-cash-stack" title="No payroll records" message="No payroll records generated for this employee yet." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

{{-- Tab 4: CAREER HISTORY --}}
@elseif($tab === 'history')
    <div class="card p-4">
        <h2 class="section-title mb-3">Employment Timeline & Audit History</h2>
        <p class="section-sub mb-4">Chronological log of profile adjustments, salary revisions, attendance events, and payments.</p>

        <div class="timeline ps-2" style="border-left: 2px solid #e2e8f0; margin-left: 14px;">
            @forelse($historyTimeline as $event)
                <div class="position-relative mb-4 ps-4">
                    <span class="position-absolute rounded-circle bg-white border border-primary d-flex align-items-center justify-content-center"
                          style="width: 20px; height: 20px; left: -11px; top: 0px;">
                        <span class="rounded-circle bg-primary" style="width: 8px; height: 8px;"></span>
                    </span>
                    <div>
                        <div class="d-flex flex-wrap align-items-baseline gap-2 mb-1">
                            <strong class="text-dark" style="font-size:15px">{{ $event->title }}</strong>
                            <span class="badge bg-light text-secondary border font-monospace" style="font-size:11px">{{ $event->event_type }}</span>
                            <span class="text-muted small">· {{ $event->created_at->format('d M Y, h:i A') }}</span>
                            @if($event->user)
                                <span class="text-muted small">by {{ $event->user->name }}</span>
                            @endif
                        </div>
                        <p class="text-secondary mb-0" style="font-size:14px">{{ $event->description }}</p>
                    </div>
                </div>
            @empty
                <div class="text-secondary py-3">No career history records logged yet.</div>
            @endforelse
        </div>
    </div>
@endif

{{-- Edit Profile Modal --}}
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="/employees" enctype="multipart/form-data" class="modal-content">
            @csrf
            <input type="hidden" name="id" value="{{ $employee->id }}">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Profile: {{ $employee->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Employee Code *</label>
                        <input type="text" class="form-control font-monospace" name="employee_code" value="{{ $employee->employee_code ?: ('EMP-' . $employee->id) }}" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" name="name" value="{{ $employee->name }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Father / Husband Name</label>
                        <input type="text" class="form-control" name="father_name" value="{{ $employee->father_name }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Profile Picture</label>
                        <input type="file" class="form-control" name="photo" accept="image/*">
                        <div class="form-text">Upload new image to replace current photo</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">CNIC Number</label>
                        <input type="text" class="form-control" name="cnic" value="{{ $employee->cnic }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone Number</label>
                        <input type="text" class="form-control" name="phone" value="{{ $employee->phone }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Residential Address</label>
                        <input type="text" class="form-control" name="address" value="{{ $employee->address }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Position / Job Title</label>
                        <input type="text" class="form-control" name="position" value="{{ $employee->position ?: $employee->role }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Department</label>
                        <select class="form-select" name="department_id">
                            <option value="">Choose Department</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ $employee->department_id == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Joining Date</label>
                        <input type="date" class="form-control" name="joining_date" value="{{ $employee->joining_date?->format('Y-m-d') ?? $employee->joined_at?->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Pay Type *</label>
                        <select class="form-select" name="pay_type" required>
                            <option value="weekly" {{ $employee->pay_type === 'weekly' ? 'selected' : '' }}>Weekly</option>
                            <option value="monthly" {{ $employee->pay_type === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Pay Amount ({{ $currencyCode }}) *</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="pay_amount" value="{{ $employee->pay_amount ?: $employee->weekly_pay }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Employment Status *</label>
                        <select class="form-select" name="status" required>
                            <option value="active" {{ $employee->status === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $employee->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Notes / Emergency Contact</label>
                        <input type="text" class="form-control" name="notes" value="{{ $employee->notes }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Profile</button>
            </div>
        </form>
    </div>
</div>
