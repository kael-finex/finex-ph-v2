<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DevicePairingRequest extends Model
{
    protected $fillable = [
        'device_name', 'company_number', 'capabilities', 'assigned_department_id',
        'code_hash', 'expires_at', 'used_at', 'used_by_device_id', 'created_by', 'ip_address',
    ];

    protected $casts = [
        'capabilities' => 'array',
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];
}
