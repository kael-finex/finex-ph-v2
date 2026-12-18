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
use App\Models\DepartmentHandoff;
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
    ): Lead {
        if (! $actor->can('crm.update')) {
            throw new LogicException('Unauthorized to update lead stage.');
        }

        return DB::transaction(function () use ($lead, $targetStage, $actor, $expectedVersionLock, $lostReason) {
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
                ->firstOrFail();

            if ($currentStageDef && is_array($currentStageDef->allowed_transitions) && $currentStageDef->stage_key !== $targetStage) {
                if (! in_array($targetStage, $currentStageDef->allowed_transitions, true)) {
                    throw new LogicException("Transition from [{$currentStageDef->label}] to [{$targetStageDef->label}] is not permitted.");
                }
            }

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

    public function convertLeadToOpportunity(Lead $lead, User $actor, ?string $requirementOverrideReason = null): LoanApplication
    {
        if (! $actor->can('crm.convert')) {
            if (! $this->canOverrideIncompleteRequirements($actor)) {
                throw new LogicException('Unauthorized to convert leads.');
            }
        }

        $requirementOverrideReason = trim((string) $requirementOverrideReason);
        if ($requirementOverrideReason !== '' && ! $this->canOverrideIncompleteRequirements($actor)) {
            throw new LogicException('Only the CEO or COO may approve conversion while required initial requirements remain incomplete.');
        }

        return DB::transaction(function () use ($lead, $actor, $requirementOverrideReason) {
            $locked = Lead::query()->whereKey($lead->id)->lockForUpdate()->firstOrFail();

            $missingEndorsementRequirements = $this->endorsementPackMissing($locked);
            $hasRequirementOverride = $requirementOverrideReason !== '';
            $canConvertBeforeComplete = $hasRequirementOverride && $locked->stage === 'requirements_collected';

            if (
                $actor->hasRole('User')
                && ! $actor->hasAnyRole(['Client Relations Officer', 'Sales Manager', 'Chief Executive Officer', 'Chief Operating Officer'])
                && (int) $locked->assigned_cro_id !== (int) $actor->id
            ) {
                throw new LogicException('User role may only transition Leads assigned to them.');
            }

            // Idempotent check or resubmission after CAD returned Opportunity to Leads
            if ($locked->converted_opportunity_id) {
                $existingOpp = LoanApplication::query()->whereKey($locked->converted_opportunity_id)->lockForUpdate()->firstOrFail();

                if ($existingOpp->status === 'returned_to_cro') {
                    if ($locked->stage !== 'complete' && ! $canConvertBeforeComplete) {
                        throw new LogicException('Lead must be in the Initial Requirements Completed stage before re-submitting to Opportunity.');
                    }

                    if ($missingEndorsementRequirements > 0 && ! $hasRequirementOverride) {
                        $this->assertEndorsementPackCollected($locked);
                    }
                    $this->industryChecklistService->carryOverChecklistToOpportunity($locked, $existingOpp, $actor);

                    $existingOpp->update([
                        'status' => 'in_assessment',
                        'opportunity_stage' => 'review',
                        'current_phase_code' => 'PHASE-A',
                        'current_step_code' => 'REVIEW',
                        'stage_entered_at' => now(),
                        'phase_entered_at' => now(),
                        'handover_at' => now(),
                        'version_lock' => (int) $existingOpp->version_lock + 1,
                    ]);

                    $locked->update([
                        'stage' => 'converted',
                        'stage_entered_at' => now(),
                        'version_lock' => (int) $locked->version_lock + 1,
                    ]);

                    RecordActivity::query()->create([
                        'activitable_type' => LoanApplication::class,
                        'activitable_id' => $existingOpp->id,
                        'assigned_to' => $existingOpp->assigned_cad_id ?? $existingOpp->assigned_cro_id ?? $actor->id,
                        'created_by' => $actor->id,
                        'activity_type' => 'workflow',
                        'summary' => Str::limit("Lead {$locked->lead_code} re-submitted collected requirements back to Opportunity.", 190),
                        'scheduled_date' => now('Asia/Manila')->toDateString(),
                        'status' => 'completed',
                        'completed_at' => now(),
                    ]);

                    $this->auditLogger->log('crm_lead.resubmitted_to_opportunity', Lead::class, $locked->id, null, [
                        'opportunity_id' => $existingOpp->id,
                        'application_no' => $existingOpp->application_no,
                    ], $actor);

                    DB::afterCommit(function () use ($existingOpp, $actor) {
                        event(new WorkflowSynchronized(
                            instanceUuid: (string) $existingOpp->uuid,
                            departmentId: $existingOpp->assigned_department_id,
                            assignedUserId: $existingOpp->assigned_cad_id ?? $existingOpp->assigned_cro_id ?? $actor->id,
                            eventType: 'opportunity.resubmitted_from_lead',
                            stageCode: $existingOpp->opportunity_stage,
                            timestamp: now()->toIso8601String(),
                        ));
                    });
                }

                return $existingOpp->fresh();
            }

            if ($locked->stage !== 'complete' && ! $canConvertBeforeComplete) {
                throw new LogicException('Lead must be in the Complete stage before converting to an Opportunity.');
            }

            if ($missingEndorsementRequirements > 0 && ! $hasRequirementOverride) {
                $this->assertEndorsementPackCollected($locked);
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
                    'phone' => $locked->phone,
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
                'current_phase_code' => 'PHASE-A',
                'current_step_code' => 'REVIEW',
                'status' => 'intake',
                'opportunity_stage' => 'review',
                'priority' => $locked->priority ?? 'normal',
                'stage_entered_at' => now(),
                'phase_entered_at' => now(),
                'handover_at' => now(),
                'endorsed_at' => now(),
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

            $fromDepartment = $locked->assigned_department_id
                ?? Department::query()->where('code', 'DEPT-CR')->value('id');
            $toDepartment = Department::query()->where('code', 'DEPT-CAD')->value('id');
            if ($fromDepartment && $toDepartment) {
                DepartmentHandoff::query()->create([
                    'loan_application_id' => $opportunity->id,
                    'from_department_id' => $fromDepartment,
                    'to_department_id' => $toDepartment,
                    'initiated_by' => $actor->id,
                    'status' => 'pending',
                    'notes' => 'Electronic and physical file handover to Credit Assessment for Review.',
                    'handed_off_at' => now(),
                ]);
            }

            $this->auditLogger->log('crm_lead.converted_to_opportunity', Lead::class, $locked->id, null, [
                'client_id' => $client->id,
                'opportunity_id' => $opportunity->id,
                'application_no' => $opportunity->application_no,
                'initial_requirements_override' => $hasRequirementOverride,
                'missing_endorsement_requirements' => $missingEndorsementRequirements,
                'override_reason' => $hasRequirementOverride ? $requirementOverrideReason : null,
            ], $actor);

            if ($hasRequirementOverride) {
                RecordActivity::query()->create([
                    'activitable_type' => LoanApplication::class,
                    'activitable_id' => $opportunity->id,
                    'assigned_to' => $opportunity->assigned_cro_id ?? $actor->id,
                    'created_by' => $actor->id,
                    'activity_type' => 'workflow',
                    'summary' => 'Executive exception: Opportunity created before all initial requirements were collected.',
                    'description' => $requirementOverrideReason,
                    'scheduled_date' => now('Asia/Manila')->toDateString(),
                    'status' => 'completed',
                    'completed_at' => now(),
                    'outcome_notes' => "{$missingEndorsementRequirements} endorsement requirement(s) remained incomplete at conversion.",
                ]);
            }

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
        if (! $actor->can('loan-applications.transition') && ! $actor->can('loan-applications.update') && ! $actor->can('workflow-instances.transition')) {
            throw new LogicException('Unauthorized to transition opportunity stage.');
        }

        return DB::transaction(function () use ($opportunity, $targetStage, $actor, $expectedVersionLock, $lostReason) {
            $locked = LoanApplication::query()->whereKey($opportunity->id)->lockForUpdate()->firstOrFail();

            $currentStage = OpportunityWorkflowDefinition::canonicalStage($locked->opportunity_stage);
            $requestedStage = trim($targetStage);
            $targetStage = OpportunityWorkflowDefinition::canonicalStage($requestedStage);
            $legacyMode = OpportunityWorkflowDefinition::isLegacyStage($locked->opportunity_stage)
                || OpportunityWorkflowDefinition::isLegacyStage($requestedStage);

            if ($expectedVersionLock !== null && (int) $locked->version_lock !== $expectedVersionLock) {
                throw new LogicException('Opportunity was modified by another user. Refresh and retry.');
            }

            if ($locked->disbursed_outcome !== null && $targetStage === 'lost') {
                throw new LogicException('Disbursed opportunities cannot be marked as Lost.');
            }

            $this->assertOpportunityStageRole($currentStage, $targetStage, $actor);

            $currentStageDef = PipelineStage::query()
                ->where('pipeline_key', 'opportunities')
                ->where('stage_key', $currentStage)
                ->first();

            $targetStageDef = PipelineStage::query()
                ->where('pipeline_key', 'opportunities')
                ->where('stage_key', $targetStage)
                ->where('is_active', true)
                ->firstOrFail();

            $legacyTransitions = [
                'new' => ['scheduled', 'ongoing', 'lost'],
                'scheduled' => ['ongoing', 'for_approval', 'lost'],
                'ongoing' => ['for_approval', 'scheduled', 'lost'],
                'for_approval' => ['contracted', 'ongoing', 'lost'],
                'contracted' => ['awaiting_insurance', 'for_disbursement', 'lost'],
                'awaiting_insurance' => ['for_disbursement', 'contracted', 'lost'],
                'for_disbursement' => ['lost'],
                'lost' => ['new', 'ongoing'],
            ];
            $legacyTransitionAllowed = $legacyMode
                && isset($legacyTransitions[$locked->opportunity_stage])
                && in_array($requestedStage, $legacyTransitions[$locked->opportunity_stage], true);

            if (! $legacyTransitionAllowed && $currentStageDef && is_array($currentStageDef->allowed_transitions) && $currentStage !== $targetStage) {
                if (! in_array($targetStage, $currentStageDef->allowed_transitions, true)) {
                    throw new LogicException("Transition from [{$currentStageDef->label}] to [{$targetStageDef->label}] is not permitted.");
                }
            }

            if (! $legacyMode && $targetStage === 'review' && $currentStage !== 'review') {
                throw new LogicException('Only a new Lead handover may start an Opportunity at Review.');
            }

            // Enforce the approved FLSC gates at the server boundary.
            if (! $legacyMode && $targetStage === 'verification') {
                $this->assertReviewReadyForVerification($locked);
            }

            if (! $legacyMode && $targetStage === 'for_schedule') {
                $this->assertVerificationReadyForSchedule($locked);
            }

            if (! $legacyMode && $targetStage === 'analysis_compliance') {
                $this->assertInvestigationReadyForAnalysis($locked);
            }

            if (! $legacyMode && $targetStage === 'for_approval' && $locked->status === 'returned_to_cro') {
                throw new LogicException('Cannot move to For approval while application is returned to CRO for missing documents.');
            }

            if (! $legacyMode && $targetStage === 'for_approval') {
                $incompleteRequired = $locked->checklistItems()
                    ->where('is_required_for_approval', true)
                    ->whereNotIn('status', ['submitted', 'verified'])
                    ->count();

                if ($incompleteRequired > 0) {
                    throw new LogicException("Cannot move to For Approval while {$incompleteRequired} CAD-required file(s) remain incomplete. Collect the missing files or return to Leads.");
                }

                $this->assertAnalysisReadyForApproval($locked);
            }

            if (! $legacyMode && $targetStage === 'final_requirements') {
                $this->assertApprovedForFinalRequirements($locked);
            }

            if (! $legacyMode && $targetStage === 'processing_contract') {
                $this->assertFinalRequirementsReadyForContract($locked);
            }

            if (! $legacyMode && $targetStage === 'processing_insurance') {
                $this->assertContractReadyForInsurance($locked);
            }

            // Financial release gates are invariant even for legacy stage aliases. Compatibility
            // mapping must never allow an old `for_disbursement` request to bypass approval,
            // signed-document, insurance, and checklist controls.
            if ($targetStage === 'disbursement') {
                $this->assertDisbursementReadiness($locked);
            }

            if (! $legacyMode && $targetStage === 'closed') {
                $this->assertCloseoutReady($locked);
            }

            if ($targetStage === 'lost' && trim((string) $lostReason) === '') {
                throw new LogicException('A lost reason is required when marking an opportunity as Lost.');
            }

            $prev = $locked->opportunity_stage;
            $storedStage = $legacyMode && OpportunityWorkflowDefinition::isLegacyStage($requestedStage)
                ? $requestedStage
                : $targetStage;
            $previousPhase = OpportunityWorkflowDefinition::phaseFor($prev);
            $nextPhase = OpportunityWorkflowDefinition::phaseFor($targetStage);
            $locked->update([
                'opportunity_stage' => $storedStage,
                'lost_reason' => $targetStage === 'lost' ? trim((string) $lostReason) : $locked->lost_reason,
                'status' => $targetStage === 'lost' ? 'rejected' : ($targetStage === 'closed' ? 'closed' : $locked->status),
                'current_phase_code' => 'PHASE-'.$nextPhase,
                'current_step_code' => strtoupper($targetStage),
                'stage_entered_at' => $currentStage !== $targetStage ? now() : $locked->stage_entered_at,
                'phase_entered_at' => $previousPhase !== $nextPhase ? now() : $locked->phase_entered_at,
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

    public function returnOpportunityToLeads(LoanApplication $opportunity, string $reason, User $actor): LoanApplication
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new LogicException('A reason is required when returning an Opportunity to Leads.');
        }

        if ($actor->hasRole('Developer') && ! $actor->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department', 'Sales Manager'])) {
            throw new LogicException('Developer technical role cannot return operational Opportunities to Leads.');
        }

        if (! $actor->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager'])) {
            throw new LogicException('Only CAD, Sales Manager, CEO, or COO may return an Opportunity to Leads to collect requirements.');
        }

        return DB::transaction(function () use ($opportunity, $trimmedReason, $actor): LoanApplication {
            $locked = LoanApplication::query()->whereKey($opportunity->id)->lockForUpdate()->firstOrFail();

            if ($locked->disbursed_outcome !== null) {
                throw new LogicException('Disbursed opportunities cannot be returned to Leads.');
            }

            $lead = $locked->lead_id
                ? Lead::query()->whereKey($locked->lead_id)->lockForUpdate()->first()
                : Lead::query()->where('converted_opportunity_id', $locked->id)->lockForUpdate()->first();

            if (! $lead) {
                throw new LogicException('This Opportunity is not linked to a Lead record.');
            }

            $incompleteTitles = $locked->checklistItems()
                ->where('is_required_for_approval', true)
                ->whereNotIn('status', ['submitted', 'verified'])
                ->with('catalogItem:id,item_code,title')
                ->get()
                ->map(fn ($item) => trim(($item->catalogItem?->item_code ? $item->catalogItem->item_code.' ' : '').($item->catalogItem?->title ?? 'Requirement')))
                ->values()
                ->all();

            $prevStatus = $locked->status;
            $prevLeadStage = $lead->stage;

            $locked->update([
                'status' => 'returned_to_cro',
                'version_lock' => (int) $locked->version_lock + 1,
            ]);

            $this->industryChecklistService->syncOpportunityChecklistBackToLead($locked, $lead);

            $lead->update([
                'stage' => 'requirements_collected',
                'stage_entered_at' => now(),
                'version_lock' => (int) $lead->version_lock + 1,
            ]);

            $missingSummary = count($incompleteTitles) > 0
                ? ' Missing CAD-required files: '.implode(', ', $incompleteTitles).'.'
                : '';

            RecordActivity::query()->create([
                'activitable_type' => LoanApplication::class,
                'activitable_id' => $locked->id,
                'assigned_to' => $locked->assigned_cro_id ?? $actor->id,
                'created_by' => $actor->id,
                'activity_type' => 'workflow',
                'summary' => Str::limit("Returned to Leads (Collect Requirements): {$trimmedReason}", 190),
                'description' => "Returned to Leads (Collect Requirements): {$trimmedReason}.{$missingSummary}",
                'scheduled_date' => now('Asia/Manila')->toDateString(),
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            RecordActivity::query()->create([
                'activitable_type' => Lead::class,
                'activitable_id' => $lead->id,
                'assigned_to' => $lead->assigned_cro_id ?? $actor->id,
                'created_by' => $actor->id,
                'activity_type' => 'workflow',
                'summary' => Str::limit("Returned from Opportunity {$locked->application_no}: {$trimmedReason}", 190),
                'description' => "Returned from Opportunity {$locked->application_no} for requirement collection: {$trimmedReason}.{$missingSummary}",
                'scheduled_date' => now('Asia/Manila')->toDateString(),
                'status' => 'pending',
            ]);

            $this->auditLogger->log(
                'opportunity.returned_to_leads',
                LoanApplication::class,
                $locked->id,
                ['status' => $prevStatus, 'lead_stage' => $prevLeadStage],
                ['status' => 'returned_to_cro', 'lead_id' => $lead->id, 'lead_stage' => 'requirements_collected', 'reason' => $trimmedReason, 'incomplete_required_files' => $incompleteTitles],
                $actor,
            );

            DB::afterCommit(function () use ($locked, $lead, $actor) {
                event(new WorkflowSynchronized(
                    instanceUuid: (string) $locked->uuid,
                    departmentId: $locked->assigned_department_id,
                    assignedUserId: $locked->assigned_cro_id ?? $actor->id,
                    eventType: 'opportunity.returned_to_leads',
                    stageCode: $locked->opportunity_stage,
                    timestamp: now()->toIso8601String(),
                ));
                event(new WorkflowSynchronized(
                    instanceUuid: (string) $lead->uuid,
                    departmentId: $lead->assigned_department_id,
                    assignedUserId: $lead->assigned_cro_id ?? $actor->id,
                    eventType: 'crm_lead.returned_for_requirements',
                    stageCode: 'requirements_collected',
                    timestamp: now()->toIso8601String(),
                ));
            });

            return $locked->fresh();
        });
    }

    private function assertEndorsementPackCollected(Lead $lead): void
    {
        $missing = $this->endorsementPackMissing($lead);

        if ($missing > 0) {
            throw new LogicException("{$missing} mandatory Endorsement Pack requirement(s) must be collected or marked Not Applicable before advancing.");
        }
    }

    private function endorsementPackMissing(Lead $lead): int
    {
        if (! $lead->checklistItems()->where('is_superseded', false)->exists()) {
            return 0;
        }

        return $lead->checklistItems()
            ->where('is_superseded', false)
            ->where('pack_group', 'endorsement')
            ->where('requirement_level', 'required')
            ->whereNotIn('status', ['received', 'verified', 'not_applicable'])
            ->count();
    }

    private function assertReviewReadyForVerification(LoanApplication $locked): void
    {
        if ($locked->physical_file_received_at === null || $locked->cram_stacked_at === null) {
            throw new LogicException('Cannot move to Verification until physical file receipt and CRAM stacking are recorded.');
        }

        $required = $locked->checklistItems()
            ->with('catalogItem:id,item_code,title')
            ->where('requirement_level', 'required')
            ->where(function ($query): void {
                $query->whereHas('catalogItem', fn ($catalog) => $catalog->where('pack_group', 'endorsement'))
                    ->orWhereHas('catalogItem', fn ($catalog) => $catalog->whereIn('item_code', ['E26', 'C16']));
            })
            ->get();

        $missing = $required->filter(fn ($item) => $item->status !== 'verified')->count();
        if ($missing > 0) {
            throw new LogicException("Cannot move to Verification while {$missing} required Endorsement Pack file(s) are not Verified.");
        }
    }

    private function assertVerificationReadyForSchedule(LoanApplication $locked): void
    {
        $verificationCount = $locked->verifications()->count();
        $incompleteVerifications = $locked->verifications()->where('status', '!=', 'completed')->count();
        if ($verificationCount === 0 || $incompleteVerifications > 0) {
            throw new LogicException('Cannot move to For Schedule until all recorded credit verification activities are completed.');
        }

        $screeningCount = $locked->complianceScreenings()->count();
        $blockedScreenings = $locked->complianceScreenings()->whereNotIn('status', ['clear', 'certified'])->count();
        if ($screeningCount === 0 || $blockedScreenings > 0) {
            throw new LogicException('Cannot move to For Schedule while compliance screening is pending or flagged.');
        }
    }

    private function assertInvestigationReadyForAnalysis(LoanApplication $locked): void
    {
        $investigation = $locked->investigations()->latest('id')->first();
        if (! $investigation || ! in_array($investigation->status, ['submitted', 'reviewed'], true)) {
            throw new LogicException('Cannot move to Analysis & Compliance until the assigned Credit Investigation is submitted.');
        }

        $ciType = $locked->ci_type ?: ($investigation->visit_type === 'virtual' ? 'virtual' : 'on_site');
        $approvedReports = $locked->externalCiReports()->whereIn('review_status', ['submitted', 'approved']);
        $requiredTypes = $ciType === 'virtual'
            ? ['business_validation', 'residence_validation']
            : ['business_validation', 'residence_validation', 'bplo_verification', 'barangay_business'];
        $missing = collect($requiredTypes)->reject(fn ($type) => (clone $approvedReports)->where('report_type', $type)->exists());

        if ($missing->isNotEmpty()) {
            throw new LogicException('Cannot move to Analysis & Compliance until the required '.$ciType.' investigation reports are saved.');
        }
    }

    private function assertAnalysisReadyForApproval(LoanApplication $locked): void
    {
        $assessment = $locked->financialAssessments()
            ->whereIn('status', ['submitted', 'approved'])
            ->latest('version_no')
            ->first();

        if (! $assessment || blank($assessment->bank_statement_summary) || blank($assessment->existing_borrowing_summary)) {
            throw new LogicException('Cannot move to For Approval until bank statement, borrowing, and financial analysis are saved.');
        }

        if (! $locked->complianceScreenings()->whereIn('status', ['clear', 'certified'])->exists()
            || $locked->complianceScreenings()->whereNotIn('status', ['clear', 'certified'])->exists()) {
            throw new LogicException('Cannot move to For Approval until compliance screening is Cleared and certified where required.');
        }

        $hasMemo = $locked->creditMemos()->whereIn('status', ['submitted', 'approved', 'conditionally_approved'])->exists();
        if (! $hasMemo) {
            throw new LogicException('Cannot move to For Approval until the Credit Memorandum is saved.');
        }
    }

    private function assertApprovedForFinalRequirements(LoanApplication $locked): void
    {
        $approved = $locked->committeeReviews()
            ->whereIn('decision', ['approved', 'conditionally_approved'])
            ->whereNotNull('decided_at')
            ->exists()
            || $locked->creditMemos()->whereIn('status', ['approved', 'conditionally_approved'])->exists();

        if (! $approved) {
            throw new LogicException('Only an approved or conditionally approved Credit Committee decision may enter Final Requirements.');
        }
    }

    private function assertFinalRequirementsReadyForContract(LoanApplication $locked): void
    {
        $quoteConfirmed = $locked->insurance_quote_confirmed_at !== null
            || $locked->insuranceRecords()->whereIn('status', ['quoted', 'policy_confirmed'])->exists();
        if (! $quoteConfirmed) {
            throw new LogicException('Cannot move to Processing Contract until the insurance quote is confirmed.');
        }

        if ($locked->approval_notification_sent_at === null) {
            throw new LogicException('Cannot move to Processing Contract until the internal approval notification is recorded.');
        }

        $missingFinal = $locked->checklistItems()
            ->where('requirement_level', 'required')
            ->whereNotIn('status', ['verified', 'not_applicable'])
            ->count();
        if ($missingFinal > 0) {
            throw new LogicException("Cannot move to Processing Contract while {$missingFinal} final requirement(s) remain unverified.");
        }
    }

    private function assertContractReadyForInsurance(LoanApplication $locked): void
    {
        $documentation = $locked->documentation()->first();
        if (! $documentation
            || $documentation->client_approval_status !== 'client_approved'
            || $documentation->signing_status !== 'signed'
            || ! in_array($documentation->pdc_collection_status, ['collected', 'encoded'], true)) {
            throw new LogicException('Cannot move to Processing Insurance until the borrower approval, signed documents, and PDC collection are recorded.');
        }
    }

    private function assertCloseoutReady(LoanApplication $locked): void
    {
        $documentation = $locked->documentation()->first();
        if (! $documentation
            || $documentation->notarization_status !== 'uploaded'
            || blank($documentation->physical_custody_location)
            || $documentation->physical_file_transferred_at === null
            || ! $documentation->amla_reported
            || ! $documentation->cic_reported
            || ! $documentation->dst_reported) {
            throw new LogicException('Cannot close the Opportunity until notarization, physical file transfer, AMLA, CIC, and DST evidence are complete.');
        }
    }

    private function canOverrideIncompleteRequirements(User $actor): bool
    {
        return $actor->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer'])
            && $actor->can('approvals.decide');
    }

    private function assertOpportunityStageRole(string $currentStage, string $targetStage, User $actor): void
    {
        // Technical administrators cannot bypass business stage approvals
        if ($actor->hasRole('Developer') && ! $actor->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department'])) {
            throw new LogicException('Developer technical role cannot perform operational Opportunity stage transitions.');
        }

        if (! $actor->hasAnyRole([
            'Credit Assessment Department',
            'Credit Investigator',
            'Chief Executive Officer',
            'Chief Operating Officer',
            'Human Resources',
            'Sales Manager',
            'Client Relations Officer',
        ])) {
            return;
        }

        if (in_array($targetStage, ['verification', 'for_schedule', 'scheduled', 'analysis_compliance'], true)) {
            if (! $actor->hasAnyRole(['Credit Assessment Department', 'Credit Investigator'])) {
                throw new LogicException('Only the Credit Assessment Department or assigned Credit Investigator may advance the Verification and Investigation phases.');
            }
        }

        if ($targetStage === 'final_requirements' && ! $actor->can('credit-committee.decide') && ! $actor->can('approvals.decide')) {
            throw new LogicException('Only an authorized Credit Committee or approval decision-maker may advance an approved Opportunity.');
        }

        if (in_array($targetStage, ['processing_contract', 'processing_insurance', 'disbursement', 'closeout', 'closed'], true)) {
            if (! $actor->hasAnyRole(['Credit Assessment Department', 'Human Resources', 'Chief Executive Officer', 'Chief Operating Officer'])) {
                throw new LogicException('Only the authorized Credit, Administration, or executive role may advance this operational stage.');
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
}
