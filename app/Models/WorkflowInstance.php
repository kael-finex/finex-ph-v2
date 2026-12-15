<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Str;

class WorkflowInstance extends Model
{
    protected $fillable = [
        'uuid', 'reference_no', 'workflow_definition_id', 'workflow_version_id',
        'subject_type', 'subject_id', 'title', 'current_phase_id', 'current_stage_id',
        'current_step_id', 'assigned_department_id', 'assigned_user_id', 'priority',
        'status', 'is_demo', 'version_lock', 'started_at', 'due_at', 'completed_at',
        'cancelled_at', 'cancellation_reason', 'exception_status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'started_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $instance): void {
            if (empty($instance->uuid)) {
                $instance->uuid = (string) Str::uuid();
            }
            if (empty($instance->reference_no)) {
                $instance->reference_no = 'WF-'.strtoupper(Str::random(8));
            }
        });
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'workflow_definition_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(WorkflowVersion::class, 'workflow_version_id');
    }

    public function currentPhase(): BelongsTo
    {
        return $this->belongsTo(WorkflowPhase::class, 'current_phase_id');
    }

    public function currentStage(): BelongsTo
    {
        return $this->belongsTo(WorkflowStage::class, 'current_stage_id');
    }

    public function currentStep(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'current_step_id');
    }

    public function assignedDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'assigned_department_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function transitionHistories(): HasMany
    {
        return $this->hasMany(WorkflowTransitionHistory::class)->orderByDesc('transitioned_at');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkflowTask::class);
    }

    public function approvalRequests(): HasMany
    {
        return $this->hasMany(WorkflowApprovalRequest::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function slaInstances(): HasMany
    {
        return $this->hasMany(WorkflowSlaInstance::class);
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }
}
