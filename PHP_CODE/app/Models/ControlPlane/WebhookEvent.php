<?php

namespace App\Models\ControlPlane;

use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    protected $connection = 'mysql';
    protected $table = 'webhook_events';

    protected $fillable = [
        'gateway', 'school_id', 'external_event_id', 'event_type',
        'signature_valid', 'headers_json', 'payload_json', 'status',
        'attempts', 'latency_ms', 'last_error', 'processed_at',
    ];

    protected $casts = [
        'signature_valid' => 'boolean',
        'headers_json' => 'array',
        'payload_json' => 'array',
        'processed_at' => 'datetime',
    ];
}
