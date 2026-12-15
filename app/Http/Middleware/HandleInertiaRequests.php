<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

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
        $primaryMembership = $user?->primaryDepartmentMembership()->with(['department', 'position'])->first();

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
                ] : null,
                'roles' => $user ? $user->getRoleNames()->values()->all() : [],
                'permissions' => $user ? $user->getAllPermissions()->pluck('name')->values()->all() : [],
                'department' => $primaryMembership?->department ? [
                    'id' => $primaryMembership->department->id,
                    'code' => $primaryMembership->department->code,
                    'name' => $primaryMembership->department->name,
                    'position' => $primaryMembership->position?->title,
                ] : null,
            ],
            'notifications' => [
                'unread_count' => $user ? $user->unreadNotifications()->count() : 0,
            ],
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
