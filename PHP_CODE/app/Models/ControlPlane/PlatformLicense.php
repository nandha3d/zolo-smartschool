<?php

namespace App\Models\ControlPlane;

use App\Models\School;
use Illuminate\Database\Eloquent\Model;

class PlatformLicense extends Model
{
    protected $connection = 'mysql';
    protected $table = 'platform_licenses';

    protected $fillable = [
        'license_key', 'holder_name', 'school_id', 'tier', 'status',
        'max_schools', 'max_students', 'max_staff', 'enabled_modules_json',
        'issued_at', 'expires_at', 'last_verified_at', 'notes',
    ];

    protected $casts = [
        'enabled_modules_json' => 'array',
        'issued_at' => 'datetime',
        'expires_at' => 'datetime',
        'last_verified_at' => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    public function isCurrentlyValid(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
