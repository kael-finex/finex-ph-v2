<?php

namespace App\Http\Middleware;

use App\Domain\Auth\EnterpriseAuthorizationService;
use App\Domain\Notifications\RoleNotificationFeedService;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Spatie\Permission\Models\Permission;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();
        $user?->loadMissing('employeeProfile');
        $memberships = $user
            ? $user->departmentMemberships()->where('is_active', true)->with(['department:id,code,name', 'position:id,title'])->get()
            : collect();

        $sessionDeptId = $request->session()->get('active_department_id');
        $activeMembership = $memberships->firstWhere('department_id', $sessionDeptId)
            ?? $memberships->firstWhere('is_primary', true)
            ?? $memberships->first();

        $authService = app(EnterpriseAuthorizationService::class);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'uuid' => $user->uuid,
                    'name' => $user->name,
                    'email' => $user->email,
                    'account_status' => $user->account_status->value,
                    'must_change_password' => $user->must_change_password,
                    'mfa_enforced' => $user->mfa_enforced,
                    'has_mfa' => $user->hasEnrolledMfa(),
                    'avatar' => $user->employeeProfile?->avatar_path ? route('directory.employees.avatar', $user) : null,
                    'display_title' => $user->employeeProfile?->display_title,
                    'employee_code' => $user->employeeProfile?->employee_code,
                ] : null,
                'roles' => $user ? $user->getRoleNames()->values()->all() : [],
                'primary_role' => $user ? $authService->resolvePrimaryRole($user) : null,
                'default_dashboard' => $user ? $authService->resolveDefaultDashboard($user) : '/login',
                'permissions' => $user
                    ? ($user->hasRole('Developer')
                        ? Permission::query()->pluck('name')->values()->all()
                        : $user->getAllPermissions()->pluck('name')->values()->all())
                    : [],
                'applications' => $user ? $authService->resolveAvailableApplications($user) : [],
                'sod_restrictions' => $user ? $authService->resolveSodRestrictions($user) : [],
                'department' => $activeMembership?->department ? [
                    'id' => $activeMembership->department->id,
                    'code' => $activeMembership->department->code,
                    'name' => $activeMembership->department->name,
                    'position' => $activeMembership->position?->title,
                ] : null,
                'departments' => $memberships->map(fn ($m) => [
                    'id' => $m->department->id,
                    'code' => $m->department->code,
                    'name' => $m->department->name,
                    'position' => $m->position?->title,
                ])->values()->all(),
            ],
            'notifications' => [
                'unread_count' => $user
                    ? app(RoleNotificationFeedService::class)->getUnreadCount($user)
                    : 0,
            ],
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
