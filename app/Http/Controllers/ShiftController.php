<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Services\ShiftSchedulingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function __construct(private ShiftSchedulingService $schedulingService)
    {
    }

    public function index(): View
    {
        $shifts = Shift::query()->orderBy('code')->paginate(15);

        return view('shifts.index', compact('shifts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:shifts,code'],
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'break_start' => ['nullable', 'date_format:H:i'],
            'break_end' => ['nullable', 'date_format:H:i'],
            'grace_period_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'early_check_in_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'work_duration_minutes' => ['nullable', 'integer', 'min:60', 'max:1440'],
        ]);

        $this->schedulingService->createShift($validated);

        return redirect()->route('shifts.index')->with('status', 'Shift berhasil ditambahkan.');
    }

    public function update(Request $request, Shift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('shifts', 'code')->ignore($shift->id)],
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'break_start' => ['nullable', 'date_format:H:i'],
            'break_end' => ['nullable', 'date_format:H:i'],
            'grace_period_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'early_check_in_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'work_duration_minutes' => ['nullable', 'integer', 'min:60', 'max:1440'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $this->schedulingService->updateShift($shift, $validated);

        return redirect()->route('shifts.index')->with('status', 'Shift berhasil diperbarui.');
    }
}
