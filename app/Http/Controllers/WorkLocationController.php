<?php

namespace App\Http\Controllers;

use App\Models\WorkLocation;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkLocationController extends Controller
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function index(): View
    {
        $locations = WorkLocation::query()->withCount('employees')->orderBy('code')->paginate(15);

        return view('organization.work-locations', compact('locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:work_locations,code'],
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'geofence_radius_meters' => ['required', 'integer', 'min:20', 'max:5000'],
            'max_gps_accuracy_meters' => ['required', 'integer', 'min:10', 'max:1000'],
        ]);

        $configured = isset($validated['latitude'], $validated['longitude'])
            && $validated['latitude'] !== ''
            && $validated['longitude'] !== '';

        $location = WorkLocation::create($validated + [
            'is_configured' => $configured,
            'is_active' => true,
        ]);

        $this->auditLog->log(
            'work_location_created',
            'WorkLocation',
            $location->id,
            "Created work location {$location->code} ({$location->name}), configured=".($configured ? 'yes' : 'no').'.'
        );

        return redirect()->route('work-locations.index')->with('status', 'Lokasi kerja berhasil ditambahkan.');
    }

    public function edit(WorkLocation $workLocation): View
    {
        return view('organization.work-location-edit', compact('workLocation'));
    }

    public function update(Request $request, WorkLocation $workLocation): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('work_locations', 'code')->ignore($workLocation->id)],
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'geofence_radius_meters' => ['required', 'integer', 'min:20', 'max:5000'],
            'max_gps_accuracy_meters' => ['required', 'integer', 'min:10', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $configured = isset($validated['latitude'], $validated['longitude'])
            && $validated['latitude'] !== null
            && $validated['longitude'] !== null;

        $workLocation->update([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'geofence_radius_meters' => $validated['geofence_radius_meters'],
            'max_gps_accuracy_meters' => $validated['max_gps_accuracy_meters'],
            'is_configured' => $configured,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->log(
            'work_location_updated',
            'WorkLocation',
            $workLocation->id,
            "Updated work location {$workLocation->code} ({$workLocation->name}), radius={$workLocation->geofence_radius_meters}m, max_acc={$workLocation->max_gps_accuracy_meters}m, configured=".($configured ? 'yes' : 'no').'.'
        );

        return redirect()->route('work-locations.index')->with('status', 'Konfigurasi lokasi kerja berhasil disimpan.');
    }
}
