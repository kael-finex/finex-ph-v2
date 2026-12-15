<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RecordActivity extends Model
{
    protected $fillable = [
        'uuid', 'activitable_type', 'activitable_id', 'assigned_to', 'created_by',
        'activity_type', 'summary', 'description', 'scheduled_date', 'scheduled_time',
        'due_at', 'status', 'completed_at', 'outcome_notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $act): void {
            if (empty($act->uuid)) {
                $act->uuid = (string) Str::uuid();
            }
        });
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
