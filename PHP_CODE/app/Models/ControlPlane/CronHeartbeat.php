<?php

namespace App\Models\ControlPlane;

use Illuminate\Database\Eloquent\Model;

class CronHeartbeat extends Model
{
    public $timestamps = false;
    public $incrementing = false;
    protected $keyType = 'string';
    protected $primaryKey = 'command_name';
    protected $connection = 'mysql';
    protected $table = 'cron_heartbeats';

    protected $fillable = [
        'command_name', 'last_started_at', 'last_finished_at',
        'last_status', 'duration_ms', 'summary_json',
    ];

    protected $casts = [
        'last_started_at' => 'datetime',
        'last_finished_at' => 'datetime',
        'summary_json' => 'array',
    ];
}
