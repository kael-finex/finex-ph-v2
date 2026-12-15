<?php

namespace App\Http\Controllers\Workflow;

use App\Domain\Workflow\WorkflowInstanceService;
use App\Domain\Workflow\WorkflowTransitionService;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\RecordActivity;
use App\Models\RecordComment;
use App\Models\RecordFollower;
use App\Models\SavedFilter;
use App\Models\User;
use App\Models\UserViewPreference;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTransition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class WorkflowInstanceController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('workflow-instances.view'), 403);

        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $priority = trim((string) $request->string('priority'));
        $groupBy = (string) $request->string('group_by', 'stage');
        $definitionId = $request->integer('definition_id') ?: null;

        $query = WorkflowInstance::query()
            ->with([
                'definition:id,code,name',
                'currentPhase:id,code,name,color,sequence',
                'currentStage:id,code,name,color,sequence',
                'currentStep:id,step_code,title,sequence,is_mandatory_gate,requires_approval',
                'assignedDepartment:id,code,name',
                'assignedUser:id,name',
                'slaInstances' => fn ($q) => $q->latest()->limit(1),
                'tags:id,name,color',
            ])
            ->withCount(['documents', 'tasks', 'approvalRequests'])
            ->when(! $user->hasRole('System Administrator'), function ($q) use ($user) {
                $deptIds = $user->departmentMemberships()->where('is_active', true)->pluck('department_id');
                $q->where(function ($sub) use ($user, $deptIds) {
                    $sub->where('assigned_user_id', $user->id)
                        ->orWhereIn('assigned_department_id', $deptIds);
                });
            })
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('reference_no', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            }))
            ->when($priority !== '', fn ($q) => $q->where('priority', $priority))
            ->when($definitionId !== null, fn ($q) => $q->where('workflow_definition_id', $definitionId));

        $instances = $query->latest('updated_at')->paginate(30)->withQueryString();

        $publishedDefs = WorkflowDefinition::query()
            ->where('status', 'published')
            ->with(['versions' => fn ($q) => $q->where('status', 'published')->with(['phases', 'stages', 'steps', 'transitions'])])
            ->orderBy('code')
            ->get();

        $preference = UserViewPreference::query()
            ->where('user_id', $user->id)
            ->where('module_key', 'workflows')
            ->first();

        $savedFilters = SavedFilter::query()
            ->where('module_key', 'workflows')
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('is_shared', true))
            ->get();

        return Inertia::render('workflows/instances/index', [
            'instances' => $instances,
            'definitions' => $publishedDefs,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->where('account_status', 'active')->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'priority' => $priority,
                'group_by' => $groupBy,
                'definition_id' => $definitionId,
            ],
            'preference' => $preference,
            'savedFilters' => $savedFilters,
        ]);
    }

    public function store(Request $request, WorkflowInstanceService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('workflow-instances.create'), 403);

        $validated = $request->validate([
            'workflow_definition_id' => ['required', 'integer', 'exists:workflow_definitions,id'],
            'title' => ['required', 'string', 'max:200'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'assigned_department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_demo' => ['boolean'],
        ]);

        $definition = WorkflowDefinition::query()->findOrFail($validated['workflow_definition_id']);
        $instance = $service->create($definition, $validated, $request->user());

        return redirect()->route('workflows.instances.show', $instance)->with('status', "Workflow instance [{$instance->reference_no}] created.");
    }

    public function show(Request $request, WorkflowInstance $instance): Response
    {
        abort_unless($request->user()?->can('workflow-instances.view'), 403);

        $user = $request->user();
        if (
            ! $user->hasRole('System Administrator')
            && $instance->assigned_user_id !== $user->id
            && ($instance->assigned_department_id === null || ! $user->belongsToDepartment($instance->assigned_department_id))
        ) {
            abort(403, 'Unauthorized department/record access.');
        }

        $instance->load([
            'definition:id,code,name',
            'version.phases',
            'version.stages',
            'version.steps',
            'currentPhase',
            'currentStage',
            'currentStep.outgoingTransitions.toStep:id,step_code,title',
            'assignedDepartment:id,code,name',
            'assignedUser:id,name,email',
            'transitionHistories.actor:id,name',
            'transitionHistories.fromStep:id,step_code,title',
            'transitionHistories.toStep:id,step_code,title',
            'tasks.assignee:id,name',
            'approvalRequests.requester:id,name',
            'approvalRequests.decisions.approver:id,name',
            'documents.documentType:id,code,name',
            'documents.versions',
            'slaInstances.policy',
        ]);

        $comments = RecordComment::query()
            ->with('author:id,name')
            ->where('commentable_type', WorkflowInstance::class)
            ->where('commentable_id', $instance->id)
            ->latest()
            ->get();

        $activities = RecordActivity::query()
            ->with('assignee:id,name')
            ->where('activitable_type', WorkflowInstance::class)
            ->where('activitable_id', $instance->id)
            ->orderBy('scheduled_date')
            ->get();

        $isFollowing = RecordFollower::query()
            ->where('followable_type', WorkflowInstance::class)
            ->where('followable_id', $instance->id)
            ->where('user_id', $user->id)
            ->exists();

        return Inertia::render('workflows/instances/show', [
            'instance' => $instance,
            'comments' => $comments,
            'activities' => $activities,
            'isFollowing' => $isFollowing,
            'documentTypes' => DocumentType::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'users' => User::query()->where('account_status', 'active')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function transition(Request $request, WorkflowInstance $instance, WorkflowTransitionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('workflow-instances.transition'), 403);

        $validated = $request->validate([
            'transition_id' => ['required', 'integer', 'exists:workflow_transitions,id'],
            'version_lock' => ['nullable', 'integer'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $transition = WorkflowTransition::query()->findOrFail($validated['transition_id']);

        try {
            $service->transition(
                instance: $instance,
                transition: $transition,
                actor: $request->user(),
                expectedVersionLock: $validated['version_lock'] ?? null,
                idempotencyKey: $validated['idempotency_key'] ?? null,
                reason: $validated['reason'] ?? null,
            );
        } catch (Throwable $e) {
            return back()->withErrors(['transition' => $e->getMessage()]);
        }

        return back()->with('status', 'Workflow transitioned successfully.');
    }
}
