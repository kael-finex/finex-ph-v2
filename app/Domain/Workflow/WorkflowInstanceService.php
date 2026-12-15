<?php

namespace App\Domain\Workflow;

use App\Domain\Audit\AuditLogger;
use App\Events\WorkflowSynchronized;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use App\Models\WorkflowSlaInstance;
use App\Models\WorkflowSlaPolicy;
use Illuminate\Support\Facades\DB;
use LogicException;

class WorkflowInstanceService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function create(WorkflowDefinition $definition, array $data, User $actor): WorkflowInstance
    {
        SubjectRegistry::resolve($data['subject_type'] ?? 'demo_workflow_record');

        $version = $definition->versions()->where('status', 'published')->first();
        if (! $version) {
            throw new LogicException("Workflow definition [{$definition->code}] has no published version.");
        }

        $firstStep = $version->steps()->orderBy('sequence')->first();
        if (! $firstStep) {
            throw new LogicException("Published workflow version [{$version->version_no}] has no steps.");
        }

        return DB::transaction(function () use ($definition, $version, $firstStep, $data, $actor): WorkflowInstance {
            $instance = WorkflowInstance::query()->create([
                'workflow_definition_id' => $definition->id,
                'workflow_version_id' => $version->id,
                'subject_type' => $data['subject_type'] ?? 'demo_workflow_record',
                'subject_id' => $data['subject_id'] ?? null,
                'title' => $data['title'],
                'current_phase_id' => $firstStep->workflow_phase_id,
                'current_stage_id' => $firstStep->workflow_stage_id,
                'current_step_id' => $firstStep->id,
                'assigned_department_id' => $data['assigned_department_id'] ?? $definition->owning_department_id,
                'assigned_user_id' => $data['assigned_user_id'] ?? $actor->id,
                'priority' => $data['priority'] ?? 'normal',
                'status' => 'active',
                'is_demo' => (bool) ($data['is_demo'] ?? false),
                'started_at' => now(),
                'due_at' => $firstStep->tat_hours ? now()->addHours($firstStep->tat_hours) : null,
                'created_by' => $actor->id,
            ]);

            $slaPolicy = WorkflowSlaPolicy::query()
                ->where('workflow_version_id', $version->id)
                ->where('is_active', true)
                ->first();

            if ($slaPolicy) {
                WorkflowSlaInstance::query()->create([
                    'workflow_instance_id' => $instance->id,
                    'sla_policy_id' => $slaPolicy->id,
                    'status' => 'on_track',
                    'started_at' => now(),
                    'warning_at' => now()->addHours($slaPolicy->warning_hours),
                    'due_at' => now()->addHours($slaPolicy->deadline_hours),
                ]);
            }

            $this->auditLogger->log(
                action: 'workflow_instance.created',
                resourceType: WorkflowInstance::class,
                resourceId: $instance->id,
                previousValues: null,
                newValues: ['reference_no' => $instance->reference_no, 'version_no' => $version->version_no],
                actor: $actor,
            );

            DB::afterCommit(function () use ($instance, $firstStep): void {
                event(new WorkflowSynchronized(
                    instanceUuid: $instance->uuid,
                    departmentId: $instance->assigned_department_id,
                    assignedUserId: $instance->assigned_user_id,
                    eventType: 'workflow.instance_created',
                    stageCode: $firstStep->step_code,
                    timestamp: now()->toIso8601String(),
                ));
            });

            return $instance;
        });
    }
}
