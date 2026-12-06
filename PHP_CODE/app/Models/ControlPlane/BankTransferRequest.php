<?php

namespace App\Models\ControlPlane;

use App\Models\School;
use Illuminate\Database\Eloquent\Model;

class BankTransferRequest extends Model
{
    protected $connection = 'mysql';
    protected $table = 'bank_transfer_requests';

    protected $fillable = [
        'school_id', 'tenant_subscription_id', 'billing_plan_id', 'utr_number',
        'bank_name', 'transfer_date', 'amount_paise', 'proof_path', 'status',
        'reviewed_by', 'reviewed_at', 'rejection_reason',
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    public function plan()
    {
        return $this->belongsTo(BillingPlan::class, 'billing_plan_id');
    }
}
