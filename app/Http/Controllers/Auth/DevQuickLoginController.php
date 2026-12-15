<?php

namespace App\Http\Controllers\Auth;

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
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(app()->isLocal(), 404);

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
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $user->syncRoles([$role->name]);

        // Ensure department membership exists for department-scoped workflows during local testing
        $defaultDept = Department::query()->first();
        if ($defaultDept && ! $user->belongsToDepartment($defaultDept->id)) {
            $user->departmentMemberships()->firstOrCreate(
                ['department_id' => $defaultDept->id],
                ['is_primary' => true, 'is_active' => true],
            );
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }
}
