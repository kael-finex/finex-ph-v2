<?php

namespace App\Policies;

use App\Models\SecurityEvent;
use App\Models\User;

class SecurityEventPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('security-events.view');
    }

    public function review(User $actor, SecurityEvent $event): bool
    {
        return $actor->can('security-events.review');
    }

    public function delete(User $actor, SecurityEvent $event): bool
    {
        return false;
    }
}
