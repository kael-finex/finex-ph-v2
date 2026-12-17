<?php

namespace App\Http\Controllers\Collaboration;

use App\Domain\Collaboration\ChatterService;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\RecordActivity;
use App\Models\RecordComment;
use App\Models\User;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTask;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class RecordCollaborationController extends Controller
{
    public function lead(Request $request, Lead $lead): JsonResponse
    {
        abort_unless($request->user()?->can('crm.view'), 403);
        $this->authorizeLead($request->user(), $lead);

        $lead->load([
            'assignedCro:id,name',
            'assignedCro.roles:id,name,is_active,archived_at',
            'assignedCro.employeeProfile:id,user_id,avatar_path,display_title',
            'assignedCro.primaryDepartmentMembership.department:id,name',
            'assignedDepartment:id,name',
            'convertedOpportunity.workflowInstance.currentPhase:id,code,name',
            'convertedOpportunity.workflowInstance.currentStage:id,code,name',
            'convertedOpportunity.workflowInstance.currentStep:id,step_code,title',
        ]);

        return response()->json($this->payload($lead, $lead->convertedOpportunity?->workflowInstance));
    }

    public function opportunity(Request $request, LoanApplication $loanApplication): JsonResponse
    {
        abort_unless($request->user()?->can('loan-applications.view'), 403);
        Gate::authorize('view', $loanApplication);

        $loanApplication->load([
            'primaryClient:id,display_name',
            'assignedCro:id,name',
            'assignedCro.roles:id,name,is_active,archived_at',
            'assignedCro.employeeProfile:id,user_id,avatar_path,display_title',
            'assignedCro.primaryDepartmentMembership.department:id,name',
            'assignedCad:id,name',
            'assignedCad.roles:id,name,is_active,archived_at',
            'assignedCad.employeeProfile:id,user_id,avatar_path,display_title',
            'assignedDepartment:id,name',
            'workflowInstance.currentPhase:id,code,name',
            'workflowInstance.currentStage:id,code,name',
            'workflowInstance.currentStep:id,step_code,title',
        ]);

        return response()->json($this->payload($loanApplication, $loanApplication->workflowInstance));
    }

    public function postLeadComment(Request $request, Lead $lead, ChatterService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('crm.view'), 403);
        $this->authorizeLead($request->user(), $lead);

        return $this->postComment($request, $lead, $service);
    }

    public function postOpportunityComment(Request $request, LoanApplication $loanApplication, ChatterService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('loan-applications.view'), 403);
        Gate::authorize('view', $loanApplication);

        return $this->postComment($request, $loanApplication, $service);
    }

    private function postComment(Request $request, Model $record, ChatterService $service): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'parent_comment_id' => ['nullable', 'integer', 'exists:record_comments,id'],
            'mentions' => ['array'],
            'mentions.*' => ['integer', 'exists:users,id'],
        ]);

        try {
            $service->postComment($record, $request->user(), $validated['body'], $validated['mentions'] ?? [], $validated['parent_comment_id'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['body' => $e->getMessage()]);
        }

        return back()->with('status', 'Internal update posted.');
    }

    private function payload(Model $record, ?WorkflowInstance $workflow): array
    {
        $record->loadMissing(['assignedDepartment:id,name']);
        $comments = RecordComment::query()
            ->with(['author:id,name', 'author.employeeProfile:id,user_id,avatar_path,display_title', 'parent:id,author_id,body'])
            ->where('commentable_type', $record::class)
            ->where('commentable_id', $record->getKey())
            ->latest()
            ->limit(100)
            ->get();
        $documents = Document::query()
            ->where('subject_type', $record::class)
            ->where('subject_id', $record->getKey())
            ->latest()
            ->limit(100)
            ->get(['id', 'title', 'status', 'current_version_no', 'created_at']);
        $activities = RecordActivity::query()
            ->with('assignee:id,name')
            ->where('activitable_type', $record::class)
            ->where('activitable_id', $record->getKey())
            ->latest()
            ->limit(100)
            ->get(['id', 'summary', 'activity_type', 'status', 'scheduled_date', 'due_at', 'assigned_to']);
        $tasks = $workflow
            ? WorkflowTask::query()
                ->with([
                    'assignee:id,name',
                    'assignee.roles:id,name,is_active,archived_at',
                    'assignee.employeeProfile:id,user_id,avatar_path,display_title',
                    'assignee.primaryDepartmentMembership.department:id,name',
                    'delegatedFrom:id,name',
                ])
                ->where('workflow_instance_id', $workflow->id)
                ->latest()
                ->limit(100)
                ->get()
            : collect();

        $assigned = $record instanceof LoanApplication ? ($record->assignedCad ?: $record->assignedCro) : ($record->assignedCro ?? null);
        $stage = $record instanceof LoanApplication ? ($record->canonical_opportunity_stage ?? $record->opportunity_stage) : $record->stage;

        return [
            'instance' => [
                'id' => $record->getKey(),
                'record_type' => $record instanceof Lead ? 'lead' : 'opportunity',
                'reference_no' => $record->lead_code ?? $record->application_no,
                'title' => $record instanceof LoanApplication ? ($record->primaryClient?->display_name ?? $record->application_no) : $record->company_or_name,
                'status' => $record->status ?? $stage,
                'priority' => $record->priority ?? 'normal',
                'stage' => $workflow?->currentStage?->name ?? $stage,
                'phase' => $workflow?->currentPhase?->name,
                'step' => $workflow?->currentStep?->title,
                'department' => $record->assignedDepartment?->name,
                'due_at' => ($record->due_at ?? $record->next_follow_up_at)?->toIso8601String(),
                'turnaround' => $record instanceof LoanApplication ? $record->due_at?->toIso8601String() : null,
                'full_record_href' => $record instanceof Lead ? "/crm/leads/{$record->id}" : "/opportunities/{$record->id}",
                'assigned_employee' => $assigned ? $this->employee($assigned) : null,
            ],
            'tasks' => $tasks->map(fn (WorkflowTask $task) => [
                'id' => $task->id,
                'reference_no' => $task->reference_no,
                'title' => $task->title,
                'status' => $task->status,
                'priority' => $task->priority,
                'due_date' => $task->due_date?->toDateString(),
                'required_role' => $task->required_role,
                'assigned_employee' => $task->assignee ? $this->employee($task->assignee, $task->assignment_role_snapshot) : null,
                'delegation' => $task->delegatedFrom ? ['from_user' => $task->delegatedFrom->name, 'note' => $task->delegation_note] : null,
            ])->values(),
            'comments' => $comments->map(fn (RecordComment $comment) => [
                'id' => $comment->id,
                'body' => $comment->body,
                'created_at' => $comment->created_at?->toIso8601String(),
                'is_system_generated' => $comment->is_system_generated,
                'author' => $comment->author ? $this->employee($comment->author) : null,
                'parent' => $comment->parent ? ['id' => $comment->parent->id, 'body' => $comment->parent->body] : null,
            ])->values(),
            'documents' => $documents->map(fn (Document $document) => [
                'id' => $document->id,
                'title' => $document->title,
                'status' => $document->status,
                'version' => $document->current_version_no,
                'created_at' => $document->created_at?->toIso8601String(),
            ])->values(),
            'activities' => $activities->map(fn (RecordActivity $activity) => [
                'id' => $activity->id,
                'summary' => $activity->summary,
                'type' => $activity->activity_type,
                'status' => $activity->status,
                'scheduled_date' => (string) $activity->scheduled_date,
                'assigned_to' => $activity->assignee?->name,
            ])->values(),
            'mention_candidates' => $this->mentionCandidates($record)->values(),
            'audit_count' => AuditLog::query()->where('resource_type', $record::class)->where('resource_id', (string) $record->getKey())->count(),
        ];
    }

    private function employee(User $user, ?string $roleSnapshot = null): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'avatar' => $user->employeeProfile?->avatar_path ? route('directory.employees.avatar', $user) : null,
            'role' => $roleSnapshot ?: $user->activeRoles()->pluck('name')->first(),
            'roles' => $user->activeRoles()->pluck('name')->values()->all(),
            'department' => $user->primaryDepartmentMembership?->department?->name,
            'title' => $user->employeeProfile?->display_title,
        ];
    }

    private function mentionCandidates(Model $record): Collection
    {
        return User::query()
            ->where('account_status', 'active')
            ->with(['roles', 'employeeProfile', 'primaryDepartmentMembership.department'])
            ->orderBy('name')
            ->limit(100)
            ->get()
            ->filter(fn (User $candidate) => $this->canAccess($candidate, $record))
            ->map(fn (User $candidate) => $this->employee($candidate))
            ->values();
    }

    private function canAccess(User $candidate, Model $record): bool
    {
        if (! $candidate->isOperational()) {
            return false;
        }
        if ($record instanceof Lead) {
            return $candidate->id === $record->assigned_cro_id
                || ($record->assigned_department_id && $candidate->belongsToDepartment($record->assigned_department_id));
        }

        return $candidate->id === $record->assigned_cro_id
            || $candidate->id === $record->assigned_cad_id
            || ($record->assigned_department_id && $candidate->belongsToDepartment($record->assigned_department_id));
    }

    private function authorizeLead(User $user, Lead $lead): void
    {
        if ($user->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager']) || $lead->assigned_cro_id === $user->id) {
            return;
        }
        abort_unless($lead->assigned_department_id && $user->belongsToDepartment($lead->assigned_department_id), 403);
    }
}
