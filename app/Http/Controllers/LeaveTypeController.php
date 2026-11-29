<?php

namespace App\Http\Controllers;

use App\Models\LeaveType;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveTypeController extends Controller
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function index(): View
    {
        $leaveTypes = LeaveType::query()->orderBy('code')->paginate(15);

        return view('leave.types', compact('leaveTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:leave_types,code'],
            'name' => ['required', 'string', 'max:100'],
            'default_annual_quota' => ['required', 'integer', 'min:0', 'max:365'],
            'deducts_balance' => ['nullable', 'boolean'],
            'is_paid' => ['nullable', 'boolean'],
            'requires_document' => ['nullable', 'boolean'],
        ]);

        $lt = LeaveType::create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'default_annual_quota' => $validated['default_annual_quota'],
            'deducts_balance' => $request->boolean('deducts_balance'),
            'is_paid' => $request->boolean('is_paid'),
            'requires_document' => $request->boolean('requires_document'),
            'is_active' => true,
        ]);

        $this->auditLog->log('leave_type_created', 'LeaveType', $lt->id, "Created leave type {$lt->code} - {$lt->name}.");

        return redirect()->route('leave.types.index')->with('status', 'Jenis cuti berhasil ditambahkan.');
    }

    public function update(Request $request, LeaveType $leaveType): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('leave_types', 'code')->ignore($leaveType->id)],
            'name' => ['required', 'string', 'max:100'],
            'default_annual_quota' => ['required', 'integer', 'min:0', 'max:365'],
            'deducts_balance' => ['nullable', 'boolean'],
            'is_paid' => ['nullable', 'boolean'],
            'requires_document' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $leaveType->update([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'default_annual_quota' => $validated['default_annual_quota'],
            'deducts_balance' => $request->boolean('deducts_balance'),
            'is_paid' => $request->boolean('is_paid'),
            'requires_document' => $request->boolean('requires_document'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->log('leave_type_updated', 'LeaveType', $leaveType->id, "Updated leave type {$leaveType->code}.");

        return redirect()->route('leave.types.index')->with('status', 'Jenis cuti berhasil diperbarui.');
    }
}
