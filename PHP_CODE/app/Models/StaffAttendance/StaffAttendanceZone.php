<?php

namespace App\Models\StaffAttendance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffAttendanceZone extends Model
{
    use SoftDeletes;

    protected $table = 'staff_attendance_zones';

    protected $fillable = [
        'school_id', 'name', 'shape', 'latitude', 'longitude', 'radius_meters',
        'polygon_geojson', 'max_accuracy_meters', 'soft_buffer_meters',
        'allowed_wifi_bssids_json', 'qr_secret_encrypted', 'qr_rotation_seconds', 'is_active',
    ];

    protected $hidden = ['qr_secret_encrypted'];

    protected $casts = [
        'polygon_geojson' => 'array',
        'allowed_wifi_bssids_json' => 'array',
        'is_active' => 'boolean',
    ];
}
