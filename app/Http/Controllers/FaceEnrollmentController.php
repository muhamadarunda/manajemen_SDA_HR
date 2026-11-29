<?php

namespace App\Http\Controllers;

use App\Models\EmployeeFaceProfile;
use App\Services\FaceRecognitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FaceEnrollmentController extends Controller
{
    public function __construct(private FaceRecognitionService $faceService)
    {
    }

    public function show(Request $request): View
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            abort(403, 'Akun Anda tidak terhubung dengan data karyawan.');
        }

        $employee->load('faceProfile');

        return view('face.enrollment', [
            'employee' => $employee,
            'faceProfile' => $employee->faceProfile,
            'modelVersion' => $this->faceService->activeModelVersion(),
            'consentVersion' => $this->faceService->activeConsentVersion(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;
        if (! $employee || ! $employee->is_active) {
            return response()->json([
                'message' => 'Profil karyawan aktif tidak ditemukan untuk akun ini.',
            ], 403);
        }

        $validated = $request->validate([
            'consent_accepted' => ['required', 'accepted'],
            'descriptors' => ['required', 'array', 'size:3'],
        ], [
            'consent_accepted.accepted' => 'Persetujuan pemrosesan biometrik wajib dicentang.',
            'descriptors.required' => 'Tiga sampel wajah wajib diambil.',
            'descriptors.size' => 'Diperlukan tepat 3 sampel descriptor wajah.',
        ]);

        $profile = $this->faceService->enroll(
            $employee,
            $validated['descriptors'],
            true,
            $request->user()
        );

        return response()->json([
            'message' => 'Registrasi wajah berhasil disimpan dan dienkripsi.',
            'status' => $profile->status,
            'enrolled_at' => $profile->enrolled_at->format('d M Y H:i'),
            'model_version' => $profile->model_version,
        ]);
    }

    public function biometricsIndex(Request $request): View
    {
        Gate::authorize('viewAny', EmployeeFaceProfile::class);

        $profiles = EmployeeFaceProfile::query()
            ->with(['employee.department', 'employee.position', 'revokedByUser'])
            ->latest('enrolled_at')
            ->paginate(20);

        return view('face.biometrics-index', [
            'profiles' => $profiles,
            'activeModelVersion' => $this->faceService->activeModelVersion(),
        ]);
    }

    public function revoke(Request $request, EmployeeFaceProfile $faceProfile): RedirectResponse
    {
        Gate::authorize('revoke', $faceProfile);

        $validated = $request->validate([
            'revocation_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'revocation_reason.required' => 'Alasan pencabutan profil biometrik wajib diisi.',
        ]);

        $this->faceService->revoke($faceProfile, $validated['revocation_reason'], $request->user());

        return redirect()->route('biometrics.index')->with('status', 'Profil biometrik karyawan berhasil dicabut.');
    }
}
