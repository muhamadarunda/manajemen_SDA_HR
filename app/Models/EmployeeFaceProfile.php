<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeFaceProfile extends Model
{
    protected $fillable = [
        'employee_id',
        'encrypted_templates',
        'template_count',
        'model_version',
        'status',
        'consent_version',
        'consent_accepted_at',
        'enrolled_at',
        'enrolled_by',
        'revoked_at',
        'revoked_by',
        'revocation_reason',
    ];

    protected $hidden = [
        'encrypted_templates',
    ];

    protected function casts(): array
    {
        return [
            'template_count' => 'integer',
            'consent_accepted_at' => 'datetime',
            'enrolled_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function enrolledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enrolled_by');
    }

    public function revokedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
