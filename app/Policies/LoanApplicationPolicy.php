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
        if (! $user->isOperational() || ! $user->can('loan-applications.view')) {
            return false;
        }

        if ($user->hasAnyRole([
            'Developer', 'Chief Executive Officer', 'Chief Operating Officer',
            'Credit Assessment Department', 'Credit Investigator', 'Human Resources', 'Sales Manager',
            'System Administrator', 'CAD Manager', 'Internal CAD Officer', 'Compliance Officer',
            'Credit Committee Approver', 'Executive Approver', 'Loan Documentation Officer', 'Office Admin', 'Credit Analyst',
        ])) {
            return true;
        }

        return $application->assigned_cro_id === $user->id
            || $application->assigned_cad_id === $user->id
            || ($application->assigned_department_id !== null && $user->belongsToDepartment($application->assigned_department_id));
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
