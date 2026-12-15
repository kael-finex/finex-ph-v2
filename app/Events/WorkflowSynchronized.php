<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WorkflowSynchronized implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $queue = 'high';

    public function __construct(
        public readonly string $instanceUuid,
        public readonly ?int $departmentId,
        public readonly ?int $assignedUserId,
        public readonly string $eventType,
        public readonly string $stageCode,
        public readonly string $timestamp,
    ) {}

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel("workflows.{$this->instanceUuid}")];

        if ($this->departmentId !== null) {
            $channels[] = new PrivateChannel("departments.{$this->departmentId}");
        }

        if ($this->assignedUserId !== null) {
            $channels[] = new PrivateChannel("users.{$this->assignedUserId}");
        }

        return $channels;
    }

    public function broadcastWith(): array
    {
        return [
            'instance_uuid' => $this->instanceUuid,
            'event_type' => $this->eventType,
            'stage_code' => $this->stageCode,
            'timestamp' => $this->timestamp,
        ];
    }
}
