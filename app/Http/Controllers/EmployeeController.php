<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\EmployeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private EmployeeService $employeeService)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Employee::class);

        $user = $request->user();
        $query = Employee::query()->with(['department', 'position', 'supervisor', 'workLocation', 'faceProfile']);

        if ($user->role === 'supervisor') {
            $supervisorEmployeeId = $user->employee?->id;
            $query->where('supervisor_id', $supervisorEmployeeId ?? -1);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('employee_code', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($departmentId = $request->input('department_id')) {
            $query->where('department_id', $departmentId);
        }

        if ($positionId = $request->input('position_id')) {
            $query->where('position_id', $positionId);
        }

        if ($status = $request->input('employment_status')) {
            $query->where('employment_status', $status);
        }

        if ($request->filled('active')) {
            $query->where('is_active', $request->input('active') === '1');
        }

        $employees = $query->orderBy('employee_code')->paginate(15)->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'departments' => Department::query()->orderBy('name')->get(),
            'positions' => Position::query()->orderBy('title')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Employee::class);

        return view('employees.create', $this->formOptions());
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        Gate::authorize('create', Employee::class);

        $employee = $this->employeeService->create(
            $request->validated(),
            $request->file('profile_photo'),
            $request->user()
        );

        return redirect()->route('employees.show', $employee)
            ->with('status', "Data karyawan {$employee->full_name} berhasil ditambahkan.");
    }

    public function show(Employee $employee): View
    {
        Gate::authorize('view', $employee);

        $employee->load([
            'department',
            'position',
            'supervisor',
            'workLocation',
            'user',
            'faceProfile',
            'histories.actor',
        ]);

        return view('employees.show', [
            'employee' => $employee,
            'canViewBank' => auth()->user()->can('viewBankInfo', $employee),
        ]);
    }

    public function edit(Employee $employee): View
    {
        Gate::authorize('update', $employee);

        return view('employees.edit', array_merge(
            ['employee' => $employee],
            $this->formOptions($employee)
        ));
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $this->employeeService->update(
            $employee,
            $request->validated(),
            $request->file('profile_photo'),
            $request->user()
        );

        return redirect()->route('employees.show', $employee)
            ->with('status', "Data karyawan {$employee->full_name} berhasil diperbarui.");
    }

    public function deactivate(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('deactivate', $employee);

        $validated = $request->validate([
            'deactivation_reason' => ['required', 'string', 'min:5', 'max:500'],
            'employment_status' => ['nullable', 'in:resigned,terminated'],
        ], [
            'deactivation_reason.required' => 'Alasan penonaktifan karyawan wajib diisi.',
        ]);

        $this->employeeService->deactivate(
            $employee,
            $validated['deactivation_reason'],
            $validated['employment_status'] ?? null,
            $request->user()
        );

        return redirect()->route('employees.show', $employee)
            ->with('status', "Karyawan {$employee->full_name} telah dinonaktifkan secara logis.");
    }

    private function formOptions(?Employee $editingEmployee = null): array
    {
        $unlinkedUsers = User::query()
            ->where(function ($q) use ($editingEmployee) {
                $q->whereDoesntHave('employee');
                if ($editingEmployee?->user_id) {
                    $q->orWhere('id', $editingEmployee->user_id);
                }
            })
            ->orderBy('name')
            ->get();

        $supervisors = Employee::query()
            ->where('is_active', true)
            ->when($editingEmployee, fn ($q) => $q->where('id', '!=', $editingEmployee->id))
            ->with('position')
            ->orderBy('full_name')
            ->get();

        return [
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            'positions' => Position::query()->where('is_active', true)->with('department')->orderBy('title')->get(),
            'workLocations' => WorkLocation::query()->where('is_active', true)->orderBy('name')->get(),
            'supervisors' => $supervisors,
            'availableUsers' => $unlinkedUsers,
        ];
    }
}
