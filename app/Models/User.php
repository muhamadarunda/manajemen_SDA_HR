<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'system_admin' => 'System Administrator',
        'hr_manager' => 'HR Manager',
        'hr_staff' => 'HR Staff',
        'supervisor' => 'Supervisor',
        'payroll_officer' => 'Payroll Officer',
        'employee' => 'Employee',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'can_access_payroll',
        'can_access_biometrics',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'can_access_payroll' => 'boolean',
            'can_access_biometrics' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function canAccessPayroll(): bool
    {
        return $this->role === 'payroll_officer' || (bool) $this->can_access_payroll;
    }

    public function canAccessBiometrics(): bool
    {
        return $this->role === 'hr_manager' || (bool) $this->can_access_biometrics;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst(str_replace('_', ' ', $this->role));
    }
}
