<div class="heading">
    <div>
        <h1>Departments</h1>
        <p>Manage factory departments and view employee assignments.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/?page_name=employees" class="btn btn-outline-secondary"><i class="bi bi-people me-1"></i>View Employees</a>
        @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#departmentModal" onclick="openNewDeptModal()">
                <i class="bi bi-plus-lg me-1"></i>Add Department
            </button>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <x-soft.kpi label="Total Departments" value="{{ $departments->count() }}" note="Factory operating divisions" icon="bi-diagram-3" gradient="info" />
    </div>
    <div class="col-6 col-md-4">
        <x-soft.kpi label="Total Assigned Staff" value="{{ $departments->sum('employees_count') }}" note="Employees in departments" icon="bi-people" gradient="emerald" />
    </div>
    <div class="col-12 col-md-4">
        <x-soft.kpi label="Unassigned Staff" value="{{ $unassignedCount ?? 0 }}" note="Staff without department" icon="bi-person-dash" gradient="amber" />
    </div>
</div>

<div class="card">
    <div class="card-head">
        <div>
            <h2 class="section-title">All Departments</h2>
            <p class="section-sub">Configurable organizational units for plant operations.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Department Name</th>
                    <th>Description</th>
                    <th>Assigned Employees</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($departments as $dept)
                    <tr>
                        <td>
                            <strong class="d-block text-dark" style="font-size:15px">{{ $dept->name }}</strong>
                        </td>
                        <td class="text-secondary">
                            {{ $dept->description ?: 'No description provided.' }}
                        </td>
                        <td>
                            <a href="/?page_name=employees&department_id={{ $dept->id }}" class="badge rounded-pill text-bg-light border text-decoration-none px-3 py-2" style="font-size:13px; font-weight:600">
                                <i class="bi bi-people me-1 text-primary"></i>{{ $dept->employees_count }} {{ \Illuminate\Support\Str::plural('employee', $dept->employees_count) }}
                            </a>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <a href="/?page_name=employees&department_id={{ $dept->id }}" class="btn btn-sm btn-outline-secondary" title="View staff in this department">
                                    <i class="bi bi-eye me-1"></i>View Staff
                                </a>
                                @if(in_array(auth()->user()->role, ['Administrator / Owner', 'Manager']))
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-dept="{{ json_encode(['id' => $dept->id, 'name' => $dept->name, 'description' => $dept->description ?? '']) }}" onclick="openEditDeptModal(JSON.parse(this.dataset.dept))">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </button>
                                    @if($dept->employees_count == 0)
                                        <form method="post" action="/departments/{{ $dept->id }}/delete" data-confirm="{{ 'Are you sure you want to delete department ' . $dept->name . '?' }}" onsubmit="return confirm(this.dataset.confirm)">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete department">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary text-muted" disabled title="Cannot delete: {{ $dept->employees_count }} employees assigned">
                                            <i class="bi bi-lock"></i>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-0">
                            <x-soft.empty icon="bi-diagram-3" title="No departments configured yet" message="Click &quot;Add Department&quot; to create one." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Department Add / Edit Modal --}}
<div class="modal fade" id="departmentModal" tabindex="-1" aria-labelledby="deptModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="/departments" class="modal-content">
            @csrf
            <input type="hidden" name="id" id="deptModalId" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="deptModalTitle">Add Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="deptModalName">Department Name *</label>
                    <input type="text" class="form-control" name="name" id="deptModalName" required placeholder="e.g. Production, Warehouse, Security">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="deptModalDesc">Description</label>
                    <textarea class="form-control" name="description" id="deptModalDesc" rows="3" placeholder="Brief outline of roles and responsibilities in this department..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="deptModalSubmit">Save Department</button>
            </div>
        </form>
    </div>
</div>

<script>
function openNewDeptModal() {
    document.getElementById('deptModalTitle').textContent = 'Add Department';
    document.getElementById('deptModalId').value = '';
    document.getElementById('deptModalName').value = '';
    document.getElementById('deptModalDesc').value = '';
    document.getElementById('deptModalSubmit').textContent = 'Save Department';
}

function openEditDeptModal(dept) {
    document.getElementById('deptModalTitle').textContent = 'Edit Department';
    document.getElementById('deptModalId').value = dept.id;
    document.getElementById('deptModalName').value = dept.name || '';
    document.getElementById('deptModalDesc').value = dept.description || '';
    document.getElementById('deptModalSubmit').textContent = 'Update Department';
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('departmentModal'));
    modal.show();
}
</script>
