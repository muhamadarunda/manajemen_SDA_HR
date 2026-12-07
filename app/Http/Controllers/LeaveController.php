<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LeaveController extends Controller
{
    public function __construct(private LeaveService $leaveService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $employee = $user->employee;

        $query = LeaveRequest::query()
            ->with(['employee.department', 'leaveType', 'supervisorUser', 'hrReviewerUser']);

        if ($user->hasRole('hr_manager', 'hr_staff')) {
            if ($departmentId = $request->input('department_id')) {
                $query->whereHas('employee', fn ($q) => $q->where('department_id', $departmentId));
            }
            if ($status = $request->input('status')) {
                $query->where('status', $status);
            }
        } elseif ($user->role === 'supervisor') {
            $supId = $employee?->id ?? -1;
            $query->where(function ($q) use ($supId, $employee) {
                $q->whereHas('employee', fn ($eq) => $eq->where('supervisor_id', $supId));
                if ($employee) {
                    $q->orWhere('employee_id', $employee->id);
                }
            });
            if ($status = $request->input('status')) {
                $query->where('status', $status);
            }
        } else {
            $query->where('employee_id', $employee?->id ?? -1);
        }

        $requests = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        $balances = $employee
            ? LeaveBalance::query()
                ->with('leaveType')
                ->where('employee_id', $employee->id)
                ->where('year', (int) now()->year)
                ->get()
            : collect();

        return view('leave.index', [
            'requests' => $requests,
            'balances' => $balances,
            'leaveTypes' => LeaveType::query()->where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::query()->orderBy('name')->get(),
            'employee' => $employee,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        if (! $employee || ! $employee->is_active) {
            abort(403, 'Profil karyawan aktif diperlukan untuk mengajukan cuti.');
        }

        $validated = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ], [
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'reason.required' => 'Alasan pengajuan wajib diisi.',
        ]);

        $leaveType = LeaveType::findOrFail($validated['leave_type_id']);

        $this->leaveService->submit(
            $employee,
            $leaveType,
            $validated['start_date'],
            $validated['end_date'],
            $validated['reason'],
            $request->file('document')
        );

        return redirect()->route('leave.index')->with('status', 'Pengajuan cuti berhasil dikirim.');
    }

    public function supervisorApprove(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('supervisorAction', $leaveRequest);

        $validated = $request->validate(['notes' => ['nullable', 'string', 'max:500']]);
        $this->leaveService->supervisorApprove($leaveRequest, $request->user(), $validated['notes'] ?? null);

        return back()->with('status', 'Pengajuan cuti disetujui supervisor dan diteruskan ke HR.');
    }

    public function supervisorReject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('supervisorAction', $leaveRequest);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $this->leaveService->supervisorReject($leaveRequest, $request->user(), $validated['rejection_reason']);

        return back()->with('status', 'Pengajuan cuti ditolak oleh supervisor.');
    }

    public function hrApprove(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('hrAction', $leaveRequest);

        $validated = $request->validate(['notes' => ['nullable', 'string', 'max:500']]);
        $this->leaveService->hrApprove($leaveRequest, $request->user(), $validated['notes'] ?? null);

        return back()->with('status', 'Pengajuan cuti disetujui final oleh HR dan saldo cuti diperbarui.');
    }

    public function hrReject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('hrAction', $leaveRequest);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $this->leaveService->hrReject($leaveRequest, $request->user(), $validated['rejection_reason']);

        return back()->with('status', 'Pengajuan cuti ditolak oleh HR.');
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('cancel', $leaveRequest);

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->leaveService->cancel($leaveRequest, $request->user(), $validated['cancellation_reason']);

        return back()->with('status', 'Pengajuan cuti berhasil dibatalkan.');
    }

    public function downloadDocument(LeaveRequest $leaveRequest): Response|BinaryFileResponse
    {
        Gate::authorize('view', $leaveRequest);

        if (! $leaveRequest->document_path) {
            abort(404, 'Dokumen pendukung tidak ditemukan.');
        }

        if (str_starts_with($leaveRequest->document_path, 'data:')) {
            if (! preg_match('/^data:([^;]+);base64,(.+)$/s', $leaveRequest->document_path, $matches)) {
                abort(404, 'Format dokumen pendukung tidak valid.');
            }

            $mime = $matches[1];
            $binary = base64_decode($matches[2], true);

            if ($binary === false) {
                abort(404, 'Dokumen pendukung rusak.');
            }

            return response($binary, 200, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline',
            ]);
        }

        if (! Storage::disk('local')->exists($leaveRequest->document_path)) {
            abort(404, 'Dokumen pendukung tidak ditemukan.');
        }

        return response()->file(Storage::disk('local')->path($leaveRequest->document_path));
    }
}
