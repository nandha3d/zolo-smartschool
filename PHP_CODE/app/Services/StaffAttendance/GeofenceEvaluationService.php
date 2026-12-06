<?php

namespace App\Services\StaffAttendance;

use App\Models\StaffAttendance\StaffAttendanceZone;
use Illuminate\Support\Facades\Crypt;

class GeofenceEvaluationService
{
    public function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2 +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }

    public function pointInPolygon(float $lat, float $lng, array $vertices): bool
    {
        $count = count($vertices);
        if ($count < 3) {
            return false;
        }

        $inside = false;
        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $xi = (float) $vertices[$i][0];
            $yi = (float) $vertices[$i][1];
            $xj = (float) $vertices[$j][0];
            $yj = (float) $vertices[$j][1];

            $intersect = (($yi > $lng) !== ($yj > $lng)) &&
                ($lat < ($xj - $xi) * ($lng - $yi) / (($yj - $yi) ?: 1e-12) + $xi);
            if ($intersect) {
                $inside = !$inside;
            }
        }

        return $inside;
    }

    public function evaluateZone(StaffAttendanceZone $zone, float $lat, float $lng, float $accuracyMeters): array
    {
        $flags = [];
        $maxAcc = (float) ($zone->max_accuracy_meters ?: 65);
        if ($accuracyMeters > $maxAcc) {
            $flags[] = 'LOW_ACCURACY';
        }

        if ($zone->shape === 'polygon' && !empty($zone->polygon_geojson)) {
            $inside = $this->pointInPolygon($lat, $lng, $zone->polygon_geojson);
            $distance = $inside ? 0.0 : $this->haversineMeters($lat, $lng, (float) $zone->polygon_geojson[0][0], (float) $zone->polygon_geojson[0][1]);
            return [
                'inside' => $inside && empty($flags),
                'in_soft_buffer' => false,
                'distance_meters' => round($distance, 2),
                'flags' => $inside ? $flags : array_merge($flags, ['OUTSIDE_ZONE']),
            ];
        }

        $rawDistance = $this->haversineMeters($lat, $lng, (float) $zone->latitude, (float) $zone->longitude);
        $effectiveDistance = max(0.0, $rawDistance - min($accuracyMeters, 25.0));
        $radius = (float) $zone->radius_meters;
        $softBuffer = (float) $zone->soft_buffer_meters;

        $inside = $effectiveDistance <= $radius;
        $inSoftBuffer = !$inside && $effectiveDistance <= ($radius + $softBuffer);

        if ($inSoftBuffer) {
            $flags[] = 'OUTSIDE_SOFT_BUFFER';
        } elseif (!$inside) {
            $flags[] = 'OUTSIDE_ZONE';
        }

        return [
            'inside' => $inside && !in_array('LOW_ACCURACY', $flags, true),
            'in_soft_buffer' => $inSoftBuffer,
            'distance_meters' => round($rawDistance, 2),
            'flags' => $flags,
        ];
    }

    public function generateQrToken(StaffAttendanceZone $zone, ?int $unixTime = null): string
    {
        $secret = $zone->qr_secret_encrypted ? Crypt::decryptString($zone->qr_secret_encrypted) : 'zolo-default-qr-secret';
        $step = max(15, (int) ($zone->qr_rotation_seconds ?: 30));
        $bucket = (int) floor(($unixTime ?? time()) / $step);
        $sig = hash_hmac('sha256', "{$zone->id}|{$bucket}", $secret);

        return base64_encode(json_encode([
            'z' => $zone->id,
            't' => $bucket,
            'sig' => $sig,
        ]));
    }

    public function verifyQrToken(StaffAttendanceZone $zone, string $token, ?int $unixTime = null): bool
    {
        $decoded = json_decode(base64_decode($token, true) ?: '', true);
        if (!is_array($decoded) || (int) ($decoded['z'] ?? 0) !== (int) $zone->id) {
            return false;
        }

        $secret = $zone->qr_secret_encrypted ? Crypt::decryptString($zone->qr_secret_encrypted) : 'zolo-default-qr-secret';
        $step = max(15, (int) ($zone->qr_rotation_seconds ?: 30));
        $currentBucket = (int) floor(($unixTime ?? time()) / $step);
        $tokenBucket = (int) ($decoded['t'] ?? -1);

        if (abs($currentBucket - $tokenBucket) > 1) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$zone->id}|{$tokenBucket}", $secret);
        return hash_equals($expected, (string) ($decoded['sig'] ?? ''));
    }
}
