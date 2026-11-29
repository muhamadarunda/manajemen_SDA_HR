<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceAdjustment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'attendance_id',
        'adjusted_by',
        'original_check_in_at',
        'original_check_out_at',
        'original_status',
        'new_check_in_at',
        'new_check_out_at',
        'new_status',
        'reason',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'original_check_in_at' => 'datetime',
            'original_check_out_at' => 'datetime',
            'new_check_in_at' => 'datetime',
            'new_check_out_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function adjustedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }
}
