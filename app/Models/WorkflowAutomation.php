<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowAutomation extends Model
{
    protected $fillable = ['workflow_version_id', 'name', 'trigger_event', 'action_type', 'action_config', 'is_active'];

    protected function casts(): array
    {
        return [
            'action_config' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
