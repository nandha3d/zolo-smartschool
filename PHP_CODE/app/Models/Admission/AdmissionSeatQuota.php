<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

class AdmissionSeatQuota extends Model
{
    protected $table = 'admission_seat_quotas';

    protected $fillable = [
        'school_id', 'admission_cycle_id', 'class_id', 'stream_id',
        'total_seats', 'general_seats', 'rte_seats', 'sibling_seats',
        'staff_ward_seats', 'management_seats', 'offered_count',
        'enrolled_count', 'min_age_months', 'max_age_months',
        'application_fee_override_paise',
    ];
}
