<?php

namespace App\Models\StaffAttendance;

use Illuminate\Database\Eloquent\Model;

class StaffAttendanceShift extends Model
{
    protected $table = 'staff_attendance_shifts';

    protected $fillable = [
        'school_id', 'name', 'start_time', 'end_time', 'grace_minutes',
        'half_day_threshold_minutes', 'min_work_minutes', 'punch_window_before_min',
        'require_checkout', 'geofence_policy', 'require_selfie_mode',
        'allow_offline_punch', 'applicable_roles_json', 'is_default',
    ];

    protected $casts = [
        'require_checkout' => 'boolean',
        'allow_offline_punch' => 'boolean',
        'is_default' => 'boolean',
        'applicable_roles_json' => 'array',
    ];
}
