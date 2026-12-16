<?php

namespace App\Domain\Auth;

use App\Models\User;
use Database\Seeders\OfficialRolesSeeder;

final class TechnicalAccess
{
    // Technical permissions are granted normally by RBAC. This is a deny rule,
    // never an authorization grant, including when direct permissions exist.
    public static function denies(User $user, string $ability): bool
    {
        if (! $user->hasRole('Developer')) {
            return false;
        }
        foreach (['crm.', 'clients.', 'loan-applications.', 'credit-', 'financial-',
            'disbursements.', 'servicing.', 'payments.', 'insurance.', 'loan-documentation.',
            'loan-computations.', 'collections.', 'legal.', 'handoffs.', 'extensions.', 'accounting.', 'gl.'] as $prefix) {
            if (str_starts_with($ability, $prefix)) {
                return true;
            }
        }

        return in_array($ability, ['approvals.decide', 'approval-authority.configure',
            'workflow-instances.transition', 'documents.upload', 'documents.download',
            'documents.review', 'documents.reject', 'documents.version', 'activities.create',
            'activities.complete', 'chatter.comment', 'tasks.complete'], true);
    }

    public static function assertRoleAssignment(User $actor, ?User $target, array $roles): void
    {
        $catalog = OfficialRolesSeeder::OFFICIAL_ROLES;
        abort_unless(array_diff($roles, $catalog) === [], 403);
        // No self-escalation through the administrative assignment endpoint.
        if ($target && $actor->id === $target->id) {
            $current = $target->getRoleNames()->sort()->values()->all();
            $requested = collect($roles)->sort()->values()->all();
            abort_unless($current === $requested, 403, 'Self role changes require an independent authorized administrator.');
        }
        if ($actor->hasRole('Developer')) {
            $existing = $target?->getRoleNames()->all() ?? [];
            $added = array_diff($roles, $existing);
            abort_if(array_intersect($added, ['Chief Executive Officer', 'Chief Operating Officer']) !== [], 403,
                'Technical administration cannot grant executive authority.');
        }
        abort_if(in_array('Developer', $roles, true) && count(array_unique($roles)) > 1, 403,
            'Technical and business authority cannot be combined pending approved segregation policy.');
    }
}
