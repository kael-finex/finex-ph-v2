<?php

namespace App\Domain\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLogger
{
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'activation_token',
        'activation_token_hash',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'secret',
        'private_key',
        'api_key',
    ];

    public function log(
        string $action,
        string $resourceType,
        string|int|null $resourceId = null,
        ?array $previousValues = null,
        ?array $newValues = null,
        ?User $actor = null,
        string $outcome = 'success',
        ?Request $request = null,
    ): AuditLog {
        $req = $request ?? (app()->bound('request') ? request() : null);
        $resolvedActor = $actor ?? ($req?->user() instanceof User ? $req->user() : null);

        return AuditLog::query()->create([
            'event_uuid' => (string) Str::uuid(),
            'actor_id' => $resolvedActor?->id,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId !== null ? (string) $resourceId : null,
            'previous_values' => $previousValues !== null ? $this->redact($previousValues) : null,
            'new_values' => $newValues !== null ? $this->redact($newValues) : null,
            'request_correlation_id' => $req?->header('X-Request-Id') ?: (string) Str::uuid(),
            'ip_address' => $req?->ip(),
            'user_agent' => $req ? Str::limit((string) $req->userAgent(), 500) : null,
            'outcome' => $outcome,
            'created_at' => now(),
        ]);
    }

    public function redact(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $lower = strtolower((string) $key);
            if ($this->isSensitiveKey($lower)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            $sanitized[$key] = is_array($value) ? $this->redact($value) : $value;
        }

        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool
    {
        foreach (self::REDACTED_KEYS as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
