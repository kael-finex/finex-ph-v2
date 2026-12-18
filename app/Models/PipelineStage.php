<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PipelineStage extends Model
{
    protected $fillable = [
        'pipeline_key',
        'stage_key',
        'label',
        'color',
        'sort_order',
        'flsc_stage',
        'flsc_phase',
        'turnaround_min_hours',
        'turnaround_max_hours',
        'is_active',
        'is_provisional',
        'is_terminal',
        'allowed_transitions',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_provisional' => 'boolean',
        'is_terminal' => 'boolean',
        'turnaround_min_hours' => 'integer',
        'turnaround_max_hours' => 'integer',
        'allowed_transitions' => 'array',
    ];
}
