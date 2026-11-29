<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OvertimeRequest extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'awaiting_validation' => 'Awaiting Validation',
        'validated' => 'Validated',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'employee_id',
        'overtime_date',
        'planned_start',
        'planned_end',
        'planned_minutes',
        'actual_start',
        'actual_end',
        'actual_minutes',
        'reason',
        'status',
        'supervisor_id',
        'supervisor_action_at',
        'supervisor_comment',
        'hr_validator_id',
        'hr_validated_at',
        'hr_comment',
        'payroll_period_id',
    ];

    protected function casts(): array
    {
        return [
            'overtime_date' => 'date',
            'planned_minutes' => 'integer',
            'actual_minutes' => 'integer',
            'supervisor_action_at' => 'datetime',
            'hr_validated_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function supervisorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function hrValidatorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_validator_id');
    }

    public function payrollPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class);
    }
}
