<?php

namespace App\Services;

use App\Models\AttendanceVerificationChallenge;
use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class FaceRecognitionService
{
    public const EXPECTED_DESCRIPTOR_LENGTH = 128;

    public const DEFAULT_MODEL_VERSION = 'vladmandic-faceapi-1.7.15-tiny320';

    public const DEFAULT_CONSENT_VERSION = 'v1.0';

    public const DEFAULT_THRESHOLD = 0.60;

    public function __construct(
        private AuditLogService $auditLog,
        private NotificationService $notifications
    ) {
    }

    public function activeModelVersion(): string
    {
        return (string) SystemSetting::getValue('face_model_version', self::DEFAULT_MODEL_VERSION);
    }

    public function activeConsentVersion(): string
    {
        return (string) SystemSetting::getValue('face_consent_version', self::DEFAULT_CONSENT_VERSION);
    }

    public function activeThreshold(): float
    {
        return (float) SystemSetting::getValue('face_verification_threshold', self::DEFAULT_THRESHOLD);
    }

    /**
     * @return list<float>
     */
    public function validateDescriptor(mixed $descriptor, string $field = 'descriptor'): array
    {
        if (! is_array($descriptor) || count($descriptor) !== self::EXPECTED_DESCRIPTOR_LENGTH) {
            throw ValidationException::withMessages([
                $field => 'Descriptor wajah harus berupa array 128 dimensi yang valid.',
            ]);
        }

        $normalized = [];
        foreach ($descriptor as $value) {
            if (! is_int($value) && ! is_float($value) && ! (is_string($value) && is_numeric($value))) {
                throw ValidationException::withMessages([
                    $field => 'Descriptor wajah mengandung nilai non-numerik.',
                ]);
            }

            $floatVal = (float) $value;
            if (! is_finite($floatVal)) {
                throw ValidationException::withMessages([
                    $field => 'Descriptor wajah mengandung nilai tidak hingga (NaN/Infinity).',
                ]);
            }

            $normalized[] = $floatVal;
        }

        return $normalized;
    }

    /**
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    public function euclideanDistance(array $a, array $b): float
    {
        if (count($a) !== self::EXPECTED_DESCRIPTOR_LENGTH || count($b) !== self::EXPECTED_DESCRIPTOR_LENGTH) {
            throw new \InvalidArgumentException('Descriptors must contain 128 dimensions.');
        }

        $sum = 0.0;
        for ($i = 0; $i < self::EXPECTED_DESCRIPTOR_LENGTH; $i++) {
            $diff = $a[$i] - $b[$i];
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    }

    /**
     * @param  array<int, float>  $values
     */
    public function median(array $values): float
    {
        if ($values === []) {
            throw new \InvalidArgumentException('Cannot compute median of empty array.');
        }

        sort($values, SORT_NUMERIC);
        $count = count($values);
        $mid = intdiv($count, 2);

        if ($count % 2 === 0) {
            return ($values[$mid - 1] + $values[$mid]) / 2.0;
        }

        return (float) $values[$mid];
    }

    /**
     * Enroll 3 validated 128-dim face descriptors encrypted at rest.
     */
    public function enroll(
        Employee $employee,
        array $descriptors,
        bool $consentAccepted,
        ?User $actor = null
    ): EmployeeFaceProfile {
        if (! $consentAccepted) {
            throw ValidationException::withMessages([
                'consent_accepted' => 'Anda harus menyetujui pernyataan pemrosesan data biometrik terlebih dahulu.',
            ]);
        }

        if (count($descriptors) !== 3) {
            throw ValidationException::withMessages([
                'descriptors' => 'Pendaftaran wajah memerlukan tepat 3 sampel wajah yang valid.',
            ]);
        }

        $validatedTemplates = [];
        foreach ($descriptors as $idx => $descriptor) {
            $validatedTemplates[] = $this->validateDescriptor($descriptor, "descriptors.{$idx}");
        }

        $encrypted = Crypt::encryptString(json_encode($validatedTemplates, JSON_THROW_ON_ERROR));
        $now = now();
        $modelVersion = $this->activeModelVersion();
        $consentVersion = $this->activeConsentVersion();
        $actorId = $actor?->id ?? Auth::id();

        $profile = DB::transaction(function () use ($employee, $encrypted, $modelVersion, $consentVersion, $now, $actorId) {
            return EmployeeFaceProfile::updateOrCreate(
                ['employee_id' => $employee->id],
                [
                    'encrypted_templates' => $encrypted,
                    'template_count' => 3,
                    'model_version' => $modelVersion,
                    'status' => 'active',
                    'consent_version' => $consentVersion,
                    'consent_accepted_at' => $now,
                    'enrolled_at' => $now,
                    'enrolled_by' => $actorId,
                    'revoked_at' => null,
                    'revoked_by' => null,
                    'revocation_reason' => null,
                ]
            );
        });

        $this->auditLog->log(
            'face_enrolled',
            'EmployeeFaceProfile',
            $profile->id,
            "Employee {$employee->employee_code} enrolled 3 face templates (model={$modelVersion}, consent={$consentVersion}).",
            $actorId
        );

        if ($employee->user_id) {
            $this->notifications->notifyUser(
                $employee->user_id,
                'face_enrollment',
                'Profil Wajah Aktif',
                'Pendaftaran wajah Anda berhasil disimpan dan berstatus Aktif untuk absensi.',
                route('face.enrollment')
            );
        }

        return $profile;
    }

    /**
     * Generate a short-lived one-time verification challenge bound to employee & action.
     *
     * @return array{token: string, expires_at: string}
     */
    public function issueChallenge(Employee $employee, string $action, ?string $ipAddress = null): array
    {
        if (! in_array($action, ['check_in', 'check_out'], true)) {
            throw ValidationException::withMessages([
                'action' => 'Tipe aksi verifikasi tidak valid.',
            ]);
        }

        $plaintext = bin2hex(random_bytes(32));
        $expiresAt = now()->addMinutes(2);

        AttendanceVerificationChallenge::create([
            'employee_id' => $employee->id,
            'action' => $action,
            'token_hash' => hash('sha256', $plaintext),
            'expires_at' => $expiresAt,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);

        return [
            'token' => $plaintext,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    public function consumeChallenge(Employee $employee, string $action, string $plaintextToken): AttendanceVerificationChallenge
    {
        if ($plaintextToken === '') {
            throw ValidationException::withMessages([
                'challenge_token' => 'Token tantangan verifikasi tidak ditemukan.',
            ]);
        }

        $hash = hash('sha256', $plaintextToken);

        return DB::transaction(function () use ($employee, $action, $hash) {
            $challenge = AttendanceVerificationChallenge::query()
                ->where('token_hash', $hash)
                ->lockForUpdate()
                ->first();

            if (! $challenge) {
                throw ValidationException::withMessages([
                    'challenge_token' => 'Tantangan verifikasi tidak valid.',
                ]);
            }

            if ($challenge->employee_id !== $employee->id || $challenge->action !== $action) {
                throw ValidationException::withMessages([
                    'challenge_token' => 'Tantangan verifikasi tidak sesuai dengan karyawan atau aksi yang diminta.',
                ]);
            }

            if ($challenge->consumed_at !== null) {
                throw ValidationException::withMessages([
                    'challenge_token' => 'Tantangan verifikasi sudah pernah digunakan (replay ditolak).',
                ]);
            }

            if ($challenge->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'challenge_token' => 'Tantangan verifikasi telah kedaluwarsa. Silakan ulangi proses absensi.',
                ]);
            }

            $challenge->update(['consumed_at' => now()]);

            return $challenge;
        });
    }

    /**
     * Authoritative server-side 1:1 face verification against encrypted templates.
     * Never trusts client verification booleans or client distances.
     *
     * @return array{verified: bool, distance: float, threshold: float, model_version: string}
     */
    public function verifyDescriptor(Employee $employee, mixed $rawDescriptor): array
    {
        $rateKey = 'face-verify:'.$employee->id;
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $seconds = RateLimiter::availableIn($rateKey);
            throw ValidationException::withMessages([
                'face_descriptor' => "Terlalu banyak percobaan verifikasi wajah gagal. Coba lagi dalam {$seconds} detik atau hubungi HR untuk koreksi absensi.",
            ]);
        }

        $liveDescriptor = $this->validateDescriptor($rawDescriptor, 'face_descriptor');

        $profile = $employee->faceProfile;
        if (! $profile) {
            throw ValidationException::withMessages([
                'face_descriptor' => 'Anda belum mendaftarkan profil wajah. Silakan lakukan Registrasi Wajah terlebih dahulu.',
            ]);
        }

        if ($profile->status !== 'active') {
            $msg = match ($profile->status) {
                'revoked' => 'Profil wajah Anda telah dicabut. Hubungi HR atau lakukan registrasi ulang.',
                'needs_reregistration' => 'Model pengenalan wajah telah diperbarui. Silakan lakukan registrasi ulang wajah Anda.',
                default => 'Profil wajah tidak aktif.',
            };
            throw ValidationException::withMessages(['face_descriptor' => $msg]);
        }

        $activeModel = $this->activeModelVersion();
        if ($profile->model_version !== $activeModel) {
            $profile->update(['status' => 'needs_reregistration']);
            throw ValidationException::withMessages([
                'face_descriptor' => 'Versi model biometrik profil Anda tidak cocok dengan model aktif sistem. Silakan registrasi ulang wajah.',
            ]);
        }

        $decryptedJson = Crypt::decryptString($profile->encrypted_templates);
        $templates = json_decode($decryptedJson, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($templates) || count($templates) === 0) {
            throw ValidationException::withMessages([
                'face_descriptor' => 'Template biometrik tersimpan tidak valid. Hubungi HR.',
            ]);
        }

        $distances = [];
        foreach ($templates as $template) {
            $distances[] = $this->euclideanDistance($liveDescriptor, $template);
        }

        $medianDistance = $this->median($distances);
        $threshold = $this->activeThreshold();
        $verified = $medianDistance <= $threshold;

        if (! $verified) {
            RateLimiter::hit($rateKey, 600);
        } else {
            RateLimiter::clear($rateKey);
        }

        return [
            'verified' => $verified,
            'distance' => round($medianDistance, 6),
            'threshold' => $threshold,
            'model_version' => $activeModel,
        ];
    }

    public function revoke(EmployeeFaceProfile $profile, string $reason, User $actor): EmployeeFaceProfile
    {
        $profile->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revoked_by' => $actor->id,
            'revocation_reason' => $reason,
        ]);

        $employee = $profile->employee;

        $this->auditLog->log(
            'face_profile_revoked',
            'EmployeeFaceProfile',
            $profile->id,
            "Revoked face profile for {$employee?->employee_code}: {$reason}",
            $actor->id
        );

        if ($employee?->user_id) {
            $this->notifications->notifyUser(
                $employee->user_id,
                'face_enrollment',
                'Profil Wajah Dicabut',
                "Profil wajah Anda dinonaktifkan oleh HR. Alasan: {$reason}",
                route('face.enrollment')
            );
        }

        return $profile->fresh();
    }
}
