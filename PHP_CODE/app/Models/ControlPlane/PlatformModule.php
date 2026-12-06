<?php

namespace App\Models\ControlPlane;

use Illuminate\Database\Eloquent\Model;

class PlatformModule extends Model
{
    protected $connection = 'mysql';
    protected $table = 'platform_modules';

    protected $fillable = [
        'module_key', 'feature_name', 'category', 'description',
        'is_globally_enabled', 'is_addon', 'sort_order',
    ];

    protected $casts = [
        'is_globally_enabled' => 'boolean',
        'is_addon' => 'boolean',
    ];
}
