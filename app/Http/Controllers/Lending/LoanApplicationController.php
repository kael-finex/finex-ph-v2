<?php

namespace App\Http\Controllers\Lending;

use App\Domain\Lending\CreditWorkflowOverrideService;
use App\Domain\Lending\LoanApplicationService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\DocumentType;
use App\Models\Industry;
use App\Models\LoanApplication;
use App\Models\RecordActivity;
use App\Models\RecordComment;
use App\Models\RecordFollower;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowTransition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class LoanApplicationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', LoanApplication::class);

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $scope = trim((string) $request->query('scope', 'all'));

        $query = LoanApplication::query()
            ->with([
                'primaryClient:id,client_code,display_name,client_type',
                'industry:id,code,name',
                'assignedCro:id,name',
                'assignedCad:id,name',
                'assignedDepartment:id,code,name',
                'workflowInstance.currentPhase',
                'workflowInstance.currentStep.outgoingTransitions.toStep.phase',
                'workflowInstance.slaInstances',
            ])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('application_no', 'like', "%{$search}%")
                    ->orWhereHas('primaryClient', fn ($c) => $c->where('display_name', 'like', "%{$search}%"));
            }))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($scope === 'mine', fn ($q) => $q->where(fn ($sub) => $sub->where('assigned_cro_id', $user->id)->orWhere('assigned_cad_id', $user->id)))
            ->when($scope === 'unassigned', fn ($q) => $q->whereNull('assigned_cad_id'));

        $applications = $query->latest('updated_at')->paginate(50)->withQueryString();

        $bp001 = WorkflowDefinition::query()
            ->where('code', 'BP-001')
            ->with(['versions' => fn ($q) => $q->where('status', 'published')->with(['phases' => fn ($pq) => $pq->orderBy('sequence'), 'steps' => fn ($sq) => $sq->orderBy('sequence'), 'transitions'])])
            ->first();

        return Inertia::render('lending/applications/index', [
            'applications' => $applications,
            'workflow' => $bp001,
            'clients' => Client::query()->where('status', 'active')->orderBy('display_name')->get(['id', 'client_code', 'display_name', 'client_type']),
            'industries' => Industry::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'scope' => $scope,
            ],
        ]);
    }

    public function store(Request $request, LoanApplicationService $service): RedirectResponse
    {
        $this->authorize('create', LoanApplication::class);

        $validated = $request->validate([
            'primary_client_id' => ['required', 'integer', 'exists:clients,id'],
            'industry_id' => ['nullable', 'integer', 'exists:industries,id'],
            'loan_product_name' => ['required', 'string', 'max:120'],
            'requested_amount' => ['required', 'numeric', 'min:1000', 'max:999999999999.99'],
            'requested_term_months' => ['nullable', 'integer', 'min:1', 'max:360'],
            'loan_purpose' => ['required', 'string', 'max:1000'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'co_borrower_ids' => ['nullable', 'array'],
            'co_borrower_ids.*' => ['integer', 'exists:clients,id'],
        ]);

        $app = $service->createApplication($validated, $request->user());

        return redirect()->route('loan-applications.show', $app)->with('status', "Loan application {$app->application_no} created.");
    }

    public function show(Request $request, LoanApplication $loanApplication): Response
    {
        $this->authorize('view', $loanApplication);

        $user = $request->user();
        $canViewFinancial = $user->can('financial-assessments.view');
        $canViewCompliance = $user->can('compliance-screenings.view');

        $loanApplication->load([
            'primaryClient.individualBorrower',
            'primaryClient.corporateClient.representatives',
            'borrowers:id,client_code,display_name,client_type',
            'industry.documentRequirements.documentType',
            'assignedCro:id,name',
            'assignedCad:id,name',
            'assignedDepartment:id,code,name',
            'workflowInstance.version.phases',
            'workflowInstance.version.steps',
            'workflowInstance.currentPhase',
            'workflowInstance.currentStep.outgoingTransitions.toStep:id,step_code,title',
            'workflowInstance.transitionHistories.actor:id,name',
            'workflowInstance.transitionHistories.fromStep:id,step_code,title',
            'workflowInstance.transitionHistories.toStep:id,step_code,title',
            'workflowInstance.tasks.assignee:id,name',
            'workflowInstance.documents.documentType',
            'workflowInstance.documents.versions',
            'checklistItems.catalogItem',
            'checklistItems.document',
            'creditWorkflowOverrides.approver:id,name',
            'creditWorkflowOverrides.consumer:id,name',
            'workflowInstance.slaInstances.policy',
            'verifications.subjectClient:id,client_code,display_name',
            'verifications.assignee:id,name',
            'investigations.subjectClient:id,client_code,display_name',
            'investigations.investigator:id,name',
            'committeeReviews.decider:id,name',
            'insuranceRecords',
            'documentation',
            'calculations',
            'handoffs.fromDepartment:id,name',
            'handoffs.toDepartment:id,name',
            'handoffs.initiator:id,name',
            'handoffs.acknowledger:id,name',
        ]);

        if ($canViewFinancial) {
            $loanApplication->load('financialAssessments.analyst:id,name');
        }
        if ($canViewCompliance) {
            $loanApplication->load('complianceScreenings.screener:id,name');
        }

        $instance = $loanApplication->workflowInstance;
        $comments = $instance
            ? RecordComment::query()->with('author:id,name')->where('commentable_type', get_class($instance))->where('commentable_id', $instance->id)->latest()->get()
            : collect();
        $activities = $instance
            ? RecordActivity::query()->with('assignee:id,name')->where('activitable_type', get_class($instance))->where('activitable_id', $instance->id)->orderBy('scheduled_date')->get()
            : collect();
        $isFollowing = $instance
            ? RecordFollower::query()->where('followable_type', get_class($instance))->where('followable_id', $instance->id)->where('user_id', $user->id)->exists()
            : false;

        return Inertia::render('lending/applications/show', [
            'application' => $loanApplication,
            'comments' => $comments,
            'activities' => $activities,
            'isFollowing' => $isFollowing,
            'documentTypes' => DocumentType::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'users' => User::query()->where('account_status', 'active')->orderBy('name')->get(['id', 'name']),
            'access' => [
                'canViewFinancial' => $canViewFinancial,
                'canManageFinancial' => $user->can('financial-assessments.manage'),
                'canViewCompliance' => $canViewCompliance,
                'canManageCompliance' => $user->can('compliance-screenings.manage'),
                'canDecideCommittee' => $user->can('credit-committee.decide') && $user->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer']),
                'canReviewChecklist' => $user->can('documents.review') || $user->can('documents.reject') || $user->can('loan-applications.intake'),
                'canOverride' => $user->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer']),
            ],
        ]);
    }

    public function endorse(Request $request, LoanApplication $loanApplication, LoanApplicationService $service): RedirectResponse
    {
        $this->authorize('endorse', $loanApplication);

        $validated = $request->validate(['notes' => ['nullable', 'string', 'max:500']]);

        try {
            $service->endorseToCad($loanApplication, $request->user(), $validated['notes'] ?? null);

            return back()->with('status', 'Application endorsed to CAD.');
        } catch (Throwable $e) {
            return back()->withErrors(['endorse' => $e->getMessage()]);
        }
    }

    public function cadIntake(Request $request, LoanApplication $loanApplication, LoanApplicationService $service): RedirectResponse
    {
        $this->authorize('intake', $loanApplication);

        $validated = $request->validate([
            'decision' => ['required', 'in:accept,return'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->cadIntakeDecision($loanApplication, $validated['decision'], $validated['reason'] ?? null, $request->user());

            return back()->with('status', $validated['decision'] === 'accept' ? 'Application accepted by CAD.' : 'Application returned to CRO.');
        } catch (Throwable $e) {
            return back()->withErrors(['intake' => $e->getMessage()]);
        }
    }

    public function transition(Request $request, LoanApplication $loanApplication, LoanApplicationService $service): RedirectResponse
    {
        $this->authorize('transition', $loanApplication);

        $validated = $request->validate([
            'transition_id' => ['required', 'integer', 'exists:workflow_transitions,id'],
            'version_lock' => ['nullable', 'integer'],
            'reason' => ['nullable', 'string', 'max:500'],
            'override_id' => ['nullable', 'integer', 'exists:credit_workflow_overrides,id'],
        ]);

        try {
            $service->transition(
                app: $loanApplication,
                transitionId: (int) $validated['transition_id'],
                expectedVersionLock: $validated['version_lock'] ?? null,
                reason: $validated['reason'] ?? null,
                actor: $request->user(),
                overrideId: $validated['override_id'] ?? null,
            );

            return back()->with('status', 'Application workflow step transitioned.');
        } catch (Throwable $e) {
            return back()->withErrors(['transition' => $e->getMessage()]);
        }
    }

    public function requestOverride(
        Request $request,
        LoanApplication $loanApplication,
        CreditWorkflowOverrideService $service,
    ): RedirectResponse {
        abort_unless($request->user()?->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer']), 403);

        $validated = $request->validate([
            'transition_id' => ['required', 'integer', 'exists:workflow_transitions,id'],
            'missing_requirements' => ['required', 'array', 'min:1'],
            'missing_requirements.*' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        try {
            $transition = WorkflowTransition::query()->findOrFail($validated['transition_id']);
            $service->create(
                application: $loanApplication->load('workflowInstance'),
                transition: $transition,
                missingRequirements: $validated['missing_requirements'],
                reason: $validated['reason'],
                approver: $request->user(),
            );

            return back()->with('status', 'Executive workflow override recorded for the exact transition.');
        } catch (Throwable $e) {
            return back()->withErrors(['override' => $e->getMessage()]);
        }
    }
}
