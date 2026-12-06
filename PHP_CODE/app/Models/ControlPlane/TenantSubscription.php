<?php

namespace App\Models\ControlPlane;

use App\Models\School;
use Illuminate\Database\Eloquent\Model;

class TenantSubscription extends Model
{
    protected $connection = 'mysql';
    protected $table = 'tenant_subscriptions';

    protected $fillable = [
        'school_id', 'billing_plan_id', 'razorpay_customer_id',
        'razorpay_subscription_id', 'payment_mode', 'status',
        'current_start', 'current_end', 'grace_until', 'next_charge_at',
        'cancel_at_cycle_end', 'metadata_json',
    ];

    protected $casts = [
        'current_start' => 'datetime',
        'current_end' => 'datetime',
        'grace_until' => 'datetime',
        'next_charge_at' => 'datetime',
        'cancel_at_cycle_end' => 'boolean',
        'metadata_json' => 'array',
    ];

    public function plan()
    {
        return $this->belongsTo(BillingPlan::class, 'billing_plan_id');
    }

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }
}
