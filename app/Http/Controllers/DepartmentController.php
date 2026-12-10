<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepartmentController extends Controller
{
    public function save(Request $request, AuditLogger $audit)
    {
        $id = $request->input('id');
        $validated = $request->validate([
            'id' => 'nullable|integer|exists:departments,id',
            'name' => 'required|string|max:120|unique:departments,name' . ($id ? ',' . $id : ''),
            'description' => 'nullable|string|max:1000',
        ]);

        if ($id) {
            $department = Department::findOrFail($id);
            $before = $department->toArray();
            $department->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);
            $audit->record('updated', 'department', $department->id, $before, $validated);
            $message = 'Department updated successfully.';
        } else {
            $department = Department::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);
            $audit->record('created', 'department', $department->id, null, $validated);
            $message = 'Department created successfully.';
        }

        return redirect('/?page_name=departments')->with('success', $message);
    }

    public function delete(Request $request, int $id, AuditLogger $audit)
    {
        $department = Department::findOrFail($id);
        $employeeCount = $department->employees()->count();

        if ($employeeCount > 0) {
            return back()->withErrors([
                'error' => "Cannot delete department '{$department->name}' because {$employeeCount} " .
                    ($employeeCount === 1 ? 'employee is' : 'employees are') . " currently assigned to it. Please reassign the employees first."
            ]);
        }

        $audit->record('deleted', 'department', $department->id, $department->toArray(), null);
        $department->delete();

        return redirect('/?page_name=departments')->with('success', 'Department deleted successfully.');
    }





    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'departments') {
            abort_unless($request->user()->role !== 'Operational Staff', 403);
            $data['departments'] = \App\Models\Department::withCount('employees')->orderBy('name')->get();
            $data['unassignedCount'] = \App\Models\Employee::whereNull('department_id')->count();
                }
        return $data;
    }
}
