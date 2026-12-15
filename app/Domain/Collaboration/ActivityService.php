<?php

namespace App\Domain\Collaboration;

use App\Domain\Audit\AuditLogger;
use App\Models\RecordActivity;
use App\Models\User;
use App\Models\WorkflowInstance;
use Illuminate\Support\Facades\DB;

class ActivityService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function schedule(WorkflowInstance $instance, array $data, User $actor): RecordActivity
    {
        return DB::transaction(function () use ($instance, $data, $actor): RecordActivity {
            $activity = RecordActivity::query()->create([
                'activitable_type' => WorkflowInstance::class,
                'activitable_id' => $instance->id,
                'assigned_to' => $data['assigned_to'] ?? $actor->id,
                'created_by' => $actor->id,
                'activity_type' => $data['activity_type'],
                'summary' => $data['summary'],
                'description' => $data['description'] ?? null,
                'scheduled_date' => $data['scheduled_date'],
                'scheduled_time' => $data['scheduled_time'] ?? null,
                'due_at' => $data['scheduled_date'].' '.($data['scheduled_time'] ?? '17:00:00'),
                'status' => 'planned',
            ]);

            $this->auditLogger->log('activity.scheduled', RecordActivity::class, $activity->id, null, ['summary' => $activity->summary], $actor);

            return $activity;
        });
    }

    public function complete(RecordActivity $activity, User $actor, ?string $outcomeNotes = null): RecordActivity
    {
        return DB::transaction(function () use ($activity, $actor, $outcomeNotes): RecordActivity {
            $activity->forceFill([
                'status' => 'done',
                'completed_at' => now(),
                'outcome_notes' => $outcomeNotes,
            ])->save();

            $this->auditLogger->log('activity.completed', RecordActivity::class, $activity->id, null, ['outcome' => $outcomeNotes], $actor);

            return $activity;
        });
    }
}
