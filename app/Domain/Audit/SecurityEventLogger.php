<?php

namespace App\Domain\Audit;

use App\Domain\Notifications\RoleNotificationFeedService;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SecurityEventLogger
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly RoleNotificationFeedService $notificationFeedService,
    ) {}

    public function record(
        string $eventType,
        string $severity = 'info',
        ?User $user = null,
        array $metadata = [],
        string $outcome = 'recorded',
        ?Request $request = null,
    ): SecurityEvent {
        $req = $request ?? (app()->bound('request') ? request() : null);

        $securityEvent = SecurityEvent::query()->create([
            'event_uuid' => (string) Str::uuid(),
            'user_id' => $user?->id,
            'event_type' => $eventType,
            'severity' => $severity,
            'ip_address' => $req?->ip(),
            'user_agent' => $req ? Str::limit((string) $req->userAgent(), 500) : null,
            'request_id' => $req?->header('X-Request-Id') ?: (string) Str::uuid(),
            'metadata' => $this->auditLogger->redact($metadata),
            'outcome' => $outcome,
            'created_at' => now(),
        ]);

        $this->notificationFeedService->notifySecurityEvent($securityEvent);

        return $securityEvent;
    }
}
