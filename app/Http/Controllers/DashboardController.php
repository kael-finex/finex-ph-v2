<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Executive\ExecutiveDashboardController;
use App\Models\CreditInvestigation;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\WorkflowTask;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if ($user->can('admin.dashboard') && $user->hasAnyRole(['Developer', 'System Administrator'])) {
            return app(AdminDashboardController::class)($request);
        }

        if ($user->can('executive.dashboard') && $user->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer'])) {
            return app(ExecutiveDashboardController::class)->index($request);
        }

        $isRestrictedUser = $user->hasRole('User')
            && ! $user->hasAnyRole(['Client Relations Officer', 'Sales Manager', 'Chief Executive Officer', 'Chief Operating Officer', 'Developer']);

        $leadsCount = $user->can('crm.view')
            ? Lead::query()
                ->where('stage', '!=', 'lost')
                ->when($isRestrictedUser, fn ($q) => $q->where('assigned_cro_id', $user->id))
                ->count()
            : 0;

        $opportunitiesCount = $user->can('loan-applications.view')
            ? LoanApplication::query()->whereNull('disbursed_outcome')->where('opportunity_stage', '!=', 'lost')->count()
            : 0;

        $insuranceCount = $user->can('insurance.view')
            ? LoanApplication::query()->where('opportunity_stage', 'awaiting_insurance')->count()
            : 0;

        $myTasksQuery = WorkflowTask::query()
            ->where('assigned_user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress']);

        $isInvestigatorOnly = $user->hasRole('Credit Investigator')
            && ! $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Developer']);

        $appointmentsQuery = CreditInvestigation::query()
            ->with(['loanApplication:id,application_no,primary_client_id', 'loanApplication.primaryClient:id,display_name'])
            ->where('appointment_status', 'scheduled')
            ->whereNotNull('scheduled_date')
            ->when($isInvestigatorOnly, fn ($q) => $q->where('assigned_investigator_id', $user->id));

        return Inertia::render('operational-dashboard', [
            'roleName' => $user->getRoleNames()->first() ?? 'User',
            'metrics' => [
                'my_tasks' => (clone $myTasksQuery)->count(),
                'leads_count' => $leadsCount,
                'opportunities_count' => $opportunitiesCount,
                'insurance_count' => $insuranceCount,
                'scheduled_investigations' => ($user->can('credit-investigations.view') || $user->can('activities.view'))
                    ? (clone $appointmentsQuery)->count()
                    : 0,
                'unread_notifications' => $user->unreadNotifications()->count(),
            ],
            'recentTasks' => (clone $myTasksQuery)
                ->latest()
                ->limit(5)
                ->get(['id', 'title', 'status', 'priority', 'due_date'])
                ->map(fn ($t) => [
                    'id' => $t->id,
                    'title' => $t->title,
                    'status' => $t->status,
                    'priority' => $t->priority,
                    'due_at' => $t->due_date?->toDateString(),
                ]),
            'upcomingAppointments' => ($user->can('credit-investigations.view') || $user->can('activities.view'))
                ? (clone $appointmentsQuery)->orderBy('scheduled_date')->orderBy('start_time')->limit(5)->get()
                : [],
        ]);
    }
}
