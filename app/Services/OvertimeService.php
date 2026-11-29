<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OvertimeService
{
    public function __construct(
        private AuditLogService $auditLog,
        private NotificationService $notifications
    ) {
    }

    public function calculateMinutes(string $start, string $end): int
    {
        $s = Carbon::createFromFormat('H:i', $start);
        $e = Carbon::createFromFormat('H:i', $end);
        if ($e->lte($s)) {
            $e->addDay();
        }

        return (int) $s->diffInMinutes($e);
    }

    public function submit(Employee $employee, array $data): OvertimeRequest
    {
        $plannedMinutes = $this->calculateMinutes($data['planned_start'], $data['planned_end']);

        if ($plannedMinutes < 30 || $plannedMinutes > 720) {
            throw ValidationException::withMessages([
                'planned_end' => 'Durasi lembur rencana harus antara 30 menit hingga 12 jam.',
            ]);
        }

        return DB::transaction(function () use ($employee, $data, $plannedMinutes) {
            $initialStatus = $employee->supervisor_id ? 'pending' : 'awaiting_validation';

            $overtime = OvertimeRequest::create([
                'employee_id' => $employee->id,
                'overtime_date' => $data['overtime_date'],
                'planned_start' => $data['planned_start'],
                'planned_end' => $data['planned_end'],
                'planned_minutes' => $plannedMinutes,
                'reason' => $data['reason'],
                'status' => $initialStatus,
            ]);

            $this->auditLog->log(
                'overtime_submitted',
                'OvertimeRequest',
                $overtime->id,
                "Employee {$employee->employee_code} submitted overtime on {$overtime->overtime_date->toDateString()} ({$plannedMinutes}m).",
                $employee->user_id
            );

            if ($initialStatus === 'pending' && $employee->supervisor?->user_id) {
                $this->notifications->notifyUser(
                    $employee->supervisor->user_id,
                    'overtime_submitted',
                    'Pengajuan Lembur Baru',
                    "{$employee->full_name} mengajukan lembur pada {$overtime->overtime_date->format('d/m/Y')}.",
                    route('overtime.index')
                );
            } else {
                $this->notifications->notifyRole(
                    ['hr_manager', 'hr_staff'],
                    'overtime_submitted',
                    'Lembur Menunggu Validasi HR',
                    "{$employee->full_name} mengajukan lembur pada {$overtime->overtime_date->format('d/m/Y')}.",
                    route('overtime.index')
                );
            }

            return $overtime;
        });
    }

    public function supervisorApprove(OvertimeRequest $overtime, User $actor, ?string $comment = null): OvertimeRequest
    {
        return DB::transaction(function () use ($overtime, $actor, $comment) {
            $locked = OvertimeRequest::query()->with('employee')->lockForUpdate()->findOrFail($overtime->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan lembur tidak berada pada status Pending.',
                ]);
            }

            $locked->update([
                'status' => 'awaiting_validation',
                'supervisor_id' => $actor->id,
                'supervisor_action_at' => now(),
                'supervisor_comment' => $comment,
            ]);

            $this->auditLog->log(
                'overtime_approved',
                'OvertimeRequest',
                $locked->id,
                "Supervisor {$actor->email} approved overtime #{$locked->id}; awaiting HR validation.",
                $actor->id
            );

            if ($locked->employee?->user_id) {
                $this->notifications->notifyUser(
                    $locked->employee->user_id,
                    'overtime_approved',
                    'Lembur Disetujui Supervisor',
                    "Pengajuan lembur tanggal {$locked->overtime_date->format('d/m/Y')} disetujui supervisor dan menunggu validasi HR.",
                    route('overtime.index')
                );
            }

            $this->notifications->notifyRole(
                ['hr_manager', 'hr_staff'],
                'overtime_awaiting_validation',
                'Lembur Menunggu Validasi HR',
                "Lembur #{$locked->id} ({$locked->employee?->full_name}) siap divalidasi.",
                route('overtime.index')
            );

            return $locked->fresh();
        });
    }

    public function supervisorReject(OvertimeRequest $overtime, User $actor, string $comment): OvertimeRequest
    {
        return DB::transaction(function () use ($overtime, $actor, $comment) {
            $locked = OvertimeRequest::query()->with('employee')->lockForUpdate()->findOrFail($overtime->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan lembur tidak berada pada status Pending.',
                ]);
            }

            $locked->update([
                'status' => 'rejected',
                'supervisor_id' => $actor->id,
                'supervisor_action_at' => now(),
                'supervisor_comment' => $comment,
            ]);

            $this->auditLog->log(
                'overtime_rejected',
                'OvertimeRequest',
                $locked->id,
                "Supervisor {$actor->email} rejected overtime #{$locked->id}: {$comment}",
                $actor->id
            );

            if ($locked->employee?->user_id) {
                $this->notifications->notifyUser(
                    $locked->employee->user_id,
                    'overtime_rejected',
                    'Pengajuan Lembur Ditolak',
                    "Pengajuan lembur tanggal {$locked->overtime_date->format('d/m/Y')} ditolak. Alasan: {$comment}",
                    route('overtime.index')
                );
            }

            return $locked->fresh();
        });
    }

    public function hrValidate(
        OvertimeRequest $overtime,
        User $actor,
        string $actualStart,
        string $actualEnd,
        ?string $comment = null
    ): OvertimeRequest {
        $actualMinutes = $this->calculateMinutes($actualStart, $actualEnd);
        if ($actualMinutes < 15 || $actualMinutes > 720) {
            throw ValidationException::withMessages([
                'actual_end' => 'Durasi lembur aktual tidak valid (15–720 menit).',
            ]);
        }

        return DB::transaction(function () use ($overtime, $actor, $actualStart, $actualEnd, $actualMinutes, $comment) {
            $locked = OvertimeRequest::query()->with('employee')->lockForUpdate()->findOrFail($overtime->id);

            if (! in_array($locked->status, ['approved', 'awaiting_validation'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Lembur harus disetujui supervisor terlebih dahulu sebelum divalidasi HR.',
                ]);
            }

            $locked->update([
                'status' => 'validated',
                'actual_start' => $actualStart,
                'actual_end' => $actualEnd,
                'actual_minutes' => $actualMinutes,
                'hr_validator_id' => $actor->id,
                'hr_validated_at' => now(),
                'hr_comment' => $comment,
            ]);

            $this->auditLog->log(
                'overtime_validated',
                'OvertimeRequest',
                $locked->id,
                "HR {$actor->email} validated overtime #{$locked->id} ({$actualMinutes} actual minutes).",
                $actor->id
            );

            if ($locked->employee?->user_id) {
                $this->notifications->notifyUser(
                    $locked->employee->user_id,
                    'overtime_validated',
                    'Lembur Divalidasi HR',
                    "Lembur tanggal {$locked->overtime_date->format('d/m/Y')} divalidasi ({$actualMinutes} menit) dan siap diproses payroll.",
                    route('overtime.index')
                );
            }

            return $locked->fresh();
        });
    }
}
