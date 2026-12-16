<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.view');
    }

    public function view(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return true;
        }

        return $actor->can('users.view');
    }

    public function create(User $actor): bool
    {
        return $actor->can('users.create');
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->can('users.update');
    }

    public function changeStatus(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        return $actor->can('users.activate') || $actor->can('users.suspend') || $actor->can('users.disable');
    }

    public function assignRoles(User $actor, User $target): bool
    {
        if (! $actor->can('users.assign-roles')) {
            return false;
        }

        return true;
    }

    public function canRemoveSystemAdminRole(User $target): bool
    {
        if ($target->hasRole('Developer')) {
            $activeDevs = User::role('Developer')
                ->where('account_status', 'active')
                ->count();

            if ($activeDevs <= 1) {
                return false;
            }
        }

        if (! $target->hasRole('System Administrator')) {
            return true;
        }

        $activeAdmins = User::role('System Administrator')
            ->where('account_status', 'active')
            ->count();

        return $activeAdmins > 1;
    }
}
