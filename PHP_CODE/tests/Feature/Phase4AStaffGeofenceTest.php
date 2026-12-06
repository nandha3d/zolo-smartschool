<?php

namespace Tests\Feature;

use App\Models\StaffAttendance\StaffAttendanceZone;
use App\Services\StaffAttendance\GeofenceEvaluationService;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class Phase4AStaffGeofenceTest extends TestCase
{
    public function test_circle_geofence_evaluation_accepts_inside_and_flags_soft_buffer_and_outside(): void
    {
        $service = app(GeofenceEvaluationService::class);
        $zone = new StaffAttendanceZone([
            'id' => 1,
            'shape' => 'circle',
            'latitude' => 13.0827000,
            'longitude' => 80.2707000,
            'radius_meters' => 100,
            'max_accuracy_meters' => 65,
            'soft_buffer_meters' => 50,
        ]);

        // ~15m away -> inside
        $inside = $service->evaluateZone($zone, 13.0828000, 80.2707000, 15);
        $this->assertTrue($inside['inside']);
        $this->assertEmpty($inside['flags']);

        // ~135m away with 10m accuracy -> effective 125m -> soft buffer (100 < 125 <= 150)
        $buffer = $service->evaluateZone($zone, 13.0839100, 80.2707000, 10);
        $this->assertFalse($buffer['inside']);
        $this->assertTrue($buffer['in_soft_buffer']);
        $this->assertContains('OUTSIDE_SOFT_BUFFER', $buffer['flags']);

        // ~500m away -> outside
        $outside = $service->evaluateZone($zone, 13.0872000, 80.2707000, 10);
        $this->assertFalse($outside['inside']);
        $this->assertFalse($outside['in_soft_buffer']);
        $this->assertContains('OUTSIDE_ZONE', $outside['flags']);
    }

    public function test_polygon_geofence_and_rotating_signed_qr_verification(): void
    {
        $service = app(GeofenceEvaluationService::class);
        $zone = new StaffAttendanceZone([
            'shape' => 'polygon',
            'polygon_geojson' => [
                [13.0800, 80.2700],
                [13.0800, 80.2750],
                [13.0850, 80.2750],
                [13.0850, 80.2700],
            ],
            'max_accuracy_meters' => 65,
            'qr_secret_encrypted' => Crypt::encryptString('test-campus-secret-key'),
            'qr_rotation_seconds' => 30,
        ]);
        $zone->id = 42;

        $inPoly = $service->evaluateZone($zone, 13.0825, 80.2725, 20);
        $this->assertTrue($inPoly['inside']);

        $outPoly = $service->evaluateZone($zone, 13.0900, 80.2725, 20);
        $this->assertFalse($outPoly['inside']);

        $now = 1764840000;
        $token = $service->generateQrToken($zone, $now);
        $this->assertTrue($service->verifyQrToken($zone, $token, $now));
        $this->assertTrue($service->verifyQrToken($zone, $token, $now + 25));
        $this->assertFalse($service->verifyQrToken($zone, $token, $now + 120));
    }
}
