<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

class AdmissionGuardian extends Model
{
    protected $table = 'admission_guardians';

    protected $fillable = [
        'application_id', 'relation', 'full_name', 'mobile', 'email',
        'qualification', 'occupation', 'organization', 'annual_income_inr',
        'is_primary_portal_guardian', 'existing_guardian_user_id',
    ];

    protected $casts = [
        'is_primary_portal_guardian' => 'boolean',
    ];
}
