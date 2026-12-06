<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

class AdmissionLead extends Model
{
    protected $table = 'admission_leads';

    protected $fillable = [
        'school_id', 'admission_cycle_id', 'lead_no', 'child_name', 'child_dob',
        'target_class_id', 'parent_name', 'parent_mobile', 'parent_email',
        'source', 'assigned_staff_id', 'stage', 'next_followup_at',
        'campus_visit_at', 'notes', 'converted_application_id',
    ];

    protected $casts = [
        'child_dob' => 'date',
        'next_followup_at' => 'datetime',
        'campus_visit_at' => 'datetime',
    ];
}
