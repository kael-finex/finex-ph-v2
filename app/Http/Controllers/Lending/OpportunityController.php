<?php

namespace App\Http\Controllers\Lending;

use App\Domain\Audit\AuditLogger;
use App\Domain\Lending\DocumentProgressService;
use App\Domain\Lending\IndustryChecklistService;
use App\Domain\Pipeline\OpportunityWorkflowDefinition;
use App\Domain\Pipeline\PipelineTransitionService;
use App\Http\Controllers\Controller;
use App\Models\ApplicationChecklistItem;
use App\Models\AuditLog;
use App\Models\CommunicationLog;
use App\Models\ComplianceScreening;
use App\Models\CreditApprovalMemo;
use App\Models\CreditCommitteeReview;
use App\Models\CreditInvestigation;
use App\Models\CreditVerification;
use App\Models\DepartmentHandoff;
use App\Models\DisbursementRequest;
use App\Models\Document;
use App\Models\ExternalCiReport;
use App\Models\FinancialAssessment;
use App\Models\InsuranceRecord;
use App\Models\Lead;
use App\Models\LoanAccount;
use App\Models\LoanApplication;
use App\Models\LoanApplicationKycProfile;
use App\Models\LoanCalculation;
use App\Models\LoanDocumentation;
use App\Models\PioneerInsuranceDeclaration;
use App\Models\PipelineStage;
use App\Models\RecordActivity;
use App\Models\RecordComment;
use App\Models\User;
use App\Models\UserViewPreference;
use App\Models\WorkflowTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class OpportunityController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('loan-applications.view'), 403);

        $search = trim((string) $request->query('search', ''));
        $outcome = trim((string) $request->query('outcome', 'active'));
        $stageFilter = trim((string) $request->query('stage', ''));

        $user = $request->user();
        $query = LoanApplication::query()
            ->with([
                'primaryClient:id,client_code,display_name',
                'lead:id,lead_code,company_or_name',
                'assignedCro:id,name',
                'assignedCro.roles:id,name,is_active,archived_at',
                'assignedCro.employeeProfile:id,user_id,avatar_path,display_title',
                'assignedCro.primaryDepartmentMembership.department:id,name',
                'assignedCad:id,name',
                'assignedCad.roles:id,name,is_active,archived_at',
                'assignedCad.employeeProfile:id,user_id,avatar_path,display_title',
                'assignedCad.primaryDepartmentMembership.department:id,name',
                'assignedDepartment:id,code,name',
                'industry:id,code,name',
                'investigations' => fn ($q) => $q->with('investigator:id,name')->orderByDesc('id')->limit(1),
                'creditMemos:id,loan_application_id,status',
                'externalCiReports:id,loan_application_id,review_status',
                'complianceScreenings:id,loan_application_id,status',
                'committeeReviews:id,loan_application_id,decision',
                'documentation:id,loan_application_id,client_approval_status,signing_status,lcps_reference,tila_reference',
                'insuranceRecords:id,loan_application_id,status,policy_number,assigned_to',
                'insuranceRecords.assignee:id,name',
                'disbursements:id,loan_application_id,status',
            ])
            ->withCount(['documents', 'tasks'])
            ->when($stageFilter !== '', fn ($q) => $q->where('opportunity_stage', $stageFilter));

        $hasGlobalOppScope = $user->hasAnyRole([
            'Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department', 'Sales Manager',
        ]);
        if (! $hasGlobalOppScope) {
            if ($user->hasRole('Credit Investigator')) {
                $query->whereHas('investigations', fn ($q) => $q->where('assigned_investigator_id', $user->id));
            } elseif ($user->hasRole('Human Resources')) {
                $query->where(fn ($q) => $q
                    ->whereIn('opportunity_stage', ['processing_insurance', 'awaiting_insurance'])
                    ->orWhereHas('insuranceRecords', fn ($iq) => $iq->where('assigned_to', $user->id)));
            } elseif ($user->hasRole('Client Relations Officer')) {
                $query->where('assigned_cro_id', $user->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($outcome === 'disbursed') {
            $query->whereNotNull('disbursed_outcome');
        } elseif ($outcome === 'returned') {
            $query->where('status', 'returned_to_cro')
                ->whereNull('disbursed_outcome');
        } elseif ($outcome === 'active') {
            $query->whereNull('disbursed_outcome')
                ->where('status', '!=', 'returned_to_cro');
        }

        if ($search !== '') {
            $query->where(fn ($q) => $q
                ->where('application_no', 'like', "%{$search}%")
                ->orWhereHas('primaryClient', fn ($c) => $c->where('display_name', 'like', "%{$search}%")));
        }

        $opportunities = $query->latest('id')->paginate(100)->withQueryString();
        $opportunityIds = $opportunities->getCollection()->pluck('id');
        $commentCounts = RecordComment::query()
            ->where('commentable_type', LoanApplication::class)
            ->whereIn('commentable_id', $opportunityIds)
            ->selectRaw('commentable_id, count(*) as aggregate')
            ->groupBy('commentable_id')
            ->pluck('aggregate', 'commentable_id');

        $progressMap = app(DocumentProgressService::class)->summarizeOpportunitiesBatch($opportunities->getCollection());
        $opportunities->getCollection()->transform(function (LoanApplication $opp) use ($progressMap): LoanApplication {
            $p = $progressMap[$opp->id] ?? ['total' => 0, 'collected' => 0, 'verified' => 0, 'missing' => 0, 'percent' => 0, 'verified_percent' => 0];
            $opp->setAttribute('progress', $p);
            $opp->setAttribute('checklist_total_count', $p['total']);
            $opp->setAttribute('checklist_collected_count', $p['collected']);
            $opp->setAttribute('checklist_verified_count', $p['verified']);
            $opp->setAttribute('checklist_missing_count', $p['missing']);
            $opp->setAttribute('canonical_opportunity_stage', OpportunityWorkflowDefinition::displayStage($opp));
            $employee = $opp->assignedCad ?: $opp->assignedCro;
            $opp->setAttribute('assigned_employee', $employee ? [
                'id' => $employee->id,
                'name' => $employee->name,
                'avatar' => $employee->employeeProfile?->avatar_path ? route('directory.employees.avatar', $employee) : null,
                'role' => $employee->activeRoles()->pluck('name')->first(),
                'department' => $employee->primaryDepartmentMembership?->department?->name ?? $opp->assignedDepartment?->name,
                'position' => $employee->employeeProfile?->display_title,
            ] : null);
            $opp->setAttribute('comments_count', (int) ($commentCounts[$opp->id] ?? 0));

            return $opp;
        });

        $stages = PipelineStage::query()
            ->where('pipeline_key', 'opportunities')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        $pref = UserViewPreference::query()
            ->where('user_id', $request->user()->id)
            ->where('module_key', 'opportunities')
            ->first();

        return Inertia::render('opportunities/index', [
            'opportunities' => $opportunities,
            'stages' => $stages,
            'filters' => ['search' => $search, 'outcome' => $outcome],
            'preferredView' => $pref?->default_view ?? 'kanban',
        ]);
    }

    public function show(Request $request, LoanApplication $loanApplication): Response
    {
        abort_unless($request->user()?->can('loan-applications.view'), 403);
        Gate::authorize('view', $loanApplication);

        $user = $request->user();
        $isHrOnly = $user->hasRole('Human Resources')
            && ! $user->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department']);
        $isCiOnly = $user->hasRole('Credit Investigator')
            && ! $user->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department']);

        $loanApplication->load([
            'primaryClient:id,client_code,display_name',
            'lead:id,lead_code,company_or_name',
            'industry:id,code,name',
            'assignedCro:id,name',
            'assignedCad:id,name',
            'assignedDepartment:id,code,name',
            'workflowInstance.currentStage',
            'workflowInstance.currentPhase',
            'workflowInstance.currentStep',
        ]);
        $loanApplication->setAttribute('canonical_opportunity_stage', OpportunityWorkflowDefinition::displayStage($loanApplication));
        $stages = PipelineStage::query()
            ->where('pipeline_key', 'opportunities')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        $currentStageDefinition = $stages->firstWhere('stage_key', OpportunityWorkflowDefinition::displayStage($loanApplication));
        $stageEnteredAt = $loanApplication->stage_entered_at;
        $timeInStageHours = $stageEnteredAt ? (int) $stageEnteredAt->diffInHours(now('Asia/Manila')) : 0;
        $turnaroundMin = $currentStageDefinition?->turnaround_min_hours;
        $turnaroundMax = $currentStageDefinition?->turnaround_max_hours;
        $turnaroundLabel = $turnaroundMin === null
            ? 'No turnaround configured'
            : ($turnaroundMin === $turnaroundMax ? "{$turnaroundMin}h" : "{$turnaroundMin}–{$turnaroundMax}h");

        $checklist = ApplicationChecklistItem::query()
            ->where('loan_application_id', $loanApplication->id)
            ->with([
                'catalogItem',
                'document:id,uuid,reference_no,title,status,current_version_no',
                'document.versions:id,document_id,version_no,original_filename,mime_type,size_bytes,sha256_hash,scan_status,uploaded_by,created_at',
                'document.versions.uploader:id,name',
                'document.reviews:id,document_id,document_version_id,reviewer_id,decision,remarks,reviewed_at',
                'document.reviews.reviewer:id,name',
            ])
            ->orderBy('id')
            ->get();

        $checklistGroupSummary = [];
        foreach (['endorsement', 'completion', 'industry_proposed'] as $group) {
            $itemsInGroup = $checklist->filter(fn ($c) => ($c->catalogItem?->pack_group ?? 'completion') === $group && $c->status !== 'not_applicable');
            $total = $itemsInGroup->count();
            $collected = $itemsInGroup->whereIn('status', ['submitted', 'verified'])->count();
            $verified = $itemsInGroup->where('status', 'verified')->count();
            $checklistGroupSummary[$group] = [
                'total' => $total,
                'collected' => $collected,
                'verified' => $verified,
                'missing' => max(0, $total - $collected),
                'percent' => $total > 0 ? (int) round(($collected / $total) * 100) : 0,
                'verified_percent' => $total > 0 ? (int) round(($verified / $total) * 100) : 0,
            ];
        }
        $oppProgress = app(DocumentProgressService::class)->summarizeOpportunity($loanApplication);
        $checklistGroupSummary['overall'] = $oppProgress;

        $mandatoryCount = $oppProgress['total'];
        $completedMandatory = $oppProgress['verified'];
        $missingMandatory = $checklist->where('requirement_level', 'required')->whereNotIn('status', ['verified', 'not_applicable'])->values();

        $linkedLead = Lead::query()
            ->when($loanApplication->lead_id, fn ($q) => $q->where('id', $loanApplication->lead_id))
            ->when(! $loanApplication->lead_id, fn ($q) => $q->where('converted_opportunity_id', $loanApplication->id))
            ->first(['id', 'lead_code', 'stage']);

        $returnAudits = AuditLog::query()
            ->where('resource_type', LoanApplication::class)
            ->where('resource_id', (string) $loanApplication->id)
            ->where('action', 'opportunity.returned_to_leads')
            ->latest('created_at')
            ->get(['new_values', 'created_at']);
        $lastReturn = $returnAudits->first();
        $loanApplication->setAttribute('return_summary', [
            'count' => $returnAudits->count(),
            'reason' => data_get($lastReturn?->new_values, 'reason'),
            'invalid_requirements' => data_get($lastReturn?->new_values, 'incomplete_required_files', []),
            'returned_at' => $lastReturn?->created_at?->toIso8601String(),
        ]);

        $canSelectApprovalRequirements = $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer'])
            && ! ($user->hasRole('Developer') && ! $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer']));

        $canReturnToLeads = $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager'])
            && ! ($user->hasRole('Developer') && ! $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager']))
            && $loanApplication->disbursed_outcome === null
            && $linkedLead !== null;

        return Inertia::render('opportunities/show', [
            'opportunity' => $loanApplication,
            'linkedLead' => $linkedLead,
            'stages' => $stages,
            'progress' => [
                'mandatory_total' => $mandatoryCount,
                'mandatory_completed' => $completedMandatory,
                'missing_items' => $missingMandatory->pluck('title')->all(),
                'pct' => $mandatoryCount > 0 ? round(($completedMandatory / $mandatoryCount) * 100) : 0,
                'sla_deadline' => $loanApplication->due_at?->toDateTimeString(),
                'time_in_stage_hours' => $timeInStageHours,
                'turnaround_min_hours' => $turnaroundMin,
                'turnaround_max_hours' => $turnaroundMax,
                'turnaround_label' => $turnaroundLabel,
                'is_overdue' => $turnaroundMax !== null && $timeInStageHours > $turnaroundMax,
                'phase' => OpportunityWorkflowDefinition::phaseFor($loanApplication->opportunity_stage),
            ],
            'checklist' => $checklist,
            'checklistGroupSummary' => $checklistGroupSummary,
            'investigators' => ($user->can('credit-investigations.manage') || $user->hasAnyRole(['Credit Assessment Department', 'Developer']))
                ? User::query()->where('account_status', 'active')->orderBy('name')->get(['id', 'name'])
                : [],
            'documents' => Document::query()
                ->where('subject_type', LoanApplication::class)
                ->where('subject_id', $loanApplication->id)
                ->with([
                    'documentType:id,code,name',
                    'versions:id,document_id,version_no,original_filename,mime_type,size_bytes,sha256_hash,scan_status,uploaded_by,created_at',
                    'versions.uploader:id,name',
                    'reviews:id,document_id,document_version_id,reviewer_id,decision,remarks,reviewed_at',
                    'reviews.reviewer:id,name',
                ])
                ->latest()
                ->get(),
            'kycProfile' => (! $isHrOnly && ! $isCiOnly)
                ? LoanApplicationKycProfile::query()->where('loan_application_id', $loanApplication->id)->first()
                : null,
            'complianceScreenings' => (! $isHrOnly && ! $isCiOnly && $user->can('compliance-screenings.view'))
                ? ComplianceScreening::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'verifications' => ! $isHrOnly
                ? CreditVerification::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'investigations' => ! $isHrOnly
                ? CreditInvestigation::query()
                    ->where('loan_application_id', $loanApplication->id)
                    ->when($isCiOnly, fn ($q) => $q->where('assigned_investigator_id', $user->id))
                    ->latest()
                    ->get()
                : [],
            'externalCiReports' => ! $isHrOnly
                ? ExternalCiReport::query()
                    ->where('loan_application_id', $loanApplication->id)
                    ->when($isCiOnly, fn ($q) => $q->where('investigator_id', $user->id))
                    ->latest()
                    ->get()
                : [],
            'financialAssessments' => (! $isHrOnly && ! $isCiOnly && $user->can('financial-assessments.view'))
                ? FinancialAssessment::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'committeeReviews' => (! $isHrOnly && ! $isCiOnly)
                ? CreditCommitteeReview::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'creditMemos' => (! $isHrOnly && ! $isCiOnly)
                ? CreditApprovalMemo::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'insuranceRecords' => ! $isCiOnly
                ? InsuranceRecord::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'pioneerDeclarations' => ! $isCiOnly
                ? PioneerInsuranceDeclaration::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'documentations' => (! $isHrOnly && ! $isCiOnly)
                ? LoanDocumentation::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'calculations' => (! $isHrOnly && ! $isCiOnly)
                ? LoanCalculation::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'disbursements' => (! $isHrOnly && ! $isCiOnly)
                ? DisbursementRequest::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'loanAccount' => (! $isHrOnly && ! $isCiOnly)
                ? LoanAccount::query()->where('loan_application_id', $loanApplication->id)->first()
                : null,
            'handoffs' => (! $isHrOnly && ! $isCiOnly)
                ? DepartmentHandoff::query()->where('loan_application_id', $loanApplication->id)->with(['fromDepartment:id,name', 'toDepartment:id,name'])->latest()->get()
                : [],
            'tasks' => $loanApplication->workflow_instance_id
                ? WorkflowTask::query()->where('workflow_instance_id', $loanApplication->workflow_instance_id)->latest()->get()
                : [],
            'activities' => RecordActivity::query()->where('activitable_type', LoanApplication::class)->where('activitable_id', $loanApplication->id)->latest()->get(),
            'communications' => ! $isHrOnly
                ? CommunicationLog::query()->where('loan_application_id', $loanApplication->id)->with('logger:id,name')->latest()->get()
                : [],
            'history' => AuditLog::query()->where('resource_type', LoanApplication::class)->where('resource_id', $loanApplication->id)->with('actor:id,name')->latest()->limit(50)->get(),
            'capabilities' => [
                'verify' => $user->can('credit-verifications.manage'),
                'investigate' => $user->can('credit-investigations.manage'),
                'assess' => $user->can('financial-assessments.manage'),
                'compliance' => $user->can('compliance-screenings.manage'),
                'certify_compliance' => $user->can('compliance-screenings.certify'),
                'decide_committee' => $user->can('credit-committee.decide'),
                'insurance' => $user->can('insurance.manage'),
                'documentation' => $user->can('loan-documentation.manage'),
                'acknowledge_handoff' => $user->can('handoffs.acknowledge'),
                'record_milestone' => $user->can('loan-applications.update') || $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Human Resources']),
                'prepare_disbursement' => $user->can('disbursements.prepare'),
                'approve_disbursement' => $user->can('disbursements.approve'),
                'release_disbursement' => $user->can('disbursements.release'),
                'select_approval_requirements' => $canSelectApprovalRequirements,
                'return_to_leads' => $canReturnToLeads,
            ],
        ]);
    }

    public function transition(Request $request, LoanApplication $loanApplication, PipelineTransitionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('loan-applications.transition') || $request->user()?->can('loan-applications.update') || $request->user()?->can('workflow-instances.transition'), 403);
        Gate::authorize('view', $loanApplication);

        $validated = $request->validate([
            'stage' => ['required', 'string', 'max:40'],
            'version_lock' => ['nullable', 'integer'],
            'lost_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $service->transitionOpportunity(
                $loanApplication,
                $validated['stage'],
                $request->user(),
                $validated['version_lock'] ?? null,
                $validated['lost_reason'] ?? null,
            );
        } catch (LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Opportunity {$loanApplication->application_no} moved to stage [{$validated['stage']}].");
    }

    public function updateWorkflowMilestone(Request $request, LoanApplication $loanApplication, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->can('loan-applications.update') || $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Human Resources'])),
            403,
            'You are not authorized to record this Opportunity milestone.'
        );
        Gate::authorize('view', $loanApplication);

        $validated = $request->validate([
            'milestone' => ['required', 'in:physical_file_received,cram_stacked,insurance_quote_confirmed,approval_notification_sent'],
        ]);

        $column = match ($validated['milestone']) {
            'physical_file_received' => 'physical_file_received_at',
            'cram_stacked' => 'cram_stacked_at',
            'insurance_quote_confirmed' => 'insurance_quote_confirmed_at',
            'approval_notification_sent' => 'approval_notification_sent_at',
        };

        DB::transaction(function () use ($loanApplication, $column, $validated, $user, $auditLogger): void {
            $locked = LoanApplication::query()->whereKey($loanApplication->id)->lockForUpdate()->firstOrFail();
            if ($locked->{$column} !== null) {
                return;
            }

            $locked->update([$column => now(), 'version_lock' => (int) $locked->version_lock + 1]);
            $auditLogger->log(
                'opportunity.workflow_milestone_recorded',
                LoanApplication::class,
                $locked->id,
                null,
                ['milestone' => $validated['milestone'], 'recorded_at' => now()->toIso8601String()],
                $user,
            );
        });

        return back()->with('status', 'Opportunity milestone recorded.');
    }

    public function updateApprovalRequirements(Request $request, LoanApplication $loanApplication, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user
            && $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer'])
            && ! ($user->hasRole('Developer') && ! $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer'])),
            403,
            'Only CAD, CEO, or COO may select files required for Approval.'
        );
        Gate::authorize('view', $loanApplication);

        $validated = $request->validate([
            'item_id' => ['nullable', 'integer'],
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer'],
            'is_required_for_approval' => ['required', 'boolean'],
        ]);

        $ids = collect($validated['item_ids'] ?? [])
            ->when(! empty($validated['item_id']), fn ($c) => $c->push((int) $validated['item_id']))
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return back()->with('error', 'Select at least one checklist requirement.');
        }

        $updated = ApplicationChecklistItem::query()
            ->where('loan_application_id', $loanApplication->id)
            ->whereIn('id', $ids)
            ->update(['is_required_for_approval' => (bool) $validated['is_required_for_approval']]);

        $auditLogger->log(
            'opportunity.approval_requirements_updated',
            LoanApplication::class,
            $loanApplication->id,
            null,
            [
                'item_ids' => $ids->all(),
                'is_required_for_approval' => (bool) $validated['is_required_for_approval'],
                'updated_count' => $updated,
            ],
            $user,
        );

        $actionLabel = $validated['is_required_for_approval'] ? 'marked as required for Approval' : 'removed from Approval requirements';

        return back()->with('status', "{$updated} requirement(s) {$actionLabel}.");
    }

    public function reviewChecklistItem(Request $request, LoanApplication $loanApplication, ApplicationChecklistItem $item, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->can('documents.review') || $user->can('loan-applications.update') || $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer'])),
            403,
            'Unauthorized to review Opportunity checklist items.'
        );
        Gate::authorize('view', $loanApplication);
        abort_unless((int) $item->loan_application_id === (int) $loanApplication->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,submitted,verified,rejected,resubmission_required,not_applicable'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        if (in_array($validated['status'], ['rejected', 'resubmission_required'], true) && trim((string) ($validated['remarks'] ?? '')) === '') {
            return back()->with('error', 'Remarks are required when rejecting or requesting resubmission.');
        }

        $prev = $item->only(['status', 'notes']);
        $item->update([
            'status' => $validated['status'],
            'notes' => $validated['remarks'] ?? $item->notes,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        if ($item->document_id && in_array($validated['status'], ['verified', 'rejected', 'resubmission_required'], true)) {
            $docStatus = match ($validated['status']) {
                'verified' => 'verified',
                'rejected' => 'rejected',
                'resubmission_required' => 'correction_requested',
            };
            Document::query()->whereKey($item->document_id)->update(['status' => $docStatus]);
        }

        $linkedLead = Lead::query()
            ->when($loanApplication->lead_id, fn ($q) => $q->where('id', $loanApplication->lead_id))
            ->when(! $loanApplication->lead_id, fn ($q) => $q->where('converted_opportunity_id', $loanApplication->id))
            ->first();

        if ($linkedLead) {
            app(IndustryChecklistService::class)->syncOpportunityChecklistBackToLead($loanApplication, $linkedLead);
        }

        $auditLogger->log(
            'opportunity.checklist_item_reviewed',
            ApplicationChecklistItem::class,
            $item->id,
            $prev,
            ['status' => $validated['status'], 'notes' => $item->notes],
            $user,
        );

        return back()->with('status', 'Requirement status updated.');
    }

    public function returnToLeads(Request $request, LoanApplication $loanApplication, PipelineTransitionService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user
            && $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager'])
            && ! ($user->hasRole('Developer') && ! $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager'])),
            403,
            'Only CAD, Sales Manager, CEO, or COO may return an Opportunity to Leads.'
        );
        Gate::authorize('view', $loanApplication);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $service->returnOpportunityToLeads($loanApplication, $validated['reason'], $user);
        } catch (LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Opportunity {$loanApplication->application_no} returned to Leads (Collect Requirements).");
    }
}
