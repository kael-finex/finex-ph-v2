<?php

namespace App\Domain\Lending;

use App\Domain\Audit\AuditLogger;
use App\Models\CreditWorkflowOverride;
use App\Models\LoanApplication;
use App\Models\User;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTransition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class CreditWorkflowOverrideService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Record a narrowly-scoped executive exception for a workflow transition.
     *
     * This does not grant authority, waive compliance, or release funds. It only
     * permits the specific transition to bypass its document-completeness gate.
     * Approval, SoD, legal/compliance, insurance and financial controls remain.
     */
    public function create(
        LoanApplication $application,
        WorkflowTransition $transition,
        array $missingRequirements,
        string $reason,
        User $approver,
    ): CreditWorkflowOverride {
        if (! $approver->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer'])) {
            throw new LogicException('Only the CEO or COO may approve a credit workflow override.');
        }

        $reason = trim($reason);
        if (mb_strlen($reason) < 20) {
            throw new LogicException('Override reason must contain at least 20 characters.');
        }

        $missingRequirements = array_values(array_unique(array_filter(array_map(
            static fn ($value): string => trim((string) $value),
            $missingRequirements,
        ))));
        if ($missingRequirements === []) {
            throw new LogicException('At least one missing requirement must be identified.');
        }

        $forbidden = preg_grep('/aml|sanction|pep|legal|insurance|mandatory compliance|financial integrity/i', $missingRequirements);
        if ($forbidden !== false && $forbidden !== []) {
            throw new LogicException('Legal, compliance, insurance and financial-integrity requirements cannot be overridden.');
        }

        $instance = $application->workflowInstance;
        if (! $instance || (int) $transition->workflow_version_id !== (int) $instance->workflow_version_id) {
            throw new LogicException('The requested transition does not belong to this application workflow.');
        }
        if ((int) $transition->from_step_id !== (int) $instance->current_step_id) {
            throw new LogicException('An override can only be created for the application’s current workflow step.');
        }

        $target = $transition->toStep()->first();
        $targetLabel = strtolower((string) ($target?->title ?? '').' '.(string) $transition->code);
        if (preg_match('/disbursement|release|funding|insurance policy/i', $targetLabel)) {
            throw new LogicException('Overrides cannot bypass release, funding or mandatory insurance gates.');
        }

        return DB::transaction(function () use ($application, $instance, $transition, $missingRequirements, $reason, $approver): CreditWorkflowOverride {
            $duplicate = CreditWorkflowOverride::query()
                ->where('workflow_instance_id', $instance->id)
                ->where('workflow_transition_id', $transition->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                throw new LogicException('A pending override already exists for this exact transition.');
            }

            $override = CreditWorkflowOverride::query()->create([
                'uuid' => (string) Str::uuid(),
                'loan_application_id' => $application->id,
                'workflow_instance_id' => $instance->id,
                'workflow_transition_id' => $transition->id,
                'workflow_step_id' => $instance->current_step_id,
                'transition_code' => $transition->code,
                'missing_requirements' => $missingRequirements,
                'reason' => $reason,
                'approved_by' => $approver->id,
                'status' => 'pending',
            ]);

            $this->auditLogger->log(
                'credit_workflow.override_approved',
                CreditWorkflowOverride::class,
                $override->id,
                null,
                [
                    'application_id' => $application->id,
                    'transition_code' => $transition->code,
                    'missing_requirements' => $missingRequirements,
                    'reason' => $reason,
                ],
                $approver,
            );

            return $override->fresh(['approver', 'transition', 'step']);
        });
    }

    public function consume(
        WorkflowInstance $instance,
        WorkflowTransition $transition,
        int $overrideId,
        User $actor,
    ): CreditWorkflowOverride {
        return DB::transaction(function () use ($instance, $transition, $overrideId, $actor): CreditWorkflowOverride {
            $override = CreditWorkflowOverride::query()
                ->whereKey($overrideId)
                ->where('workflow_instance_id', $instance->id)
                ->where('workflow_transition_id', $transition->id)
                ->where('workflow_step_id', $instance->current_step_id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if (! $override) {
                throw new LogicException('The override is missing, already consumed, or does not match this transition.');
            }

            CreditWorkflowOverride::query()->whereKey($override->id)->update([
                'status' => 'consumed',
                'consumed_at' => now(),
                'consumed_by' => $actor->id,
                'updated_at' => now(),
            ]);

            $this->auditLogger->log(
                'credit_workflow.override_consumed',
                CreditWorkflowOverride::class,
                $override->id,
                ['status' => 'pending'],
                ['status' => 'consumed', 'consumed_by' => $actor->id, 'transition_code' => $transition->code],
                $actor,
            );

            return $override->fresh();
        });
    }
}
