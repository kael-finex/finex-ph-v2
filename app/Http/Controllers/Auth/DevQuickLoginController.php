<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\EnterpriseAuthorizationService;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DevQuickLoginController extends Controller
{
    public function __invoke(Request $request, EnterpriseAuthorizationService $authService): RedirectResponse
    {
        abort_unless(app()->isLocal() && config('finex.dev_quick_login_enabled') === true, 404);

        $validated = $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        $role = Role::findByName($validated['role'], 'web');
        $slug = Str::slug($role->name, '.');
        $email = "dev.{$slug}@finex.local";

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => "Dev ({$role->name})",
                'password' => bcrypt(Str::random(32)),
                'account_status' => 'active',
                'must_change_password' => false,
                'email_verified_at' => now(),
            ],
        );

        $user->forceFill([
            'name' => "Dev ({$role->name})",
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $user->syncRoles([$role->name]);
        $authService->invalidatePermissionCache();

        $deptCode = EnterpriseAuthorizationService::ROLE_PRIMARY_DEPARTMENTS[$role->name] ?? null;
        $targetDept = $deptCode
            ? Department::query()->where('code', $deptCode)->first()
            : Department::query()->where('is_active', true)->first();

        if ($targetDept) {
            $user->departmentMemberships()->update(['is_primary' => false]);
            $user->departmentMemberships()->updateOrCreate(
                ['department_id' => $targetDept->id],
                ['is_primary' => true, 'is_active' => true],
            );
            $request->session()->put('active_department_id', $targetDept->id);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->to($authService->resolveDefaultDashboard($user));
    }
}
