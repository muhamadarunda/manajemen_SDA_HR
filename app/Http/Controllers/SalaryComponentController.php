<?php

namespace App\Http\Controllers;

use App\Models\SalaryComponent;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalaryComponentController extends Controller
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function index(): View
    {
        $components = SalaryComponent::query()->orderBy('type')->orderBy('code')->paginate(15);

        return view('payroll.components', compact('components'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:salary_components,code'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['income', 'deduction'])],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'is_fixed' => ['nullable', 'boolean'],
        ]);

        $comp = SalaryComponent::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'type' => $validated['type'],
            'default_amount' => $validated['default_amount'],
            'is_fixed' => $request->boolean('is_fixed', true),
            'is_active' => true,
        ]);

        $this->auditLog->log('salary_component_created', 'SalaryComponent', $comp->id, "Created salary component {$comp->code}.");

        return redirect()->route('payroll.components.index')->with('status', 'Komponen gaji berhasil ditambahkan.');
    }

    public function update(Request $request, SalaryComponent $salaryComponent): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['income', 'deduction'])],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'is_fixed' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $salaryComponent->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'default_amount' => $validated['default_amount'],
            'is_fixed' => $request->boolean('is_fixed', true),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->log('salary_component_updated', 'SalaryComponent', $salaryComponent->id, "Updated salary component {$salaryComponent->code}.");

        return redirect()->route('payroll.components.index')->with('status', 'Komponen gaji berhasil diperbarui.');
    }
}
