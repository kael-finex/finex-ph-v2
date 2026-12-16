<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MobileDeviceCommand extends Model
{
    protected $fillable = [
        'command_uuid', 'mobile_device_id', 'conversation_id', 'communication_message_id',
        'command_type', 'recipient_number', 'payload', 'status', 'idempotency_key',
        'expires_at', 'dispatched_at', 'acknowledged_at', 'completed_at', 'failure_reason', 'created_by',
    ];

    protected $casts = [
        'payload' => 'array',
        'expires_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $cmd): void {
            if (empty($cmd->command_uuid)) {
                $cmd->command_uuid = (string) Str::uuid();
            }
        });
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(MobileDevice::class, 'mobile_device_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(CommunicationMessage::class, 'communication_message_id');
    }
}
