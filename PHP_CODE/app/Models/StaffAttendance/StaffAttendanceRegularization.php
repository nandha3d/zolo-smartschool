<?php

namespace App\Models\StaffAttendance;

use Illuminate\Database\Eloquent\Model;

class StaffAttendanceRegularization extends Model
{
    protected $table = 'staff_attendance_regularizations';

    protected $fillable = [
        'school_id', 'staff_id', 'attendance_date', 'requested_code',
        'requested_check_in', 'requested_check_out', 'reason_category',
        'reason_text', 'proof_path', 'status', 'reviewed_by',
        'reviewed_at', 'review_note',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'reviewed_at' => 'datetime',
    ];
}
