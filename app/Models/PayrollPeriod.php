<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollPeriod extends Model
{
    protected $fillable = [
        'code',
        'name',
        'start_date',
        'end_date',
        'pay_date',
        'status',
        'overtime_hourly_rate',
        'absence_daily_deduction',
        'generated_by',
        'generated_at',
        'published_by',
        'published_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'pay_date' => 'date',
            'overtime_hourly_rate' => 'float',
            'absence_daily_deduction' => 'float',
            'generated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function records(): HasMany
    {
        return $this->hasMany(PayrollRecord::class);
    }

    public function generatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function publishedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
