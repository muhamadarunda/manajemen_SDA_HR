<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function index(Request $request): View
    {
        $query = User::query()->with('employee');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = $request->input('role')) {
            $query->where('role', $role);
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true, 'role' => 'employee'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'is_active' => ['nullable', 'boolean'],
            'can_access_payroll' => ['nullable', 'boolean'],
            'can_access_biometrics' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active', true),
            'can_access_payroll' => $request->boolean('can_access_payroll', false),
            'can_access_biometrics' => $request->boolean('can_access_biometrics', false),
        ]);

        $this->auditLog->log(
            'user_created',
            'User',
            $user->id,
            "Created user {$user->email} with role {$user->role}."
        );

        return redirect()->route('users.index')->with('status', "Akun pengguna {$user->email} berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'is_active' => ['nullable', 'boolean'],
            'can_access_payroll' => ['nullable', 'boolean'],
            'can_access_biometrics' => ['nullable', 'boolean'],
        ]);

        $oldRole = $user->role;
        $oldPayroll = $user->can_access_payroll;
        $oldBio = $user->can_access_biometrics;

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active'),
            'can_access_payroll' => $request->boolean('can_access_payroll'),
            'can_access_biometrics' => $request->boolean('can_access_biometrics'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        if ($oldRole !== $user->role) {
            $this->auditLog->log(
                'user_role_changed',
                'User',
                $user->id,
                "Changed role for {$user->email} from {$oldRole} to {$user->role}."
            );
        }

        if ($oldPayroll !== $user->can_access_payroll || $oldBio !== $user->can_access_biometrics) {
            $this->auditLog->log(
                'sensitive_permission_changed',
                'User',
                $user->id,
                "Updated sensitive permissions for {$user->email}: payroll=".($user->can_access_payroll ? 'yes' : 'no').', biometrics='.($user->can_access_biometrics ? 'yes' : 'no').'.'
            );
        }

        $this->auditLog->log(
            'user_updated',
            'User',
            $user->id,
            "Updated user account {$user->email} (active=".($user->is_active ? 'yes' : 'no').').'
        );

        return redirect()->route('users.index')->with('status', "Akun {$user->email} berhasil diperbarui.");
    }
}
