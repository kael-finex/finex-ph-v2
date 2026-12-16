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
            'Developer',
            'Chief Executive Officer',
            'Chief Operating Officer',
            'Credit Assessment Department',
            'Sales Manager',
        ])) {
            return true;
        }

        if ($user->hasRole('Credit Investigator')) {
            return $application->investigations()
                ->where('assigned_investigator_id', $user->id)
                ->exists();
        }

        if ($user->hasRole('Human Resources')) {
            return $application->opportunity_stage === 'awaiting_insurance'
                || $application->insuranceRecords()->where('assigned_to', $user->id)->exists();
        }

        if ($user->hasRole('Client Relations Officer')) {
            return (int) $application->assigned_cro_id === (int) $user->id
                || ($application->assigned_department_id !== null && $user->belongsToDepartment($application->assigned_department_id));
        }

        return false;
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
