<?php

namespace App\Http\Controllers;

use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\SystemSetting;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __construct(private PayrollService $payrollService)
    {
    }

    public function index(): View
    {
        $periods = PayrollPeriod::query()
            ->withCount('records')
            ->withSum('records', 'net_salary')
            ->orderByDesc('start_date')
            ->paginate(15);

        return view('payroll.periods', [
            'periods' => $periods,
            'defaultOvertimeRate' => SystemSetting::getValue('default_overtime_hourly_rate', 25000),
            'defaultAbsenceDeduction' => SystemSetting::getValue('default_absence_daily_deduction', 100000),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:payroll_periods,code'],
            'name' => ['required', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'pay_date' => ['nullable', 'date', 'after_or_equal:end_date'],
            'overtime_hourly_rate' => ['required', 'numeric', 'min:0'],
            'absence_daily_deduction' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $period = PayrollPeriod::create($validated + ['status' => 'draft']);

        return redirect()->route('payroll.periods.show', $period)
            ->with('status', 'Periode payroll baru berhasil dibuat.');
    }

    public function show(PayrollPeriod $period): View
    {
        $records = $period->records()
            ->with(['items', 'adjustedByUser'])
            ->orderBy('employee_code_snapshot')
            ->paginate(20);

        $totals = $period->records()
            ->selectRaw('COUNT(*) as emp_count, COALESCE(SUM(gross_salary), 0) as total_gross, COALESCE(SUM(total_deductions), 0) as total_deductions, COALESCE(SUM(net_salary), 0) as total_net')
            ->first();

        return view('payroll.period-show', compact('period', 'records', 'totals'));
    }

    public function generate(Request $request, PayrollPeriod $period): RedirectResponse
    {
        $count = $this->payrollService->generateDraft($period, $request->user());

        return redirect()->route('payroll.periods.show', $period)
            ->with('status', "Draft payroll berhasil digenerate untuk {$count} karyawan aktif.");
    }

    public function adjustRecord(Request $request, PayrollRecord $record): RedirectResponse
    {
        $validated = $request->validate([
            'other_income' => ['required', 'numeric', 'min:0'],
            'other_deduction' => ['required', 'numeric', 'min:0'],
            'adjustment_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'adjustment_reason.required' => 'Alasan penyesuaian payroll wajib diisi.',
        ]);

        $this->payrollService->adjustRecord(
            $record,
            (float) $validated['other_income'],
            (float) $validated['other_deduction'],
            $validated['adjustment_reason'],
            $request->user()
        );

        return back()->with('status', "Penyesuaian payroll untuk {$record->employee_name_snapshot} disimpan.");
    }

    public function publish(Request $request, PayrollPeriod $period): RedirectResponse
    {
        $this->payrollService->publish($period, $request->user());

        return redirect()->route('payroll.periods.show', $period)
            ->with('status', 'Payroll berhasil dipublikasikan dan dikunci.');
    }

    public function myPayslips(Request $request): View
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            abort(403, 'Akun Anda tidak terhubung dengan data karyawan.');
        }

        $payslips = PayrollRecord::query()
            ->with('period')
            ->where('employee_id', $employee->id)
            ->whereHas('period', fn ($q) => $q->where('status', 'published'))
            ->orderByDesc('id')
            ->paginate(12);

        return view('payroll.my-payslips', compact('employee', 'payslips'));
    }

    public function showPayslip(PayrollRecord $record): View
    {
        Gate::authorize('view', $record);

        $record->load(['period', 'items', 'employee']);

        return view('payroll.payslip-show', compact('record'));
    }
}
