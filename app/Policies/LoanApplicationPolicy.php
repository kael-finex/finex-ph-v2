<?php

namespace App\Policies;

use App\Models\LoanApplication;
use App\Models\User;

class LoanApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOperational() && $user->can('loan-applications.view');
    }

    public function view(User $user, LoanApplication $application): bool
    {
        if (! $user->isOperational() || (! $user->can('loan-applications.view') && ! $user->can('crm.view'))) {
            return false;
        }

        // Kanban and record workspaces intentionally expose the complete
        // pipeline to authorized operational viewers. Sensitive write actions
        // remain protected by their endpoint permissions and workflow gates.
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isOperational() && $user->can('loan-applications.create');
    }

    public function endorse(User $user, LoanApplication $application): bool
    {
        return $user->isOperational() && $user->can('loan-applications.endorse') && $this->view($user, $application);
    }

    public function intake(User $user, LoanApplication $application): bool
    {
        return $user->isOperational() && $user->can('loan-applications.intake');
    }

    public function transition(User $user, LoanApplication $application): bool
    {
        return $user->isOperational() && $user->can('loan-applications.transition') && $this->view($user, $application);
    }
}
