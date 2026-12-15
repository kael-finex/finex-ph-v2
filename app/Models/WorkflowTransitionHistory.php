<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowTransitionHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'workflow_instance_id', 'workflow_transition_id', 'from_step_id', 'to_step_id',
        'actor_id', 'department_id', 'idempotency_key', 'reason', 'approval_request_id',
        'correlation_id', 'transitioned_at',
    ];

    protected function casts(): array
    {
        return ['transitioned_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function fromStep(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'from_step_id');
    }

    public function toStep(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'to_step_id');
    }
}
