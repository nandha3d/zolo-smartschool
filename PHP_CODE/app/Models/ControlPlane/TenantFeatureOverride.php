<?php

namespace App\Models\ControlPlane;

use Illuminate\Database\Eloquent\Model;

class TenantFeatureOverride extends Model
{
    protected $connection = 'mysql';
    protected $table = 'tenant_feature_overrides';

    protected $fillable = [
        'school_id', 'feature_key', 'effect', 'reason', 'expires_at', 'granted_by',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];
}
