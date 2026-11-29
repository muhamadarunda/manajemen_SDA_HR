<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeShiftSchedule;
use App\Models\WorkLocation;
use Illuminate\Validation\ValidationException;

class GeofencingService
{
    public const EARTH_RADIUS_METERS = 6371000.0;

    public function haversineDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return self::EARTH_RADIUS_METERS * $angle;
    }

    /**
     * Authoritative server-side GPS & geofence validation.
     *
     * @return array{
     *     work_location: WorkLocation,
     *     latitude: float,
     *     longitude: float,
     *     accuracy: float,
     *     distance_meters: float,
     *     verified: bool
     * }
     */
    public function validateLocation(
        Employee $employee,
        ?EmployeeShiftSchedule $schedule,
        mixed $rawLatitude,
        mixed $rawLongitude,
        mixed $rawAccuracy
    ): array {
        $location = $schedule?->workLocation ?? $employee->workLocation;

        if (! $location) {
            throw ValidationException::withMessages([
                'gps' => 'Lokasi kerja belum ditetapkan untuk karyawan atau jadwal ini.',
            ]);
        }

        if (! $location->is_active) {
            throw ValidationException::withMessages([
                'gps' => 'Lokasi kerja saat ini berstatus nonaktif.',
            ]);
        }

        if (! $location->is_configured || $location->latitude === null || $location->longitude === null) {
            throw ValidationException::withMessages([
                'gps' => 'Lokasi kerja belum dikonfigurasi koordinat GPS-nya oleh HR.',
            ]);
        }

        $assignedIds = array_filter([$employee->work_location_id, $schedule?->work_location_id]);
        if (! in_array($location->id, $assignedIds, true)) {
            throw ValidationException::withMessages([
                'gps' => 'Karyawan tidak terdaftar pada lokasi kerja tersebut.',
            ]);
        }

        if (! is_numeric($rawLatitude) || ! is_numeric($rawLongitude) || ! is_numeric($rawAccuracy)) {
            throw ValidationException::withMessages([
                'gps' => 'Koordinat GPS atau nilai akurasi tidak valid.',
            ]);
        }

        $latitude = (float) $rawLatitude;
        $longitude = (float) $rawLongitude;
        $accuracy = (float) $rawAccuracy;

        if (! is_finite($latitude) || $latitude < -90.0 || $latitude > 90.0) {
            throw ValidationException::withMessages([
                'gps' => 'Nilai latitude GPS berada di luar rentang valid (-90 hingga 90).',
            ]);
        }

        if (! is_finite($longitude) || $longitude < -180.0 || $longitude > 180.0) {
            throw ValidationException::withMessages([
                'gps' => 'Nilai longitude GPS berada di luar rentang valid (-180 hingga 180).',
            ]);
        }

        if (! is_finite($accuracy) || $accuracy < 0.0) {
            throw ValidationException::withMessages([
                'gps' => 'Nilai akurasi GPS tidak valid.',
            ]);
        }

        if ($accuracy > $location->max_gps_accuracy_meters) {
            $accRounded = round($accuracy);
            throw ValidationException::withMessages([
                'gps' => "Akurasi GPS terlalu rendah ({$accRounded} m). Batas maksimal adalah {$location->max_gps_accuracy_meters} m.",
            ]);
        }

        $distance = $this->haversineDistanceMeters(
            $location->latitude,
            $location->longitude,
            $latitude,
            $longitude
        );

        if ($distance > $location->geofence_radius_meters) {
            $distRounded = round($distance);
            throw ValidationException::withMessages([
                'gps' => "Lokasi berada di luar area perusahaan ({$distRounded} m dari titik pusat, batas radius {$location->geofence_radius_meters} m).",
            ]);
        }

        return [
            'work_location' => $location,
            'latitude' => round($latitude, 7),
            'longitude' => round($longitude, 7),
            'accuracy' => round($accuracy, 2),
            'distance_meters' => round($distance, 2),
            'verified' => true,
        ];
    }
}
