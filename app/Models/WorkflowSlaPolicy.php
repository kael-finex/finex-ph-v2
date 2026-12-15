<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowSlaPolicy extends Model
{
    protected $fillable = [
        'workflow_version_id', 'workflow_phase_id', 'workflow_step_id',
        'name', 'clock_basis', 'warning_hours', 'deadline_hours', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
