<?php

namespace App\Http\Controllers\Api;

use App\Domain\Audit\AuditLogger;
use App\Events\WorkflowSynchronized;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\Conversation;
use App\Models\DevicePairingRequest;
use App\Models\Lead;
use App\Models\MobileDevice;
use App\Models\MobileDeviceCommand;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MobileGatewayApiController extends Controller
{
    public function pair(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $validated = $request->validate([
            'pairing_code' => ['required', 'string', 'max:32'],
            'device_name' => ['required', 'string', 'max:120'],
            'company_number' => ['required', 'string', 'max:40'],
            'device_uid' => ['nullable', 'string', 'max:100'],
            'app_version' => ['nullable', 'string', 'max:40'],
            'android_version' => ['nullable', 'string', 'max:40'],
        ]);

        $result = $this->pairDevice($validated, $request, $auditLogger);

        if (! $result) {
            return response()->json(['message' => 'Invalid, expired, or already used pairing code.'], 422);
        }

        return response()->json($result, 200);
    }

    /** Compatibility contract used by the existing Contact Hub Mobile APK. */
    public function registerDevice(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => ['required', 'string', 'max:100'],
            'device_name' => ['required', 'string', 'max:120'],
            'business_mobile_number' => ['required', 'string', 'max:40'],
            'pairing_code' => ['required', 'string', 'max:32'],
            'app_version' => ['nullable', 'string', 'max:40'],
            'android_version' => ['nullable', 'string', 'max:40'],
        ]);

        $result = $this->pairDevice([
            'pairing_code' => $validated['pairing_code'],
            'device_name' => $validated['device_name'],
            'company_number' => $validated['business_mobile_number'],
            'device_uid' => $validated['device_id'],
            'app_version' => $validated['app_version'] ?? null,
            'android_version' => $validated['android_version'] ?? null,
        ], $request, $auditLogger);

        if (! $result) {
            return response()->json([
                'message' => [
                    'status' => 'rejected',
                    'error' => 'Invalid, expired, already used, or already registered pairing details.',
                ],
            ], 422);
        }

        return response()->json([
            'message' => [
                'status' => 'paired',
                'device_id' => $result['device_uid'],
                'device_token' => $result['token'],
                'device_name' => $validated['device_name'],
                'business_mobile_number' => $validated['business_mobile_number'],
                'credential_version' => 'v1',
                'capabilities' => $result['capabilities'],
            ],
        ]);
    }

    /** Safe, non-mutating endpoint used by the Android Test Connection action. */
    public function ping(): JsonResponse
    {
        return response()->json([
            'message' => [
                'status' => 'ok',
                'product' => 'FINEX.PH Contact Hub Mobile Gateway',
                'api_version' => 'v1',
            ],
        ]);
    }

    public function heartbeatFrappe(Request $request): JsonResponse
    {
        $payload = $this->heartbeat($request)->getData(true);

        return response()->json(['message' => [
            'status' => $payload['status'] ?? 'ok',
            'device_id' => $request->header('X-MG-Device-Id'),
            'pending_commands' => $this->mapCommands($payload['commands'] ?? []),
        ]]);
    }

    public function pollCommands(Request $request): JsonResponse
    {
        return $this->heartbeatFrappe($request);
    }

    public function acknowledgeCommandFrappe(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $validated = $request->validate([
            'command_id' => ['required', 'string', 'max:120'],
            'status' => ['required', 'in:acknowledged,completed,failed'],
            'failure_reason' => ['nullable', 'string', 'max:500'],
        ]);

        return response()->json(['message' => $this->ackCommand(
            $request,
            $validated['command_id'],
            $auditLogger,
        )->getData(true)]);
    }

    public function deviceStatus(Request $request): JsonResponse
    {
        $device = $this->resolveAuthorizedDevice($request);
        $online = $device->last_heartbeat_at?->greaterThanOrEqualTo(now()->subMinutes(5)) ?? false;

        return response()->json(['message' => [
            'device_id' => $device->device_uid,
            'device_name' => $device->name,
            'status' => $online ? 'online' : 'offline',
            'is_active' => $device->is_active,
            'last_heartbeat_at' => $device->last_heartbeat_at?->toIso8601String(),
        ]]);
    }

    public function deregisterDevice(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $device = $this->resolveAuthorizedDevice($request);
        DB::transaction(function () use ($device, $auditLogger, $request): void {
            $device->update(['is_active' => false, 'token_hash' => null, 'sanctum_token_id' => null]);
            $auditLogger->log('mobile_device.deregistered', MobileDevice::class, $device->id, null, [
                'device_uid' => $device->device_uid,
                'ip' => $request->ip(),
            ]);
        });

        return response()->json(['message' => ['status' => 'deregistered']]);
    }

    public function syncSmsFrappe(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $events = $request->input('events', []);
        abort_unless(is_array($events), 422, 'The events payload must be an array.');
        $results = [];
        foreach ($events as $event) {
            if (! is_array($event)) {
                continue;
            }
            $subRequest = clone $request;
            $subRequest->merge([
                'provider_event_id' => $event['event_id'] ?? $event['provider_event_id'] ?? null,
                'from_number' => $event['from_number'] ?? $event['phone_number'] ?? $event['phone'] ?? null,
                'body' => $event['body'] ?? $event['content'] ?? null,
                'occurred_at' => $event['occurred_at'] ?? null,
            ]);
            $results[] = $this->inboundSms($subRequest, $auditLogger)->getData(true);
        }

        return response()->json(['message' => ['results' => $results]]);
    }

    public function syncCallsFrappe(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $events = $request->input('events', []);
        abort_unless(is_array($events), 422, 'The events payload must be an array.');
        $results = [];
        foreach ($events as $event) {
            if (! is_array($event)) {
                continue;
            }
            $subRequest = clone $request;
            $subRequest->merge([
                'provider_event_id' => $event['event_id'] ?? $event['provider_event_id'] ?? null,
                'phone_number' => $event['phone_number'] ?? $event['from_number'] ?? $event['phone'] ?? null,
                'direction' => $event['direction'] ?? 'inbound',
                'status' => $event['status'] ?? 'completed',
                'duration_seconds' => $event['duration_seconds'] ?? $event['duration'] ?? 0,
                'occurred_at' => $event['occurred_at'] ?? null,
            ]);
            $results[] = $this->syncCall($subRequest, $auditLogger)->getData(true);
        }

        return response()->json(['message' => ['results' => $results]]);
    }

    /** @return array<int, array<string, mixed>> */
    private function mapCommands(array $commands): array
    {
        return collect($commands)->map(fn (array $command): array => [
            'command_id' => $command['command_uuid'] ?? $command['command_id'] ?? null,
            'command_type' => $command['command_type'] ?? null,
            'message_id' => $command['message_id'] ?? null,
            'to' => $command['to'] ?? null,
            'payload' => $command['payload'] ?? null,
            'expires_at' => $command['expires_at'] ?? null,
        ])->values()->all();
    }

    /** @param array<string, mixed> $validated */
    private function pairDevice(array $validated, Request $request, AuditLogger $auditLogger): ?array
    {
        $normalizedCode = strtoupper(str_replace(['-', ' '], '', trim((string) $validated['pairing_code'])));
        $codeHash = hash('sha256', $normalizedCode);

        return DB::transaction(function () use ($codeHash, $validated, $request, $auditLogger): ?array {
            $pairing = DevicePairingRequest::query()
                ->where('code_hash', $codeHash)
                ->lockForUpdate()
                ->first();

            if (! $pairing || $pairing->used_at !== null || $pairing->expires_at->isPast()) {
                return null;
            }

            $deviceUid = ! empty($validated['device_uid']) ? trim((string) $validated['device_uid']) : 'CHM-'.strtoupper(Str::random(10));
            $existing = MobileDevice::query()->where('device_uid', $deviceUid)->lockForUpdate()->first();
            if ($existing?->is_active && $existing->token_hash) {
                return null;
            }

            $device = MobileDevice::query()->updateOrCreate(
                ['device_uid' => $deviceUid],
                [
                    'name' => trim((string) $validated['device_name']),
                    'company_number' => trim((string) ($validated['company_number'] ?? '')),
                    'capabilities' => $pairing->capabilities ?? ['sms', 'calls'],
                    'assigned_department_id' => $pairing->assigned_department_id,
                    'is_active' => true,
                    'app_version' => $validated['app_version'] ?? null,
                    'android_version' => $validated['android_version'] ?? null,
                    'last_heartbeat_at' => now(),
                    'registered_by' => $pairing->created_by,
                ],
            );

            $creator = User::query()->findOrFail($pairing->created_by);
            $plainToken = 'chm_'.Str::random(56);
            $device->update(['token_hash' => hash('sha256', $plainToken)]);
            $pairing->update(['used_at' => now(), 'used_by_device_id' => $device->id]);

            $auditLogger->log(
                'mobile_device.paired',
                MobileDevice::class,
                $device->id,
                null,
                ['device_uid' => $device->device_uid, 'ip' => $request->ip()],
                $creator,
            );

            return [
                'device_uid' => $device->device_uid,
                'token' => $plainToken,
                'capabilities' => $device->capabilities,
            ];
        });
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $device = $this->resolveAuthorizedDevice($request);

        $validated = $request->validate([
            'battery_level' => ['nullable', 'integer', 'min:0', 'max:100'],
            'network_type' => ['nullable', 'string', 'max:40'],
            'app_version' => ['nullable', 'string', 'max:40'],
        ]);

        $device->update([
            'last_heartbeat_at' => now(),
            'battery_level' => $validated['battery_level'] ?? $device->battery_level,
            'network_type' => $validated['network_type'] ?? $device->network_type,
            'app_version' => $validated['app_version'] ?? $device->app_version,
        ]);

        $queued = DB::transaction(function () use ($device) {
            MobileDeviceCommand::query()
                ->where('mobile_device_id', $device->id)
                ->where('status', 'queued')
                ->where('expires_at', '<=', now())
                ->update(['status' => 'expired']);

            $commands = MobileDeviceCommand::query()
                ->where('mobile_device_id', $device->id)
                ->where('status', 'queued')
                ->where('expires_at', '>', now())
                ->orderBy('id')
                ->lockForUpdate()
                ->limit(10)
                ->get();

            foreach ($commands as $cmd) {
                $cmd->update(['status' => 'dispatched', 'dispatched_at' => now()]);
                if ($cmd->communication_message_id) {
                    CommunicationMessage::query()->whereKey($cmd->communication_message_id)->update(['status' => 'dispatched']);
                }
            }

            return $commands;
        });

        return response()->json([
            'status' => 'ok',
            'commands' => $queued->map(fn ($cmd) => [
                'command_uuid' => $cmd->command_uuid,
                'command_type' => $cmd->command_type,
                'message_id' => $cmd->communication_message_id,
                'to' => $cmd->recipient_number,
                'payload' => $cmd->payload,
                'expires_at' => $cmd->expires_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function ackCommand(Request $request, string $commandUuid, AuditLogger $auditLogger): JsonResponse
    {
        $device = $this->resolveAuthorizedDevice($request);

        $command = MobileDeviceCommand::query()->where('command_uuid', $commandUuid)->firstOrFail();
        abort_unless((int) $command->mobile_device_id === (int) $device->id, 403, 'Command belongs to another device.');

        $validated = $request->validate([
            'status' => ['required', 'in:acknowledged,completed,failed'],
            'failure_reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($command, $validated, $device, $auditLogger) {
            $command->update([
                'status' => $validated['status'],
                'acknowledged_at' => $command->acknowledged_at ?? now(),
                'completed_at' => in_array($validated['status'], ['completed', 'failed'], true) ? now() : null,
                'failure_reason' => $validated['failure_reason'] ?? null,
            ]);

            if ($command->communication_message_id) {
                $msgStatus = match ($validated['status']) {
                    'completed' => 'sent',
                    'failed' => 'failed',
                    default => 'dispatched',
                };
                CommunicationMessage::query()->whereKey($command->communication_message_id)->update([
                    'status' => $msgStatus,
                    'failure_reason' => $validated['failure_reason'] ?? null,
                ]);
            }

            $auditLogger->log('mobile_device.command_acked', MobileDeviceCommand::class, $command->id, null, [
                'device_uid' => $device->device_uid,
                'status' => $validated['status'],
            ]);
        });

        return response()->json(['status' => $command->fresh()->status]);
    }

    public function inboundSms(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $device = $this->resolveAuthorizedDevice($request);

        $validated = $request->validate([
            'provider_event_id' => ['required', 'string', 'max:120'],
            'from_number' => ['required', 'string', 'max:40'],
            'body' => ['required', 'string', 'max:5000'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        if (CommunicationMessage::query()->where('provider_event_id', $validated['provider_event_id'])->exists()) {
            return response()->json(['status' => 'duplicate_ignored'], 200);
        }

        $conversation = $this->findOrCreateConversationByPhone($validated['from_number'], 'sms');

        DB::transaction(function () use ($conversation, $validated, $device, $auditLogger) {
            CommunicationMessage::query()->create([
                'conversation_id' => $conversation->id,
                'channel' => 'sms',
                'direction' => 'inbound',
                'body' => $validated['body'],
                'status' => 'delivered',
                'provider_event_id' => $validated['provider_event_id'],
                'metadata' => ['device_uid' => $device->device_uid, 'from_number' => $validated['from_number']],
                'occurred_at' => $validated['occurred_at'] ?? now(),
            ]);

            $conversation->increment('unread_count');
            $conversation->update([
                'last_message_preview' => mb_substr($validated['body'], 0, 140),
                'last_message_at' => now(),
            ]);

            $device->update(['last_sms_sync_at' => now()]);
            $auditLogger->log('communication.inbound_sms', Conversation::class, $conversation->id, null, ['device_uid' => $device->device_uid]);
        });

        DB::afterCommit(fn () => event(new WorkflowSynchronized($conversation->uuid, $conversation->assigned_department_id, $conversation->assigned_user_id, 'conversation.inbound_sms', $conversation->status, now()->toIso8601String())));

        return response()->json(['status' => 'recorded', 'conversation_id' => $conversation->id], 201);
    }

    public function smsStatus(Request $request): JsonResponse
    {
        $device = $this->resolveAuthorizedDevice($request);

        $validated = $request->validate([
            'message_id' => ['required', 'integer', 'exists:communication_messages,id'],
            'status' => ['required', 'in:sent,delivered,failed,expired,cancelled'],
            'failure_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $message = CommunicationMessage::query()->findOrFail((int) $validated['message_id']);
        $message->update([
            'status' => $validated['status'],
            'failure_reason' => $validated['failure_reason'] ?? null,
        ]);

        $device->update(['last_sms_sync_at' => now()]);

        return response()->json(['status' => 'updated']);
    }

    public function syncCall(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $device = $this->resolveAuthorizedDevice($request);

        $validated = $request->validate([
            'provider_event_id' => ['required', 'string', 'max:120'],
            'phone_number' => ['required', 'string', 'max:40'],
            'direction' => ['required', 'in:inbound,outbound'],
            'status' => ['required', 'in:completed,missed,rejected'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        if (CommunicationMessage::query()->where('provider_event_id', $validated['provider_event_id'])->exists()) {
            return response()->json(['status' => 'duplicate_ignored'], 200);
        }

        $conversation = $this->findOrCreateConversationByPhone($validated['phone_number'], 'call');

        DB::transaction(function () use ($conversation, $validated, $device, $auditLogger) {
            CommunicationMessage::query()->create([
                'conversation_id' => $conversation->id,
                'channel' => 'call',
                'direction' => $validated['direction'],
                'body' => ucfirst($validated['direction'])." call ({$validated['status']})",
                'status' => $validated['status'],
                'provider_event_id' => $validated['provider_event_id'],
                'call_duration_seconds' => $validated['duration_seconds'] ?? 0,
                'metadata' => ['device_uid' => $device->device_uid, 'phone_number' => $validated['phone_number']],
                'occurred_at' => $validated['occurred_at'] ?? now(),
            ]);

            $conversation->update([
                'last_message_preview' => ucfirst($validated['direction'])." call ({$validated['status']})",
                'last_message_at' => now(),
            ]);

            $device->update(['last_call_sync_at' => now()]);
            $auditLogger->log('communication.call_synced', Conversation::class, $conversation->id, null, ['device_uid' => $device->device_uid]);
        });

        return response()->json(['status' => 'recorded', 'conversation_id' => $conversation->id], 201);
    }

    private function resolveAuthorizedDevice(Request $request): MobileDevice
    {
        $bearer = $request->bearerToken() ?: $request->header('X-MG-Token');
        abort_unless(! empty($bearer), 401, 'Missing device token.');

        $device = MobileDevice::query()
            ->where('token_hash', hash('sha256', $bearer))
            ->where('is_active', true)
            ->first();

        abort_unless($device !== null, 403, 'Mobile device is disabled or revoked.');
        $deviceHeader = trim((string) $request->header('X-MG-Device-Id', ''));
        abort_unless($deviceHeader === '' || hash_equals((string) $device->device_uid, $deviceHeader), 403, 'Mobile device identity mismatch.');

        return $device;
    }

    private function findOrCreateConversationByPhone(string $phone, string $channel): Conversation
    {
        $existing = Conversation::query()->where('contact_phone', $phone)->first();
        if ($existing) {
            return $existing;
        }

        // Only link automatically if unambiguous single Lead or Client matches
        $matchingLeads = Lead::query()->where('phone', $phone)->limit(2)->get();
        if ($matchingLeads->count() === 1) {
            $lead = $matchingLeads->first();

            return Conversation::query()->create([
                'lead_id' => $lead->id,
                'client_id' => $lead->converted_client_id,
                'contact_phone' => $phone,
                'contact_label' => $lead->company_or_name,
                'assigned_user_id' => $lead->assigned_cro_id,
                'channel' => $channel,
                'status' => 'open',
            ]);
        }

        $matchingClients = Client::query()
            ->whereHas('individualBorrower', fn ($q) => $q->where('phone', $phone))
            ->orWhereHas('corporateClient', fn ($q) => $q->where('phone', $phone))
            ->limit(2)
            ->get();

        if ($matchingClients->count() === 1) {
            $client = $matchingClients->first();

            return Conversation::query()->create([
                'client_id' => $client->id,
                'contact_phone' => $phone,
                'contact_label' => $client->display_name,
                'assigned_user_id' => $client->assigned_cro_id,
                'channel' => $channel,
                'status' => 'open',
            ]);
        }

        // Unmatched or ambiguous number goes to unmatched queue (never auto-merged)
        return Conversation::query()->create([
            'contact_phone' => $phone,
            'contact_label' => $phone,
            'channel' => $channel,
            'status' => 'unmatched',
        ]);
    }
}
