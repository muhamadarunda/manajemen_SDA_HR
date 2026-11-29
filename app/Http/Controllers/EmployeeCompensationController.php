<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeSalaryComponent;
use App\Models\SalaryComponent;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeCompensationController extends Controller
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function index(Request $request): View
    {
        $query = Employee::query()
            ->where('is_active', true)
            ->with(['department', 'position', 'salaryComponents.salaryComponent']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('employee_code', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%");
            });
        }

        $employees = $query->orderBy('employee_code')->paginate(15)->withQueryString();
        $components = SalaryComponent::query()->where('is_active', true)->orderBy('type')->orderBy('code')->get();

        return view('payroll.compensations', compact('employees', 'components'));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'amounts' => ['required', 'array'],
            'amounts.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        foreach ($validated['amounts'] as $componentId => $amount) {
            $component = SalaryComponent::find($componentId);
            if (! $component) {
                continue;
            }

            if ($amount === null || $amount === '') {
                continue;
            }

            EmployeeSalaryComponent::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'salary_component_id' => $component->id,
                ],
                [
                    'amount' => (float) $amount,
                    'effective_from' => now()->toDateString(),
                    'is_active' => (float) $amount > 0,
                ]
            );
        }

        $this->auditLog->log(
            'employee_compensation_updated',
            'Employee',
            $employee->id,
            "Updated compensation settings for {$employee->employee_code}."
        );

        return back()->with('status', "Pengaturan gaji untuk {$employee->full_name} berhasil diperbarui.");
    }
}
