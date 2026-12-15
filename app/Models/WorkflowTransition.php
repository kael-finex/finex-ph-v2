<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowTransition extends Model
{
    protected $fillable = [
        'workflow_version_id', 'from_step_id', 'to_step_id', 'code', 'name',
        'transition_type', 'required_permission', 'requires_approval',
        'requires_all_mandatory_docs', 'requires_all_tasks', 'requires_reason',
    ];

    protected function casts(): array
    {
        return [
            'requires_approval' => 'boolean',
            'requires_all_mandatory_docs' => 'boolean',
            'requires_all_tasks' => 'boolean',
            'requires_reason' => 'boolean',
        ];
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
