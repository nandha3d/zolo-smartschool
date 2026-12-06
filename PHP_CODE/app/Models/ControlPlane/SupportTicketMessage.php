<?php

namespace App\Models\ControlPlane;

use Illuminate\Database\Eloquent\Model;

class SupportTicketMessage extends Model
{
    protected $connection = 'mysql';
    protected $table = 'support_ticket_messages';

    protected $fillable = [
        'support_ticket_id', 'sender_type', 'sender_id',
        'is_internal', 'body_sanitized', 'attachments_json',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
        'attachments_json' => 'array',
    ];
}
