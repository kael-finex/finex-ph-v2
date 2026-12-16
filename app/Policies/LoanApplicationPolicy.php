<?php

namespace App\Policies;

use App\Domain\Lending\OpportunityAccess;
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
        return OpportunityAccess::scope(LoanApplication::query(), $user)->whereKey($application->id)->exists();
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
