<?php

namespace App\Http\Controllers\Lending;

use App\Domain\Pipeline\PipelineTransitionService;
use App\Http\Controllers\Controller;
use App\Models\ApplicationChecklistItem;
use App\Models\AuditLog;
use App\Models\CommunicationLog;
use App\Models\ComplianceScreening;
use App\Models\CreditApprovalMemo;
use App\Models\CreditInvestigation;
use App\Models\DisbursementRequest;
use App\Models\Document;
use App\Models\ExternalCiReport;
use App\Models\FinancialAssessment;
use App\Models\LoanAccount;
use App\Models\LoanApplication;
use App\Models\LoanApplicationKycProfile;
use App\Models\LoanDocumentation;
use App\Models\PipelineStage;
use App\Models\PioneerInsuranceDeclaration;
use App\Models\RecordActivity;
use App\Models\UserViewPreference;
use App\Models\WorkflowTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $query = LoanApplication::query()
            ->with([
                'primaryClient:id,client_code,display_name',
                'lead:id,lead_code,company_or_name',
                'assignedCro:id,name',
                'assignedCad:id,name',
                'assignedDepartment:id,code,name',
                'industry:id,code,name',
            ])
            ->withCount(['documents']);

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

        $loanApplication->load([
            'primaryClient',
            'lead',
            'industry',
            'assignedCro:id,name',
            'assignedCad:id,name',
            'assignedDepartment:id,code,name',
            'workflowInstance.currentStage',
            'workflowInstance.currentPhase',
            'workflowInstance.currentStep',
        ]);

        $user = $request->user();
        $stages = PipelineStage::query()
            ->where('pipeline_key', 'opportunities')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $checklist = ApplicationChecklistItem::query()
            ->where('loan_application_id', $loanApplication->id)
            ->orderBy('id')
            ->get();

        $mandatoryCount = $checklist->where('requirement_level', 'required')->count();
        $completedMandatory = $checklist->where('requirement_level', 'required')->where('status', 'verified')->count();

        return Inertia::render('opportunities/show', [
            'opportunity' => $loanApplication,
            'stages' => $stages,
            'progress' => [
                'mandatory_total' => $mandatoryCount,
                'mandatory_completed' => $completedMandatory,
                'pct' => $mandatoryCount > 0 ? round(($completedMandatory / $mandatoryCount) * 100) : 0,
            ],
            'checklist' => $checklist,
            'documents' => Document::query()->where('subject_type', LoanApplication::class)->where('subject_id', $loanApplication->id)->latest()->get(),
            'kycProfile' => LoanApplicationKycProfile::query()->where('loan_application_id', $loanApplication->id)->first(),
            'complianceScreenings' => $user->can('compliance-screenings.view')
                ? ComplianceScreening::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'investigations' => CreditInvestigation::query()->where('loan_application_id', $loanApplication->id)->latest()->get(),
            'externalCiReports' => ExternalCiReport::query()->where('loan_application_id', $loanApplication->id)->latest()->get(),
            'financialAssessments' => $user->can('financial-assessments.view')
                ? FinancialAssessment::query()->where('loan_application_id', $loanApplication->id)->latest()->get()
                : [],
            'creditMemos' => CreditApprovalMemo::query()->where('loan_application_id', $loanApplication->id)->latest()->get(),
            'pioneerDeclarations' => PioneerInsuranceDeclaration::query()->where('loan_application_id', $loanApplication->id)->latest()->get(),
            'documentations' => LoanDocumentation::query()->where('loan_application_id', $loanApplication->id)->latest()->get(),
            'disbursements' => DisbursementRequest::query()->where('loan_application_id', $loanApplication->id)->latest()->get(),
            'loanAccount' => LoanAccount::query()->where('loan_application_id', $loanApplication->id)->first(),
            'tasks' => $loanApplication->workflow_instance_id
                ? WorkflowTask::query()->where('workflow_instance_id', $loanApplication->workflow_instance_id)->latest()->get()
                : [],
            'activities' => RecordActivity::query()->where('activitable_type', LoanApplication::class)->where('activitable_id', $loanApplication->id)->latest()->get(),
            'communications' => CommunicationLog::query()->where('loan_application_id', $loanApplication->id)->with('logger:id,name')->latest()->get(),
            'history' => AuditLog::query()->where('resource_type', LoanApplication::class)->where('resource_id', $loanApplication->id)->with('actor:id,name')->latest()->limit(50)->get(),
        ]);
    }

    public function transition(Request $request, LoanApplication $loanApplication, PipelineTransitionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('loan-applications.update') || $request->user()?->can('workflow-instances.transition'), 403);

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
}
