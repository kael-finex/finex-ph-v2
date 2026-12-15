<?php

namespace App\Domain\Security;

use App\Models\ApprovalAuthority;
use App\Models\TemporaryDelegation;
use App\Models\User;

class SegregationOfDutiesService
{
    public function canApproveMakerChecker(User $maker, User $checker): bool
    {
        return $maker->id !== $checker->id
            && $checker->isOperational();
    }

    public function hasIndependentApprovers(array $approverUserIds, int $requiredCount = 2): bool
    {
        $unique = array_unique(array_map('intval', $approverUserIds));

        return count($unique) >= $requiredCount;
    }

    public function canApproveInDepartment(User $approver, int $departmentId, string $permission): bool
    {
        if (! $approver->isOperational()) {
            return false;
        }

        if ($approver->belongsToDepartment($departmentId) && $approver->can($permission)) {
            return true;
        }

        return $this->hasValidDelegation($approver, $departmentId, $permission);
    }

    public function hasValidApprovalAuthority(User $approver, string $authorityType, ?string $amount = null): bool
    {
        if (! $approver->isOperational()) {
            return false;
        }

        $authorities = ApprovalAuthority::query()
            ->where('user_id', $approver->id)
            ->where('authority_type', $authorityType)
            ->where('is_active', true)
            ->get();

        foreach ($authorities as $authority) {
            if (! $authority->isCurrentlyValid()) {
                continue;
            }

            if ($amount !== null && $authority->max_approval_amount !== null) {
                if (bccomp((string) $authority->max_approval_amount, $amount, 2) < 0) {
                    continue;
                }
            }

            return true;
        }

        return false;
    }

    public function hasValidDelegation(User $delegate, ?int $departmentId, string $permission): bool
    {
        $now = now();

        $delegations = TemporaryDelegation::query()
            ->with('role.permissions')
            ->where('delegate_id', $delegate->id)
            ->whereNull('revoked_at')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->when($departmentId !== null, fn ($q) => $q->where(function ($sub) use ($departmentId) {
                $sub->where('department_id', $departmentId)->orWhereNull('department_id');
            }))
            ->get();

        foreach ($delegations as $delegation) {
            if ($delegation->isCurrentlyActive() && $delegation->role?->hasPermissionTo($permission)) {
                return true;
            }
        }

        return false;
    }
}
