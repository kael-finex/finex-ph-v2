<?php

namespace App\Domain\Collaboration;

use App\Events\WorkflowSynchronized;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\RecordComment;
use App\Models\RecordFollower;
use App\Models\User;
use App\Models\WorkflowInstance;
use App\Notifications\SystemSecurityNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ChatterService
{
    public function postComment(Model $record, User $author, string $body, array $mentionedUserIds = [], ?int $parentCommentId = null): RecordComment
    {
        $sanitizedBody = trim(strip_tags($body));

        return DB::transaction(function () use ($record, $author, $sanitizedBody, $mentionedUserIds, $parentCommentId): RecordComment {
            if ($parentCommentId !== null) {
                $parent = RecordComment::query()
                    ->whereKey($parentCommentId)
                    ->where('commentable_type', $record::class)
                    ->where('commentable_id', $record->getKey())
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
                        && $this->canMention($candidate, $record)) {
                        $authorizedMentions[] = $candidate->id;
                        $candidate->notify(new SystemSecurityNotification(
                            title: "You were mentioned on [{$this->recordReference($record)}]",
                            category: 'chatter',
                            severity: 'info',
                        ));
                    }
                }
            }

            RecordFollower::query()->firstOrCreate([
                'followable_type' => $record::class,
                'followable_id' => $record->getKey(),
                'user_id' => $author->id,
            ]);

            $comment = RecordComment::query()->create([
                'commentable_type' => $record::class,
                'commentable_id' => $record->getKey(),
                'author_id' => $author->id,
                'parent_comment_id' => $parentCommentId,
                'body' => $sanitizedBody,
                'is_system_generated' => false,
                'mentions' => $authorizedMentions,
            ]);

            DB::afterCommit(function () use ($record): void {
                $workflow = $this->workflowFor($record);
                if (! $workflow) {
                    return;
                }
                $workflow->loadMissing('currentStep');
                event(new WorkflowSynchronized(
                    instanceUuid: $workflow->uuid,
                    departmentId: $workflow->assigned_department_id,
                    assignedUserId: $workflow->assigned_user_id,
                    eventType: 'workflow.comment_added',
                    stageCode: $workflow->currentStep?->step_code ?? 'unknown',
                    timestamp: now()->toIso8601String(),
                ));
            });

            return $comment;
        });
    }

    private function workflowFor(Model $record): ?WorkflowInstance
    {
        if ($record instanceof WorkflowInstance) {
            return $record;
        }
        if ($record instanceof LoanApplication) {
            return $record->workflowInstance;
        }
        if ($record instanceof Lead) {
            return $record->convertedOpportunity?->workflowInstance;
        }

        return null;
    }

    private function recordReference(Model $record): string
    {
        return (string) ($record->reference_no ?? $record->application_no ?? $record->lead_code ?? 'record');
    }

    private function canMention(User $candidate, Model $record): bool
    {
        if (! $candidate->isOperational()) {
            return false;
        }
        if ($record instanceof WorkflowInstance) {
            return $candidate->hasRole('System Administrator')
                || $candidate->id === $record->assigned_user_id
                || ($record->assigned_department_id && $candidate->belongsToDepartment($record->assigned_department_id));
        }
        if ($record instanceof Lead) {
            return $candidate->id === $record->assigned_cro_id
                || ($record->assigned_department_id && $candidate->belongsToDepartment($record->assigned_department_id));
        }
        if ($record instanceof LoanApplication) {
            return $candidate->id === $record->assigned_cro_id
                || $candidate->id === $record->assigned_cad_id
                || ($record->assigned_department_id && $candidate->belongsToDepartment($record->assigned_department_id));
        }

        return false;
    }
}
