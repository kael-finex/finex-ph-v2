<?php

namespace App\Http\Controllers\Lending;

use App\Domain\Lending\DocumentProgressService;
use App\Domain\Pipeline\PipelineStageAdministrationService;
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
use App\Models\LoanAccount;
use App\Models\LoanApplication;
use App\Models\LoanApplicationKycProfile;
use App\Models\LoanCalculation;
use App\Models\LoanDocumentation;
use App\Models\PioneerInsuranceDeclaration;
use App\Models\PipelineStage;
use App\Models\RecordActivity;
use App\Models\User;
use App\Models\UserViewPreference;
use App\Models\WorkflowTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                'assignedCad:id,name',
                'assignedDepartment:id,code,name',
                'industry:id,code,name',
                'investigations' => fn ($q) => $q->with('investigator:id,name')->orderByDesc('id')->limit(1),
                'creditMemos:id,loan_application_id,status',
                'externalCiReports:id,loan_application_id,review_status',
                'committeeReviews:id,loan_application_id,decision',
                'documentation:id,loan_application_id,client_approval_status,signing_status,lcps_reference,tila_reference',
                'insuranceRecords:id,loan_application_id,status,policy_number,assigned_to',
                'insuranceRecords.assignee:id,name',
                'disbursements:id,loan_application_id,status',
            ])
            ->withCount('documents')
            ->when($stageFilter !== '', fn ($q) => $q->where('opportunity_stage', $stageFilter));

        $hasGlobalOppScope = $user->hasAnyRole([
            'Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Credit Assessment Department', 'Sales Manager',
        ]);
        if (! $hasGlobalOppScope) {
            if ($user->hasRole('Credit Investigator')) {
                $query->whereHas('investigations', fn ($q) => $q->where('assigned_investigator_id', $user->id));
            } elseif ($user->hasRole('Human Resources')) {
                $query->where(fn ($q) => $q
                    ->where('opportunity_stage', 'awaiting_insurance')
                    ->orWhereHas('insuranceRecords', fn ($iq) => $iq->where('assigned_to', $user->id)));
            } elseif ($user->hasRole('Client Relations Officer')) {
                $query->where('assigned_cro_id', $user->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($outcome === 'disbursed') {
            $query->whereNotNull('disbursed_outcome');
        } elseif ($outcome === 'active') {
            $query->whereNull('disbursed_outcome');
        }

        if ($search !== '') {
            $query->where(fn ($q) => $q
                ->where('application_no', 'like', "%{$search}%")
                ->orWhereHas('primaryClient', fn ($c) => $c->where('display_name', 'like', "%{$search}%")));
        }

        $opportunities = $query->latest('id')->paginate(100)->withQueryString();

        $progressMap = app(DocumentProgressService::class)->summarizeOpportunitiesBatch($opportunities->getCollection());
        $opportunities->getCollection()->transform(function (LoanApplication $opp) use ($progressMap): LoanApplication {
            $p = $progressMap[$opp->id] ?? ['total' => 0, 'collected' => 0, 'verified' => 0, 'missing' => 0, 'percent' => 0, 'verified_percent' => 0];
            $opp->setAttribute('progress', $p);
            $opp->setAttribute('checklist_total_count', $p['total']);
            $opp->setAttribute('checklist_collected_count', $p['collected']);
            $opp->setAttribute('checklist_verified_count', $p['verified']);
            $opp->setAttribute('checklist_missing_count', $p['missing']);

            return $opp;
        });

        $stages = PipelineStage::query()
            ->where('pipeline_key', 'opportunities')
            ->where('is_active', true)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        $canConfigureStages = $request->user()?->hasRole('Developer') ?? false;
        $allStages = $canConfigureStages
            ? PipelineStage::query()
                ->where('pipeline_key', 'opportunities')
                ->orderBy('sort_order')
                ->get()
                ->map(function (PipelineStage $stage): array {
                    return array_merge($stage->toArray(), [
                        'records_count' => app(PipelineStageAdministrationService::class)
                            ->recordCountForStage($stage),
                    ]);
                })
                ->values()
            : [];

        $pref = UserViewPreference::query()
            ->where('user_id', $request->user()->id)
            ->where('module_key', 'opportunities')
            ->first();

        return Inertia::render('opportunities/index', [
            'opportunities' => $opportunities,
            'stages' => $stages,
            'allStages' => $allStages,
            'canConfigureStages' => $canConfigureStages,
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
        $stages = PipelineStage::query()
            ->where('pipeline_key', 'opportunities')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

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

        return Inertia::render('opportunities/show', [
            'opportunity' => $loanApplication,
            'stages' => $stages,
            'progress' => [
                'mandatory_total' => $mandatoryCount,
                'mandatory_completed' => $completedMandatory,
                'missing_items' => $missingMandatory->pluck('title')->all(),
                'pct' => $mandatoryCount > 0 ? round(($completedMandatory / $mandatoryCount) * 100) : 0,
                'sla_deadline' => $loanApplication->due_at?->toDateTimeString(),
                'time_in_stage_hours' => $loanApplication->updated_at ? (int) $loanApplication->updated_at->diffInHours(now()) : 0,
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
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $service->transitionOpportunity(
                $loanApplication,
                $validated['stage'],
                $request->user(),
                $validated['version_lock'] ?? null,
                $validated['lost_reason'] ?? null,
                $validated['remarks'] ?? null,
            );
        } catch (LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Opportunity {$loanApplication->application_no} moved to stage [{$validated['stage']}].");
    }
}
