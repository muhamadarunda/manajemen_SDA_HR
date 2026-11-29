<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeShiftSchedule;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftSchedulingService
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function createShift(array $data): Shift
    {
        $crossesMidnight = $data['end_time'] <= $data['start_time'];
        $workMinutes = $data['work_duration_minutes'] ?? $this->calculateShiftDurationMinutes(
            $data['start_time'],
            $data['end_time'],
            $data['break_start'] ?? null,
            $data['break_end'] ?? null
        );

        $shift = Shift::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'break_start' => $data['break_start'] ?? null,
            'break_end' => $data['break_end'] ?? null,
            'grace_period_minutes' => $data['grace_period_minutes'] ?? 15,
            'early_check_in_minutes' => $data['early_check_in_minutes'] ?? 60,
            'work_duration_minutes' => $workMinutes,
            'crosses_midnight' => $crossesMidnight,
            'is_active' => $data['is_active'] ?? true,
        ]);

        $this->auditLog->log('shift_created', 'Shift', $shift->id, "Created shift {$shift->code} ({$shift->start_time}-{$shift->end_time}).");

        return $shift;
    }

    public function updateShift(Shift $shift, array $data): Shift
    {
        $crossesMidnight = $data['end_time'] <= $data['start_time'];
        $workMinutes = $data['work_duration_minutes'] ?? $this->calculateShiftDurationMinutes(
            $data['start_time'],
            $data['end_time'],
            $data['break_start'] ?? null,
            $data['break_end'] ?? null
        );

        $shift->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'break_start' => $data['break_start'] ?? null,
            'break_end' => $data['break_end'] ?? null,
            'grace_period_minutes' => $data['grace_period_minutes'] ?? 15,
            'early_check_in_minutes' => $data['early_check_in_minutes'] ?? 60,
            'work_duration_minutes' => $workMinutes,
            'crosses_midnight' => $crossesMidnight,
            'is_active' => $data['is_active'] ?? $shift->is_active,
        ]);

        $this->auditLog->log('shift_updated', 'Shift', $shift->id, "Updated shift {$shift->code} ({$shift->start_time}-{$shift->end_time}).");

        return $shift->fresh();
    }

    /**
     * Compute exact starts_at and ends_at datetimes for a shift on a given workDate.
     * For cross-midnight shifts (e.g. 23:00 to 07:00), work_date remains the start date,
     * starts_at uses work_date, and ends_at uses work_date + 1 day.
     *
     * @return array{starts_at: Carbon, ends_at: Carbon}
     */
    public function computeShiftWindow(Shift $shift, string $workDate): array
    {
        $date = Carbon::parse($workDate, config('app.timezone'))->startOfDay();
        $startsAt = Carbon::parse($date->toDateString().' '.$shift->start_time.':00', config('app.timezone'));
        $endsAt = Carbon::parse($date->toDateString().' '.$shift->end_time.':00', config('app.timezone'));

        if ($shift->crosses_midnight || $endsAt->lessThanOrEqualTo($startsAt)) {
            $endsAt->addDay();
        }

        return [
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ];
    }

    public function assignSchedule(
        Employee $employee,
        Shift $shift,
        string $workDate,
        ?int $workLocationId = null,
        ?string $notes = null,
        ?User $actor = null
    ): EmployeeShiftSchedule {
        if (! $shift->is_active) {
            throw ValidationException::withMessages([
                'shift_id' => 'Shift yang dipilih tidak aktif.',
            ]);
        }

        if (! $employee->is_active) {
            throw ValidationException::withMessages([
                'employee_id' => 'Karyawan tidak aktif tidak dapat dijadwalkan.',
            ]);
        }

        $window = $this->computeShiftWindow($shift, $workDate);

        return DB::transaction(function () use ($employee, $shift, $workDate, $workLocationId, $notes, $actor, $window) {
            $sameDateExists = EmployeeShiftSchedule::query()
                ->where('employee_id', $employee->id)
                ->whereDate('work_date', $workDate)
                ->exists();

            if ($sameDateExists) {
                throw ValidationException::withMessages([
                    'work_date' => "Karyawan {$employee->full_name} sudah memiliki jadwal pada tanggal {$workDate}.",
                ]);
            }

            $overlapping = EmployeeShiftSchedule::query()
                ->where('employee_id', $employee->id)
                ->where('starts_at', '<', $window['ends_at'])
                ->where('ends_at', '>', $window['starts_at'])
                ->exists();

            if ($overlapping) {
                throw ValidationException::withMessages([
                    'work_date' => "Jadwal bentrok (overlap) dengan shift sebelumnya atau berikutnya untuk {$employee->full_name}.",
                ]);
            }

            $schedule = EmployeeShiftSchedule::create([
                'employee_id' => $employee->id,
                'shift_id' => $shift->id,
                'work_location_id' => $workLocationId ?? $employee->work_location_id,
                'work_date' => $workDate,
                'starts_at' => $window['starts_at'],
                'ends_at' => $window['ends_at'],
                'notes' => $notes,
                'created_by' => $actor?->id ?? Auth::id(),
            ]);

            $this->auditLog->log(
                'schedule_assigned',
                'EmployeeShiftSchedule',
                $schedule->id,
                "Assigned shift {$shift->code} to {$employee->employee_code} on {$workDate}.",
                $actor?->id
            );

            return $schedule;
        });
    }

    public function assignBulk(
        array $employeeIds,
        Shift $shift,
        string $startDate,
        string $endDate,
        ?int $workLocationId = null,
        ?string $notes = null,
        ?User $actor = null
    ): int {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        $created = 0;

        $employees = Employee::query()->whereIn('id', $employeeIds)->where('is_active', true)->get();

        DB::transaction(function () use ($employees, $shift, $start, $end, $workLocationId, $notes, $actor, &$created) {
            for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
                $workDate = $cursor->toDateString();
                foreach ($employees as $employee) {
                    $this->assignSchedule($employee, $shift, $workDate, $workLocationId, $notes, $actor);
                    $created++;
                }
            }
        });

        return $created;
    }

    private function calculateShiftDurationMinutes(string $start, string $end, ?string $breakStart, ?string $breakEnd): int
    {
        $s = Carbon::createFromFormat('H:i', $start);
        $e = Carbon::createFromFormat('H:i', $end);
        if ($e->lte($s)) {
            $e->addDay();
        }
        $total = $s->diffInMinutes($e);

        if ($breakStart && $breakEnd) {
            $bs = Carbon::createFromFormat('H:i', $breakStart);
            $be = Carbon::createFromFormat('H:i', $breakEnd);
            if ($bs->lt($s)) {
                $bs->addDay();
            }
            if ($be->lte($bs)) {
                $be->addDay();
            }
            $breakMinutes = $bs->diffInMinutes($be);
            if ($breakMinutes > 0 && $breakMinutes < $total) {
                $total -= $breakMinutes;
            }
        }

        return $total;
    }
}
