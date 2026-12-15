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
        'is_active',
        'is_provisional',
        'allowed_transitions',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_provisional' => 'boolean',
        'allowed_transitions' => 'array',
    ];
}
