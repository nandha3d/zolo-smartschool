<?php

namespace App\Models\StaffAttendance;

use Illuminate\Database\Eloquent\Model;

class StaffAttendancePunch extends Model
{
    protected $table = 'staff_attendance_punches';

    protected $fillable = [
        'school_id', 'staff_id', 'attendance_date', 'punch_type',
        'punched_at_server', 'punched_at_client', 'zone_id', 'verification_method',
        'latitude', 'longitude', 'accuracy_meters', 'distance_meters',
        'is_inside_zone', 'is_mock_location', 'wifi_bssid', 'device_id_hash',
        'trust_score', 'trust_flags_json', 'selfie_path', 'offline_queued',
        'status', 'reviewed_by', 'reviewed_at', 'review_note', 'idempotency_key',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'punched_at_server' => 'datetime',
        'punched_at_client' => 'datetime',
        'reviewed_at' => 'datetime',
        'is_inside_zone' => 'boolean',
        'is_mock_location' => 'boolean',
        'offline_queued' => 'boolean',
        'trust_flags_json' => 'array',
    ];
}
