<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdmissionApplication extends Model
{
    use SoftDeletes;

    protected $table = 'admission_applications';

    protected $fillable = [
        'school_id', 'admission_cycle_id', 'quota_id', 'application_no',
        'class_id', 'stream_id', 'preferred_medium_id', 'quota_category', 'status',
        'first_name', 'middle_name', 'last_name', 'gender', 'dob', 'blood_group',
        'nationality', 'religion', 'caste_category', 'mother_tongue',
        'aadhaar_encrypted', 'aadhaar_last4', 'apaar_id_encrypted', 'pen_number',
        'is_cwsn', 'medical_notes', 'previous_school_name', 'previous_school_udise',
        'previous_board', 'last_class_passed', 'previous_percentage', 'tc_number', 'tc_date',
        'current_address', 'permanent_address', 'city', 'state', 'pincode',
        'transport_opted', 'hostel_opted', 'sibling_student_id', 'extra_fields_json',
        'merit_score', 'waitlist_rank', 'offered_at', 'offer_expires_at',
        'rejection_reason', 'enrolled_student_id', 'submitted_at',
        'dpdp_consent_at', 'dpdp_consent_ip',
    ];

    protected $hidden = ['aadhaar_encrypted', 'apaar_id_encrypted'];

    protected $casts = [
        'dob' => 'date',
        'tc_date' => 'date',
        'is_cwsn' => 'boolean',
        'transport_opted' => 'boolean',
        'hostel_opted' => 'boolean',
        'extra_fields_json' => 'array',
        'offered_at' => 'datetime',
        'offer_expires_at' => 'datetime',
        'submitted_at' => 'datetime',
        'dpdp_consent_at' => 'datetime',
    ];

    public function cycle()
    {
        return $this->belongsTo(AdmissionCycle::class, 'admission_cycle_id');
    }

    public function guardians()
    {
        return $this->hasMany(AdmissionGuardian::class, 'application_id');
    }

    public function documents()
    {
        return $this->hasMany(AdmissionDocument::class, 'application_id');
    }

    public function payments()
    {
        return $this->hasMany(AdmissionPayment::class, 'application_id');
    }

    public function statusLogs()
    {
        return $this->hasMany(AdmissionStatusLog::class, 'application_id')->orderBy('id');
    }
}
