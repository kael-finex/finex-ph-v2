<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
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
            'roles_count' => Role::query()->count(),
            'permissions_count' => Permission::query()->count(),
            'unread_notifications' => $user ? $user->unreadNotifications()->count() : 0,
            'queue_connection' => config('queue.default'),
            'failed_jobs_count' => DB::table('failed_jobs')->count(),
        ];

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
            'recentAudits' => $recentAudits,
            'recentSecurityEvents' => $recentSecurityEvents,
        ]);
    }
}
