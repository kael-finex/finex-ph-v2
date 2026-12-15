<?php

namespace App\Domain\Pipeline;

use App\Domain\Audit\AuditLogger;
use App\Domain\Clients\ClientService;
use App\Domain\Lending\IndustryChecklistService;
use App\Events\WorkflowSynchronized;
use App\Models\Client;
use App\Models\CommunicationLog;
use App\Models\CreditApprovalMemo;
use App\Models\CreditCommitteeReview;
use App\Models\Department;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

class PipelineTransitionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ClientService $clientService,
        private readonly IndustryChecklistService $industryChecklistService,
    ) {}

    public function transitionLead(
        Lead $lead,
        string $targetStage,
        User $actor,
        ?int $expectedVersionLock = null,
        ?string $lostReason = null,
    ): Lead {
        if (! $actor->can('crm.update')) {
            throw new LogicException('Unauthorized to update lead stage.');
        }

        return DB::transaction(function () use ($lead, $targetStage, $actor, $expectedVersionLock, $lostReason) {
            $locked = Lead::query()->whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if ($expectedVersionLock !== null && (int) $locked->version_lock !== $expectedVersionLock) {
                throw new LogicException('Lead was modified by another user. Refresh and retry.');
            }

            if ($locked->stage === 'converted') {
                throw new LogicException('Converted leads cannot be moved to another stage.');
            }

            $currentStageDef = PipelineStage::query()
                ->where('pipeline_key', 'leads_provisional')
                ->where('stage_key', $locked->stage)
                ->first();

            $targetStageDef = PipelineStage::query()
                ->where('pipeline_key', 'leads_provisional')
                ->where('stage_key', $targetStage)
                ->where('is_active', true)
                ->firstOrFail();

            if ($currentStageDef && is_array($currentStageDef->allowed_transitions) && $currentStageDef->stage_key !== $targetStage) {
                if (! in_array($targetStage, $currentStageDef->allowed_transitions, true)) {
                    throw new LogicException("Transition from [{$currentStageDef->label}] to [{$targetStageDef->label}] is not permitted.");
                }
            }

            if ($targetStage === 'lost' && trim((string) $lostReason) === '') {
                throw new LogicException('A lost reason is required when marking a lead as Lost.');
            }

            $prev = $locked->stage;
            $locked->update([
                'stage' => $targetStage,
                'lost_reason' => $targetStage === 'lost' ? trim((string) $lostReason) : $locked->lost_reason,
                'last_contacted_at' => in_array($targetStage, ['contacted', 'follow_up', 'interested'], true) ? now() : $locked->last_contacted_at,
                'version_lock' => (int) $locked->version_lock + 1,
            ]);

            $this->auditLogger->log('crm_lead.stage_updated', Lead::class, $locked->id, ['stage' => $prev], ['stage' => $targetStage], $actor);

            DB::afterCommit(function () use ($locked, $actor, $targetStage) {
                event(new WorkflowSynchronized(
                    instanceUuid: (string) $locked->uuid,
                    departmentId: $locked->assigned_department_id,
                    assignedUserId: $locked->assigned_cro_id ?? $actor->id,
                    eventType: 'lead.stage_updated',
                    stageCode: $targetStage,
                    timestamp: now()->toIso8601String(),
                ));
            });

            return $locked->fresh(['assignedCro', 'industry', 'convertedClient', 'convertedOpportunity']);
        });
    }

    public function convertLeadToOpportunity(Lead $lead, User $actor): LoanApplication
    {
        if (! $actor->can('crm.convert')) {
            throw new LogicException('Unauthorized to convert leads.');
        }

        return DB::transaction(function () use ($lead, $actor) {
            $locked = Lead::query()->whereKey($lead->id)->lockForUpdate()->firstOrFail();

            // Idempotent check: return existing converted opportunity if already converted
            if ($locked->converted_opportunity_id) {
                return LoanApplication::query()->findOrFail($locked->converted_opportunity_id);
            }

            if (trim((string) $locked->company_or_name) === '') {
                throw new LogicException('Lead name or company is required before conversion.');
            }

            // Identify or create authorized client record
            $client = $locked->converted_client_id
                ? Client::query()->findOrFail($locked->converted_client_id)
                : $this->clientService->createClient([
                    'client_type' => 'corporate',
                    'registered_name' => $locked->company_or_name,
                    'email' => $locked->email,
                    'mobile_number' => $locked->phone,
                    'primary_address' => $locked->business_address,
                    'industry_id' => $locked->industry_id,
                    'assigned_cro_id' => $locked->assigned_cro_id ?? $actor->id,
                ], $actor);

            $salesDept = Department::query()->where('code', 'DEPT-SALES')->first();

            $opportunity = LoanApplication::query()->create([
                'primary_client_id' => $client->id,
                'lead_id' => $locked->id,
                'industry_id' => $locked->industry_id,
                'loan_product_name' => 'Business Expansion Loan',
                'requested_amount' => $locked->estimated_amount ?? '0.00',
                'requested_term_months' => 12,
                'loan_purpose' => $locked->loan_purpose ?: ($locked->first_call_notes ?: 'Business Financing'),
                'assigned_cro_id' => $locked->assigned_cro_id ?? $actor->id,
                'assigned_department_id' => $locked->assigned_department_id ?? $salesDept?->id,
                'current_phase_code' => 'A',
                'current_step_code' => 'STEP_01',
                'status' => 'intake',
                'opportunity_stage' => 'new',
                'priority' => $locked->priority ?? 'normal',
                'created_by' => $actor->id,
            ]);

            // Carry over industry checklist template, statuses, remarks, and documents
            $this->industryChecklistService->carryOverChecklistToOpportunity($locked, $opportunity, $actor);

            // Preserve initial notes into CommunicationLog for the new Opportunity
            if ($locked->first_call_notes) {
                CommunicationLog::query()->create([
                    'client_id' => $client->id,
                    'loan_application_id' => $opportunity->id,
                    'channel' => 'phone',
                    'direction' => 'outbound',
                    'summary' => "[Converted from {$locked->lead_code}] {$locked->first_call_notes}",
                    'logged_by' => $actor->id,
                    'logged_at' => now(),
                ]);
            }

            $locked->update([
                'converted_client_id' => $client->id,
                'converted_opportunity_id' => $opportunity->id,
                'converted_at' => now(),
                'converted_by' => $actor->id,
                'stage' => 'converted',
                'version_lock' => (int) $locked->version_lock + 1,
            ]);

            $this->auditLogger->log('crm_lead.converted_to_opportunity', Lead::class, $locked->id, null, [
                'client_id' => $client->id,
                'opportunity_id' => $opportunity->id,
                'application_no' => $opportunity->application_no,
            ], $actor);

            DB::afterCommit(function () use ($opportunity, $actor) {
                event(new WorkflowSynchronized(
                    instanceUuid: (string) $opportunity->uuid,
                    departmentId: $opportunity->assigned_department_id,
                    assignedUserId: $opportunity->assigned_cro_id ?? $actor->id,
                    eventType: 'opportunity.created_from_lead',
                    stageCode: 'new',
                    timestamp: now()->toIso8601String(),
                ));
            });

            return $opportunity;
        });
    }

    public function transitionOpportunity(
        LoanApplication $opportunity,
        string $targetStage,
        User $actor,
        ?int $expectedVersionLock = null,
        ?string $lostReason = null,
    ): LoanApplication {
        if (! $actor->can('loan-applications.update') && ! $actor->can('workflow-instances.transition')) {
            throw new LogicException('Unauthorized to transition opportunity stage.');
        }

        return DB::transaction(function () use ($opportunity, $targetStage, $actor, $expectedVersionLock, $lostReason) {
            $locked = LoanApplication::query()->whereKey($opportunity->id)->lockForUpdate()->firstOrFail();

            if ($expectedVersionLock !== null && (int) $locked->version_lock !== $expectedVersionLock) {
                throw new LogicException('Opportunity was modified by another user. Refresh and retry.');
            }

            if ($locked->disbursed_outcome !== null && $targetStage === 'lost') {
                throw new LogicException('Disbursed opportunities cannot be marked as Lost.');
            }

            $currentStageDef = PipelineStage::query()
                ->where('pipeline_key', 'opportunities')
                ->where('stage_key', $locked->opportunity_stage)
                ->first();

            $targetStageDef = PipelineStage::query()
                ->where('pipeline_key', 'opportunities')
                ->where('stage_key', $targetStage)
                ->where('is_active', true)
                ->firstOrFail();

            if ($currentStageDef && is_array($currentStageDef->allowed_transitions) && $currentStageDef->stage_key !== $targetStage) {
                if (! in_array($targetStage, $currentStageDef->allowed_transitions, true)) {
                    throw new LogicException("Transition from [{$currentStageDef->label}] to [{$targetStageDef->label}] is not permitted.");
                }
            }

            // Enforce backend business & approval gates
            if ($targetStage === 'for_approval' && $locked->status === 'returned_to_cro') {
                throw new LogicException('Cannot move to For approval while application is returned to CRO for missing documents.');
            }

            if ($targetStage === 'contracted') {
                $hasApprovalPerm = $actor->can('approvals.decide') || $actor->can('credit-committee.decide');
                $hasApprovedDecision = CreditCommitteeReview::query()
                    ->where('loan_application_id', $locked->id)
                    ->whereIn('decision', ['approved', 'conditionally_approved'])
                    ->exists()
                    || CreditApprovalMemo::query()
                        ->where('loan_application_id', $locked->id)
                        ->where('status', 'approved')
                        ->exists();

                if (! $hasApprovalPerm || ! $hasApprovedDecision) {
                    throw new LogicException('Moving to Contracted requires both approval authority and a recorded approved Credit Committee decision or Credit Approval Memo.');
                }
            }

            if ($targetStage === 'for_disbursement') {
                $hasConfirmedInsurance = $locked->insuranceRecords()
                    ->where('status', 'policy_confirmed')
                    ->exists()
                    || $locked->pioneerDeclarations()
                        ->whereIn('status', ['confirmed', 'issued', 'approved'])
                        ->exists();

                if ($locked->opportunity_stage === 'awaiting_insurance' && ! $hasConfirmedInsurance) {
                    throw new LogicException('Cannot move to For disbursement until insurance is confirmed (policy_confirmed).');
                }
            }

            if ($targetStage === 'lost' && trim((string) $lostReason) === '') {
                throw new LogicException('A lost reason is required when marking an opportunity as Lost.');
            }

            $prev = $locked->opportunity_stage;
            $locked->update([
                'opportunity_stage' => $targetStage,
                'lost_reason' => $targetStage === 'lost' ? trim((string) $lostReason) : $locked->lost_reason,
                'status' => $targetStage === 'lost' ? 'rejected' : $locked->status,
                'version_lock' => (int) $locked->version_lock + 1,
            ]);

            $this->auditLogger->log('opportunity.stage_updated', LoanApplication::class, $locked->id, ['opportunity_stage' => $prev], ['opportunity_stage' => $targetStage], $actor);

            DB::afterCommit(function () use ($locked, $actor, $targetStage) {
                event(new WorkflowSynchronized(
                    instanceUuid: (string) $locked->uuid,
                    departmentId: $locked->assigned_department_id,
                    assignedUserId: $locked->assigned_cad_id ?? $locked->assigned_cro_id ?? $actor->id,
                    eventType: 'opportunity.stage_updated',
                    stageCode: $targetStage,
                    timestamp: now()->toIso8601String(),
                ));
            });

            return $locked->fresh();
        });
    }
}
