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
use App\Models\RecordActivity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        ?string $remarks = null,
    ): Lead {
        if (! $actor->can('crm.update')) {
            throw new LogicException('Unauthorized to update lead stage.');
        }

        return DB::transaction(function () use ($lead, $targetStage, $actor, $expectedVersionLock, $lostReason, $remarks) {
            $locked = Lead::query()->whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if (
                $actor->hasRole('User')
                && ! $actor->hasAnyRole(['Client Relations Officer', 'Sales Manager', 'Chief Executive Officer', 'Chief Operating Officer'])
                && (int) $locked->assigned_cro_id !== (int) $actor->id
            ) {
                throw new LogicException('User role may only transition Leads assigned to them.');
            }

            if ($expectedVersionLock !== null && (int) $locked->version_lock !== $expectedVersionLock) {
                throw new LogicException('Lead was modified by another user. Refresh and retry.');
            }

            if ($locked->stage === 'converted') {
                throw new LogicException('Converted leads cannot be moved to another stage.');
            }

            if ($targetStage === 'converted') {
                throw new LogicException('Leads cannot be manually moved to Converted / Won. Execute Convert to Opportunity from the Complete stage.');
            }

            $currentStageDef = PipelineStage::query()
                ->where('pipeline_key', 'leads_provisional')
                ->where('stage_key', $locked->stage)
                ->first();

            $targetStageDef = PipelineStage::query()
                ->where('pipeline_key', 'leads_provisional')
                ->where('stage_key', $targetStage)
                ->where('is_active', true)
                ->whereNull('archived_at')
                ->firstOrFail();

            if ($currentStageDef && is_array($currentStageDef->allowed_transitions) && $currentStageDef->stage_key !== $targetStage) {
                if (! in_array($targetStage, $currentStageDef->allowed_transitions, true)) {
                    throw new LogicException("Transition from [{$currentStageDef->label}] to [{$targetStageDef->label}] is not permitted.");
                }
            }

            $this->assertStagePolicyConfig($targetStageDef, $locked, $actor, $remarks ?? $lostReason);

            if ($targetStage === 'lost' && trim((string) $lostReason) === '') {
                throw new LogicException('A lost reason is required when marking a lead as Lost.');
            }

            if ($targetStage === 'complete') {
                $this->assertEndorsementPackCollected($locked);
            }

            $prev = $locked->stage;
            $locked->update([
                'stage' => $targetStage,
                'stage_entered_at' => $prev !== $targetStage ? now() : $locked->stage_entered_at,
                'lost_reason' => $targetStage === 'lost' ? trim((string) $lostReason) : $locked->lost_reason,
                'last_contacted_at' => $targetStage === 'contacted' ? now() : $locked->last_contacted_at,
                'version_lock' => (int) $locked->version_lock + 1,
            ]);

            $this->executeStageAutomation($targetStageDef, $locked, $actor);

            $this->auditLogger->log('crm_lead.stage_updated', Lead::class, $locked->id, ['stage' => $prev], ['stage' => $targetStage, 'remarks' => $remarks], $actor);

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

            if (
                $actor->hasRole('User')
                && ! $actor->hasAnyRole(['Client Relations Officer', 'Sales Manager', 'Chief Executive Officer', 'Chief Operating Officer'])
                && (int) $locked->assigned_cro_id !== (int) $actor->id
            ) {
                throw new LogicException('User role may only transition Leads assigned to them.');
            }

            // Idempotent check: return existing converted opportunity if already converted
            if ($locked->converted_opportunity_id) {
                return LoanApplication::query()->findOrFail($locked->converted_opportunity_id);
            }

            if ($locked->stage !== 'complete') {
                throw new LogicException('Lead must be in the Complete stage before converting to an Opportunity.');
            }

            $this->assertEndorsementPackCollected($locked);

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
                'stage_entered_at' => now(),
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
        ?string $remarks = null,
    ): LoanApplication {
        if (! $actor->can('loan-applications.transition') && ! $actor->can('loan-applications.update') && ! $actor->can('workflow-instances.transition')) {
            throw new LogicException('Unauthorized to transition opportunity stage.');
        }

        return DB::transaction(function () use ($opportunity, $targetStage, $actor, $expectedVersionLock, $lostReason, $remarks) {
            $locked = LoanApplication::query()->whereKey($opportunity->id)->lockForUpdate()->firstOrFail();

            if ($expectedVersionLock !== null && (int) $locked->version_lock !== $expectedVersionLock) {
                throw new LogicException('Opportunity was modified by another user. Refresh and retry.');
            }

            if ($locked->disbursed_outcome !== null && $targetStage === 'lost') {
                throw new LogicException('Disbursed opportunities cannot be marked as Lost.');
            }

            $this->assertOpportunityStageRole($locked->opportunity_stage, $targetStage, $actor);

            $currentStageDef = PipelineStage::query()
                ->where('pipeline_key', 'opportunities')
                ->where('stage_key', $locked->opportunity_stage)
                ->first();

            $targetStageDef = PipelineStage::query()
                ->where('pipeline_key', 'opportunities')
                ->where('stage_key', $targetStage)
                ->where('is_active', true)
                ->whereNull('archived_at')
                ->firstOrFail();

            if ($currentStageDef && is_array($currentStageDef->allowed_transitions) && $currentStageDef->stage_key !== $targetStage) {
                if (! in_array($targetStage, $currentStageDef->allowed_transitions, true)) {
                    throw new LogicException("Transition from [{$currentStageDef->label}] to [{$targetStageDef->label}] is not permitted.");
                }
            }

            $this->assertStagePolicyConfig($targetStageDef, $locked, $actor, $remarks ?? $lostReason);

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
                $this->assertDisbursementReadiness($locked);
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

            $this->executeStageAutomation($targetStageDef, $locked, $actor);

            $this->auditLogger->log('opportunity.stage_updated', LoanApplication::class, $locked->id, ['opportunity_stage' => $prev], ['opportunity_stage' => $targetStage, 'remarks' => $remarks], $actor);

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

    private function assertEndorsementPackCollected(Lead $lead): void
    {
        if (! $lead->checklistItems()->where('is_superseded', false)->exists()) {
            return;
        }

        $missing = $lead->checklistItems()
            ->where('is_superseded', false)
            ->where('pack_group', 'endorsement')
            ->where('requirement_level', 'required')
            ->whereNotIn('status', ['received', 'verified', 'not_applicable'])
            ->count();

        if ($missing > 0) {
            throw new LogicException("{$missing} mandatory Endorsement Pack requirement(s) must be collected or marked Not Applicable before advancing.");
        }
    }

    private function assertOpportunityStageRole(string $currentStage, string $targetStage, User $actor): void
    {
        // Technical administrators cannot bypass business stage approvals
        if ($actor->hasRole('Developer') && ! $actor->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department'])) {
            throw new LogicException('Developer technical role cannot perform operational Opportunity stage transitions.');
        }

        $isOfficialOppRole = $actor->hasAnyRole([
            'Credit Assessment Department',
            'Credit Investigator',
            'Chief Executive Officer',
            'Chief Operating Officer',
            'Human Resources',
        ]);

        if (! $isOfficialOppRole) {
            return;
        }

        if (in_array($currentStage, ['new', 'scheduled', 'ongoing'], true) && in_array($targetStage, ['scheduled', 'ongoing', 'for_approval'], true)) {
            if (! $actor->hasAnyRole(['Credit Assessment Department', 'Credit Investigator'])) {
                throw new LogicException('Only CAD or Credit Investigator may transition For Schedule, Scheduled, or Gather complete documents.');
            }
        }

        if ($currentStage === 'for_approval' && in_array($targetStage, ['contracted', 'ongoing', 'lost'], true)) {
            if (! $actor->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer'])) {
                throw new LogicException('Only CEO or COO may decide For Approval transitions.');
            }
        }

        if ($currentStage === 'contracted' && in_array($targetStage, ['awaiting_insurance', 'lost'], true)) {
            if (! $actor->hasRole('Credit Assessment Department')) {
                throw new LogicException('Only CAD may transition Processing Contract.');
            }
        }

        if ($targetStage === 'for_disbursement') {
            if (! $actor->hasAnyRole(['Credit Assessment Department', 'Human Resources'])) {
                throw new LogicException('Only CAD or HR may transition an application to Disbursement.');
            }
        }

        if ($currentStage === 'awaiting_insurance' && in_array($targetStage, ['for_disbursement', 'lost'], true)) {
            if (! $actor->hasAnyRole(['Credit Assessment Department', 'Human Resources'])) {
                throw new LogicException('Only CAD or HR may transition Processing Insurance.');
            }
        }
    }

    private function assertDisbursementReadiness(LoanApplication $locked): void
    {
        $hasApprovedDecision = CreditCommitteeReview::query()
            ->where('loan_application_id', $locked->id)
            ->whereIn('decision', ['approved', 'conditionally_approved'])
            ->exists()
            || CreditApprovalMemo::query()
                ->where('loan_application_id', $locked->id)
                ->where('status', 'approved')
                ->exists();

        if (! $hasApprovedDecision) {
            throw new LogicException('Cannot move to Disbursement without an approved Credit Committee decision or Credit Approval Memo.');
        }

        $doc = $locked->documentation()->first();
        if (! $doc || $doc->client_approval_status !== 'client_approved' || $doc->signing_status !== 'signed') {
            throw new LogicException('Cannot move to Disbursement until client confirmation and signed contract are recorded.');
        }

        $hasConfirmedInsurance = $locked->insuranceRecords()
            ->where('status', 'policy_confirmed')
            ->exists()
            || $locked->pioneerDeclarations()
                ->whereIn('status', ['confirmed', 'issued', 'approved'])
                ->exists();

        if (! $hasConfirmedInsurance) {
            throw new LogicException('Cannot move to Disbursement until insurance is confirmed (policy_confirmed).');
        }

        $missingMandatory = $locked->checklistItems()
            ->where('requirement_level', 'required')
            ->whereNotIn('status', ['verified', 'not_applicable'])
            ->count();

        if ($missingMandatory > 0) {
            throw new LogicException("Cannot move to Disbursement while {$missingMandatory} mandatory checklist requirement(s) remain unverified.");
        }
    }

    private function assertStagePolicyConfig(
        PipelineStage $targetStageDef,
        Lead|LoanApplication $record,
        User $actor,
        ?string $remarks,
    ): void {
        $permissions = $targetStageDef->stage_permissions;
        if (is_array($permissions) && $permissions !== []) {
            $allowedRoles = array_values(array_filter(
                isset($permissions['allowed_roles']) && is_array($permissions['allowed_roles'])
                    ? $permissions['allowed_roles']
                    : $permissions,
                fn ($role): bool => is_string($role) && trim($role) !== ''
            ));

            if ($allowedRoles !== [] && ! $actor->hasAnyRole($allowedRoles)) {
                throw new LogicException("Your role is not permitted by stage policy to move records into [{$targetStageDef->label}].");
            }
        }

        if ($targetStageDef->required_remarks && trim((string) $remarks) === '') {
            throw new LogicException("Remarks are required when moving to [{$targetStageDef->label}].");
        }

        $requirements = is_array($targetStageDef->stage_requirements) ? $targetStageDef->stage_requirements : [];
        foreach ($requirements as $req) {
            if (! is_string($req)) {
                continue;
            }
            if ($record instanceof Lead) {
                match ($req) {
                    'assigned_cro' => $record->assigned_cro_id !== null ?: throw new LogicException('Assigned CRO is required for this stage.'),
                    'contact_info' => (trim((string) $record->phone) !== '' || trim((string) $record->email) !== '') ?: throw new LogicException('Contact phone or email is required for this stage.'),
                    'business_info' => (trim((string) $record->company_or_name) !== '' && $record->industry_id !== null) ?: throw new LogicException('Business name and industry are required for this stage.'),
                    'estimated_amount', 'requested_amount' => ((float) $record->estimated_amount > 0) ?: throw new LogicException('Estimated loan amount must be greater than zero for this stage.'),
                    'endorsement_pack' => $this->assertEndorsementPackCollected($record),
                    default => null,
                };
            } else {
                match ($req) {
                    'assigned_cad' => $record->assigned_cad_id !== null ?: throw new LogicException('Assigned CAD officer is required for this stage.'),
                    'assigned_investigator' => $record->assigned_investigator_id !== null ?: throw new LogicException('Assigned Credit Investigator is required for this stage.'),
                    'endorsement_pack' => $record->checklistItems()->where('pack_group', 'endorsement')->where('requirement_level', 'required')->whereNotIn('status', ['received', 'verified', 'not_applicable'])->count() === 0
                        ?: throw new LogicException('Required Endorsement Pack items must be collected before moving to this stage.'),
                    'completion_pack' => $record->checklistItems()->where('pack_group', 'completion')->where('requirement_level', 'required')->whereNotIn('status', ['verified', 'not_applicable'])->count() === 0
                        ?: throw new LogicException('Required Completion Pack items must be verified before moving to this stage.'),
                    default => null,
                };
            }
        }
    }

    private function executeStageAutomation(PipelineStage $targetStageDef, Lead|LoanApplication $record, User $actor): void
    {
        $automation = is_array($targetStageDef->stage_automation) ? $targetStageDef->stage_automation : [];
        if (empty($automation['create_follow_up_task'])) {
            return;
        }

        $assigneeId = $record instanceof Lead
            ? ($record->assigned_cro_id ?? $actor->id)
            : ($record->assigned_cad_id ?? $record->assigned_cro_id ?? $actor->id);

        RecordActivity::query()->create([
            'uuid' => (string) Str::uuid(),
            'activitable_type' => $record::class,
            'activitable_id' => $record->id,
            'assigned_to' => $assigneeId,
            'created_by' => $actor->id,
            'activity_type' => 'follow_up',
            'summary' => Str::limit("Stage follow-up: {$targetStageDef->label}", 240, ''),
            'description' => "Automated non-financial follow-up task created upon entering stage [{$targetStageDef->label}].",
            'scheduled_date' => now()->addDay()->toDateString(),
            'status' => 'pending',
        ]);
    }
}
