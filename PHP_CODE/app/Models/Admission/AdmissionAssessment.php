<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

class AdmissionAssessment extends Model
{
    protected $table = 'admission_assessments';

    protected $fillable = [
        'application_id', 'assessment_type', 'scheduled_at', 'venue_room',
        'panel_staff_ids_json', 'attendance', 'max_marks', 'obtained_marks',
        'rubric_scores_json', 'recommendation', 'remarks',
        'evaluated_by', 'evaluated_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'evaluated_at' => 'datetime',
        'panel_staff_ids_json' => 'array',
        'rubric_scores_json' => 'array',
    ];
}
