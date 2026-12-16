<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MobileDevice extends Model
{
    protected $fillable = [
        'device_uid', 'name', 'company_number', 'capabilities', 'assigned_department_id',
        'is_active', 'sanctum_token_id', 'token_hash', 'app_version', 'android_version',
        'battery_level', 'network_type', 'last_heartbeat_at', 'last_sms_sync_at',
        'last_call_sync_at', 'last_error', 'registered_by',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'capabilities' => 'array',
        'is_active' => 'boolean',
        'last_heartbeat_at' => 'datetime',
        'last_sms_sync_at' => 'datetime',
        'last_call_sync_at' => 'datetime',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'assigned_department_id');
    }
}
