<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

class AdmissionDocument extends Model
{
    protected $table = 'admission_documents';

    protected $fillable = [
        'application_id', 'doc_type', 'file_path', 'original_filename',
        'mime_type', 'file_size_bytes', 'status', 'verifier_user_id',
        'verifier_note', 'verified_at',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];
}
