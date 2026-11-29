<?php

namespace App\Http\Controllers;

use App\Models\CompanyHoliday;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyHolidayController extends Controller
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function index(): View
    {
        $holidays = CompanyHoliday::query()->orderByDesc('holiday_date')->paginate(15);

        return view('organization.holidays', compact('holidays'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', 'unique:company_holidays,holiday_date'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_national' => ['nullable', 'boolean'],
        ]);

        $holiday = CompanyHoliday::create([
            'holiday_date' => $validated['holiday_date'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_national' => $request->boolean('is_national', true),
        ]);

        $this->auditLog->log('holiday_created', 'CompanyHoliday', $holiday->id, "Added holiday {$holiday->holiday_date->toDateString()} ({$holiday->name}).");

        return redirect()->route('holidays.index')->with('status', 'Hari libur perusahaan berhasil ditambahkan.');
    }

    public function destroy(CompanyHoliday $holiday): RedirectResponse
    {
        $desc = "{$holiday->holiday_date->toDateString()} ({$holiday->name})";
        $id = $holiday->id;
        $holiday->delete();

        $this->auditLog->log('holiday_deleted', 'CompanyHoliday', $id, "Removed holiday {$desc}.");

        return redirect()->route('holidays.index')->with('status', 'Hari libur perusahaan berhasil dihapus.');
    }
}
