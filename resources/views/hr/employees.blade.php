<div class="heading">
    <div>
        <h1>Employee Management</h1>
        <p>Manage factory workforce, department assignments, and compensation.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/?page_name=attendance" class="btn btn-outline-secondary"><i class="bi bi-calendar-check me-1"></i>Daily Attendance</a>
        <a href="/?page_name=payroll" class="btn btn-outline-secondary"><i class="bi bi-cash-stack me-1"></i>Payroll</a>
        @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal" onclick="openNewEmployeeModal()">
                <i class="bi bi-person-plus me-1"></i>Add Employee
            </button>
        @endif
    </div>
</div>

{{-- KPI Summary Dashboard --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <x-soft.kpi label="Total Employees" :value="$totalEmployees" note="Total registered personnel" icon="bi-people-fill" gradient="indigo" />
    </div>
    <div class="col-6 col-md-3">
        <x-soft.kpi label="Active Workforce" :value="$activeEmployees" :note="$inactiveEmployees . ' currently inactive'" icon="bi-person-check-fill" gradient="emerald" valueClass="text-success" />
    </div>
    <div class="col-6 col-md-3">
        <x-soft.kpi label="Present Today" :value="$presentToday" :note="$absentToday . ' absent · ' . $notMarkedToday . ' unmarked'" icon="bi-check2-circle" gradient="info" />
    </div>
    <div class="col-6 col-md-3">
        <x-soft.kpi label="Current Week Payroll" :value="$currencyCode . ' ' . number_format($currentWeekPayroll, 0)" :note="'Month: ' . $currencyCode . ' ' . number_format($currentMonthPayroll, 0)" icon="bi-wallet2" gradient="amber" />
    </div>
</div>

{{-- Search & Filters Card --}}
<div class="card mb-4">
    <form method="get" action="/" class="filters d-flex flex-wrap align-items-end justify-content-between gap-2">
        <input type="hidden" name="page_name" value="employees">
        <div class="d-flex flex-wrap gap-2 align-items-end flex-grow-1">
            <div style="min-width: 240px; max-width: 360px;">
                <label class="form-label mb-1">Search</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Search by name, ID, phone...">
                </div>
            </div>
            <div style="min-width: 170px;">
                <label class="form-label mb-1">Department</label>
                <select name="department_id" class="form-select" onchange="this.form.submit()">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div style="min-width: 145px;">
                <label class="form-label mb-1">Status</label>
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Only</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                </select>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-outline-secondary">Filter</button>
                @if(request('search') || request('department_id') || (request('status') && request('status') !== 'all'))
                    <a href="/?page_name=employees" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </div>
        <div class="small" style="color:var(--soft-muted)">
            Showing <strong class="tabular-nums" style="color:var(--soft-heading)">{{ $employees->total() }}</strong> {{ \Illuminate\Support\Str::plural('employee', $employees->total()) }}
        </div>
    </form>
</div>

{{-- Modern Employee Cards Grid --}}
<div class="row g-3 mb-4">
    @forelse($employees as $emp)
        <div class="col-md-6 col-lg-4 col-xl-3">
            <div class="card h-100 d-flex flex-column employee-card" style="transition: transform 0.15s ease, box-shadow 0.15s ease;">
                <div class="p-3 pb-2 flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex gap-3 align-items-center">
                            @if($emp->photo && file_exists(public_path('storage/' . $emp->photo)))
                                <img src="{{ asset('storage/' . $emp->photo) }}" alt="{{ $emp->name }}" class="rounded-4" style="width: 50px; height: 50px; object-fit: cover; box-shadow: 0 4px 10px rgba(0,0,0,0.08);">
                            @else
                                <div class="rounded-4 d-flex align-items-center justify-content-center text-white fw-bold" style="width: 50px; height: 50px; background: var(--grad-indigo); font-size: 16px; box-shadow: 0 4px 10px rgba(121,40,202,0.22);">
                                    {{ strtoupper(substr($emp->name, 0, 1)) }}{{ strtoupper(substr(strrchr($emp->name, ' ') ?: $emp->name, 1, 1)) }}
                                </div>
                            @endif
                            <div>
                                <h3 class="h6 mb-0 fw-bold" style="font-size: 15px; color: var(--soft-heading)">
                                    <a href="/?page_name=employee&id={{ $emp->id }}" class="text-decoration-none employee-name-link" style="color: var(--soft-heading)">
                                        {{ $emp->name }}
                                    </a>
                                </h3>
                                <span class="badge bg-light text-secondary mt-1 font-monospace" style="font-size: 11px;">
                                    {{ $emp->employee_code ?: ('EMP-' . str_pad($emp->id, 4, '0', STR_PAD_LEFT)) }}
                                </span>
                            </div>
                        </div>
                        <span class="status {{ $emp->status === 'active' ? 'Delivered' : 'Cancelled' }}" style="font-size: 11px;">
                            {{ ucfirst($emp->status) }}
                        </span>
                    </div>

                    <div class="small mb-2" style="color: var(--soft-muted)">
                        <div class="d-flex align-items-center mb-1">
                            <i class="bi bi-briefcase me-2 text-primary" style="width: 14px;"></i>
                            <span class="text-truncate fw-semibold" style="color: var(--soft-heading)">{{ $emp->position ?: ($emp->role ?: 'Unassigned Role') }}</span>
                        </div>
                        <div class="d-flex align-items-center mb-1">
                            <i class="bi bi-diagram-3 me-2 text-primary" style="width: 14px;"></i>
                            <span class="text-truncate">{{ $emp->department?->name ?: 'General / Unassigned' }}</span>
                        </div>
                        @if($emp->phone)
                            <div class="d-flex align-items-center mb-1">
                                <i class="bi bi-telephone me-2 text-primary" style="width: 14px;"></i>
                                <span class="tabular-nums">{{ $emp->phone }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="pt-2 mt-2 d-flex justify-content-between align-items-center" style="border-top: 1px solid var(--soft-border)">
                        <span class="small" style="color: var(--soft-muted)">{{ ucfirst($emp->pay_type) }} Pay:</span>
                        <strong class="tabular-nums" style="font-size: 13px; color: var(--soft-heading)">{{ $currencyCode }} {{ number_format($emp->pay_amount ?: $emp->weekly_pay, 0) }}</strong>
                    </div>
                </div>

                {{-- Card Footer Action Buttons --}}
                <div class="card-footer p-2 d-flex gap-2 justify-content-between align-items-center" style="background: #F8F9FA; border-top: 1px solid var(--soft-border); border-radius: 0 0 16px 16px;">
                    <a href="/?page_name=employee&id={{ $emp->id }}" class="btn btn-sm btn-outline-primary flex-grow-1" style="font-size: 12px;">
                        <i class="bi bi-person-badge me-1"></i>Profile
                    </a>
                    @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
                        <button type="button" class="btn btn-sm btn-outline-secondary" title="Edit Employee" style="border-radius: 6px;"
                            data-employee="{{ json_encode([
                                'id' => $emp->id,
                                'employee_code' => $emp->employee_code ?? '',
                                'name' => $emp->name,
                                'father_name' => $emp->father_name ?? '',
                                'cnic' => $emp->cnic ?? '',
                                'phone' => $emp->phone ?? '',
                                'address' => $emp->address ?? '',
                                'position' => $emp->position ?? $emp->role ?? '',
                                'department_id' => (string)($emp->department_id ?? ''),
                                'joining_date' => $emp->joining_date?->format('Y-m-d') ?? $emp->joined_at?->format('Y-m-d') ?? '',
                                'status' => $emp->status,
                                'pay_type' => $emp->pay_type,
                                'pay_amount' => (string)($emp->pay_amount ?: $emp->weekly_pay),
                                'notes' => $emp->notes ?? '',
                            ]) }}"
                            onclick="openEditEmployeeModal(JSON.parse(this.dataset.employee))">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="post" action="/employees/{{ $emp->id }}/toggle-status" class="d-inline" data-confirm="{{ 'Change status of ' . $emp->name . ' to ' . ($emp->status === 'active' ? 'Inactive' : 'Active') . '?' }}" onsubmit="return confirm(this.dataset.confirm)">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $emp->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}" title="{{ $emp->status === 'active' ? 'Deactivate' : 'Activate' }}" style="border-radius: 6px;">
                                <i class="bi {{ $emp->status === 'active' ? 'bi-person-x' : 'bi-person-check' }}"></i>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card">
                <x-soft.empty icon="bi-people" title="No employees found" message="No employee records match the selected search or filter criteria.">
                    @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#employeeModal" onclick="openNewEmployeeModal()">
                            <i class="bi bi-person-plus me-1"></i>Add Employee
                        </button>
                    @endif
                </x-soft.empty>
            </div>
        </div>
    @endforelse
