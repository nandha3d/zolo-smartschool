<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdmissionCycle extends Model
{
    use SoftDeletes;

    protected $table = 'admission_cycles';

    protected $fillable = [
        'school_id', 'session_year_id', 'name', 'code', 'opens_at', 'closes_at',
        'age_reference_date', 'application_fee_paise', 'seat_token_fee_paise',
        'seat_token_adjustable_in_fees', 'offer_validity_hours',
        'requires_entrance_test', 'age_rules_json', 'document_checklist_json', 'status',
    ];

    protected $casts = [
        'opens_at' => 'datetime',
        'closes_at' => 'datetime',
        'age_reference_date' => 'date',
        'seat_token_adjustable_in_fees' => 'boolean',
        'requires_entrance_test' => 'boolean',
        'age_rules_json' => 'array',
        'document_checklist_json' => 'array',
    ];

    public function quotas()
    {
        return $this->hasMany(AdmissionSeatQuota::class, 'admission_cycle_id');
    }
}
