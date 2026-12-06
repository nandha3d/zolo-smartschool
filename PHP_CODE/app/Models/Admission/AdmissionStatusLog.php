<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

class AdmissionStatusLog extends Model
{
    public $timestamps = false;
    protected $table = 'admission_status_logs';

    protected $fillable = [
        'application_id', 'from_status', 'to_status', 'actor_type', 'actor_id', 'note', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