</div>

<div class="d-flex justify-content-center">
    {{ $employees->links() }}
</div>

{{-- Add / Edit Employee Modal --}}
<div class="modal fade" id="employeeModal" tabindex="-1" aria-labelledby="empModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="/employees" enctype="multipart/form-data" class="modal-content">
            @csrf
            <input type="hidden" name="id" id="empModalId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="empModalTitle">Add New Employee</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="empCode">Employee ID / Code *</label>
                        <input type="text" class="form-control font-monospace" name="employee_code" id="empCode" required value="{{ $nextEmployeeCode }}">
                        <div class="form-text">Auto-generated or custom factory code</div>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="empName">Full Name *</label>
                        <input type="text" class="form-control" name="name" id="empName" required placeholder="e.g. Muhammad Imran">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="empFather">Father / Husband Name</label>
                        <input type="text" class="form-control" name="father_name" id="empFather" placeholder="e.g. Abdul Rasheed">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="empPhoto">Profile Picture</label>
                        <input type="file" class="form-control" name="photo" id="empPhoto" accept="image/*">
                        <div class="form-text">PNG, JPG, or WEBP up to 3MB</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="empCnic">CNIC Number</label>
                        <input type="text" class="form-control" name="cnic" id="empCnic" placeholder="e.g. 35201-1234567-1">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="empPhone">Phone Number</label>
                        <input type="text" class="form-control" name="phone" id="empPhone" placeholder="e.g. 0300 1234567">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="empAddress">Residential Address</label>
                        <input type="text" class="form-control" name="address" id="empAddress" placeholder="Street, area, city">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="empPosition">Position / Job Title</label>
                        <input type="text" class="form-control" name="position" id="empPosition" placeholder="e.g. Machine Operator, Folder, Guard">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="empDept">Department</label>
                        <select class="form-select" name="department_id" id="empDept">
                            <option value="">Choose Department</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="empJoining">Joining Date</label>
                        <input type="date" class="form-control" name="joining_date" id="empJoining" value="{{ today()->toDateString() }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="empPayType">Pay Type *</label>
                        <select class="form-select" name="pay_type" id="empPayType" required>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="empPayAmount">Pay Amount ({{ $currencyCode }}) *</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="pay_amount" id="empPayAmount" required value="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="empStatus">Employment Status *</label>
                        <select class="form-select" name="status" id="empStatus" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="empNotes">Notes / Special Instructions</label>
                        <input type="text" class="form-control" name="notes" id="empNotes" placeholder="Emergency contact or special skills...">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="empModalSubmit">Save Employee</button>
            </div>
        </form>
    </div>
