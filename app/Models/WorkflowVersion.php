<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowVersion extends Model
{
    protected $fillable = [
        'workflow_definition_id', 'version_no', 'status', 'is_locked', 'published_at', 'published_by',
    ];

    protected function casts(): array
    {
        return [
            'is_locked' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'workflow_definition_id');
    }

    public function phases(): HasMany
    {
        return $this->hasMany(WorkflowPhase::class)->orderBy('sequence');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(WorkflowStage::class)->orderBy('sequence');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(WorkflowStep::class)->orderBy('sequence');
    }

    public function transitions(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class);
    }

    public function slaPolicies(): HasMany
    {
        return $this->hasMany(WorkflowSlaPolicy::class);
    }
}
