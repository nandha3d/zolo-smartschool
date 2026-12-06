<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

class AdmissionPayment extends Model
{
    protected $table = 'admission_payments';

    protected $fillable = [
        'school_id', 'application_id', 'fee_kind', 'amount_paise', 'currency',
        'payment_mode', 'razorpay_order_id', 'razorpay_payment_id', 'status',
        'receipt_no', 'adjusted_to_fee_paid_id', 'paid_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];
}
