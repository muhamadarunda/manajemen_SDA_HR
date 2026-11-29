<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\OvertimeRequest;
use App\Services\OvertimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OvertimeController extends Controller
{
    public function __construct(private OvertimeService $overtimeService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee;

        $query = OvertimeRequest::query()
            ->with(['employee.department', 'supervisorUser', 'hrValidatorUser']);

        if ($user->hasRole('hr_manager', 'hr_staff')) {
            if ($departmentId = $request->input('department_id')) {
                $query->whereHas('employee', fn ($q) => $q->where('department_id', $departmentId));
            }
            if ($status = $request->input('status')) {
                $query->where('status', $status);
            }
        } elseif ($user->role === 'supervisor') {
            $supId = $employee?->id ?? -1;
            $query->where(function ($q) use ($supId, $employee) {
                $q->whereHas('employee', fn ($eq) => $eq->where('supervisor_id', $supId));
                if ($employee) {
                    $q->orWhere('employee_id', $employee->id);
                }
            });
        } else {
            $query->where('employee_id', $employee?->id ?? -1);
        }

        $requests = $query->orderByDesc('overtime_date')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('overtime.index', [
            'requests' => $requests,
            'departments' => Department::query()->orderBy('name')->get(),
            'employee' => $employee,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        if (! $employee || ! $employee->is_active) {
            abort(403, 'Profil karyawan aktif diperlukan untuk mengajukan lembur.');
        }

        $validated = $request->validate([
            'overtime_date' => ['required', 'date'],
            'planned_start' => ['required', 'date_format:H:i'],
            'planned_end' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $this->overtimeService->submit($employee, $validated);

        return redirect()->route('overtime.index')->with('status', 'Pengajuan lembur berhasil dikirim.');
    }

    public function supervisorApprove(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        Gate::authorize('supervisorAction', $overtimeRequest);

        $validated = $request->validate(['supervisor_comment' => ['nullable', 'string', 'max:500']]);
        $this->overtimeService->supervisorApprove($overtimeRequest, $request->user(), $validated['supervisor_comment'] ?? null);

        return back()->with('status', 'Pengajuan lembur disetujui dan menunggu validasi HR.');
    }

    public function supervisorReject(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        Gate::authorize('supervisorAction', $overtimeRequest);

        $validated = $request->validate(['supervisor_comment' => ['required', 'string', 'min:5', 'max:500']]);
        $this->overtimeService->supervisorReject($overtimeRequest, $request->user(), $validated['supervisor_comment']);

        return back()->with('status', 'Pengajuan lembur ditolak.');
    }

    public function hrValidate(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        Gate::authorize('hrValidate', $overtimeRequest);

        $validated = $request->validate([
            'actual_start' => ['required', 'date_format:H:i'],
            'actual_end' => ['required', 'date_format:H:i'],
            'hr_comment' => ['nullable', 'string', 'max:500'],
        ]);

        $this->overtimeService->hrValidate(
            $overtimeRequest,
            $request->user(),
            $validated['actual_start'],
            $validated['actual_end'],
            $validated['hr_comment'] ?? null
        );

        return back()->with('status', 'Lembur berhasil divalidasi HR dan siap diteruskan ke payroll.');
    }
}
