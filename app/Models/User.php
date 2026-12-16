<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'uuid',
    'name',
    'email',
    'account_status',
    'password',
    'must_change_password',
    'mfa_enforced',
    'activation_token_hash',
    'activation_expires_at',
    'activated_at',
    'suspended_at',
    'disabled_at',
    'last_login_at',
    'failed_login_attempts',
    'locked_until',
])]
#[Hidden([
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'remember_token',
    'activation_token_hash',
])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable {
        HasRoles::hasRole as protected spatieHasRole;
        HasRoles::hasAnyRole as protected spatieHasAnyRole;
        HasRoles::hasAllRoles as protected spatieHasAllRoles;
        HasRoles::getRoleNames as protected spatieGetRoleNames;
        HasRoles::getPermissionsViaRoles as protected spatieGetPermissionsViaRoles;
    }

    /**
     * Active (non-archived) Spatie roles assigned to this user.
     */
    public function activeRoles(): \Illuminate\Support\Collection
    {
        return $this->roles->filter(
            fn ($role) => (bool) ($role->is_active ?? true) && $role->archived_at === null
        )->values();
    }

    public function hasRole($roles, ?string $guard = null): bool
    {
        $activeNames = $this->activeRoles()
            ->when($guard !== null, fn ($c) => $c->where('guard_name', $guard))
            ->pluck('name')
            ->all();

        if (is_string($roles)) {
            if (str_contains($roles, '|')) {
                $roles = explode('|', $roles);
            } else {
                return in_array($roles, $activeNames, true);
            }
        }

        if ($roles instanceof \Spatie\Permission\Contracts\Role) {
            return (bool) ($roles->is_active ?? true)
                && $roles->archived_at === null
                && in_array($roles->name, $activeNames, true);
        }

        if (is_iterable($roles)) {
            foreach ($roles as $role) {
                if ($this->hasRole($role, $guard)) {
                    return true;
                }
            }

            return false;
        }

        return false;
    }

    public function hasAnyRole(...$roles): bool
    {
        $flat = count($roles) === 1 && is_iterable($roles[0]) ? $roles[0] : $roles;

        return $this->hasRole($flat);
    }

    public function hasAllRoles($roles, ?string $guard = null): bool
    {
        if (is_string($roles)) {
            $roles = str_contains($roles, '|') ? explode('|', $roles) : [$roles];
        }

        foreach ($roles as $role) {
            if (! $this->hasRole($role, $guard)) {
                return false;
            }
        }

        return true;
    }

    public function getRoleNames(): \Illuminate\Support\Collection
    {
        return $this->activeRoles()->pluck('name');
    }

    public function getPermissionsViaRoles(): \Illuminate\Support\Collection
    {
        return $this->loadMissing('roles', 'roles.permissions')
            ->activeRoles()
            ->flatMap(fn ($role) => $role->permissions)
            ->sort()
            ->values();
    }

    public const PRIVILEGED_MFA_ROLES = [
        'Developer',
        'Chief Executive Officer',
        'Chief Operating Officer',
        'System Administrator',
        'Security Administrator',
        'Executive Approver',
        'Finance Approver',
        'Credit Committee Approver',
        'Compliance Officer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (empty($user->uuid)) {
                $user->uuid = (string) Str::uuid();
            }
            if (empty($user->account_status)) {
                $user->account_status = AccountStatus::Active;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'account_status' => AccountStatus::class,
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'mfa_enforced' => 'boolean',
            'activation_expires_at' => 'datetime',
            'activated_at' => 'datetime',
            'suspended_at' => 'datetime',
            'disabled_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    public function departmentMemberships(): HasMany
    {
        return $this->hasMany(DepartmentMembership::class);
    }

    public function primaryDepartmentMembership(): HasOne
    {
        return $this->hasOne(DepartmentMembership::class)
            ->where('is_primary', true)
            ->where('is_active', true);
    }

    public function approvalAuthorities(): HasMany
    {
        return $this->hasMany(ApprovalAuthority::class);
    }

    public function isOperational(): bool
    {
        if ($this->account_status !== AccountStatus::Active) {
            return false;
        }

        if ($this->locked_until !== null && $this->locked_until->isFuture()) {
            return false;
        }

        return true;
    }

    public function hasEnrolledMfa(): bool
    {
        return $this->two_factor_confirmed_at !== null || $this->passkeys()->exists();
    }

    public function requiresMfaEnrollment(): bool
    {
        if ($this->mfa_enforced) {
            return true;
        }

        return $this->hasAnyRole(self::PRIVILEGED_MFA_ROLES);
    }

    public function belongsToDepartment(int $departmentId): bool
    {
        return $this->departmentMemberships()
            ->where('department_id', $departmentId)
            ->where('is_active', true)
            ->exists();
    }

    public function revokeAllSessions(): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $this->id)
                ->delete();
        }
    }
}
