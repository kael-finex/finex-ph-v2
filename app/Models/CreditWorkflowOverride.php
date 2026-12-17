<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use LogicException;

class CreditWorkflowOverride extends Model
{
    protected $fillable = [
        'uuid', 'loan_application_id', 'workflow_instance_id', 'workflow_transition_id',
        'workflow_step_id', 'transition_code', 'missing_requirements', 'reason',
        'approved_by', 'status', 'consumed_at', 'consumed_by', 'consumed_transition_history_id',
    ];

    protected function casts(): array
    {
        return [
            'missing_requirements' => 'array',
            'consumed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $override): void {
            $override->uuid ??= (string) Str::uuid();
        });

        // The approval evidence itself is append-only. The transition service marks
        // consumption through a query builder update, never through model mutation.
        static::updating(function (): void {
            throw new LogicException('Credit workflow override evidence is immutable.');
        });
        static::deleting(function (): void {
            throw new LogicException('Credit workflow override evidence cannot be deleted.');
        });
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(LoanApplication::class, 'loan_application_id');
    }

    public function workflowInstance(): BelongsTo
    {
        return $this->belongsTo(WorkflowInstance::class, 'workflow_instance_id');
    }

    public function transition(): BelongsTo
    {
        return $this->belongsTo(WorkflowTransition::class, 'workflow_transition_id');
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'workflow_step_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function consumer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consumed_by');
    }

    public function transitionHistory(): BelongsTo
    {
        return $this->belongsTo(WorkflowTransitionHistory::class, 'consumed_transition_history_id');
    }
}
