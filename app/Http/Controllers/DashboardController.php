<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Executive\ExecutiveDashboardController;
use App\Models\CreditInvestigation;
use App\Models\DepartmentHandoff;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\WorkflowApprovalRequest;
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

        $roleName = $user->getRoleNames()->first() ?? 'User';
        $isRestrictedUser = $user->hasRole('User')
            && ! $user->hasAnyRole(['Client Relations Officer', 'Sales Manager', 'Chief Executive Officer', 'Chief Operating Officer', 'Developer']);
        $isCroOnly = $user->hasRole('Client Relations Officer')
            && ! $user->hasAnyRole(['Sales Manager', 'Chief Executive Officer', 'Chief Operating Officer', 'Developer']);
        $isInvestigatorOnly = $user->hasRole('Credit Investigator')
            && ! $user->hasAnyRole(['Credit Assessment Department', 'Chief Executive Officer', 'Chief Operating Officer', 'Developer']);

        $roleKey = match (true) {
            $user->hasRole('Sales Manager') => 'sales_manager',
            $user->hasRole('Client Relations Officer') => 'cro',
            $user->hasRole('Credit Assessment Department') => 'cad',
            $user->hasRole('Credit Investigator') => 'investigator',
            $user->hasRole('Human Resources') => 'hr',
            default => 'user',
        };

        $leadsQuery = Lead::query()
            ->when($isRestrictedUser || $isCroOnly, fn ($q) => $q->where('assigned_cro_id', $user->id));

        $leadsCount = $user->can('crm.view')
            ? (clone $leadsQuery)->where('stage', '!=', 'lost')->count()
            : 0;

        $leadsPipelineAmount = $user->can('crm.view')
            ? (string) (clone $leadsQuery)->whereNotIn('stage', ['lost'])->sum('estimated_amount')
            : '0';

        $leadsConverted = $user->can('crm.view')
            ? (clone $leadsQuery)->where('stage', 'converted')->count()
            : 0;

        $leadsTotalAll = $user->can('crm.view') ? (clone $leadsQuery)->count() : 0;
        $conversionRate = $leadsTotalAll > 0 ? round(($leadsConverted / $leadsTotalAll) * 100, 1) : 0.0;

        $oppsQuery = LoanApplication::query()
            ->whereNull('disbursed_outcome')
            ->where('opportunity_stage', '!=', 'lost');

        $opportunitiesCount = $user->can('loan-applications.view')
            ? (clone $oppsQuery)->count()
            : 0;

        $opportunitiesPipelineAmount = $user->can('loan-applications.view')
            ? (string) (clone $oppsQuery)->sum('requested_amount')
            : '0';

        $insuranceCount = $user->can('insurance.view')
            ? LoanApplication::query()->whereIn('opportunity_stage', ['processing_insurance', 'awaiting_insurance'])->count()
            : 0;

        $myTasksQuery = WorkflowTask::query()
            ->where('assigned_user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress']);

        $appointmentsQuery = CreditInvestigation::query()
            ->with(['loanApplication:id,application_no,primary_client_id', 'loanApplication.primaryClient:id,display_name'])
            ->where('appointment_status', 'scheduled')
            ->whereNotNull('scheduled_date')
            ->when($isInvestigatorOnly, fn ($q) => $q->where('assigned_investigator_id', $user->id));

        $stageBreakdown = [];
        $queueItems = [];

        if (in_array($roleKey, ['sales_manager', 'cro', 'user'], true) && $user->can('crm.view')) {
            $counts = (clone $leadsQuery)
                ->selectRaw('stage, COUNT(*) as total')
                ->groupBy('stage')
                ->pluck('total', 'stage');

            foreach ([
                'new' => 'New',
                'contacted' => 'Contacted',
                'qualified' => 'Qualified',
                'requirements_collected' => 'Requirements Collected',
                'complete' => 'Complete',
                'converted' => 'Converted / Won',
            ] as $key => $label) {
                $stageBreakdown[] = ['key' => $key, 'label' => $label, 'count' => (int) ($counts[$key] ?? 0)];
            }

            $queueItems = (clone $leadsQuery)
                ->with('assignedCro:id,name')
                ->where('stage', '!=', 'lost')
                ->latest('updated_at')
                ->limit(15)
                ->get(['id', 'lead_code', 'company_or_name', 'stage', 'estimated_amount', 'assigned_cro_id', 'updated_at'])
                ->map(fn ($l) => [
                    'id' => $l->id,
                    'code' => $l->lead_code,
                    'title' => $l->company_or_name,
                    'stage' => $l->stage,
                    'amount' => (string) ($l->estimated_amount ?? 0),
                    'owner' => $l->assignedCro?->name ?? 'Unassigned',
                    'href' => "/crm/leads/{$l->id}",
                    'updated_at' => $l->updated_at?->toIso8601String(),
                ])->all();
        } elseif (in_array($roleKey, ['cad', 'hr'], true) && $user->can('loan-applications.view')) {
            $counts = (clone $oppsQuery)
                ->selectRaw('opportunity_stage, COUNT(*) as total')
                ->groupBy('opportunity_stage')
                ->pluck('total', 'opportunity_stage');

            foreach ([
                'review' => 'Review',
                'verification' => 'Verification',
                'for_schedule' => 'For Schedule',
                'scheduled' => 'Scheduled',
                'analysis_compliance' => 'Analysis & Compliance',
                'for_approval' => 'For Approval',
                'final_requirements' => 'Final Requirements',
                'processing_contract' => 'Processing Contract',
                'processing_insurance' => 'Processing Insurance',
                'disbursement' => 'Disbursement',
                'closeout' => 'Closeout',
                'closed' => 'Closed',
                'lost' => 'Lost',
            ] as $key => $label) {
                $stageBreakdown[] = ['key' => $key, 'label' => $label, 'count' => (int) ($counts[$key] ?? 0)];
            }

            $queueItems = (clone $oppsQuery)
                ->with(['primaryClient:id,display_name', 'assignedCro:id,name'])
                ->when($roleKey === 'hr', fn ($q) => $q->whereIn('opportunity_stage', ['processing_insurance', 'awaiting_insurance', 'processing_contract', 'contracted', 'disbursement', 'for_disbursement']))
                ->latest('updated_at')
                ->limit(15)
                ->get(['id', 'application_no', 'primary_client_id', 'opportunity_stage', 'requested_amount', 'assigned_cro_id', 'updated_at'])
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'code' => $a->application_no,
                    'title' => $a->primaryClient?->display_name ?? $a->application_no,
                    'stage' => $a->opportunity_stage,
                    'amount' => (string) ($a->requested_amount ?? 0),
                    'owner' => $a->assignedCro?->name ?? 'Unassigned',
                    'href' => "/opportunities/{$a->id}",
                    'updated_at' => $a->updated_at?->toIso8601String(),
                ])->all();
        } elseif ($roleKey === 'investigator') {
            $invBase = CreditInvestigation::query()
                ->when($isInvestigatorOnly, fn ($q) => $q->where('assigned_investigator_id', $user->id));
            $counts = (clone $invBase)
                ->selectRaw('appointment_status, COUNT(*) as total')
                ->groupBy('appointment_status')
                ->pluck('total', 'appointment_status');

            foreach ([
                'scheduled' => 'Scheduled',
                'completed' => 'Completed',
                'rescheduled' => 'Rescheduled',
                'cancelled' => 'Cancelled',
            ] as $key => $label) {
                $stageBreakdown[] = ['key' => $key, 'label' => $label, 'count' => (int) ($counts[$key] ?? 0)];
            }

            $queueItems = (clone $appointmentsQuery)
                ->orderBy('scheduled_date')
                ->orderBy('start_time')
                ->limit(15)
                ->get()
                ->map(fn ($i) => [
                    'id' => $i->id,
                    'code' => $i->loanApplication?->application_no ?? "CI-{$i->id}",
                    'title' => $i->loanApplication?->primaryClient?->display_name ?? 'Investigation',
                    'stage' => $i->appointment_status,
                    'amount' => null,
                    'owner' => trim(substr((string) $i->scheduled_date, 0, 10).' '.substr((string) $i->start_time, 0, 5)),
                    'href' => '/workflows/activities',
                    'updated_at' => $i->scheduled_date,
                ])->all();
        }

        return Inertia::render('operational-dashboard', [
            'roleName' => $roleName,
            'roleKey' => $roleKey,
            'metrics' => [
                'my_tasks' => (clone $myTasksQuery)->count(),
                'leads_count' => $leadsCount,
                'leads_pipeline_amount' => $leadsPipelineAmount,
                'conversion_rate' => $conversionRate,
                'opportunities_count' => $opportunitiesCount,
                'opportunities_pipeline_amount' => $opportunitiesPipelineAmount,
                'pending_approvals' => $user->can('approvals.view') ? WorkflowApprovalRequest::query()->where('status', 'pending')->count() : 0,
                'pending_handoffs' => $roleKey === 'cad' ? DepartmentHandoff::query()->where('status', 'pending')->count() : 0,
                'insurance_count' => $insuranceCount,
                'scheduled_investigations' => ($user->can('credit-investigations.view') || $user->can('activities.view'))
                    ? (clone $appointmentsQuery)->count()
                    : 0,
                'unread_notifications' => $user->unreadNotifications()->count(),
            ],
            'stageBreakdown' => $stageBreakdown,
            'queueItems' => $queueItems,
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
