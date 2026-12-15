<?php

use App\Models\User;
use App\Models\WorkflowInstance;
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

Broadcast::channel('workflows.{instanceUuid}', function (User $user, string $instanceUuid): bool {
    if (! $user->isOperational() || ! $user->can('workflow-instances.view')) {
        return false;
    }

    $instance = WorkflowInstance::query()->where('uuid', $instanceUuid)->first();
    if (! $instance) {
        return false;
    }

    if ($user->hasRole('System Administrator') || $instance->assigned_user_id === $user->id) {
        return true;
    }

    return $instance->assigned_department_id !== null && $user->belongsToDepartment($instance->assigned_department_id);
});
