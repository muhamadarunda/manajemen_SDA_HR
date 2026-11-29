<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Services\AttendanceService;
use App\Services\FaceRecognitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private AttendanceService $attendanceService,
        private FaceRecognitionService $faceService
    ) {
    }

    public function index(Request $request): View
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            abort(403, 'Akun Anda tidak terhubung dengan profil karyawan.');
        }

        $employee->load(['faceProfile', 'workLocation', 'department', 'position']);
        $todaySchedule = $this->attendanceService->findCurrentSchedule($employee);
        $todayAttendance = $todaySchedule?->attendance;
        $effectiveLocation = $todaySchedule?->workLocation ?? $employee->workLocation;

        $history = Attendance::query()
            ->with(['schedule.shift', 'workLocation'])
            ->where('employee_id', $employee->id)
            ->orderByDesc('work_date')
            ->paginate(15);

        return view('attendance.index', [
            'employee' => $employee,
            'todaySchedule' => $todaySchedule,
            'todayAttendance' => $todayAttendance,
            'effectiveLocation' => $effectiveLocation,
            'history' => $history,
            'hasActiveFace' => $employee->faceProfile?->status === 'active',
        ]);
    }

    public function issueChallenge(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;
        if (! $employee || ! $employee->is_active) {
            return response()->json(['message' => 'Profil karyawan aktif tidak ditemukan.'], 403);
        }

        $validated = $request->validate([
            'action' => ['required', Rule::in(['check_in', 'check_out'])],
        ]);

        $challenge = $this->faceService->issueChallenge(
            $employee,
            $validated['action'],
            $request->ip()
        );

        return response()->json($challenge);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;
        if (! $employee || ! $employee->is_active) {
            return response()->json(['message' => 'Profil karyawan aktif tidak ditemukan.'], 403);
        }

        $validated = $request->validate([
            'challenge_token' => ['required', 'string'],
            'face_descriptor' => ['required', 'array', 'size:128'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'accuracy' => ['required', 'numeric'],
        ]);

        $attendance = $this->attendanceService->checkIn(
            $employee,
            $validated['challenge_token'],
            $validated['face_descriptor'],
            $validated['latitude'],
            $validated['longitude'],
            $validated['accuracy']
        );

        return response()->json([
            'message' => 'Check-in berhasil dicatat ('.strtoupper($attendance->status).').',
            'attendance' => [
                'id' => $attendance->id,
                'status' => $attendance->status,
                'check_in_at' => $attendance->check_in_at->format('d M Y H:i:s'),
                'late_minutes' => $attendance->late_minutes,
                'face_distance' => $attendance->check_in_face_distance,
                'gps_distance_meters' => $attendance->check_in_distance_meters,
            ],
        ]);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;
        if (! $employee || ! $employee->is_active) {
            return response()->json(['message' => 'Profil karyawan aktif tidak ditemukan.'], 403);
        }

        $validated = $request->validate([
            'challenge_token' => ['required', 'string'],
            'face_descriptor' => ['required', 'array', 'size:128'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'accuracy' => ['required', 'numeric'],
        ]);

        $attendance = $this->attendanceService->checkOut(
            $employee,
            $validated['challenge_token'],
            $validated['face_descriptor'],
            $validated['latitude'],
            $validated['longitude'],
            $validated['accuracy']
        );

        return response()->json([
            'message' => 'Check-out berhasil dicatat.',
            'attendance' => [
                'id' => $attendance->id,
                'status' => $attendance->status,
                'check_out_at' => $attendance->check_out_at->format('d M Y H:i:s'),
                'work_duration_minutes' => $attendance->work_duration_minutes,
                'face_distance' => $attendance->check_out_face_distance,
                'gps_distance_meters' => $attendance->check_out_distance_meters,
            ],
        ]);
    }

    public function monitor(Request $request): View
    {
        $user = $request->user();
        $query = Attendance::query()
            ->with(['employee.department', 'schedule.shift', 'workLocation', 'adjustments.adjustedByUser']);

        if ($user->role === 'supervisor') {
            $supervisorId = $user->employee?->id ?? -1;
            $query->whereHas('employee', fn ($q) => $q->where('supervisor_id', $supervisorId));
        }

        if ($date = $request->input('date')) {
            $query->whereDate('work_date', $date);
        }

        if ($departmentId = $request->input('department_id')) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $departmentId));
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('employee_code', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%");
            });
        }

        $attendances = $query->orderByDesc('work_date')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('attendance.monitor', [
            'attendances' => $attendances,
            'departments' => Department::query()->orderBy('name')->get(),
            'canCorrect' => $user->hasRole('hr_manager', 'hr_staff'),
        ]);
    }

    public function editCorrection(Attendance $attendance): View
    {
        $attendance->load(['employee.department', 'schedule.shift', 'adjustments.adjustedByUser']);

        return view('attendance.correct', compact('attendance'));
    }

    public function updateCorrection(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'check_in_at' => ['nullable', 'date'],
            'check_out_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(Attendance::STATUSES))],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan koreksi absensi wajib diisi.',
        ]);

        $this->attendanceService->correctAttendance($attendance, $validated, $request->user());

        return redirect()->route('attendance.monitor')
            ->with('status', 'Koreksi absensi berhasil disimpan dan dicatat ke riwayat audit.');
    }
}
