<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;

    public const STATUSES = [
        'probation' => 'Probation',
        'contract' => 'Contract',
        'permanent' => 'Permanent',
        'resigned' => 'Resigned',
        'terminated' => 'Terminated',
    ];

    public const TYPES = [
        'operator' => 'Manufacturing Operator (Shift)',
        'office' => 'Office Staff (Non-Shift)',
        'shift' => 'Shift Employee',
        'non_shift' => 'Non-Shift Employee',
    ];

    protected $fillable = [
        'user_id',
        'employee_code',
        'full_name',
        'gender',
        'date_of_birth',
        'email',
        'phone',
        'address',
        'profile_photo_path',
        'join_date',
        'employment_type',
        'employment_status',
        'department_id',
        'position_id',
        'supervisor_id',
        'work_location_id',
        'contract_start',
        'contract_end',
        'emergency_contact_name',
        'emergency_contact_relation',
        'emergency_contact_phone',
        'education_level',
        'education_institution',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'is_active',
        'deactivated_at',
        'deactivation_reason',
    ];

    protected $hidden = [
        'bank_account_number',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'join_date' => 'date',
            'contract_start' => 'date',
            'contract_end' => 'date',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'supervisor_id');
    }

    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(EmployeeHistory::class)->latest('created_at');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(EmployeeShiftSchedule::class);
    }

    public function faceProfile(): HasOne
    {
        return $this->hasOne(EmployeeFaceProfile::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class);
    }

    public function salaryComponents(): HasMany
    {
        return $this->hasMany(EmployeeSalaryComponent::class);
    }

    public function payrollRecords(): HasMany
    {
        return $this->hasMany(PayrollRecord::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
