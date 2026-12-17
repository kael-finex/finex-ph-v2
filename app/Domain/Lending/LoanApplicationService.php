<?php

namespace App\Domain\Lending;

use App\Domain\Audit\AuditLogger;
use App\Domain\Workflow\WorkflowInstanceService;
use App\Domain\Workflow\WorkflowTransitionService;
use App\Events\WorkflowSynchronized;
use App\Models\Client;
use App\Models\Department;
use App\Models\DepartmentHandoff;
use App\Models\LoanApplication;
use App\Models\LoanDocumentation;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowTransition;
use App\Notifications\SystemSecurityNotification;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LoanApplicationService
{
    public function __construct(
        private readonly WorkflowInstanceService $workflowInstanceService,
        private readonly WorkflowTransitionService $workflowTransitionService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createApplication(array $data, User $actor): LoanApplication
    {
        return DB::transaction(function () use ($data, $actor): LoanApplication {
            $primaryClient = Client::query()->with('corporateClient')->findOrFail($data['primary_client_id']);
            $crDept = Department::query()->where('code', 'DEPT-CR')->first();

            $bp001 = WorkflowDefinition::query()->where('code', 'BP-001')->firstOrFail();

            $app = LoanApplication::query()->create([
                'primary_client_id' => $primaryClient->id,
                'corporate_client_id' => $data['corporate_client_id'] ?? $primaryClient->corporateClient?->id,
                'industry_id' => $data['industry_id'] ?? null,
                'loan_product_name' => $data['loan_product_name'] ?? 'Business Loan',
                'requested_amount' => $data['requested_amount'],
                'currency' => 'PHP',
                'requested_term_months' => $data['requested_term_months'] ?? null,
                'loan_purpose' => $data['loan_purpose'],
                'assigned_cro_id' => $data['assigned_cro_id'] ?? $actor->id,
                'assigned_department_id' => $crDept?->id,
                'current_phase_code' => 'PHASE-A',
                'current_step_code' => 'BP-001-S01',
                'status' => 'draft',
                'priority' => $data['priority'] ?? 'normal',
                'submitted_at' => now(),
                'created_by' => $actor->id,
            ]);

            $app->borrowers()->syncWithoutDetaching([
                $primaryClient->id => ['borrower_role' => 'primary'],
            ]);

            foreach (($data['co_borrower_ids'] ?? []) as $coId) {
                if ((int) $coId !== $primaryClient->id) {
                    $app->borrowers()->syncWithoutDetaching([
                        (int) $coId => ['borrower_role' => 'co_borrower'],
                    ]);
                }
            }

            $instance = $this->workflowInstanceService->create($bp001, [
                'subject_type' => 'loan_application',
                'subject_id' => $app->id,
                'title' => "{$app->application_no} — {$primaryClient->display_name}",
                'assigned_department_id' => $crDept?->id,
                'assigned_user_id' => $app->assigned_cro_id,
                'priority' => $app->priority,
            ], $actor);

            $app->update([
                'workflow_instance_id' => $instance->id,
                'current_phase_code' => $instance->currentPhase?->code ?? 'PHASE-A',
                'current_step_code' => $instance->currentStep?->step_code ?? 'BP-001-S01',
                'due_at' => $instance->due_at,
            ]);

            LoanDocumentation::query()->create([
                'loan_application_id' => $app->id,
            ]);

            $this->auditLogger->log(
                action: 'loan_application.created',
                resourceType: LoanApplication::class,
                resourceId: $app->id,
                previousValues: null,
                newValues: [
                    'application_no' => $app->application_no,
                    'requested_amount' => (string) $app->requested_amount,
                    'status' => $app->status,
                ],
                actor: $actor,
            );

            return $app->fresh(['primaryClient', 'workflowInstance']);
        });
    }

    public function endorseToCad(LoanApplication $app, User $actor, ?string $notes = null): LoanApplication
    {
        if (! in_array($app->status, ['draft', 'returned'], true)) {
            throw new InvalidArgumentException("Only draft or returned applications can be endorsed to CAD (current status: {$app->status}).");
        }

        return DB::transaction(function () use ($app, $actor, $notes): LoanApplication {
            $crDept = Department::query()->where('code', 'DEPT-CR')->first();
            $cadDept = Department::query()->where('code', 'DEPT-CAD')->firstOrFail();

            $prevStatus = $app->status;
            $app->update([
                'status' => 'endorsed',
                'endorsed_at' => now(),
                'assigned_department_id' => $cadDept->id,
                'version_lock' => $app->version_lock + 1,
            ]);

            if ($app->workflowInstance) {
                $app->workflowInstance->update([
                    'assigned_department_id' => $cadDept->id,
                ]);
            }

            DepartmentHandoff::query()->create([
                'loan_application_id' => $app->id,
                'from_department_id' => $crDept?->id ?? $cadDept->id,
                'to_department_id' => $cadDept->id,
                'initiated_by' => $actor->id,
                'status' => 'pending',
                'notes' => $notes ?? 'CRO endorsement pack submitted to CAD.',
                'handed_off_at' => now(),
            ]);

            $this->auditLogger->log(
                action: 'loan_application.endorsed_to_cad',
                resourceType: LoanApplication::class,
                resourceId: $app->id,
                previousValues: ['status' => $prevStatus],
                newValues: ['status' => 'endorsed', 'assigned_department_id' => $cadDept->id],
                actor: $actor,
            );

            DB::afterCommit(function () use ($app): void {
                if ($app->workflowInstance) {
                    event(new WorkflowSynchronized(
                        instanceUuid: $app->workflowInstance->uuid,
                        departmentId: $app->assigned_department_id,
                        assignedUserId: $app->assigned_cad_id ?? $app->assigned_cro_id,
                        eventType: 'loan_application.endorsed',
                        stageCode: $app->current_phase_code,
                        timestamp: now()->toIso8601String(),
                    ));
                }
            });

            return $app->fresh();
        });
    }

    public function cadIntakeDecision(LoanApplication $app, string $decision, ?string $reason, User $actor): LoanApplication
    {
        if (! in_array($decision, ['accept', 'return'], true)) {
            throw new InvalidArgumentException('Invalid CAD intake decision.');
        }

        if ($decision === 'return' && trim((string) $reason) === '') {
            throw new InvalidArgumentException('A return reason is required when returning an application to CRO.');
        }

        return DB::transaction(function () use ($app, $decision, $reason, $actor): LoanApplication {
            $crDept = Department::query()->where('code', 'DEPT-CR')->first();
            $cadDept = Department::query()->where('code', 'DEPT-CAD')->first();
            $prevStatus = $app->status;

            $pendingHandoff = DepartmentHandoff::query()
                ->where('loan_application_id', $app->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first();

            if ($decision === 'accept') {
                $app->update([
                    'status' => 'in_assessment',
                    'assigned_cad_id' => $app->assigned_cad_id ?? $actor->id,
                    'assigned_department_id' => $cadDept?->id,
                    'version_lock' => $app->version_lock + 1,
                ]);
                if ($pendingHandoff) {
                    $pendingHandoff->update([
                        'status' => 'acknowledged',
                        'acknowledged_by' => $actor->id,
                        'acknowledged_at' => now(),
                    ]);
                }
            } else {
                $app->update([
                    'status' => 'returned',
                    'assigned_department_id' => $crDept?->id,
                    'version_lock' => $app->version_lock + 1,
                ]);
                if ($pendingHandoff) {
                    $pendingHandoff->update([
                        'status' => 'returned',
                        'acknowledged_by' => $actor->id,
                        'return_reason' => $reason,
                        'acknowledged_at' => now(),
                    ]);
                }
            }

            $this->auditLogger->log(
                action: $decision === 'accept' ? 'loan_application.cad_accepted' : 'loan_application.cad_returned',
                resourceType: LoanApplication::class,
                resourceId: $app->id,
                previousValues: ['status' => $prevStatus],
                newValues: ['status' => $app->status, 'reason' => $reason],
                actor: $actor,
            );

            DB::afterCommit(function () use ($app, $decision): void {
                if ($app->workflowInstance) {
                    event(new WorkflowSynchronized(
                        instanceUuid: $app->workflowInstance->uuid,
                        departmentId: $app->assigned_department_id,
                        assignedUserId: $app->assigned_cad_id ?? $app->assigned_cro_id,
                        eventType: "loan_application.cad_{$decision}",
                        stageCode: $app->current_phase_code,
                        timestamp: now()->toIso8601String(),
                    ));
                }
            });

            return $app->fresh();
        });
    }

    public function transition(
        LoanApplication $app,
        int $transitionId,
        ?int $expectedVersionLock,
        ?string $reason,
        User $actor,
        ?int $overrideId = null,
    ): LoanApplication {
        $instance = $app->workflowInstance;
        if (! $instance) {
            throw new InvalidArgumentException('Loan application has no active workflow instance.');
        }

        $transition = WorkflowTransition::query()->findOrFail($transitionId);

        $updatedInstance = $this->workflowTransitionService->transition(
            instance: $instance,
            transition: $transition,
            actor: $actor,
            expectedVersionLock: $expectedVersionLock,
            reason: $reason,
            overrideId: $overrideId,
        );

        $updatedInstance->load(['currentPhase', 'currentStep']);
        $phaseCode = $updatedInstance->currentPhase?->code ?? $app->current_phase_code;
        $stepCode = $updatedInstance->currentStep?->step_code ?? $app->current_step_code;

        $returnDepartmentId = $transition->transition_type === 'return'
            ? Department::query()->where('code', 'DEPT-CR')->value('id')
            : $app->assigned_department_id;

        $app->update([
            'current_phase_code' => $phaseCode,
            'current_step_code' => $stepCode,
            'status' => $transition->transition_type === 'return'
                ? 'returned'
                : ($phaseCode === 'PHASE-G' && $updatedInstance->currentStep?->is_terminal ? 'closed' : 'in_assessment'),
            'return_count' => $transition->transition_type === 'return' ? $app->return_count + 1 : $app->return_count,
            'last_return_reason' => $transition->transition_type === 'return' ? $reason : $app->last_return_reason,
            'assigned_department_id' => $returnDepartmentId,
            'version_lock' => $updatedInstance->version_lock,
        ]);

        if ($transition->transition_type === 'return' && $app->workflowInstance && $returnDepartmentId !== null) {
            $app->workflowInstance->update([
                'assigned_department_id' => $returnDepartmentId,
                'assigned_user_id' => $app->assigned_cro_id,
            ]);
        }
        if ($transition->transition_type === 'return' && $app->assignedCro) {
            $app->assignedCro->notify(new SystemSecurityNotification(
                title: "Application {$app->application_no} returned for correction",
                category: 'lending',
                severity: 'warning',
            ));
        }

        return $app->fresh(['primaryClient', 'workflowInstance.currentPhase', 'workflowInstance.currentStep']);
    }
}
