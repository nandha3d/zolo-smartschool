<?php

namespace App\Models\ControlPlane;

use Illuminate\Database\Eloquent\Model;

class TenantMigrationRun extends Model
{
    protected $connection = 'mysql';
    protected $table = 'tenant_migration_runs';

    protected $fillable = [
        'batch_uuid', 'school_id', 'migration_name', 'status',
        'duration_ms', 'error_message', 'executed_by',
    ];
}
