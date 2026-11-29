<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    public function __construct(private AuditLogService $auditLog)
    {
    }

    public function edit(): View
    {
        $settings = SystemSetting::query()->pluck('value', 'key');

        return view('admin.settings', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:150'],
            'face_verification_threshold' => ['required', 'numeric', 'between:0.30,0.85'],
            'face_model_version' => ['required', 'string', 'max:50'],
            'face_consent_version' => ['required', 'string', 'max:30'],
            'biometric_retention_days' => ['required', 'integer', 'min:30', 'max:3650'],
            'default_geofence_radius' => ['required', 'integer', 'min:20', 'max:5000'],
            'default_max_gps_accuracy' => ['required', 'integer', 'min:10', 'max:1000'],
            'default_overtime_hourly_rate' => ['required', 'numeric', 'min:0'],
            'default_absence_daily_deduction' => ['required', 'numeric', 'min:0'],
        ]);

        $groups = [
            'company_name' => 'company',
            'face_verification_threshold' => 'biometric',
            'face_model_version' => 'biometric',
            'face_consent_version' => 'biometric',
            'biometric_retention_days' => 'biometric',
            'default_geofence_radius' => 'geofence',
            'default_max_gps_accuracy' => 'geofence',
            'default_overtime_hourly_rate' => 'payroll',
            'default_absence_daily_deduction' => 'payroll',
        ];

        $userId = $request->user()->id;

        foreach ($validated as $key => $value) {
            SystemSetting::setValue($key, $value, $groups[$key] ?? 'general', null, $userId);
        }

        $this->auditLog->log(
            'system_settings_updated',
            'SystemSetting',
            null,
            'Updated system configuration (threshold='.$validated['face_verification_threshold'].', model='.$validated['face_model_version'].').',
            $userId
        );

        return redirect()->route('settings.edit')->with('status', 'Pengaturan sistem berhasil diperbarui.');
    }
}
