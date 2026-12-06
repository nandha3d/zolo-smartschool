<?php

namespace App\Models\ControlPlane;

use App\Models\School;
use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    protected $connection = 'mysql';
    protected $table = 'support_tickets';

    protected $fillable = [
        'ticket_no', 'school_id', 'requester_user_id', 'assigned_operator_id',
        'category', 'priority', 'status', 'subject', 'context_json',
        'sla_due_at', 'resolved_at',
    ];

    protected $casts = [
        'context_json' => 'array',
        'sla_due_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    public function messages()
    {
        return $this->hasMany(SupportTicketMessage::class, 'support_ticket_id');
    }
}
