<?php

namespace App\Services;

use App\Models\CompanyHoliday;
use App\Models\Employee;
use App\Models\EmployeeShiftSchedule;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function __construct(
        private AuditLogService $auditLog,
        private NotificationService $notifications
    ) {
    }

    public function calculateWorkingDays(Employee $employee, string $startDate, string $endDate): float
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        $holidays = CompanyHoliday::query()
            ->whereBetween('holiday_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('holiday_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->all();

        $scheduledDates = EmployeeShiftSchedule::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('work_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values();

        if ($scheduledDates->isNotEmpty()) {
            $count = $scheduledDates->reject(fn ($d) => in_array($d, $holidays, true))->count();

            return (float) $count;
        }

        // If the employee uses shift schedules elsewhere but has 0 schedules in this range, do not count unscheduled days.
        if ($employee->schedules()->exists()) {
            return 0.0;
        }

        // Fallback for non-shift/office employees without explicit shift roster entries: Mon-Fri excluding holidays.
        $workingDays = 0;
        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            if (! $cursor->isWeekend() && ! in_array($cursor->toDateString(), $holidays, true)) {
                $workingDays++;
            }
        }

        return (float) $workingDays;
    }

    public function submit(
        Employee $employee,
        LeaveType $leaveType,
        string $startDate,
        string $endDate,
        string $reason,
        ?UploadedFile $document = null
    ): LeaveRequest {
        if (! $leaveType->is_active) {
            throw ValidationException::withMessages(['leave_type_id' => 'Jenis cuti yang dipilih tidak aktif.']);
        }

        if ($leaveType->requires_document && ! $document) {
            throw ValidationException::withMessages(['document' => 'Jenis cuti ini wajib melampirkan dokumen pendukung.']);
        }

        $totalDays = $this->calculateWorkingDays($employee, $startDate, $endDate);
        if ($totalDays <= 0) {
            throw ValidationException::withMessages([
                'start_date' => 'Rentang tanggal yang dipilih tidak memiliki hari kerja terjadwal (hari libur / hari libur shift).',
            ]);
        }

        return DB::transaction(function () use ($employee, $leaveType, $startDate, $endDate, $totalDays, $reason, $document) {
            $overlap = LeaveRequest::query()
                ->where('employee_id', $employee->id)
                ->whereIn('status', ['pending_supervisor', 'pending_hr', 'approved'])
                ->where('start_date', '<=', $endDate)
                ->where('end_date', '>=', $startDate)
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'start_date' => 'Terdapat pengajuan cuti lain yang bentrok pada rentang tanggal tersebut.',
                ]);
            }

            if ($leaveType->deducts_balance) {
                $year = (int) Carbon::parse($startDate)->year;
                $balance = LeaveBalance::query()
                    ->where('employee_id', $employee->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->where('year', $year)
                    ->first();

                if (! $balance || $balance->remaining_days < $totalDays) {
                    $avail = $balance?->remaining_days ?? 0;
                    throw ValidationException::withMessages([
                        'leave_type_id' => "Saldo {$leaveType->name} tidak mencukupi (tersedia {$avail} hari, dibutuhkan {$totalDays} hari).",
                    ]);
                }
            }

            $documentPath = null;
            if ($document) {
                if (config('filesystems.store_uploads_in_database')) {
                    $mime = $document->getMimeType() ?: 'application/octet-stream';
                    $documentPath = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($document->getRealPath()));
                } else {
                    $documentPath = $document->store('leave-documents', 'local');
                }
            }
            $initialStatus = $employee->supervisor_id ? 'pending_supervisor' : 'pending_hr';

            $leaveRequest = LeaveRequest::create([
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'total_days' => $totalDays,
                'reason' => $reason,
                'document_path' => $documentPath,
                'status' => $initialStatus,
                'balance_deducted' => false,
            ]);

            $this->auditLog->log(
                'leave_submitted',
                'LeaveRequest',
                $leaveRequest->id,
                "Employee {$employee->employee_code} submitted {$leaveType->name} ({$startDate} to {$endDate}, {$totalDays} days).",
                $employee->user_id
            );

            if ($initialStatus === 'pending_supervisor' && $employee->supervisor?->user_id) {
                $this->notifications->notifyUser(
                    $employee->supervisor->user_id,
                    'leave_submitted',
                    'Pengajuan Cuti Baru',
                    "{$employee->full_name} mengajukan {$leaveType->name} ({$totalDays} hari).",
                    route('leave.index')
                );
            } else {
                $this->notifications->notifyRole(
                    ['hr_manager', 'hr_staff'],
                    'leave_submitted',
                    'Pengajuan Cuti Menunggu HR',
                    "{$employee->full_name} mengajukan {$leaveType->name} ({$totalDays} hari).",
                    route('leave.index')
                );
            }

            return $leaveRequest;
        });
    }

    public function supervisorApprove(LeaveRequest $leaveRequest, User $actor, ?string $notes = null): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $actor, $notes) {
            $locked = LeaveRequest::query()->lockForUpdate()->findOrFail($leaveRequest->id);

            if ($locked->status !== 'pending_supervisor') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini tidak berada pada tahap persetujuan supervisor.',
                ]);
            }

            $locked->update([
                'status' => 'pending_hr',
                'supervisor_id' => $actor->id,
                'supervisor_action_at' => now(),
                'supervisor_notes' => $notes,
            ]);

            $this->auditLog->log(
                'leave_supervisor_approved',
                'LeaveRequest',
                $locked->id,
                "Supervisor {$actor->email} approved leave request #{$locked->id}; forwarded to HR.",
                $actor->id
            );

            $this->notifications->notifyRole(
                ['hr_manager', 'hr_staff'],
                'leave_pending_hr',
                'Pengajuan Cuti Menunggu Validasi HR',
                "Pengajuan cuti #{$locked->id} ({$locked->employee?->full_name}) telah disetujui supervisor.",
                route('leave.index')
            );

            return $locked->fresh();
        });
    }

    public function supervisorReject(LeaveRequest $leaveRequest, User $actor, string $reason): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $actor, $reason) {
            $locked = LeaveRequest::query()->lockForUpdate()->findOrFail($leaveRequest->id);

            if ($locked->status !== 'pending_supervisor') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini tidak berada pada tahap persetujuan supervisor.',
                ]);
            }

            $locked->update([
                'status' => 'rejected',
                'supervisor_id' => $actor->id,
                'supervisor_action_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $this->auditLog->log(
                'leave_rejected',
                'LeaveRequest',
                $locked->id,
                "Supervisor {$actor->email} rejected leave request #{$locked->id}: {$reason}",
                $actor->id
            );

            if ($locked->employee?->user_id) {
                $this->notifications->notifyUser(
                    $locked->employee->user_id,
                    'leave_rejected',
                    'Pengajuan Cuti Ditolak',
                    "Pengajuan cuti Anda ({$locked->start_date->format('d/m/Y')}) ditolak oleh supervisor. Alasan: {$reason}",
                    route('leave.index')
                );
            }

            return $locked->fresh();
        });
    }

    public function hrApprove(LeaveRequest $leaveRequest, User $actor, ?string $notes = null): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $actor, $notes) {
            $locked = LeaveRequest::query()->with(['leaveType', 'employee'])->lockForUpdate()->findOrFail($leaveRequest->id);

            if ($locked->status !== 'pending_hr') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini tidak berada pada tahap validasi HR.',
                ]);
            }

            if ($locked->leaveType->deducts_balance && ! $locked->balance_deducted) {
                $year = (int) $locked->start_date->year;
                $balance = LeaveBalance::query()
                    ->where('employee_id', $locked->employee_id)
                    ->where('leave_type_id', $locked->leave_type_id)
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->first();

                if (! $balance || $balance->remaining_days < $locked->total_days) {
                    throw ValidationException::withMessages([
                        'balance' => 'Saldo cuti karyawan tidak mencukupi saat validasi akhir HR.',
                    ]);
                }

                $balance->update([
                    'used_days' => $balance->used_days + $locked->total_days,
                    'remaining_days' => $balance->remaining_days - $locked->total_days,
                ]);
            }

            $locked->update([
                'status' => 'approved',
                'balance_deducted' => $locked->leaveType->deducts_balance,
                'hr_reviewer_id' => $actor->id,
                'hr_action_at' => now(),
                'hr_notes' => $notes,
            ]);

            $this->auditLog->log(
                'leave_approved',
                'LeaveRequest',
                $locked->id,
                "HR {$actor->email} approved leave request #{$locked->id} ({$locked->total_days} days).",
                $actor->id
            );

            if ($locked->employee?->user_id) {
                $this->notifications->notifyUser(
                    $locked->employee->user_id,
                    'leave_approved',
                    'Pengajuan Cuti Disetujui',
                    "Pengajuan {$locked->leaveType->name} ({$locked->start_date->format('d/m/Y')}–{$locked->end_date->format('d/m/Y')}) telah disetujui HR.",
                    route('leave.index')
                );
            }

            return $locked->fresh();
        });
    }

    public function hrReject(LeaveRequest $leaveRequest, User $actor, string $reason): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $actor, $reason) {
            $locked = LeaveRequest::query()->with('employee')->lockForUpdate()->findOrFail($leaveRequest->id);

            if ($locked->status !== 'pending_hr') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini tidak berada pada tahap validasi HR.',
                ]);
            }

            $locked->update([
                'status' => 'rejected',
                'hr_reviewer_id' => $actor->id,
                'hr_action_at' => now(),
                'rejection_reason' => $reason,
            ]);

            $this->auditLog->log(
                'leave_rejected',
                'LeaveRequest',
                $locked->id,
                "HR {$actor->email} rejected leave request #{$locked->id}: {$reason}",
                $actor->id
            );

            if ($locked->employee?->user_id) {
                $this->notifications->notifyUser(
                    $locked->employee->user_id,
                    'leave_rejected',
                    'Pengajuan Cuti Ditolak HR',
                    "Pengajuan cuti Anda ditolak oleh HR. Alasan: {$reason}",
                    route('leave.index')
                );
            }

            return $locked->fresh();
        });
    }

    public function cancel(LeaveRequest $leaveRequest, User $actor, string $reason): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $actor, $reason) {
            $locked = LeaveRequest::query()->with(['leaveType', 'employee'])->lockForUpdate()->findOrFail($leaveRequest->id);

            if (in_array($locked->status, ['rejected', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan cuti ini sudah ditolak atau dibatalkan.',
                ]);
            }

            if ($locked->status === 'approved' && ! $actor->hasRole('hr_manager')) {
                throw ValidationException::withMessages([
                    'status' => 'Pembatalan cuti yang sudah disetujui hanya dapat dilakukan oleh HR Manager.',
                ]);
            }

            if ($locked->status === 'approved' && $locked->balance_deducted) {
                $year = (int) $locked->start_date->year;
                $balance = LeaveBalance::query()
                    ->where('employee_id', $locked->employee_id)
                    ->where('leave_type_id', $locked->leave_type_id)
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->first();

                if ($balance) {
                    $balance->update([
                        'used_days' => max(0, $balance->used_days - $locked->total_days),
                        'remaining_days' => $balance->remaining_days + $locked->total_days,
                    ]);
                }
            }

            $locked->update([
                'status' => 'cancelled',
                'balance_deducted' => false,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            $this->auditLog->log(
                'leave_cancelled',
                'LeaveRequest',
                $locked->id,
                "Cancelled leave request #{$locked->id} (balance restored if previously deducted): {$reason}",
                $actor->id
            );

            return $locked->fresh();
        });
    }
}
