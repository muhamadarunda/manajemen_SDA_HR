<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Position;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function index(Request $request): View
    {
        $query = Position::query()->with('department')->withCount('employees');

        if ($departmentId = $request->input('department_id')) {
            $query->where('department_id', $departmentId);
        }

        $positions = $query->orderBy('code')->paginate(15)->withQueryString();
        $departments = Department::query()->where('is_active', true)->orderBy('name')->get();

        return view('organization.positions', compact('positions', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:30', 'unique:positions,code'],
            'title' => ['required', 'string', 'max:120'],
            'level' => ['required', Rule::in(['operator', 'staff', 'supervisor', 'manager'])],
        ]);

        $position = Position::create($validated + ['is_active' => true]);
        $this->auditLog->log('position_created', 'Position', $position->id, "Created position {$position->code} - {$position->title}.");

        return redirect()->route('positions.index')->with('status', 'Jabatan berhasil ditambahkan.');
    }

    public function update(Request $request, Position $position): RedirectResponse
    {
        $validated = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('positions', 'code')->ignore($position->id)],
            'title' => ['required', 'string', 'max:120'],
            'level' => ['required', Rule::in(['operator', 'staff', 'supervisor', 'manager'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $position->update([
            'department_id' => $validated['department_id'],
            'code' => $validated['code'],
            'title' => $validated['title'],
            'level' => $validated['level'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->log('position_updated', 'Position', $position->id, "Updated position {$position->code} - {$position->title}.");

        return redirect()->route('positions.index')->with('status', 'Jabatan berhasil diperbarui.');
    }
}
