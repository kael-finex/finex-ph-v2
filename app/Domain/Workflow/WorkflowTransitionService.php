<?php

namespace App\Domain\Workflow;

use App\Domain\Audit\AuditLogger;
use App\Events\WorkflowSynchronized;
use App\Models\CreditWorkflowOverride;
use App\Models\Document;
use App\Models\RecordComment;
use App\Models\User;
use App\Models\WorkflowApprovalRequest;
use App\Models\WorkflowDocumentRequirement;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTask;
use App\Models\WorkflowTransition;
use App\Models\WorkflowTransitionHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

class WorkflowTransitionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly WorkflowAutomationService $automationService,
    ) {}

    public function transition(
        WorkflowInstance $instance,
        WorkflowTransition $transition,
        User $actor,
        ?int $expectedVersionLock = null,
        ?string $idempotencyKey = null,
        ?string $reason = null,
        ?int $overrideId = null,
    ): WorkflowInstance {
        if (! $actor->isOperational()) {
            throw new LogicException('Account is not active.');
        }

        if (! app()->isLocal() && $actor->requiresMfaEnrollment() && ! $actor->hasEnrolledMfa()) {
            throw new LogicException('Privileged accounts must enroll in MFA before transitioning workflows.');
        }

        if ($instance->assigned_department_id !== null && ! $actor->belongsToDepartment($instance->assigned_department_id) && ! $actor->hasRole('System Administrator')) {
            throw new LogicException('You do not belong to the assigned department for this workflow instance.');
        }

        if ($transition->required_permission && ! $actor->can($transition->required_permission)) {
            throw new LogicException("Missing required permission [{$transition->required_permission}].");
        }

        $idemKey = $idempotencyKey ?: (string) Str::uuid();

        return DB::transaction(function () use ($instance, $transition, $actor, $expectedVersionLock, $idemKey, $reason, $overrideId): WorkflowInstance {
            $existing = WorkflowTransitionHistory::query()->where('idempotency_key', $idemKey)->first();
            if ($existing) {
                return $instance->fresh();
            }

            /** @var WorkflowInstance $locked */
            $locked = WorkflowInstance::query()->whereKey($instance->id)->lockForUpdate()->firstOrFail();

            if ($expectedVersionLock !== null && $locked->version_lock !== $expectedVersionLock) {
                throw new LogicException('Stale record: this workflow card was updated by another user. Refreshing board.');
            }

            if ($locked->status !== 'active') {
                throw new InvalidArgumentException("Workflow instance is [{$locked->status}] and cannot transition.");
            }

            if ($transition->workflow_version_id !== $locked->workflow_version_id) {
                throw new InvalidArgumentException('Transition does not belong to the instance workflow version.');
            }

            if ($transition->from_step_id !== $locked->current_step_id) {
                throw new InvalidArgumentException('Requested transition is not valid from the current workflow step.');
            }

            if ($transition->requires_reason && trim((string) $reason) === '') {
                throw new InvalidArgumentException('A reason is required for this transition.');
            }

            $override = null;
            if ($overrideId !== null) {
                $override = CreditWorkflowOverride::query()
                    ->whereKey($overrideId)
                    ->where('workflow_instance_id', $locked->id)
                    ->where('workflow_transition_id', $transition->id)
                    ->where('workflow_step_id', $locked->current_step_id)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->first();

                if (! $override) {
                    throw new LogicException('The supplied executive override is missing, consumed, or does not match this transition.');
                }
            }

            if ($transition->requires_all_mandatory_docs) {
                $requiredDocTypeIds = WorkflowDocumentRequirement::query()
                    ->where('workflow_step_id', $locked->current_step_id)
                    ->where('is_mandatory', true)
                    ->pluck('document_type_id');

                if ($requiredDocTypeIds->isNotEmpty()) {
                    $verifiedDocTypeIds = Document::query()
                        ->where('workflow_instance_id', $locked->id)
                        ->whereIn('document_type_id', $requiredDocTypeIds)
                        ->where('status', 'verified')
                        ->pluck('document_type_id');

                    if ($requiredDocTypeIds->diff($verifiedDocTypeIds)->isNotEmpty() && $override === null) {
                        throw new LogicException('All mandatory documents for the current step must be verified before transitioning.');
                    }
                }
            }

            if ($transition->requires_all_tasks) {
                $incompleteTasks = WorkflowTask::query()
                    ->where('workflow_instance_id', $locked->id)
                    ->where('workflow_step_id', $locked->current_step_id)
                    ->whereNotIn('status', ['completed', 'cancelled'])
                    ->exists();

                if ($incompleteTasks) {
                    throw new LogicException('All required tasks for the current step must be completed before transitioning.');
                }
            }

            $approvalRefId = null;
            if ($transition->requires_approval || $locked->currentStep?->requires_approval) {
                $approved = WorkflowApprovalRequest::query()
                    ->where('workflow_instance_id', $locked->id)
                    ->where('workflow_step_id', $locked->current_step_id)
                    ->where('status', 'approved')
                    ->latest('decided_at')
                    ->first();

                if (! $approved) {
                    throw new LogicException('An approved independent approval request is required before completing this transition.');
                }

                $approvalRefId = $approved->id;
            }

            $toStep = $transition->toStep()->with('stage')->firstOrFail();
            $fromStepId = $locked->current_step_id;
            $isTerminal = (bool) $toStep->stage?->is_terminal && ! $toStep->outgoingTransitions()->exists();

            $locked->forceFill([
                'current_step_id' => $toStep->id,
                'current_phase_id' => $toStep->workflow_phase_id,
                'current_stage_id' => $toStep->workflow_stage_id,
                'status' => $isTerminal ? 'completed' : 'active',
                'completed_at' => $isTerminal ? now() : null,
                'version_lock' => $locked->version_lock + 1,
            ])->save();

            $history = WorkflowTransitionHistory::query()->create([
                'workflow_instance_id' => $locked->id,
                'workflow_transition_id' => $transition->id,
                'from_step_id' => $fromStepId,
                'to_step_id' => $toStep->id,
                'actor_id' => $actor->id,
                'department_id' => $locked->assigned_department_id,
                'idempotency_key' => $idemKey,
                'reason' => $reason,
                'approval_request_id' => $approvalRefId,
                'correlation_id' => (string) Str::uuid(),
                'transitioned_at' => now(),
            ]);

            if ($override !== null) {
                CreditWorkflowOverride::query()->whereKey($override->id)->update([
                    'status' => 'consumed',
                    'consumed_at' => now(),
                    'consumed_by' => $actor->id,
                    'consumed_transition_history_id' => $history->id,
                    'updated_at' => now(),
                ]);

                $this->auditLogger->log(
                    action: 'credit_workflow.override_consumed',
                    resourceType: CreditWorkflowOverride::class,
                    resourceId: $override->id,
                    previousValues: ['status' => 'pending'],
                    newValues: ['status' => 'consumed', 'consumed_by' => $actor->id, 'transition_code' => $transition->code],
                    actor: $actor,
                );
            }

            RecordComment::query()->create([
                'commentable_type' => WorkflowInstance::class,
                'commentable_id' => $locked->id,
                'author_id' => $actor->id,
                'body' => "Transitioned to [{$toStep->title}]".($reason ? " — {$reason}" : ''),
                'is_system_generated' => true,
            ]);

            $this->auditLogger->log(
                action: 'workflow_instance.transitioned',
                resourceType: WorkflowInstance::class,
                resourceId: $locked->id,
                previousValues: ['step_id' => $fromStepId],
                newValues: ['step_id' => $toStep->id, 'transition_code' => $transition->code, 'override_id' => $override?->id],
                actor: $actor,
            );

            $this->automationService->handleTrigger('workflow.transitioned', $locked, $actor, $idemKey);

            DB::afterCommit(function () use ($locked, $toStep): void {
                event(new WorkflowSynchronized(
                    instanceUuid: $locked->uuid,
                    departmentId: $locked->assigned_department_id,
                    assignedUserId: $locked->assigned_user_id,
                    eventType: 'workflow.stage_changed',
                    stageCode: $toStep->step_code,
                    timestamp: now()->toIso8601String(),
                ));
            });

            return $locked->fresh();
        });
    }
}