</div>

<script>
function openNewEmployeeModal() {
    document.getElementById('empModalTitle').textContent = 'Add New Employee';
    document.getElementById('empModalId').value = '';
    document.getElementById('empCode').value = '{{ $nextEmployeeCode }}';
    document.getElementById('empName').value = '';
    document.getElementById('empFather').value = '';
    document.getElementById('empCnic').value = '';
    document.getElementById('empPhone').value = '';
    document.getElementById('empAddress').value = '';
    document.getElementById('empPosition').value = '';
    document.getElementById('empDept').value = '';
    document.getElementById('empJoining').value = '{{ today()->toDateString() }}';
    document.getElementById('empPayType').value = 'weekly';
    document.getElementById('empPayAmount').value = '0';
    document.getElementById('empStatus').value = 'active';
    document.getElementById('empNotes').value = '';
    document.getElementById('empModalSubmit').textContent = 'Save Employee';
}

function openEditEmployeeModal(emp) {
    document.getElementById('empModalTitle').textContent = 'Edit Employee Profile';
    document.getElementById('empModalId').value = emp.id;
    document.getElementById('empCode').value = emp.employee_code || '';
    document.getElementById('empName').value = emp.name || '';
    document.getElementById('empFather').value = emp.father_name || '';
    document.getElementById('empCnic').value = emp.cnic || '';
    document.getElementById('empPhone').value = emp.phone || '';
    document.getElementById('empAddress').value = emp.address || '';
    document.getElementById('empPosition').value = emp.position || '';
    document.getElementById('empDept').value = emp.department_id || '';
    document.getElementById('empJoining').value = emp.joining_date || '';
    document.getElementById('empPayType').value = emp.pay_type || 'weekly';
    document.getElementById('empPayAmount').value = emp.pay_amount || '0';
    document.getElementById('empStatus').value = emp.status || 'active';
    document.getElementById('empNotes').value = emp.notes || '';
    document.getElementById('empModalSubmit').textContent = 'Update Employee';
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('employeeModal'));
    modal.show();
}
</script>
