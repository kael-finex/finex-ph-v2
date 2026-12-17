<?php

namespace App\Http\Controllers\Workflow;

use App\Domain\Workflow\WorkflowInstanceService;
use App\Domain\Workflow\WorkflowTransitionService;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Document;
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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class WorkflowInstanceController extends Controller
{
    private function authorizeInstanceAccess(Request $request, WorkflowInstance $instance): void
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
    }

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
                'assignedUser.employeeProfile:id,user_id,avatar_path,display_title',
                'assignedUser.primaryDepartmentMembership.department:id,name',
                'assignedUser.primaryDepartmentMembership.position:id,title',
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

        $instances = $query->latest('updated_at')->paginate(30)->withQueryString()->through(function (WorkflowInstance $instance): WorkflowInstance {
            $instance->setAttribute('assigned_employee', $instance->assignedUser ? [
                'id' => $instance->assignedUser->id,
                'name' => $instance->assignedUser->name,
                'avatar' => $instance->assignedUser->employeeProfile?->avatar_path ? route('directory.employees.avatar', $instance->assignedUser) : null,
                'role' => $instance->assignedUser->activeRoles()->pluck('name')->first(),
                'department' => $instance->assignedUser->primaryDepartmentMembership?->department?->name,
                'position' => $instance->assignedUser->primaryDepartmentMembership?->position?->title,
            ] : null);

            return $instance;
        });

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
        $this->authorizeInstanceAccess($request, $instance);
        $user = $request->user();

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
            'tasks.assignee.roles:id,name,is_active,archived_at',
            'tasks.assignee.employeeProfile:id,user_id,avatar_path,display_title',
            'tasks.assignee.primaryDepartmentMembership.department:id,name',
            'tasks.assignee.primaryDepartmentMembership.position:id,title',
            'tasks.delegatedFrom:id,name',
            'approvalRequests.requester:id,name',
            'approvalRequests.decisions.approver:id,name',
            'documents.documentType:id,code,name',
            'documents.versions',
            'slaInstances.policy',
        ]);

        $comments = RecordComment::query()
            ->with([
                'author:id,name',
                'author.employeeProfile:id,user_id,avatar_path,display_title',
            ])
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

    public function details(Request $request, WorkflowInstance $instance): JsonResponse
    {
        $this->authorizeInstanceAccess($request, $instance);

        $instance->load([
            'definition:id,code,name',
            'currentPhase:id,code,name',
            'currentStage:id,code,name',
            'currentStep:id,step_code,title',
            'assignedDepartment:id,name',
            'assignedUser:id,name',
            'assignedUser.employeeProfile:id,user_id,avatar_path,display_title',
            'tasks:id,workflow_instance_id,reference_no,title,status,priority,due_date,required_role,assigned_user_id,assignment_role_snapshot,delegated_from_user_id,delegated_at,delegation_note',
            'tasks.assignee:id,name',
            'tasks.assignee.employeeProfile:id,user_id,avatar_path,display_title',
            'tasks.delegatedFrom:id,name',
        ]);

        $comments = RecordComment::query()
            ->with(['author:id,name', 'author.employeeProfile:id,user_id,avatar_path,display_title', 'parent:id,author_id,body'])
            ->where('commentable_type', WorkflowInstance::class)
            ->where('commentable_id', $instance->id)
            ->latest()
            ->limit(100)
            ->get();
        $documents = Document::query()
            ->where('workflow_instance_id', $instance->id)
            ->latest()
            ->limit(100)
            ->get(['id', 'title', 'status', 'current_version_no', 'created_at']);
        $activities = RecordActivity::query()
            ->where('activitable_type', WorkflowInstance::class)
            ->where('activitable_id', $instance->id)
            ->latest()
            ->limit(100)
            ->get(['id', 'summary', 'activity_type', 'status', 'scheduled_date', 'assigned_to']);

        return response()->json([
            'instance' => [
                'id' => $instance->id,
                'reference_no' => $instance->reference_no,
                'title' => $instance->title,
                'status' => $instance->status,
                'priority' => $instance->priority,
                'version_lock' => $instance->version_lock,
                'phase' => $instance->currentPhase?->name,
                'stage' => $instance->currentStage?->name,
                'step' => $instance->currentStep?->title,
                'assigned_department' => $instance->assignedDepartment?->name,
                'assigned_employee' => $instance->assignedUser ? [
                    'id' => $instance->assignedUser->id,
                    'name' => $instance->assignedUser->name,
                    'avatar' => $instance->assignedUser->employeeProfile?->avatar_path ? route('directory.employees.avatar', $instance->assignedUser) : null,
                    'title' => $instance->assignedUser->employeeProfile?->display_title,
                ] : null,
            ],
            'tasks' => $instance->tasks->map(fn ($task) => [
                'id' => $task->id,
                'reference_no' => $task->reference_no,
                'title' => $task->title,
                'status' => $task->status,
                'priority' => $task->priority,
                'due_date' => $task->due_date?->toDateString(),
                'required_role' => $task->required_role,
                'assigned_employee' => $task->assignee ? [
                    'id' => $task->assignee->id,
                    'name' => $task->assignee->name,
                    'avatar' => $task->assignee->employeeProfile?->avatar_path ? route('directory.employees.avatar', $task->assignee) : null,
                    'role' => $task->assignment_role_snapshot ?: $task->assignee->activeRoles()->pluck('name')->first(),
                    'title' => $task->assignee->employeeProfile?->display_title,
                ] : null,
                'delegation' => $task->delegatedFrom ? ['from_user' => $task->delegatedFrom->name, 'note' => $task->delegation_note] : null,
            ]),
            'comments' => $comments->map(fn ($comment) => [
                'id' => $comment->id,
                'body' => $comment->body,
                'created_at' => $comment->created_at?->toIso8601String(),
                'is_system_generated' => $comment->is_system_generated,
                'author' => $comment->author ? [
                    'id' => $comment->author->id,
                    'name' => $comment->author->name,
                    'avatar' => $comment->author->employeeProfile?->avatar_path ? route('directory.employees.avatar', $comment->author) : null,
                ] : null,
                'parent' => $comment->parent ? ['id' => $comment->parent->id, 'body' => $comment->parent->body] : null,
            ]),
            'documents' => $documents->map(fn (Document $document) => [
                'id' => $document->id,
                'title' => $document->title,
                'status' => $document->status,
                'version' => $document->current_version_no,
                'created_at' => $document->created_at?->toIso8601String(),
            ]),
            'activities' => $activities->map(fn (RecordActivity $activity) => [
                'id' => $activity->id,
                'summary' => $activity->summary,
                'type' => $activity->activity_type,
                'status' => $activity->status,
                'scheduled_date' => (string) $activity->scheduled_date,
            ]),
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
