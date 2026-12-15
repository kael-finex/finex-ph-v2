<?php

namespace App\Domain\Collaboration;

use App\Models\RecordComment;
use App\Models\RecordFollower;
use App\Models\User;
use App\Models\WorkflowInstance;
use App\Notifications\SystemSecurityNotification;
use Illuminate\Support\Facades\DB;

class ChatterService
{
    public function postComment(WorkflowInstance $instance, User $author, string $body, array $mentionedUserIds = []): RecordComment
    {
        $sanitizedBody = trim(strip_tags($body));

        return DB::transaction(function () use ($instance, $author, $sanitizedBody, $mentionedUserIds): RecordComment {
            $authorizedMentions = [];
            if (! empty($mentionedUserIds)) {
                $candidates = User::query()->whereIn('id', $mentionedUserIds)->get();
                foreach ($candidates as $candidate) {
                    if (
                        $candidate->isOperational()
                        && ($candidate->hasRole('System Administrator')
                            || $candidate->id === $instance->assigned_user_id
                            || ($instance->assigned_department_id && $candidate->belongsToDepartment($instance->assigned_department_id)))
                    ) {
                        $authorizedMentions[] = $candidate->id;
                        $candidate->notify(new SystemSecurityNotification(
                            title: "You were mentioned on [{$instance->reference_no}]",
                            category: 'chatter',
                            severity: 'info',
                        ));
                    }
                }
            }

            RecordFollower::query()->firstOrCreate([
                'followable_type' => WorkflowInstance::class,
                'followable_id' => $instance->id,
                'user_id' => $author->id,
            ]);

            return RecordComment::query()->create([
                'commentable_type' => WorkflowInstance::class,
                'commentable_id' => $instance->id,
                'author_id' => $author->id,
                'body' => $sanitizedBody,
                'is_system_generated' => false,
                'mentions' => $authorizedMentions,
            ]);
        });
    }
}
