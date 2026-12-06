<?php

namespace App\Models\ControlPlane;

use App\Models\School;
use Illuminate\Database\Eloquent\Model;

class GstInvoice extends Model
{
    protected $connection = 'mysql';
    protected $table = 'gst_invoices';

    protected $fillable = [
        'invoice_number', 'invoice_type', 'parent_invoice_id', 'school_id',
        'tenant_subscription_id', 'payment_transaction_id', 'seller_gstin',
        'buyer_gstin', 'buyer_state_code', 'place_of_supply', 'sac_code',
        'subtotal_paise', 'cgst_paise', 'sgst_paise', 'igst_paise',
        'total_paise', 'pdf_path', 'issued_at',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }
}
