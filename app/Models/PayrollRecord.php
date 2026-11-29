<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRecord extends Model
{
    protected $fillable = [
        'payroll_period_id',
        'employee_id',
        'employee_code_snapshot',
        'employee_name_snapshot',
        'department_name_snapshot',
        'position_title_snapshot',
        'bank_name_snapshot',
        'bank_account_snapshot',
        'present_days',
        'late_days',
        'absent_days',
        'leave_days',
        'overtime_minutes',
        'basic_salary',
        'total_allowances',
        'overtime_payment',
        'other_income',
        'gross_salary',
        'absence_deduction',
        'other_deduction',
        'total_deductions',
        'net_salary',
        'adjustment_reason',
        'adjusted_by',
        'adjusted_at',
    ];

    protected function casts(): array
    {
        return [
            'present_days' => 'integer',
            'late_days' => 'integer',
            'absent_days' => 'integer',
            'leave_days' => 'integer',
            'overtime_minutes' => 'integer',
            'basic_salary' => 'float',
            'total_allowances' => 'float',
            'overtime_payment' => 'float',
            'other_income' => 'float',
            'gross_salary' => 'float',
            'absence_deduction' => 'float',
            'other_deduction' => 'float',
            'total_deductions' => 'float',
            'net_salary' => 'float',
            'adjusted_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollRecordItem::class);
    }

    public function adjustedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }
}
