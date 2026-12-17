<?php

namespace App\Domain\Workflow;

use App\Models\User;
use App\Models\WorkflowAutomation;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTask;
use App\Notifications\SystemSecurityNotification;
use Illuminate\Support\Facades\DB;

class WorkflowAutomationService
{
    private const ALLOWED_ACTIONS = ['create_task', 'send_internal_notification'];

    public function handleTrigger(string $triggerEvent, WorkflowInstance $instance, User $actor, string $correlationKey): void
    {
        $automations = WorkflowAutomation::query()
            ->where('workflow_version_id', $instance->workflow_version_id)
            ->where('trigger_event', $triggerEvent)
            ->where('is_active', true)
            ->get();

        foreach ($automations as $automation) {
            if (! in_array($automation->action_type, self::ALLOWED_ACTIONS, true)) {
                continue;
            }

            $idemKey = "{$automation->id}:{$instance->id}:{$correlationKey}";
            if (DB::table('workflow_automation_executions')->where('idempotency_key', $idemKey)->exists()) {
                continue;
            }

            if ($automation->action_type === 'create_task') {
                $requiredRole = $automation->action_config['required_role'] ?? null;
                $assignedUser = $instance->assignedUser;
                $roleMatches = $assignedUser && (! $requiredRole || in_array($requiredRole, $assignedUser->activeRoles()->pluck('name')->all(), true));
                WorkflowTask::query()->create([
                    'workflow_instance_id' => $instance->id,
                    'workflow_step_id' => $instance->current_step_id,
                    'title' => $automation->action_config['title'] ?? 'Automated Follow-Up Task',
                    'required_role' => $requiredRole,
                    // An automation may not silently assign work to an employee who does not hold its required role.
                    'assigned_user_id' => $roleMatches ? $instance->assigned_user_id : null,
                    'assignment_role_snapshot' => $roleMatches ? $assignedUser->activeRoles()->pluck('name')->first() : null,
                    'assigned_department_id' => $instance->assigned_department_id,
                    'priority' => $instance->priority,
                    'status' => $roleMatches ? 'assigned' : 'pending',
                    'created_by' => $actor->id,
                ]);
            } elseif ($automation->action_type === 'send_internal_notification' && $instance->assignedUser) {
                $instance->assignedUser->notify(new SystemSecurityNotification(
                    title: $automation->action_config['message'] ?? "Workflow [{$instance->reference_no}] updated",
                    category: 'workflow',
                    severity: 'info',
                ));
            }

            DB::table('workflow_automation_executions')->insert([
                'automation_id' => $automation->id,
                'workflow_instance_id' => $instance->id,
                'idempotency_key' => $idemKey,
                'status' => 'executed',
                'executed_at' => now(),
            ]);
        }
    }
}
