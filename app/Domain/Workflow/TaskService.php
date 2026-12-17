<?php

namespace App\Domain\Workflow;

use App\Domain\Audit\AuditLogger;
use App\Events\WorkflowSynchronized;
use App\Models\RecordComment;
use App\Models\User;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTask;
use App\Notifications\SystemSecurityNotification;
use Illuminate\Support\Facades\DB;
use LogicException;

class TaskService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function create(WorkflowInstance $instance, array $data, User $actor): WorkflowTask
    {
        $assignedUser = ! empty($data['assigned_user_id'])
            ? User::query()->with('roles')->find($data['assigned_user_id'])
            : null;

        if ($assignedUser && ! $assignedUser->isOperational()) {
            throw new LogicException('The selected employee is not operational and cannot receive a task.');
        }

        if ($assignedUser && ! empty($data['required_role'])) {
            $allowedRoles = $assignedUser->activeRoles()->pluck('name')->all();
            if (! in_array($data['required_role'], $allowedRoles, true)) {
                throw new LogicException('The selected employee does not hold the required task role.');
            }
        }

        return DB::transaction(function () use ($instance, $data, $actor, $assignedUser): WorkflowTask {
            $task = WorkflowTask::query()->create([
                'workflow_instance_id' => $instance->id,
                'workflow_step_id' => $data['workflow_step_id'] ?? $instance->current_step_id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'required_role' => $data['required_role'] ?? null,
                'assigned_user_id' => $data['assigned_user_id'] ?? null,
                'assignment_role_snapshot' => $assignedUser?->activeRoles()->pluck('name')->first(),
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

    public function delegate(WorkflowTask $task, User $actor, User $delegate, ?string $note = null): WorkflowTask
    {
        if ($task->created_by !== $actor->id && $task->assigned_user_id !== $actor->id && ! $actor->can('tasks.create')) {
            throw new LogicException('You are not authorized to delegate this task.');
        }
        if (! $delegate->isOperational()) {
            throw new LogicException('The selected employee is not operational and cannot receive a task.');
        }
        if ($task->required_role && ! in_array($task->required_role, $delegate->activeRoles()->pluck('name')->all(), true)) {
            throw new LogicException('The selected employee does not hold the required task role.');
        }

        return DB::transaction(function () use ($task, $actor, $delegate, $note): WorkflowTask {
            $locked = WorkflowTask::query()->lockForUpdate()->findOrFail($task->id);
            $previous = [
                'assigned_user_id' => $locked->assigned_user_id,
                'status' => $locked->status,
            ];
            $locked->forceFill([
                'delegated_from_user_id' => $actor->id,
                'delegated_at' => now(),
                'delegation_note' => $note,
                'assigned_user_id' => $delegate->id,
                'assignment_role_snapshot' => $delegate->activeRoles()->pluck('name')->first(),
                'status' => in_array($locked->status, ['completed', 'cancelled'], true) ? $locked->status : 'assigned',
            ])->save();
            $locked->loadMissing('instance.currentStep');

            $this->auditLogger->log('task.delegated', WorkflowTask::class, $locked->id, $previous, [
                'assigned_user_id' => $delegate->id,
                'delegated_from_user_id' => $actor->id,
                'delegation_note' => $note,
            ], $actor);

            $delegate->notify(new SystemSecurityNotification(
                title: "Task [{$locked->reference_no}] assigned to you",
                category: 'workflow',
                severity: 'info',
            ));

            DB::afterCommit(function () use ($locked): void {
                event(new WorkflowSynchronized(
                    instanceUuid: $locked->instance->uuid,
                    departmentId: $locked->instance->assigned_department_id,
                    assignedUserId: $locked->assigned_user_id,
                    eventType: 'workflow.task_delegated',
                    stageCode: $locked->instance->currentStep?->step_code ?? 'unknown',
                    timestamp: now()->toIso8601String(),
                ));
            });

            return $locked;
        });
    }
}
