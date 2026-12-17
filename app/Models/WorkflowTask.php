<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class WorkflowTask extends Model
{
    protected $fillable = [
        'uuid', 'reference_no', 'workflow_instance_id', 'workflow_step_id',
        'title', 'description', 'assigned_user_id', 'assigned_department_id',
        'required_role', 'assignment_role_snapshot', 'delegated_from_user_id',
        'delegated_at', 'delegation_note',
        'priority', 'status', 'depends_on_task_id', 'start_date', 'due_date',
        'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'delegated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $task): void {
            if (empty($task->uuid)) {
                $task->uuid = (string) Str::uuid();
            }
            if (empty($task->reference_no)) {
                $task->reference_no = 'TSK-'.strtoupper(Str::random(8));
            }
        });
    }

    public function instance(): BelongsTo
    {
        return $this->belongsTo(WorkflowInstance::class, 'workflow_instance_id');
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(WorkflowStep::class, 'workflow_step_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'assigned_department_id');
    }

    public function dependency(): BelongsTo
    {
        return $this->belongsTo(self::class, 'depends_on_task_id');
    }

    public function delegatedFrom(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegated_from_user_id');
    }
}
