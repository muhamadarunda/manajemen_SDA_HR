<?php

namespace Tests\Feature;

use App\Services\AttendanceService;
use App\Services\FaceRecognitionService;
use App\Services\ShiftSchedulingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\CreatesHrisFixtures;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase, CreatesHrisFixtures;

    public function test_full_attendance_lifecycle_and_validations(): void
    {
        $org = $this->seedCoreOrganization(true);
        [$hrManager] = $this->makeUserWithEmployee('hr_manager', $org, null, 'HRM');
        [, $emp] = $this->makeUserWithEmployee('employee', $org, null, 'A01');

        $faceService = app(FaceRecognitionService::class);
        $shiftService = app(ShiftSchedulingService::class);
        $attService = app(AttendanceService::class);

        $desc = $this->deterministicDescriptor(0.2);
        $faceService->enroll($emp, [$desc, $desc, $desc], true);
        $emp->refresh();

        $morning = $shiftService->createShift([
            'code' => 'MORN',
            'name' => 'Morning',
            'start_time' => '07:00',
            'end_time' => '15:00',
            'grace_period_minutes' => 15,
            'early_check_in_minutes' => 60,
        ]);

        $workDate = '2026-11-15';
        $shiftService->assignSchedule($emp, $morning, $workDate, $org['location']->id, null, $hrManager);

        // Check-out without check-in rejected
        $chOutFail = $faceService->issueChallenge($emp, 'check_out');
        try {
            $attService->checkOut($emp, $chOutFail['token'], $desc, -6.2000000, 106.8166667, 15, Carbon::parse('2026-11-15 15:05:00'));
            $this->fail('Expected check-out without check-in to fail.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attendance', $e->errors());
        }

        // Failed face verification rejected
        $chFaceFail = $faceService->issueChallenge($emp, 'check_in');
        try {
            $attService->checkIn($emp, $chFaceFail['token'], $this->deterministicDescriptor(0.9), -6.2000000, 106.8166667, 15, Carbon::parse('2026-11-15 06:55:00'));
            $this->fail('Expected failed face verification to fail.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('face_descriptor', $e->errors());
        }

        // Failed GPS rejected
        $chGpsFail = $faceService->issueChallenge($emp, 'check_in');
        try {
            $attService->checkIn($emp, $chGpsFail['token'], $desc, -6.2500000, 106.8166667, 15, Carbon::parse('2026-11-15 06:55:00'));
            $this->fail('Expected failed GPS to fail.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gps', $e->errors());
        }

        // Successful late check-in (07:25 > 07:15 grace)
        $chIn = $faceService->issueChallenge($emp, 'check_in');
        $att = $attService->checkIn($emp, $chIn['token'], $desc, -6.2000000, 106.8166667, 15, Carbon::parse('2026-11-15 07:25:00'));
        $this->assertEquals('late', $att->status);
        $this->assertEquals(25, $att->late_minutes);
        $this->assertNull($att->check_out_at);

        // Duplicate check-in rejected
        $chDup = $faceService->issueChallenge($emp, 'check_in');
        try {
            $attService->checkIn($emp, $chDup['token'], $desc, -6.2000000, 106.8166667, 15, Carbon::parse('2026-11-15 07:30:00'));
            $this->fail('Expected duplicate check-in to fail.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attendance', $e->errors());
        }

        // Successful check-out
        $chOut = $faceService->issueChallenge($emp, 'check_out');
        $att = $attService->checkOut($emp, $chOut['token'], $desc, -6.2000000, 106.8166667, 15, Carbon::parse('2026-11-15 15:05:00'));
        $this->assertNotNull($att->check_out_at);
        $this->assertEquals(460, $att->work_duration_minutes);

        // Duplicate check-out rejected
        $chOutDup = $faceService->issueChallenge($emp, 'check_out');
        try {
            $attService->checkOut($emp, $chOutDup['token'], $desc, -6.2000000, 106.8166667, 15, Carbon::parse('2026-11-15 15:10:00'));
            $this->fail('Expected duplicate check-out to fail.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('attendance', $e->errors());
        }

        // HR correction preserves original in attendance_adjustments
        $corrected = $attService->correctAttendance($att, [
            'check_in_at' => '2026-11-15 07:00:00',
            'check_out_at' => '2026-11-15 15:05:00',
            'status' => 'present',
            'reason' => 'Validated supervisor report of gate scanner delay',
        ], $hrManager);

        $this->assertEquals('present', $corrected->status);
        $this->assertTrue($corrected->is_manually_adjusted);
        $this->assertDatabaseHas('attendance_adjustments', [
            'attendance_id' => $att->id,
            'original_status' => 'late',
            'new_status' => 'present',
        ]);
    }

    public function test_cross_midnight_night_shift_check_in_and_check_out(): void
    {
        $org = $this->seedCoreOrganization(true);
        [$hrManager] = $this->makeUserWithEmployee('hr_manager', $org, null, 'HRM');
        [, $emp] = $this->makeUserWithEmployee('employee', $org, null, 'N01');

        $faceService = app(FaceRecognitionService::class);
        $shiftService = app(ShiftSchedulingService::class);
        $attService = app(AttendanceService::class);

        $desc = $this->deterministicDescriptor(0.3);
        $faceService->enroll($emp, [$desc, $desc, $desc], true);
        $emp->refresh();

        $night = $shiftService->createShift([
            'code' => 'NIGHT',
            'name' => 'Night',
            'start_time' => '23:00',
            'end_time' => '07:00',
            'grace_period_minutes' => 15,
            'early_check_in_minutes' => 60,
        ]);

        $shiftService->assignSchedule($emp, $night, '2026-11-20', $org['location']->id, null, $hrManager);

        // Check in at 22:50 on Nov 20
        $chIn = $faceService->issueChallenge($emp, 'check_in');
        $att = $attService->checkIn($emp, $chIn['token'], $desc, -6.2000000, 106.8166667, 15, Carbon::parse('2026-11-20 22:50:00'));
        $this->assertEquals('present', $att->status);
        $this->assertEquals('2026-11-20', $att->work_date->toDateString());

        // Check out at 07:05 on Nov 21
        $chOut = $faceService->issueChallenge($emp, 'check_out');
        $att = $attService->checkOut($emp, $chOut['token'], $desc, -6.2000000, 106.8166667, 15, Carbon::parse('2026-11-21 07:05:00'));
        $this->assertEquals(495, $att->work_duration_minutes);
    }
}
