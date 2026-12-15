<?php

namespace App\Domain\Workflow;

use App\Models\WorkflowSlaEvent;
use App\Models\WorkflowSlaInstance;
use App\Notifications\SystemSecurityNotification;
use Illuminate\Support\Facades\DB;

class SlaMonitorService
{
    public function pause(WorkflowSlaInstance $sla, string $reason = 'Paused'): WorkflowSlaInstance
    {
        if ($sla->status === 'paused' || $sla->status === 'completed') {
            return $sla;
        }

        return DB::transaction(function () use ($sla, $reason): WorkflowSlaInstance {
            $sla->forceFill([
                'status' => 'paused',
                'paused_at' => now(),
            ])->save();

            WorkflowSlaEvent::query()->create([
                'sla_instance_id' => $sla->id,
                'event_type' => 'paused',
                'metadata' => ['reason' => $reason],
            ]);

            return $sla;
        });
    }

    public function resume(WorkflowSlaInstance $sla): WorkflowSlaInstance
    {
        if ($sla->status !== 'paused' || $sla->paused_at === null) {
            return $sla;
        }

        return DB::transaction(function () use ($sla): WorkflowSlaInstance {
            $pausedSeconds = max(0, now()->diffInSeconds($sla->paused_at, true));

            $sla->forceFill([
                'status' => 'on_track',
                'paused_at' => null,
                'accumulated_pause_seconds' => $sla->accumulated_pause_seconds + $pausedSeconds,
                'warning_at' => $sla->warning_at->addSeconds($pausedSeconds),
                'due_at' => $sla->due_at->addSeconds($pausedSeconds),
            ])->save();

            WorkflowSlaEvent::query()->create([
                'sla_instance_id' => $sla->id,
                'event_type' => 'resumed',
                'metadata' => ['paused_seconds' => $pausedSeconds],
            ]);

            return $sla;
        });
    }

    public function evaluateAll(): int
    {
        $updated = 0;
        $now = now();

        $activeSlas = WorkflowSlaInstance::query()
            ->with('instance.assignedUser')
            ->whereIn('status', ['on_track', 'warning'])
            ->get();

        foreach ($activeSlas as $sla) {
            if ($now->gte($sla->due_at) && $sla->last_notified_state !== 'breached') {
                $sla->forceFill([
                    'status' => 'breached',
                    'breached_at' => $now,
                    'last_notified_state' => 'breached',
                ])->save();

                WorkflowSlaEvent::query()->create(['sla_instance_id' => $sla->id, 'event_type' => 'breached']);
                $sla->instance?->assignedUser?->notify(new SystemSecurityNotification(
                    title: "SLA Breached for [{$sla->instance->reference_no}]",
                    category: 'sla',
                    severity: 'high',
                ));
                $updated++;
            } elseif ($now->gte($sla->warning_at) && $sla->status === 'on_track' && $sla->last_notified_state !== 'warning') {
                $sla->forceFill([
                    'status' => 'warning',
                    'last_notified_state' => 'warning',
                ])->save();

                WorkflowSlaEvent::query()->create(['sla_instance_id' => $sla->id, 'event_type' => 'warning']);
                $sla->instance?->assignedUser?->notify(new SystemSecurityNotification(
                    title: "SLA Warning for [{$sla->instance->reference_no}]",
                    category: 'sla',
                    severity: 'warning',
                ));
                $updated++;
            }
        }

        return $updated;
    }
}
