<?php

namespace App\Domain\Collaboration;

use App\Events\WorkflowSynchronized;
use App\Models\RecordComment;
use App\Models\RecordFollower;
use App\Models\User;
use App\Models\WorkflowInstance;
use App\Notifications\SystemSecurityNotification;
use Illuminate\Support\Facades\DB;

class ChatterService
{
    public function postComment(WorkflowInstance $instance, User $author, string $body, array $mentionedUserIds = [], ?int $parentCommentId = null): RecordComment
    {
        $sanitizedBody = trim(strip_tags($body));

        return DB::transaction(function () use ($instance, $author, $sanitizedBody, $mentionedUserIds, $parentCommentId): RecordComment {
            if ($parentCommentId !== null) {
                $parent = RecordComment::query()
                    ->whereKey($parentCommentId)
                    ->where('commentable_type', WorkflowInstance::class)
                    ->where('commentable_id', $instance->id)
                    ->first();
                if (! $parent) {
                    throw new \InvalidArgumentException('The reply target does not belong to this workflow record.');
                }
            }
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

            $comment = RecordComment::query()->create([
                'commentable_type' => WorkflowInstance::class,
                'commentable_id' => $instance->id,
                'author_id' => $author->id,
                'parent_comment_id' => $parentCommentId,
                'body' => $sanitizedBody,
                'is_system_generated' => false,
                'mentions' => $authorizedMentions,
            ]);

            DB::afterCommit(function () use ($instance): void {
                $instance->loadMissing('currentStep');
                event(new WorkflowSynchronized(
                    instanceUuid: $instance->uuid,
                    departmentId: $instance->assigned_department_id,
                    assignedUserId: $instance->assigned_user_id,
                    eventType: 'workflow.comment_added',
                    stageCode: $instance->currentStep?->step_code ?? 'unknown',
                    timestamp: now()->toIso8601String(),
                ));
            });

            return $comment;
        });
    }
}
