<?php

namespace App\Models\ControlPlane;

use Illuminate\Database\Eloquent\Model;

class DeveloperApiKey extends Model
{
    protected $connection = 'mysql';
    protected $table = 'developer_api_keys';

    protected $fillable = [
        'school_id', 'name', 'key_prefix', 'key_hash', 'scopes_json',
        'allowed_ips_json', 'rate_limit_per_min', 'last_used_at',
        'expires_at', 'revoked_at', 'created_by',
    ];

    protected $hidden = ['key_hash'];

    protected $casts = [
        'scopes_json' => 'array',
        'allowed_ips_json' => 'array',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];
}
