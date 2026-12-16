<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Document;
use App\Models\Lead;
use App\Models\LoanAccount;
use App\Models\LoanApplication;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $metrics = [
            'total_users' => User::query()->count(),
            'active_users' => User::query()->where('account_status', AccountStatus::Active->value)->count(),
            'suspended_users' => User::query()->where('account_status', AccountStatus::Suspended->value)->count(),
            'departments_count' => Department::query()->where('is_active', true)->count(),
            'roles_count' => Role::query()->where('is_active', true)->whereNull('archived_at')->count(),
            'permissions_count' => Permission::query()->count(),
            'unread_notifications' => $user ? $user->unreadNotifications()->count() : 0,
            'queue_connection' => config('queue.default'),
            'failed_jobs_count' => DB::table('failed_jobs')->count(),
            'leads_total' => Lead::query()->where('stage', '!=', 'lost')->count(),
            'applications_total' => LoanApplication::query()->where('opportunity_stage', '!=', 'lost')->count(),
            'pipeline_volume' => (string) LoanApplication::query()->whereNull('disbursed_outcome')->where('opportunity_stage', '!=', 'lost')->sum('requested_amount'),
            'active_loans' => LoanAccount::query()->where('operational_status', 'active')->count(),
            'documents_total' => Document::query()->count(),
        ];

        $leadsByStage = Lead::query()
            ->selectRaw('stage, COUNT(*) as total')
            ->groupBy('stage')
            ->pluck('total', 'stage');

        $opportunitiesByStage = LoanApplication::query()
            ->selectRaw('opportunity_stage, COUNT(*) as total')
            ->groupBy('opportunity_stage')
            ->pluck('total', 'opportunity_stage');

        $recentAudits = $user?->can('audit-logs.view')
            ? AuditLog::query()
                ->with('actor:id,name,email')
                ->latest('created_at')
                ->limit(10)
                ->get(['id', 'event_uuid', 'actor_id', 'action', 'resource_type', 'resource_id', 'outcome', 'created_at'])
            : collect();

        $recentSecurityEvents = $user?->can('security-events.view')
            ? SecurityEvent::query()
                ->with('user:id,name,email')
                ->latest('created_at')
                ->limit(10)
                ->get(['id', 'event_uuid', 'user_id', 'event_type', 'severity', 'outcome', 'reviewed_at', 'created_at'])
            : collect();

        return Inertia::render('dashboard', [
            'metrics' => $metrics,
            'leadsByStage' => $leadsByStage,
            'opportunitiesByStage' => $opportunitiesByStage,
            'recentAudits' => $recentAudits,
            'recentSecurityEvents' => $recentSecurityEvents,
        ]);
    }
}
