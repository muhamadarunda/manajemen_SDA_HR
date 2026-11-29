<?php

namespace Tests\Feature;

use App\Models\AttendanceVerificationChallenge;
use App\Models\SystemSetting;
use App\Services\FaceRecognitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\CreatesHrisFixtures;
use Tests\TestCase;

class FaceRecognitionBackendTest extends TestCase
{
    use RefreshDatabase, CreatesHrisFixtures;

    public function test_descriptor_validation_rejects_invalid_length_non_numeric_and_non_finite(): void
    {
        $service = app(FaceRecognitionService::class);

        $valid = $service->validateDescriptor($this->deterministicDescriptor(0.25));
        $this->assertCount(128, $valid);

        try {
            $service->validateDescriptor([0.1, 0.2]);
            $this->fail('Expected ValidationException for short descriptor.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('descriptor', $e->errors());
        }

        try {
            $bad = array_fill(0, 127, 0.1);
            $bad[] = 'abc';
            $service->validateDescriptor($bad);
            $this->fail('Expected ValidationException for non-numeric descriptor.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('descriptor', $e->errors());
        }

        try {
            $inf = array_fill(0, 127, 0.1);
            $inf[] = INF;
            $service->validateDescriptor($inf);
            $this->fail('Expected ValidationException for INF descriptor.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('descriptor', $e->errors());
        }
    }

    public function test_enrollment_verification_mismatch_revoked_and_model_version_mismatch(): void
    {
        $org = $this->seedCoreOrganization();
        [$hrManager] = $this->makeUserWithEmployee('hr_manager', $org, null, 'HRM');
        [, $emp] = $this->makeUserWithEmployee('employee', $org, null, 'E01');

        $service = app(FaceRecognitionService::class);

        // Missing enrollment
        try {
            $service->verifyDescriptor($emp, $this->deterministicDescriptor(0.1));
            $this->fail('Expected failure when enrollment missing.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('face_descriptor', $e->errors());
        }

        // Enroll 3 deterministic templates around 0.10
        $profile = $service->enroll($emp, [
            $this->deterministicDescriptor(0.10),
            $this->deterministicDescriptor(0.11),
            $this->deterministicDescriptor(0.12),
        ], true);

        $emp->refresh();

        // Matching descriptor (distance = sqrt(128 * 0.01^2) ~= 0.113 <= 0.60)
        $ok = $service->verifyDescriptor($emp, $this->deterministicDescriptor(0.10));
        $this->assertTrue($ok['verified']);
        $this->assertLessThanOrEqual(0.60, $ok['distance']);

        // Mismatch descriptor (distance = sqrt(128 * 0.4^2) ~= 4.52 > 0.60)
        $mismatch = $service->verifyDescriptor($emp, $this->deterministicDescriptor(0.51));
        $this->assertFalse($mismatch['verified']);

        // Model version mismatch marks needs_reregistration
        SystemSetting::setValue('face_model_version', 'vladmandic-faceapi-2.0.0', 'biometric');
        try {
            $service->verifyDescriptor($emp, $this->deterministicDescriptor(0.10));
            $this->fail('Expected model version mismatch error.');
        } catch (ValidationException $e) {
            $this->assertEquals('needs_reregistration', $profile->fresh()->status);
        }

        // Revoked enrollment rejected
        SystemSetting::setValue('face_model_version', 'vladmandic-faceapi-1.7.15-tiny320', 'biometric');
        $service->enroll($emp->fresh(), [
            $this->deterministicDescriptor(0.10),
            $this->deterministicDescriptor(0.10),
            $this->deterministicDescriptor(0.10),
        ], true);
        $service->revoke($emp->faceProfile()->first(), 'Testing revocation', $hrManager);

        $this->expectException(ValidationException::class);
        $service->verifyDescriptor($emp->fresh(), $this->deterministicDescriptor(0.10));
    }

    public function test_challenge_lifecycle_expiry_replay_and_binding(): void
    {
        $org = $this->seedCoreOrganization();
        [, $emp1] = $this->makeUserWithEmployee('employee', $org, null, 'C01');
        [, $emp2] = $this->makeUserWithEmployee('employee', $org, null, 'C02');

        $service = app(FaceRecognitionService::class);
        $ch = $service->issueChallenge($emp1, 'check_in', '127.0.0.1');

        // Wrong employee rejected
        try {
            $service->consumeChallenge($emp2, 'check_in', $ch['token']);
            $this->fail('Expected wrong employee rejection.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('challenge_token', $e->errors());
        }

        // Wrong action rejected
        try {
            $service->consumeChallenge($emp1, 'check_out', $ch['token']);
            $this->fail('Expected wrong action rejection.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('challenge_token', $e->errors());
        }

        // Valid consumption succeeds once
        $service->consumeChallenge($emp1, 'check_in', $ch['token']);

        // Replay rejected
        try {
            $service->consumeChallenge($emp1, 'check_in', $ch['token']);
            $this->fail('Expected replay rejection.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('challenge_token', $e->errors());
        }

        // Expired challenge rejected
        $ch2 = $service->issueChallenge($emp1, 'check_in', '127.0.0.1');
        AttendanceVerificationChallenge::where('token_hash', hash('sha256', $ch2['token']))
            ->update(['expires_at' => now()->subMinute()]);

        $this->expectException(ValidationException::class);
        $service->consumeChallenge($emp1, 'check_in', $ch2['token']);
    }
}
