<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeShiftSchedule;
use App\Models\Shift;
use App\Models\WorkLocation;
use App\Services\AuditLogService;
use App\Services\ShiftSchedulingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __construct(
        private ShiftSchedulingService $schedulingService,
        private AuditLogService $auditLog
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $weekStart = $request->filled('week_start')
            ? Carbon::parse($request->input('week_start'))->startOfDay()
            : now()->startOfWeek();
        $weekEnd = $weekStart->copy()->addDays(6);

        $departmentId = $request->input('department_id');

        $employeeQuery = Employee::query()
            ->where('is_active', true)
            ->with(['department', 'position']);

        if ($user->role === 'supervisor') {
            $employeeQuery->where('supervisor_id', $user->employee?->id ?? -1);
        }

        if ($departmentId) {
            $employeeQuery->where('department_id', $departmentId);
        }

        $employees = $employeeQuery->orderBy('employee_code')->paginate(15)->withQueryString();

        $schedules = EmployeeShiftSchedule::query()
            ->with(['shift', 'workLocation', 'attendance'])
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('work_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get()
            ->groupBy('employee_id')
            ->map(fn ($items) => $items->keyBy(fn ($s) => $s->work_date->toDateString()));

        $dates = [];
        for ($d = $weekStart->copy(); $d->lte($weekEnd); $d->addDay()) {
            $dates[] = $d->copy();
        }

        $assignableEmployees = Employee::query()
            ->where('is_active', true)
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->orderBy('employee_code')
            ->get();

        return view('schedules.index', [
            'employees' => $employees,
            'assignableEmployees' => $assignableEmployees,
            'schedules' => $schedules,
            'dates' => $dates,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            'shifts' => Shift::query()->where('is_active', true)->orderBy('code')->get(),
            'workLocations' => WorkLocation::query()->where('is_active', true)->orderBy('name')->get(),
            'canManage' => $user->hasRole('hr_manager', 'hr_staff'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['exists:employees,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'work_location_id' => ['nullable', 'exists:work_locations,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'employee_ids.required' => 'Pilih minimal satu karyawan.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $shift = Shift::findOrFail($validated['shift_id']);

        $count = $this->schedulingService->assignBulk(
            $validated['employee_ids'],
            $shift,
            $validated['start_date'],
            $validated['end_date'],
            $validated['work_location_id'] ?? null,
            $validated['notes'] ?? null,
            $request->user()
        );

        return redirect()->route('schedules.index', ['week_start' => $validated['start_date']])
            ->with('status', "Berhasil menjadwalkan {$count} entri shift.");
    }

    public function destroy(EmployeeShiftSchedule $schedule): RedirectResponse
    {
        if ($schedule->attendance()->exists()) {
            return back()->with('error', 'Jadwal tidak dapat dihapus karena sudah memiliki catatan absensi.');
        }

        $desc = "Removed schedule for employee #{$schedule->employee_id} on {$schedule->work_date->toDateString()}";
        $id = $schedule->id;
        $schedule->delete();

        $this->auditLog->log('schedule_deleted', 'EmployeeShiftSchedule', $id, $desc);

        return back()->with('status', 'Jadwal shift berhasil dihapus.');
    }

    public function mySchedules(Request $request): View
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            abort(403, 'Akun Anda tidak terhubung dengan data karyawan.');
        }

        $schedules = EmployeeShiftSchedule::query()
            ->with(['shift', 'workLocation', 'attendance'])
            ->where('employee_id', $employee->id)
            ->where('work_date', '>=', now()->subDays(7)->toDateString())
            ->orderBy('work_date')
            ->paginate(20);

        return view('schedules.my', compact('employee', 'schedules'));
    }
}
