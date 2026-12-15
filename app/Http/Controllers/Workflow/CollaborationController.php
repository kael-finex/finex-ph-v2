<?php

namespace App\Http\Controllers\Workflow;

use App\Domain\Collaboration\ActivityService;
use App\Domain\Collaboration\ChatterService;
use App\Http\Controllers\Controller;
use App\Models\RecordActivity;
use App\Models\RecordFollower;
use App\Models\WorkflowInstance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CollaborationController extends Controller
{
    public function activitiesIndex(Request $request): Response
    {
        abort_unless($request->user()?->can('activities.view'), 403);

        $user = $request->user();
        $scope = (string) $request->string('scope', 'my');

        $activities = RecordActivity::query()
            ->with('assignee:id,name')
            ->when($scope === 'my', fn ($q) => $q->where('assigned_to', $user->id))
            ->when($scope === 'overdue', fn ($q) => $q->where('status', 'planned')->whereDate('scheduled_date', '<', today()))
            ->orderBy('scheduled_date')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('workflows/activities/index', [
            'activities' => $activities,
            'scope' => $scope,
        ]);
    }

    public function postComment(Request $request, WorkflowInstance $instance, ChatterService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('chatter.comment'), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'mentions' => ['array'],
            'mentions.*' => ['integer', 'exists:users,id'],
        ]);

        $service->postComment($instance, $request->user(), $validated['body'], $validated['mentions'] ?? []);

        return back()->with('status', 'Comment posted.');
    }

    public function toggleFollow(Request $request, WorkflowInstance $instance): RedirectResponse
    {
        abort_unless($request->user()?->can('chatter.view'), 403);

        $existing = RecordFollower::query()
            ->where('followable_type', WorkflowInstance::class)
            ->where('followable_id', $instance->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            RecordFollower::query()->create([
                'followable_type' => WorkflowInstance::class,
                'followable_id' => $instance->id,
                'user_id' => $request->user()->id,
            ]);
        }

        return back();
    }

    public function scheduleActivity(Request $request, WorkflowInstance $instance, ActivityService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('activities.create'), 403);

        $validated = $request->validate([
            'activity_type' => ['required', 'string', 'max:40'],
            'summary' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'scheduled_date' => ['required', 'date'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $service->schedule($instance, $validated, $request->user());

        return back()->with('status', 'Activity scheduled.');
    }

    public function completeActivity(Request $request, RecordActivity $activity, ActivityService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('activities.complete'), 403);

        $validated = $request->validate(['outcome_notes' => ['nullable', 'string', 'max:500']]);
        $service->complete($activity, $request->user(), $validated['outcome_notes'] ?? null);

        return back()->with('status', 'Activity completed.');
    }
}
