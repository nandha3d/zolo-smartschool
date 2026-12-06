<?php

namespace App\Models\ControlPlane;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BillingPlan extends Model
{
    use SoftDeletes;

    protected $connection = 'mysql';
    protected $table = 'billing_plans';

    protected $fillable = [
        'package_id', 'code', 'name', 'billing_model', 'period', 'interval_count',
        'custom_days', 'currency', 'base_amount_paise', 'per_student_paise',
        'per_staff_paise', 'gst_rate_bps', 'sac_code', 'razorpay_plan_id',
        'max_students', 'max_staff', 'max_storage_mb', 'grace_days',
        'features_json', 'is_active', 'version',
    ];

    protected $casts = [
        'features_json' => 'array',
        'is_active' => 'boolean',
    ];

    public function subscriptions()
    {
        return $this->hasMany(TenantSubscription::class, 'billing_plan_id');
    }
}
