<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function index(): View
    {
        $departments = Department::query()
            ->withCount(['employees', 'positions'])
            ->orderBy('code')
            ->paginate(15);

        return view('organization.departments', compact('departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $dept = Department::create($validated + ['is_active' => true]);
        $this->auditLog->log('department_created', 'Department', $dept->id, "Created department {$dept->code} - {$dept->name}.");

        return redirect()->route('departments.index')->with('status', 'Departemen berhasil ditambahkan.');
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($department->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $department->update([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->log('department_updated', 'Department', $department->id, "Updated department {$department->code} - {$department->name}.");

        return redirect()->route('departments.index')->with('status', 'Departemen berhasil diperbarui.');
    }
}
