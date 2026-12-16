<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('roles.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('roles.create') || $actor->can('roles.manage');
    }

    public function update(User $actor, Role $role): bool
    {
        return $actor->can('roles.update') || $actor->can('roles.manage');
    }

    public function assign(User $actor): bool
    {
        return $actor->can('roles.assign') || $actor->can('users.assign-roles');
    }
}
