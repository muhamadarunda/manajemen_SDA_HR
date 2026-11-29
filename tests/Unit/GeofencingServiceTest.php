<?php

namespace Tests\Unit;

use App\Services\GeofencingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\CreatesHrisFixtures;
use Tests\TestCase;

class GeofencingServiceTest extends TestCase
{
    use RefreshDatabase, CreatesHrisFixtures;

    public function test_haversine_calculation_and_geofence_validation(): void
    {
        $org = $this->seedCoreOrganization(true);
        [, $emp] = $this->makeUserWithEmployee('employee', $org, null, 'G01');

        $service = app(GeofencingService::class);

        // ~111m north of -6.2000000
        $dist = $service->haversineDistanceMeters(-6.2000000, 106.8166667, -6.1990000, 106.8166667);
        $this->assertEqualsWithDelta(111.19, $dist, 2.0);

        // Within geofence (111m <= 150m, accuracy 20m <= 100m)
        $valid = $service->validateLocation($emp, null, -6.1990000, 106.8166667, 20);
        $this->assertTrue($valid['verified']);
        $this->assertLessThanOrEqual(150, $valid['distance_meters']);

        // Outside geofence (~555m > 150m)
        try {
            $service->validateLocation($emp, null, -6.1950000, 106.8166667, 20);
            $this->fail('Expected outside geofence rejection.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gps', $e->errors());
        }

        // Low GPS accuracy rejected (180m > 100m)
        try {
            $service->validateLocation($emp, null, -6.2000000, 106.8166667, 180);
            $this->fail('Expected low accuracy rejection.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gps', $e->errors());
        }

        // Invalid latitude & longitude rejected
        try {
            $service->validateLocation($emp, null, 95.0, 106.8166667, 15);
            $this->fail('Expected invalid latitude rejection.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gps', $e->errors());
        }

        try {
            $service->validateLocation($emp, null, -6.2, 200.0, 15);
            $this->fail('Expected invalid longitude rejection.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gps', $e->errors());
        }
    }

    public function test_unconfigured_work_location_is_rejected(): void
    {
        $org = $this->seedCoreOrganization(false);
        [, $emp] = $this->makeUserWithEmployee('employee', $org, null, 'G02');

        $service = app(GeofencingService::class);

        $this->expectException(ValidationException::class);
        $service->validateLocation($emp, null, -6.2000000, 106.8166667, 15);
    }
}
