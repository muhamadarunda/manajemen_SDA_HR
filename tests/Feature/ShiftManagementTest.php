<?php

namespace Tests\Feature;

use App\Services\ShiftSchedulingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\CreatesHrisFixtures;
use Tests\TestCase;

class ShiftManagementTest extends TestCase
{
    use RefreshDatabase, CreatesHrisFixtures;

    public function test_create_shift_assign_and_cross_midnight_calculation_and_overlap_prevention(): void
    {
        $org = $this->seedCoreOrganization();
        [$hrManager] = $this->makeUserWithEmployee('hr_manager', $org, null, 'HRM');
        [, $operator] = $this->makeUserWithEmployee('employee', $org, null, 'OP1');

        $service = app(ShiftSchedulingService::class);

        $nightShift = $service->createShift([
            'code' => 'NIGHT',
            'name' => 'Shift Malam',
            'start_time' => '23:00',
            'end_time' => '07:00',
            'grace_period_minutes' => 15,
            'early_check_in_minutes' => 60,
        ]);

        $this->assertTrue($nightShift->crosses_midnight);

        $schedule = $service->assignSchedule($operator, $nightShift, '2026-11-10', $org['location']->id, null, $hrManager);

        $this->assertEquals('2026-11-10', $schedule->work_date->toDateString());
        $this->assertEquals('2026-11-10 23:00:00', $schedule->starts_at->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-11-11 07:00:00', $schedule->ends_at->format('Y-m-d H:i:s'));

        // Overlapping next-day morning shift starting 06:00 on 2026-11-11 must be rejected!
        $earlyShift = $service->createShift([
            'code' => 'EARLY',
            'name' => 'Early Morning',
            'start_time' => '06:00',
            'end_time' => '14:00',
        ]);

        $this->expectException(ValidationException::class);
        $service->assignSchedule($operator, $earlyShift, '2026-11-11', $org['location']->id, null, $hrManager);
    }
}
