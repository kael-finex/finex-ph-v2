<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('users.{userId}', function (User $user, int $userId): bool {
    return $user->isOperational() && $user->id === $userId;
});

Broadcast::channel('departments.{departmentId}', function (User $user, int $departmentId): bool {
    return $user->isOperational() && $user->belongsToDepartment($departmentId);
});

Broadcast::channel('security.administrators', function (User $user): bool {
    return $user->isOperational() && $user->can('security-events.view');
});
