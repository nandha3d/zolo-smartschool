<?php

namespace App\Models\StaffAttendance;

use Illuminate\Database\Eloquent\Model;

class StaffRegisteredDevice extends Model
{
    protected $table = 'staff_registered_devices';

    protected $fillable = [
        'school_id', 'staff_id', 'device_id_hash', 'device_model',
        'os_name', 'status', 'approved_by', 'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];
}
