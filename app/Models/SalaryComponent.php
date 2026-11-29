<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalaryComponent extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'is_fixed',
        'is_taxable',
        'default_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_fixed' => 'boolean',
            'is_taxable' => 'boolean',
            'default_amount' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function employeeComponents(): HasMany
    {
        return $this->hasMany(EmployeeSalaryComponent::class);
    }
}
