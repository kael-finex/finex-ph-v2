<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowStep extends Model
{
    protected $fillable = [
        'workflow_version_id', 'workflow_phase_id', 'workflow_stage_id', 'step_code', 'title',
        'sequence', 'responsible_role', 'responsible_department_id', 'is_mandatory_gate',
        'requires_approval', 'required_approval_count', 'tat_hours',
    ];

    protected function casts(): array
    {
        return [
            'is_mandatory_gate' => 'boolean',
            'requires_approval' => 'boolean',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(WorkflowVersion::class, 'workflow_version_id');
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(WorkflowPhase::class, 'workflow_phase_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(WorkflowStage::class, 'workflow_stage_id');
    }

    public function documentRequirements(): HasMany
    {
        return $this->hasMany(WorkflowDocumentRequirement::class);
    }

    public function outgoingTransitions(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class, 'from_step_id');
    }
}
