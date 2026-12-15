<?php

namespace App\Http\Controllers\Workflow;

use App\Domain\Workflow\TaskService;
use App\Http\Controllers\Controller;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class TaskController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('tasks.view'), 403);

        $user = $request->user();
        $scope = (string) $request->string('scope', 'my');
        $deptIds = $user->departmentMemberships()->where('is_active', true)->pluck('department_id');

        $tasks = WorkflowTask::query()
            ->with(['instance:id,uuid,reference_no,title', 'assignee:id,name', 'department:id,name'])
            ->when($scope === 'my', fn ($q) => $q->where('assigned_user_id', $user->id))
            ->when($scope === 'department', fn ($q) => $q->whereIn('assigned_department_id', $deptIds))
            ->when($scope === 'overdue', fn ($q) => $q->whereDate('due_date', '<', today())->whereNotIn('status', ['completed', 'cancelled']))
            ->when($scope === 'today', fn ($q) => $q->whereDate('due_date', today()))
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        $counts = [
            'my' => WorkflowTask::query()->where('assigned_user_id', $user->id)->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'department' => WorkflowTask::query()->whereIn('assigned_department_id', $deptIds)->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'overdue' => WorkflowTask::query()->where('assigned_user_id', $user->id)->whereDate('due_date', '<', today())->whereNotIn('status', ['completed', 'cancelled'])->count(),
        ];

        return Inertia::render('workflows/tasks/index', [
            'tasks' => $tasks,
            'counts' => $counts,
            'scope' => $scope,
        ]);
    }

    public function store(Request $request, WorkflowInstance $instance, TaskService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('tasks.create'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'due_date' => ['nullable', 'date'],
        ]);

        $service->create($instance, $validated, $request->user());

        return back()->with('status', 'Task created.');
    }

    public function complete(Request $request, WorkflowTask $task, TaskService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('tasks.complete'), 403);

        try {
            $service->complete($task, $request->user());
        } catch (LogicException $e) {
            return back()->withErrors(['task' => $e->getMessage()]);
        }

        return back()->with('status', "Task [{$task->reference_no}] completed.");
    }
}
