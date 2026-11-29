<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceAdjustment;
use App\Models\Employee;
use App\Models\EmployeeShiftSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(
        private FaceRecognitionService $faceService,
        private GeofencingService $geofencingService,
        private AuditLogService $auditLog
    ) {
    }

    /**
     * Find the relevant shift schedule for the employee right now, supporting cross-midnight shifts.
     */
    public function findCurrentSchedule(Employee $employee, ?Carbon $now = null): ?EmployeeShiftSchedule
    {
        $now = $now ?? now();

        $activeSchedule = EmployeeShiftSchedule::query()
            ->with(['shift', 'workLocation', 'attendance'])
            ->where('employee_id', $employee->id)
            ->whereHas('attendance', fn ($q) => $q->whereNotNull('check_in_at')->whereNull('check_out_at'))
            ->orderByDesc('starts_at')
            ->first();

        if ($activeSchedule) {
            return $activeSchedule;
        }

        $candidates = EmployeeShiftSchedule::query()
            ->with(['shift', 'workLocation', 'attendance'])
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [
                $now->copy()->subDay()->toDateString(),
                $now->copy()->addDay()->toDateString(),
            ])
            ->orderBy('starts_at')
            ->get();

        foreach ($candidates as $schedule) {
            $earlyMinutes = $schedule->shift?->early_check_in_minutes ?? 60;
            $windowStart = $schedule->starts_at->copy()->subMinutes($earlyMinutes);
            $windowEnd = $schedule->ends_at->copy()->addHours(4);

            if ($now->betweenIncluded($windowStart, $windowEnd)) {
                return $schedule;
            }
        }

        return $candidates->firstWhere(fn ($s) => $s->work_date->toDateString() === $now->toDateString());
    }

    public function checkIn(
        Employee $employee,
        string $challengeToken,
        mixed $faceDescriptor,
        mixed $latitude,
        mixed $longitude,
        mixed $accuracy,
        ?Carbon $now = null
    ): Attendance {
        $now = $now ?? now();

        if (! $employee->is_active) {
            throw ValidationException::withMessages([
                'employee' => 'Karyawan tidak aktif tidak dapat melakukan absensi.',
            ]);
        }

        // Consume one-time challenge first to prevent replay even on failed verification.
        $this->faceService->consumeChallenge($employee, 'check_in', $challengeToken);

        $schedule = $this->findCurrentSchedule($employee, $now);
        if (! $schedule) {
            throw ValidationException::withMessages([
                'schedule' => 'Anda tidak memiliki jadwal shift untuk hari ini atau waktu saat ini.',
            ]);
        }

        $earlyWindow = $schedule->starts_at->copy()->subMinutes($schedule->shift?->early_check_in_minutes ?? 60);
        if ($now->lt($earlyWindow)) {
            throw ValidationException::withMessages([
                'schedule' => 'Waktu check-in belum dibuka. Anda dapat check-in mulai '.$earlyWindow->format('H:i').'.',
            ]);
        }

        if ($now->gt($schedule->ends_at)) {
            throw ValidationException::withMessages([
                'schedule' => 'Waktu jadwal shift Anda sudah berakhir.',
            ]);
        }

        $existing = Attendance::query()->where('schedule_id', $schedule->id)->first();
        if ($existing && $existing->check_in_at !== null) {
            throw ValidationException::withMessages([
                'attendance' => 'Anda sudah melakukan check-in untuk jadwal shift ini.',
            ]);
        }

        // 1. Mandatory Face Verification
        $faceResult = $this->faceService->verifyDescriptor($employee, $faceDescriptor);
        if (! $faceResult['verified']) {
            throw ValidationException::withMessages([
                'face_descriptor' => "Verifikasi wajah gagal (jarak {$faceResult['distance']} melebihi batas {$faceResult['threshold']}). Pastikan pencahayaan baik dan hadapkan wajah lurus ke kamera.",
            ]);
        }

        // 2. Mandatory GPS Geofencing Validation
        $gpsResult = $this->geofencingService->validateLocation(
            $employee,
            $schedule,
            $latitude,
            $longitude,
            $accuracy
        );

        $graceMinutes = $schedule->shift?->grace_period_minutes ?? 15;
        $graceDeadline = $schedule->starts_at->copy()->addMinutes($graceMinutes);
        $isLate = $now->gt($graceDeadline);
        $lateMinutes = $isLate ? (int) $schedule->starts_at->diffInMinutes($now) : 0;

        return DB::transaction(function () use ($employee, $schedule, $now, $isLate, $lateMinutes, $faceResult, $gpsResult, $existing) {
            $payload = [
                'employee_id' => $employee->id,
                'schedule_id' => $schedule->id,
                'work_location_id' => $gpsResult['work_location']->id,
                'work_date' => $schedule->work_date->toDateString(),
                'status' => $isLate ? 'late' : 'present',
                'check_in_at' => $now,
                'late_minutes' => $lateMinutes,
                'check_in_face_distance' => $faceResult['distance'],
                'check_in_face_verified' => true,
                'face_model_version' => $faceResult['model_version'],
                'check_in_latitude' => $gpsResult['latitude'],
                'check_in_longitude' => $gpsResult['longitude'],
                'check_in_gps_accuracy' => $gpsResult['accuracy'],
                'check_in_distance_meters' => $gpsResult['distance_meters'],
                'check_in_gps_verified' => true,
            ];

            if ($existing) {
                $existing->update($payload);
                $attendance = $existing->fresh();
            } else {
                $attendance = Attendance::create($payload);
            }

            $this->auditLog->log(
                'attendance_check_in',
                'Attendance',
                $attendance->id,
                "Employee {$employee->employee_code} checked in ({$attendance->status}, late={$lateMinutes}m, face_dist={$faceResult['distance']}, gps_dist={$gpsResult['distance_meters']}m).",
                $employee->user_id
            );

            return $attendance;
        });
    }

    public function checkOut(
        Employee $employee,
        string $challengeToken,
        mixed $faceDescriptor,
        mixed $latitude,
        mixed $longitude,
        mixed $accuracy,
        ?Carbon $now = null
    ): Attendance {
        $now = $now ?? now();

        if (! $employee->is_active) {
            throw ValidationException::withMessages([
                'employee' => 'Karyawan tidak aktif tidak dapat melakukan absensi.',
            ]);
        }

        $this->faceService->consumeChallenge($employee, 'check_out', $challengeToken);

        $schedule = $this->findCurrentSchedule($employee, $now);
        if (! $schedule) {
            throw ValidationException::withMessages([
                'schedule' => 'Jadwal shift aktif tidak ditemukan untuk check-out.',
            ]);
        }

        $attendance = Attendance::query()->where('schedule_id', $schedule->id)->first();
        if (! $attendance || $attendance->check_in_at === null) {
            throw ValidationException::withMessages([
                'attendance' => 'Check-out ditolak: Anda belum melakukan check-in pada jadwal ini.',
            ]);
        }

        if ($attendance->check_out_at !== null) {
            throw ValidationException::withMessages([
                'attendance' => 'Anda sudah melakukan check-out untuk jadwal shift ini.',
            ]);
        }

        if ($now->lt($attendance->check_in_at)) {
            throw ValidationException::withMessages([
                'attendance' => 'Waktu check-out tidak boleh mendahului waktu check-in.',
            ]);
        }

        // 1. Mandatory Face Verification
        $faceResult = $this->faceService->verifyDescriptor($employee, $faceDescriptor);
        if (! $faceResult['verified']) {
            throw ValidationException::withMessages([
                'face_descriptor' => "Verifikasi wajah gagal (jarak {$faceResult['distance']} melebihi batas {$faceResult['threshold']}).",
            ]);
        }

        // 2. Mandatory GPS Geofencing Validation
        $gpsResult = $this->geofencingService->validateLocation(
            $employee,
            $schedule,
            $latitude,
            $longitude,
            $accuracy
        );

        $workDurationMinutes = (int) $attendance->check_in_at->diffInMinutes($now);

        return DB::transaction(function () use ($attendance, $employee, $now, $workDurationMinutes, $faceResult, $gpsResult) {
            $attendance->update([
                'check_out_at' => $now,
                'work_duration_minutes' => $workDurationMinutes,
                'check_out_face_distance' => $faceResult['distance'],
                'check_out_face_verified' => true,
                'check_out_latitude' => $gpsResult['latitude'],
                'check_out_longitude' => $gpsResult['longitude'],
                'check_out_gps_accuracy' => $gpsResult['accuracy'],
                'check_out_distance_meters' => $gpsResult['distance_meters'],
                'check_out_gps_verified' => true,
            ]);

            $this->auditLog->log(
                'attendance_check_out',
                'Attendance',
                $attendance->id,
                "Employee {$employee->employee_code} checked out (duration={$workDurationMinutes}m, face_dist={$faceResult['distance']}, gps_dist={$gpsResult['distance_meters']}m).",
                $employee->user_id
            );

            return $attendance->fresh();
        });
    }

    public function correctAttendance(
        Attendance $attendance,
        array $data,
        User $actor
    ): Attendance {
        return DB::transaction(function () use ($attendance, $data, $actor) {
            $originalCheckIn = $attendance->check_in_at;
            $originalCheckOut = $attendance->check_out_at;
            $originalStatus = $attendance->status;

            $newCheckIn = ! empty($data['check_in_at']) ? Carbon::parse($data['check_in_at']) : null;
            $newCheckOut = ! empty($data['check_out_at']) ? Carbon::parse($data['check_out_at']) : null;

            if ($newCheckIn && $newCheckOut && $newCheckOut->lt($newCheckIn)) {
                throw ValidationException::withMessages([
                    'check_out_at' => 'Waktu check-out koreksi tidak boleh mendahului check-in.',
                ]);
            }

            $duration = ($newCheckIn && $newCheckOut) ? (int) $newCheckIn->diffInMinutes($newCheckOut) : 0;

            AttendanceAdjustment::create([
                'attendance_id' => $attendance->id,
                'adjusted_by' => $actor->id,
                'original_check_in_at' => $originalCheckIn,
                'original_check_out_at' => $originalCheckOut,
                'original_status' => $originalStatus,
                'new_check_in_at' => $newCheckIn,
                'new_check_out_at' => $newCheckOut,
                'new_status' => $data['status'],
                'reason' => $data['reason'],
                'created_at' => now(),
            ]);

            $attendance->update([
                'check_in_at' => $newCheckIn,
                'check_out_at' => $newCheckOut,
                'status' => $data['status'],
                'work_duration_minutes' => $duration,
                'is_manually_adjusted' => true,
                'notes' => $data['reason'],
            ]);

            $this->auditLog->log(
                'attendance_corrected',
                'Attendance',
                $attendance->id,
                "HR corrected attendance #{$attendance->id} from {$originalStatus} to {$data['status']}. Reason: {$data['reason']}",
                $actor->id
            );

            return $attendance->fresh();
        });
    }
}
