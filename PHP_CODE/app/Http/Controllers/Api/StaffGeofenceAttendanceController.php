<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SessionYear;
use App\Models\StaffAttendance;
use App\Models\StaffAttendance\StaffAttendancePunch;
use App\Models\StaffAttendance\StaffAttendanceRegularization;
use App\Models\StaffAttendance\StaffAttendanceShift;
use App\Models\StaffAttendance\StaffAttendanceZone;
use App\Models\StaffAttendance\StaffRegisteredDevice;
use App\Services\StaffAttendance\GeofenceEvaluationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StaffGeofenceAttendanceController extends Controller
{
    public function __construct(private readonly GeofenceEvaluationService $geofence) {}

    public function config(Request $request)
    {
        $user = Auth::user();
        $zones = StaffAttendanceZone::where('school_id', $user->school_id)
            ->where('is_active', true)
            ->get(['id', 'name', 'shape', 'latitude', 'longitude', 'radius_meters', 'polygon_geojson', 'max_accuracy_meters', 'soft_buffer_meters', 'qr_rotation_seconds']);

        $shift = StaffAttendanceShift::where('school_id', $user->school_id)
            ->where('is_default', true)
            ->first();

        $todayAtt = StaffAttendance::where('staff_id', $user->id)
            ->where('date', now()->toDateString())
            ->first();

        return response()->json([
            'error' => false,
            'data' => [
                'zones' => $zones,
                'shift' => $shift,
                'today_status' => [
                    'checked_in' => (bool) $todayAtt?->check_in_at,
                    'checked_out' => (bool) $todayAtt?->check_out_at,
                    'check_in_at' => $todayAtt?->check_in_at,
                    'check_out_at' => $todayAtt?->check_out_at,
                    'verification_status' => $todayAtt?->verification_status,
                ],
                'server_utc_now' => now()->toIso8601String(),
            ],
        ]);
    }

    public function punch(Request $request)
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'punch_type' => ['required', 'in:check_in,check_out'],
            'method' => ['required', 'in:geofence,campus_qr,wifi_bssid'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'is_mock' => ['nullable', 'boolean'],
            'qr_token' => ['nullable', 'string'],
            'wifi_bssid' => ['nullable', 'string', 'max:32'],
            'device_id_hash' => ['nullable', 'string', 'size:64'],
            'device_model' => ['nullable', 'string', 'max:120'],
            'os_name' => ['nullable', 'string', 'max:32'],
            'punched_at_client' => ['required', 'date'],
            'offline_queued' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();

        $existing = StaffAttendancePunch::where('idempotency_key', $data['idempotency_key'])->first();
        if ($existing) {
            return response()->json(['error' => false, 'message' => 'Punch already recorded', 'data' => $existing]);
        }

        return DB::connection('school')->transaction(function () use ($data, $user) {
            $flags = [];
            $trustScore = 100;
            $isMock = (bool) ($data['is_mock'] ?? false);
            if ($isMock) {
                $flags[] = 'MOCK_LOCATION';
                $trustScore -= 60;
            }

            if (!empty($data['offline_queued'])) {
                $flags[] = 'OFFLINE_SYNC';
                $trustScore -= 10;
            }

            $clientTime = Carbon::parse($data['punched_at_client']);
            if (empty($data['offline_queued']) && abs(now()->diffInSeconds($clientTime, false)) > 180) {
                $flags[] = 'CLOCK_SKEW';
                $trustScore -= 25;
            }

            if (!empty($data['device_id_hash'])) {
                $bound = StaffRegisteredDevice::where('staff_id', $user->id)
                    ->where('status', 'active')
                    ->first();
                if (!$bound) {
                    StaffRegisteredDevice::create([
                        'school_id' => $user->school_id,
                        'staff_id' => $user->id,
                        'device_id_hash' => $data['device_id_hash'],
                        'device_model' => $data['device_model'] ?? null,
                        'os_name' => $data['os_name'] ?? 'unknown',
                        'status' => 'active',
                        'last_seen_at' => now(),
                    ]);
                } elseif (!hash_equals($bound->device_id_hash, $data['device_id_hash'])) {
                    $flags[] = 'DEVICE_MISMATCH';
                    $trustScore -= 35;
                } else {
                    $bound->update(['last_seen_at' => now()]);
                }
            }

            $zones = StaffAttendanceZone::where('school_id', $user->school_id)->where('is_active', true)->get();
            $matchedZone = null;
            $inside = false;
            $inSoftBuffer = false;
            $distanceMeters = null;

            if ($data['method'] === 'campus_qr') {
                foreach ($zones as $z) {
                    if (!empty($data['qr_token']) && $this->geofence->verifyQrToken($z, $data['qr_token'])) {
                        $matchedZone = $z;
                        $inside = true;
                        $distanceMeters = 0.0;
                        break;
                    }
                }
                if (!$inside) {
                    $flags[] = 'INVALID_OR_EXPIRED_QR';
                    $trustScore -= 50;
                }
            } elseif ($data['method'] === 'wifi_bssid') {
                $bssid = strtolower(trim((string) ($data['wifi_bssid'] ?? '')));
                foreach ($zones as $z) {
                    $allowed = array_map('strtolower', $z->allowed_wifi_bssids_json ?? []);
                    if ($bssid !== '' && in_array($bssid, $allowed, true)) {
                        $matchedZone = $z;
                        $inside = true;
                        $distanceMeters = 0.0;
                        break;
                    }
                }
                if (!$inside) {
                    $flags[] = 'UNKNOWN_WIFI_BSSID';
                    $trustScore -= 40;
                }
            } else {
                if ($data['latitude'] === null || $data['longitude'] === null) {
                    return response()->json(['error' => true, 'message' => 'GPS coordinates required'], 422);
                }
                $bestEval = null;
                foreach ($zones as $z) {
                    $eval = $this->geofence->evaluateZone($z, (float) $data['latitude'], (float) $data['longitude'], (float) ($data['accuracy'] ?? 25));
                    if ($eval['inside']) {
                        $matchedZone = $z;
                        $bestEval = $eval;
                        break;
                    }
                    if ($bestEval === null || $eval['distance_meters'] < $bestEval['distance_meters']) {
                        $matchedZone = $z;
                        $bestEval = $eval;
                    }
                }
                if ($bestEval) {
                    $inside = $bestEval['inside'];
                    $inSoftBuffer = $bestEval['in_soft_buffer'];
                    $distanceMeters = $bestEval['distance_meters'];
                    $flags = array_values(array_unique(array_merge($flags, $bestEval['flags'])));
                    if (!$inside) {
                        $trustScore -= $inSoftBuffer ? 20 : 50;
                    }
                } else {
                    $flags[] = 'NO_ACTIVE_ZONE';
                    $trustScore -= 50;
                }
            }

            $status = ($inside && !$isMock && !in_array('DEVICE_MISMATCH', $flags, true) && !in_array('CLOCK_SKEW', $flags, true))
                ? 'approved'
                : (($isMock || (!$inside && !$inSoftBuffer && $data['method'] !== 'geofence')) ? 'rejected' : 'flagged');

            $attDate = $clientTime->toDateString();
            $punch = StaffAttendancePunch::create([
                'school_id' => $user->school_id,
                'staff_id' => $user->id,
                'attendance_date' => $attDate,
                'punch_type' => $data['punch_type'],
                'punched_at_server' => now(),
                'punched_at_client' => $clientTime,
                'zone_id' => $matchedZone?->id,
                'verification_method' => $data['method'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'accuracy_meters' => $data['accuracy'] ?? null,
                'distance_meters' => $distanceMeters,
                'is_inside_zone' => $inside,
                'is_mock_location' => $isMock,
                'wifi_bssid' => $data['wifi_bssid'] ?? null,
                'device_id_hash' => $data['device_id_hash'] ?? null,
                'trust_score' => max(0, $trustScore),
                'trust_flags_json' => $flags,
                'offline_queued' => (bool) ($data['offline_queued'] ?? false),
                'status' => $status,
                'idempotency_key' => $data['idempotency_key'],
            ]);

            if ($status === 'approved') {
                $this->syncCanonicalAttendance($user->school_id, $user->id, $attDate, $data['punch_type'], $punch);
            }

            return response()->json([
                'error' => false,
                'message' => $status === 'approved' ? 'Attendance recorded' : 'Punch flagged for admin review',
                'data' => $punch,
            ]);
        });
    }

    public function sync(Request $request)
    {
        $request->validate(['punches' => ['required', 'array', 'max:50']]);
        $results = [];
        foreach ($request->punches as $item) {
            $subReq = Request::create('/api/staff/attendance/punch', 'POST', array_merge($item, ['offline_queued' => true]));
            $res = $this->punch($subReq);
            $results[] = json_decode($res->getContent(), true);
        }
        return response()->json(['error' => false, 'results' => $results]);
    }

    public function submitRegularization(Request $request)
    {
        $data = $request->validate([
            'attendance_date' => ['required', 'date'],
            'requested_code' => ['required', 'in:P,HD,OD'],
            'requested_check_in' => ['nullable', 'date_format:H:i'],
            'requested_check_out' => ['nullable', 'date_format:H:i'],
            'reason_category' => ['required', 'in:gps_drift,field_duty_od,forgot_punch,device_changed,network_outage'],
            'reason_text' => ['required', 'string', 'max:500'],
        ]);

        $user = Auth::user();
        $reg = StaffAttendanceRegularization::create([
            'school_id' => $user->school_id,
            'staff_id' => $user->id,
            'attendance_date' => $data['attendance_date'],
            'requested_code' => $data['requested_code'],
            'requested_check_in' => $data['requested_check_in'] ?? null,
            'requested_check_out' => $data['requested_check_out'] ?? null,
            'reason_category' => $data['reason_category'],
            'reason_text' => $data['reason_text'],
        ]);

        return response()->json(['error' => false, 'message' => 'Regularization request submitted', 'data' => $reg], 201);
    }

    private function syncCanonicalAttendance(int $schoolId, int $staffId, string $date, string $punchType, StaffAttendancePunch $punch): void
    {
        $sessionYear = SessionYear::where('default', 1)->first() ?? SessionYear::first();
        $existing = StaffAttendance::where('staff_id', $staffId)->where('date', $date)->first();

        if ($existing && $existing->is_payroll_locked) {
            return;
        }
        if ($existing && in_array($existing->leave_code, ['OD', 'CL', 'ML'], true)) {
            return;
        }

        $shift = StaffAttendanceShift::where('school_id', $schoolId)->where('is_default', true)->first();
        $source = $punch->verification_method === 'campus_qr' ? 'campus_qr' : ($punch->verification_method === 'wifi_bssid' ? 'wifi_bssid' : 'geofence');

        if ($punchType === 'check_in') {
            $lateMinutes = 0;
            if ($shift) {
                $graceDeadline = Carbon::parse("{$date} {$shift->start_time}")->addMinutes($shift->grace_minutes);
                if ($punch->punched_at_server->gt($graceDeadline)) {
                    $lateMinutes = (int) $graceDeadline->diffInMinutes($punch->punched_at_server);
                }
            }

            StaffAttendance::updateOrCreate(
                ['staff_id' => $staffId, 'date' => $date],
                [
                    'school_id' => $schoolId,
                    'shift_id' => $shift?->id,
                    'session_year_id' => $sessionYear?->id ?? 1,
                    'type' => 1,
                    'leave_code' => 'P',
                    'check_in_at' => $existing?->check_in_at ?? $punch->punched_at_server,
                    'late_minutes' => $existing ? $existing->late_minutes : $lateMinutes,
                    'source' => $source,
                    'verification_status' => 'verified',
                ]
            );
        } elseif ($existing && $existing->check_in_at) {
            $workMinutes = (int) Carbon::parse($existing->check_in_at)->diffInMinutes($punch->punched_at_server);
            $leaveCode = ($shift && $workMinutes < $shift->half_day_threshold_minutes) ? 'HD' : ($existing->leave_code ?: 'P');

            $existing->update([
                'check_out_at' => $punch->punched_at_server,
                'work_minutes' => $workMinutes,
                'leave_code' => $leaveCode,
            ]);
        }
    }
}
