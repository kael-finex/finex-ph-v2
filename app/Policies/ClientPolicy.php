<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOperational() && $user->can('clients.view');
    }

    public function view(User $user, Client $client): bool
    {
        if (! $user->isOperational() || ! $user->can('clients.view')) {
            return false;
        }

        if ($user->hasAnyRole([
            'Developer', 'Chief Executive Officer', 'Chief Operating Officer',
            'Credit Assessment Department', 'Credit Investigator', 'Sales Manager',
            'System Administrator', 'CAD Manager', 'Internal CAD Officer', 'Compliance Officer',
            'Credit Committee Approver', 'Executive Approver', 'Loan Documentation Officer', 'Office Admin',
        ])) {
            return true;
        }

        return $client->assigned_cro_id === $user->id
            || ($client->assigned_department_id !== null && $user->belongsToDepartment($client->assigned_department_id));
    }

    public function create(User $user): bool
    {
        return $user->isOperational() && $user->can('clients.create');
    }

    public function update(User $user, Client $client): bool
    {
        return $user->isOperational() && $user->can('clients.update') && $this->view($user, $client);
    }

    public function reviewDuplicates(User $user): bool
    {
        return $user->isOperational() && $user->can('clients.review-duplicates');
    }
}
