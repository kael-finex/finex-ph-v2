<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntegrationSetting extends Model
{
    protected $fillable = [
        'provider_key', 'display_name', 'is_enabled', 'health_status',
        'encrypted_config', 'public_metadata', 'last_synced_at', 'last_error', 'updated_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'encrypted_config' => 'encrypted:array',
        'public_metadata' => 'array',
        'last_synced_at' => 'datetime',
    ];

    protected $hidden = [
        'encrypted_config',
    ];
}
