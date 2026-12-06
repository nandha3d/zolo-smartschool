<?php

namespace App\Models\ControlPlane;

use Illuminate\Database\Eloquent\Model;

class SaasAuditLog extends Model
{
    public $timestamps = false;
    protected $connection = 'mysql';
    protected $table = 'saas_audit_logs';

    protected $fillable = [
        'actor_id', 'actor_role', 'impersonated_user_id', 'school_id',
        'action', 'entity_type', 'entity_id', 'before_json', 'after_json',
        'reason', 'ip_address', 'user_agent', 'correlation_id', 'created_at',
    ];

    protected $casts = [
        'before_json' => 'array',
        'after_json' => 'array',
        'created_at' => 'datetime',
    ];
}
