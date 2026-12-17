<?php

namespace App\Http\Controllers\Workflow;

use App\Domain\Collaboration\ActivityService;
use App\Domain\Collaboration\ChatterService;
use App\Http\Controllers\Controller;
use App\Models\CreditInvestigation;
use App\Models\LoanApplication;
use App\Models\RecordActivity;
use App\Models\RecordFollower;
use App\Models\User;
use App\Models\UserViewPreference;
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
        $investigatorFilter = $request->integer('investigator_id') ?: null;
        $statusFilter = trim((string) $request->query('appointment_status', ''));
        $myAppointments = $request->boolean('my_appointments');

        $activities = RecordActivity::query()
            ->with('assignee:id,name')
            ->when($scope === 'my', fn ($q) => $q->where('assigned_to', $user->id))
            ->when($scope === 'overdue', fn ($q) => $q->where('status', 'planned')->whereDate('scheduled_date', '<', today()))
            ->orderBy('scheduled_date')
            ->paginate(25)
            ->withQueryString();

        $hasGlobalInvestigationScope = $user->hasAnyRole([
            'Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Developer',
        ]);
        $isInvestigator = $user->hasRole('Credit Investigator');
        $isCroOrSales = $user->hasAnyRole(['Client Relations Officer', 'Sales Manager']);

        if ($hasGlobalInvestigationScope || $isInvestigator || $isCroOrSales) {
            $investigations = CreditInvestigation::query()
                ->with(['loanApplication:id,application_no,opportunity_stage,primary_client_id,assigned_cro_id', 'loanApplication.primaryClient:id,display_name', 'investigator:id,name'])
                ->whereNotNull('scheduled_date')
                ->when(! $hasGlobalInvestigationScope && $isInvestigator, fn ($q) => $q->where('assigned_investigator_id', $user->id))
                ->when(! $hasGlobalInvestigationScope && ! $isInvestigator && $isCroOrSales, fn ($q) => $q->whereHas('loanApplication', fn ($lq) => $lq->where('assigned_cro_id', $user->id)))
                ->when($myAppointments, fn ($q) => $q->where('assigned_investigator_id', $user->id))
                ->when($investigatorFilter && $hasGlobalInvestigationScope, fn ($q) => $q->where('assigned_investigator_id', $investigatorFilter))
                ->when(
                    $statusFilter !== '',
                    fn ($q) => $q->where('appointment_status', $statusFilter),
                    fn ($q) => $q->whereNotIn('appointment_status', ['rescheduled', 'cancelled']),
                )
                ->orderBy('scheduled_date')
                ->orderBy('start_time')
                ->get();
        } else {
            $investigations = collect();
        }

        $canSchedule = $user->can('credit-investigations.manage') || $user->hasAnyRole(['Credit Assessment Department', 'Developer']);
        $todayManila = now('Asia/Manila')->toDateString();

        $pref = UserViewPreference::query()
            ->where('user_id', $user->id)
            ->where('module_key', 'investigation_calendar')
            ->first();

        return Inertia::render('workflows/activities/index', [
            'activities' => $activities,
            'scope' => $scope,
            'timezone' => 'Asia/Manila',
            'todayManila' => $todayManila,
            'preferredView' => in_array($pref?->default_view, ['month', 'week', 'day', 'agenda'], true) ? $pref->default_view : 'month',
            'investigations' => $investigations,
            'todayAppointments' => $investigations->filter(fn ($i) => substr((string) $i->scheduled_date, 0, 10) === $todayManila && $i->appointment_status === 'scheduled')->values(),
            'upcomingAppointments' => $investigations->filter(fn ($i) => substr((string) $i->scheduled_date, 0, 10) > $todayManila && $i->appointment_status === 'scheduled')->values(),
            'investigators' => $canSchedule
                ? User::query()->where('account_status', 'active')->role(['Credit Investigator', 'Credit Assessment Department'])->orderBy('name')->get(['id', 'name'])
                : [],
            'opportunitiesForScheduling' => $canSchedule
                ? LoanApplication::query()
                    ->with('primaryClient:id,display_name')
                    ->whereIn('opportunity_stage', ['new', 'scheduled'])
                    ->orderByDesc('id')
                    ->limit(50)
                    ->get(['id', 'application_no', 'opportunity_stage', 'primary_client_id'])
                : [],
            'canScheduleInvestigations' => $canSchedule || $isInvestigator,
            'filters' => [
                'investigator_id' => $investigatorFilter ? (string) $investigatorFilter : '',
                'appointment_status' => $statusFilter,
                'my_appointments' => $myAppointments,
            ],
        ]);
    }

    public function postComment(Request $request, WorkflowInstance $instance, ChatterService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('chatter.comment'), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'parent_comment_id' => ['nullable', 'integer', 'exists:record_comments,id'],
            'mentions' => ['array'],
            'mentions.*' => ['integer', 'exists:users,id'],
        ]);

        try {
            $service->postComment($instance, $request->user(), $validated['body'], $validated['mentions'] ?? [], $validated['parent_comment_id'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['body' => $e->getMessage()]);
        }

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
