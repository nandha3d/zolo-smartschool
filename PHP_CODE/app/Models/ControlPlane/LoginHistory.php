<?php

namespace App\Models\ControlPlane;

use Illuminate\Database\Eloquent\Model;

class LoginHistory extends Model
{
    public $timestamps = false;
    protected $connection = 'mysql';
    protected $table = 'login_histories';

    protected $fillable = [
        'user_id', 'school_id', 'guard_name', 'identifier', 'ip_address',
        'country_code', 'city', 'user_agent', 'two_factor_used', 'outcome', 'created_at',
    ];

    protected $casts = [
        'two_factor_used' => 'boolean',
        'created_at' => 'datetime',
    ];
}
