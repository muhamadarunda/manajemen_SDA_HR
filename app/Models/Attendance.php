<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    public const STATUSES = [
        'present' => 'Present',
        'late' => 'Late',
        'absent' => 'Absent',
        'on_leave' => 'On Leave',
        'permission' => 'Permission',
        'incomplete' => 'Incomplete',
        'day_off' => 'Day Off',
        'holiday' => 'Holiday',
    ];

    protected $fillable = [
        'employee_id',
        'schedule_id',
        'work_location_id',
        'work_date',
        'status',
        'check_in_at',
        'check_out_at',
        'late_minutes',
        'work_duration_minutes',
        'check_in_face_distance',
        'check_in_face_verified',
        'check_out_face_distance',
        'check_out_face_verified',
        'face_model_version',
        'check_in_latitude',
        'check_in_longitude',
        'check_in_gps_accuracy',
        'check_in_distance_meters',
        'check_in_gps_verified',
        'check_out_latitude',
        'check_out_longitude',
        'check_out_gps_accuracy',
        'check_out_distance_meters',
        'check_out_gps_verified',
        'is_manually_adjusted',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'late_minutes' => 'integer',
            'work_duration_minutes' => 'integer',
            'check_in_face_distance' => 'float',
            'check_in_face_verified' => 'boolean',
            'check_out_face_distance' => 'float',
            'check_out_face_verified' => 'boolean',
            'check_in_latitude' => 'float',
            'check_in_longitude' => 'float',
            'check_in_gps_accuracy' => 'float',
            'check_in_distance_meters' => 'float',
            'check_in_gps_verified' => 'boolean',
            'check_out_latitude' => 'float',
            'check_out_longitude' => 'float',
            'check_out_gps_accuracy' => 'float',
            'check_out_distance_meters' => 'float',
            'check_out_gps_verified' => 'boolean',
            'is_manually_adjusted' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EmployeeShiftSchedule::class, 'schedule_id');
    }

    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(AttendanceAdjustment::class)->latest('created_at');
    }
}
