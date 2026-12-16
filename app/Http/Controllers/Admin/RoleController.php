<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public const OFFICIAL_ROLES = [
        'Developer',
        'Chief Executive Officer',
        'Chief Operating Officer',
        'Sales Manager',
        'Client Relations Officer',
        'User',
        'Credit Assessment Department',
        'Credit Investigator',
        'Human Resources',
    ];

    public const DEV_FORBIDDEN_FINANCIAL_PERMISSIONS = [
        'loan-applications.approve',
        'credit-committee.decide',
        'disbursements.approve',
        'disbursements.release',
        'extensions.decide',
        'gl.post',
    ];

    public function index(): Response
    {
        Gate::authorize('viewAny', Role::class);

        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'users_count' => $r->users_count,
                'permissions' => $r->permissions->pluck('name')->values(),
                'is_active' => (bool) ($r->is_active ?? true),
                'archived_at' => $r->archived_at ? (string) $r->archived_at : null,
            ]);

        return Inertia::render('admin/roles/index', [
            'roles' => $roles,
            'permissions' => Permission::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('create', Role::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:roles,name', Rule::in(self::OFFICIAL_ROLES)],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'name.in' => 'Only the 9 official FINEX roles are permitted in the active role catalog.',
        ]);

        if (
            $validated['name'] === 'Developer'
            && ! empty(array_intersect($validated['permissions'] ?? [], self::DEV_FORBIDDEN_FINANCIAL_PERMISSIONS))
        ) {
            return back()->withErrors(['permissions' => 'Developer role cannot be granted financial or credit approval permissions.']);
        }

        $role = Role::query()->create(['name' => $validated['name'], 'guard_name' => 'web', 'is_active' => true]);
        if (! empty($validated['permissions']) && $request->user()?->can('permissions.manage')) {
            $role->syncPermissions($validated['permissions']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $auditLogger->log('role.created', Role::class, $role->id, null, $validated, $request->user());

        return back()->with('status', 'Role created.');
    }

    public function update(Request $request, Role $role, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('update', $role);

        if (! ($role->is_active ?? true) || $role->archived_at !== null) {
            return back()->withErrors(['name' => 'Archived roles are read-only and cannot be modified or reactivated.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($role->id), Rule::in(self::OFFICIAL_ROLES)],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'name.in' => 'Role name must remain within the 9 official FINEX roles.',
        ]);

        if (
            $validated['name'] === 'Developer'
            && ! empty(array_intersect($validated['permissions'] ?? [], self::DEV_FORBIDDEN_FINANCIAL_PERMISSIONS))
        ) {
            return back()->withErrors(['permissions' => 'Developer role cannot be granted financial or credit approval permissions.']);
        }

        $prev = ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->all()];
        $role->update(['name' => $validated['name']]);

        if (array_key_exists('permissions', $validated) && $request->user()?->can('permissions.manage')) {
            $role->syncPermissions($validated['permissions']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $auditLogger->log('role.updated', Role::class, $role->id, $prev, $validated, $request->user());

        return back()->with('status', 'Role updated.');
    }
}
