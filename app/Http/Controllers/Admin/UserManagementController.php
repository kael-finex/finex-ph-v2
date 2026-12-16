<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\AuditLogger;
use App\Domain\Auth\TechnicalAccess;
use App\Domain\Identity\AccountLifecycleService;
use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DepartmentAssignmentHistory;
use App\Models\DepartmentMembership;
use App\Models\EmployeeProfile;
use App\Models\Position;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));

        $users = User::query()
            ->with(['roles:id,name', 'primaryDepartmentMembership.department:id,name,code'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->when($status !== '', fn ($q) => $q->where('account_status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'uuid' => $u->uuid,
                'name' => $u->name,
                'email' => $u->email,
                'account_status' => $u->account_status->value,
                'mfa_enforced' => $u->mfa_enforced,
                'roles' => $u->roles->pluck('name')->values(),
                'department' => $u->primaryDepartmentMembership?->department?->name,
                'last_login_at' => $u->last_login_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'filters' => ['search' => $search, 'status' => $status],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('admin/users/create', [
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'positions' => Position::query()->where('is_active', true)->orderBy('title')->get(['id', 'department_id', 'title']),
            'roles' => Role::query()->where('is_active', true)->whereNull('archived_at')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, AccountLifecycleService $lifecycleService, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'position_id' => ['nullable', 'integer', 'exists:positions,id'],
            'roles' => ['array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('is_active', true)->whereNull('archived_at')],
            'mfa_enforced' => ['boolean'],
        ]);

        TechnicalAccess::assertRoleAssignment($request->user(), null, $validated['roles'] ?? []);

        $provisioned = DB::transaction(function () use ($validated, $request, $lifecycleService, $auditLogger): array {
            $result = $lifecycleService->provisionUser($validated, $request->user());
            $user = $result['user'];

            EmployeeProfile::query()->create([
                'user_id' => $user->id,
                'employee_code' => 'EMP-'.strtoupper(Str::random(6)),
            ]);

            DepartmentMembership::query()->create([
                'user_id' => $user->id,
                'department_id' => $validated['department_id'],
                'position_id' => $validated['position_id'] ?? null,
                'is_primary' => true,
                'is_active' => true,
                'assigned_at' => now(),
            ]);

            DepartmentAssignmentHistory::query()->create([
                'user_id' => $user->id,
                'department_id' => $validated['department_id'],
                'position_id' => $validated['position_id'] ?? null,
                'acted_by' => $request->user()?->id,
                'action' => 'assigned',
                'is_primary' => true,
                'acted_at' => now(),
            ]);

            if (! empty($validated['roles']) && $request->user()?->can('users.assign-roles')) {
                $user->syncRoles($validated['roles']);
                $auditLogger->log('user.roles_assigned', User::class, $user->id, null, ['roles' => $validated['roles']], $request->user());
            }

            return $result;
        });

        $activationUrl = route('account.activate', ['token' => $provisioned['activation_token']]);

        return redirect()
            ->route('admin.users.show', $provisioned['user'])
            ->with('status', "User provisioned. Single-use activation link (valid 24h): {$activationUrl}");
    }

    public function show(User $user): Response
    {
        Gate::authorize('view', $user);

        $user->load(['roles:id,name', 'employeeProfile', 'departmentMemberships.department:id,code,name', 'departmentMemberships.position:id,title']);

        return Inertia::render('admin/users/show', [
            'targetUser' => [
                'id' => $user->id,
                'uuid' => $user->uuid,
                'name' => $user->name,
                'email' => $user->email,
                'account_status' => $user->account_status->value,
                'must_change_password' => $user->must_change_password,
                'mfa_enforced' => $user->mfa_enforced,
                'has_mfa' => $user->hasEnrolledMfa(),
                'activated_at' => $user->activated_at?->toIso8601String(),
                'suspended_at' => $user->suspended_at?->toIso8601String(),
                'disabled_at' => $user->disabled_at?->toIso8601String(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'roles' => $user->roles->pluck('name')->values(),
                'memberships' => $user->departmentMemberships->map(fn ($m) => [
                    'id' => $m->id,
                    'department' => $m->department?->name,
                    'position' => $m->position?->title,
                    'is_primary' => $m->is_primary,
                    'is_active' => $m->is_active,
                ]),
            ],
            'availableRoles' => Role::query()->where('is_active', true)->whereNull('archived_at')->orderBy('name')->pluck('name'),
        ]);
    }

    public function edit(User $user): Response
    {
        Gate::authorize('update', $user);

        $user->load(['roles:id,name', 'primaryDepartmentMembership']);

        return Inertia::render('admin/users/edit', [
            'targetUser' => [
                'id' => $user->id,
                'uuid' => $user->uuid,
                'name' => $user->name,
                'email' => $user->email,
                'mfa_enforced' => $user->mfa_enforced,
                'department_id' => $user->primaryDepartmentMembership?->department_id,
                'position_id' => $user->primaryDepartmentMembership?->position_id,
                'roles' => $user->roles->pluck('name')->values(),
            ],
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'positions' => Position::query()->where('is_active', true)->orderBy('title')->get(['id', 'department_id', 'title']),
            'roles' => Role::query()->where('is_active', true)->whereNull('archived_at')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'mfa_enforced' => ['boolean'],
        ]);

        $prev = $user->only(['name', 'email', 'mfa_enforced']);
        $user->update($validated);

        $auditLogger->log('user.updated', User::class, $user->id, $prev, $validated, $request->user());

        return redirect()->route('admin.users.show', $user)->with('status', 'User updated.');
    }

    public function updateStatus(Request $request, User $user, AccountLifecycleService $lifecycleService): RedirectResponse
    {
        Gate::authorize('changeStatus', $user);

        $validated = $request->validate([
            'status' => ['required', Rule::in([AccountStatus::Active->value, AccountStatus::Suspended->value, AccountStatus::Disabled->value])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $targetStatus = AccountStatus::from($validated['status']);

        if (
            in_array($targetStatus, [AccountStatus::Suspended, AccountStatus::Disabled], true)
            && ! app(UserPolicy::class)->canRemoveSystemAdminRole($user)
        ) {
            return back()->withErrors(['status' => 'Cannot suspend or disable the last active System Administrator.']);
        }

        $lifecycleService->transitionStatus($user, $targetStatus, $request->user(), (string) ($validated['reason'] ?? ''));

        return back()->with('status', "Account status updated to {$targetStatus->value}.");
    }

    public function assignRoles(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('assignRoles', $user);

        $validated = $request->validate([
            'roles' => ['array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('is_active', true)->whereNull('archived_at')],
        ]);

        $newRoles = $validated['roles'] ?? [];
        $removingSysAdmin = ($user->hasRole('System Administrator') && ! in_array('System Administrator', $newRoles, true))
            || ($user->hasRole('Developer') && ! in_array('Developer', $newRoles, true));

        if ($removingSysAdmin && ! app(UserPolicy::class)->canRemoveSystemAdminRole($user)) {
            return back()->withErrors(['roles' => 'Cannot remove System Administrator role from the last active System Administrator.']);
        }

        TechnicalAccess::assertRoleAssignment($request->user(), $user, $newRoles);
        $prevRoles = $user->getRoleNames()->values()->all();
        $user->syncRoles($newRoles);

        $auditLogger->log('user.roles_assigned', User::class, $user->id, ['roles' => $prevRoles], ['roles' => $newRoles], $request->user());

        return back()->with('status', 'Roles updated.');
    }

    public function revokeSessions(Request $request, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('users.revoke-sessions'), 403);

        $user->revokeAllSessions();
        $auditLogger->log('user.sessions_revoked', User::class, $user->id, null, null, $request->user());

        return back()->with('status', 'All active sessions revoked.');
    }
}
