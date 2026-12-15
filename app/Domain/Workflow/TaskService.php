<?php

namespace App\Domain\Workflow;

use App\Domain\Audit\AuditLogger;
use App\Models\RecordComment;
use App\Models\User;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTask;
use Illuminate\Support\Facades\DB;
use LogicException;

class TaskService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function create(WorkflowInstance $instance, array $data, User $actor): WorkflowTask
    {
        return DB::transaction(function () use ($instance, $data, $actor): WorkflowTask {
            $task = WorkflowTask::query()->create([
                'workflow_instance_id' => $instance->id,
                'workflow_step_id' => $data['workflow_step_id'] ?? $instance->current_step_id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'assigned_user_id' => $data['assigned_user_id'] ?? null,
                'assigned_department_id' => $data['assigned_department_id'] ?? $instance->assigned_department_id,
                'priority' => $data['priority'] ?? $instance->priority,
                'status' => ! empty($data['assigned_user_id']) ? 'assigned' : 'pending',
                'depends_on_task_id' => $data['depends_on_task_id'] ?? null,
                'start_date' => $data['start_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->auditLogger->log('task.created', WorkflowTask::class, $task->id, null, ['title' => $task->title], $actor);

            return $task;
        });
    }

    public function complete(WorkflowTask $task, User $actor): WorkflowTask
    {
        if ($task->dependency && $task->dependency->status !== 'completed') {
            throw new LogicException("Task [{$task->reference_no}] cannot be completed until prerequisite [{$task->dependency->reference_no}] is completed.");
        }

        return DB::transaction(function () use ($task, $actor): WorkflowTask {
            $prev = $task->status;
            $task->forceFill([
                'status' => 'completed',
                'completed_at' => now(),
            ])->save();

            RecordComment::query()->create([
                'commentable_type' => WorkflowInstance::class,
                'commentable_id' => $task->workflow_instance_id,
                'author_id' => $actor->id,
                'body' => "Task [{$task->reference_no}] ({$task->title}) completed.",
                'is_system_generated' => true,
            ]);

            $this->auditLogger->log('task.completed', WorkflowTask::class, $task->id, ['status' => $prev], ['status' => 'completed'], $actor);

            return $task;
        });
    }
}
