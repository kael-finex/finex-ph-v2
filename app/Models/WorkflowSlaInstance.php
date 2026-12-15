<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowSlaInstance extends Model
{
    protected $fillable = [
        'workflow_instance_id', 'sla_policy_id', 'status', 'started_at', 'paused_at',
        'accumulated_pause_seconds', 'warning_at', 'due_at', 'breached_at',
        'completed_at', 'last_notified_state',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'paused_at' => 'datetime',
            'warning_at' => 'datetime',
            'due_at' => 'datetime',
            'breached_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function instance(): BelongsTo
    {
        return $this->belongsTo(WorkflowInstance::class, 'workflow_instance_id');
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(WorkflowSlaPolicy::class, 'sla_policy_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(WorkflowSlaEvent::class, 'sla_instance_id');
    }
}
