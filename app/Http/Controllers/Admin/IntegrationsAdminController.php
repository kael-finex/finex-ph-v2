<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\CommunicationMessage;
use App\Models\CommunicationTemplate;
use App\Models\Department;
use App\Models\DevicePairingRequest;
use App\Models\IntegrationSetting;
use App\Models\MobileDevice;
use App\Models\MobileDeviceCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class IntegrationsAdminController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('Developer') && $user->can('settings.manage'), 403);

        $devices = MobileDevice::query()->with('department:id,name')->latest('id')->get();
        $pairingRequests = DevicePairingRequest::query()
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get(['id', 'device_name', 'company_number', 'capabilities', 'expires_at', 'created_at']);

        $providers = IntegrationSetting::query()->orderBy('id')->get()->map(fn ($s) => [
            'id' => $s->id,
            'provider_key' => $s->provider_key,
            'display_name' => $s->display_name,
            'is_enabled' => $s->is_enabled,
            'health_status' => $s->health_status,
            'public_metadata' => $s->public_metadata ?? [],
            'last_synced_at' => $s->last_synced_at?->toIso8601String(),
            'last_error' => $s->last_error,
        ]);

        $queuedSmsCount = CommunicationMessage::query()->where('channel', 'sms')->where('status', 'queued')->count();
        $failedSmsCount = CommunicationMessage::query()->where('channel', 'sms')->where('status', 'failed')->count();
        $pendingCommands = MobileDeviceCommand::query()->whereIn('status', ['queued', 'dispatched'])->count();
        $failedCommands = MobileDeviceCommand::query()->where('status', 'failed')->count();

        $minioStatus = 'healthy';
        try {
            Storage::disk(config('filesystems.default', 'local'))->exists('.healthcheck');
        } catch (\Throwable) {
            $minioStatus = 'warning';
        }

        return Inertia::render('admin/integrations/index', [
            'devices' => $devices,
            'activePairingRequests' => $pairingRequests,
            'providers' => $providers,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'templates' => CommunicationTemplate::query()->orderBy('name')->get(),
            'overview' => [
                'connected_devices' => $devices->where('is_active', true)->count(),
                'queued_sms' => $queuedSmsCount,
                'failed_sms' => $failedSmsCount,
                'pending_commands' => $pendingCommands,
                'failed_commands' => $failedCommands,
                'minio_status' => $minioStatus,
                'malware_scanner' => 'not_configured',
                'telephony_sip' => 'not_configured',
            ],
            'pairingPayload' => session('pairingPayload'),
        ]);
    }

    public function generatePairingCode(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('Developer') && $user->can('settings.manage'), 403);

        $validated = $request->validate([
            'device_name' => ['required', 'string', 'max:120'],
            'company_number' => ['required', 'string', 'max:40'],
            'assigned_department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'capabilities' => ['nullable', 'array'],
        ]);

        $plainCode = strtoupper(Str::random(4).'-'.Str::random(4));
        $codeHash = hash('sha256', str_replace('-', '', $plainCode));

        $pairing = DevicePairingRequest::query()->create([
            'device_name' => trim($validated['device_name']),
            'company_number' => trim($validated['company_number']),
            'assigned_department_id' => $validated['assigned_department_id'] ?? null,
            'capabilities' => $validated['capabilities'] ?? ['sms', 'calls'],
            'code_hash' => $codeHash,
            'expires_at' => now()->addMinutes(5),
            'created_by' => $user->id,
            'ip_address' => $request->ip(),
        ]);

        $auditLogger->log(
            'mobile_device.pairing_code_generated',
            DevicePairingRequest::class,
            $pairing->id,
            null,
            ['device_name' => $pairing->device_name, 'expires_at' => $pairing->expires_at->toIso8601String()],
            $user,
        );

        return back()->with('pairingPayload', [
            'server_url' => config('app.url'),
            'pairing_code' => $plainCode,
            'device_name' => $pairing->device_name,
            'company_number' => $pairing->company_number,
            'expires_at' => $pairing->expires_at->toIso8601String(),
        ]);
    }

    public function toggleDevice(Request $request, MobileDevice $device, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('Developer') && $user->can('settings.manage'), 403);

        $device->update(['is_active' => ! $device->is_active]);
        $auditLogger->log('mobile_device.toggled', MobileDevice::class, $device->id, null, ['is_active' => $device->is_active], $user);

        return back()->with('status', "Device [{$device->name}] ".($device->is_active ? 'enabled' : 'disabled').'.');
    }

    public function revokeDevice(Request $request, MobileDevice $device, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('Developer') && $user->can('settings.manage'), 403);

        DB::transaction(function () use ($device, $user, $auditLogger) {
            $device->update([
                'is_active' => false,
                'sanctum_token_id' => null,
                'token_hash' => null,
            ]);
            $auditLogger->log('mobile_device.revoked', MobileDevice::class, $device->id, null, ['device_uid' => $device->device_uid], $user);
        });

        return back()->with('status', "Device [{$device->name}] credentials revoked.");
    }

    public function saveEmailConfig(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('Developer') && $user->can('settings.manage'), 403);

        $validated = $request->validate([
            'account_name' => ['nullable', 'string', 'max:120'],
            'smtp_host' => ['required', 'string', 'max:255'],
            'smtp_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'smtp_username' => ['required', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email', 'max:255'],
            'imap_host' => ['nullable', 'string', 'max:255'],
            'imap_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'imap_encryption' => ['nullable', 'in:ssl,tls,none'],
            'imap_username' => ['nullable', 'string', 'max:255'],
            'imap_password' => ['nullable', 'string', 'max:255'],
            'is_enabled' => ['boolean'],
        ]);

        $existing = IntegrationSetting::query()->where('provider_key', 'email_smtp_imap')->first();
        $secretConfig = $existing?->encrypted_config ?? [];
        if (! empty($validated['smtp_password'])) {
            $secretConfig['smtp_password'] = $validated['smtp_password'];
        }
        $secretConfig['smtp_username'] = $validated['smtp_username'];
        if (! empty($validated['imap_password'])) {
            $secretConfig['imap_password'] = $validated['imap_password'];
        }
        if (! empty($validated['imap_username'])) {
            $secretConfig['imap_username'] = $validated['imap_username'];
        }

        IntegrationSetting::query()->updateOrCreate(
            ['provider_key' => 'email_smtp_imap'],
            [
                'display_name' => 'Company Email (SMTP / IMAP)',
                'is_enabled' => (bool) ($validated['is_enabled'] ?? false),
                'health_status' => ! empty($validated['is_enabled']) ? 'configured' : 'not_configured',
                'encrypted_config' => $secretConfig,
                'public_metadata' => [
                    'account_name' => $validated['account_name'] ?? 'FINEX Mail',
                    'smtp_host' => $validated['smtp_host'],
                    'smtp_port' => $validated['smtp_port'],
                    'smtp_encryption' => $validated['smtp_encryption'] ?? 'tls',
                    'from_address' => $validated['from_address'],
                    'imap_host' => $validated['imap_host'] ?? null,
                    'imap_port' => $validated['imap_port'] ?? 993,
                    'imap_encryption' => $validated['imap_encryption'] ?? 'ssl',
                ],
                'updated_by' => $user->id,
            ],
        );

        $auditLogger->log('integration.email_updated', IntegrationSetting::class, 0, null, ['smtp_host' => $validated['smtp_host']], $user);

        return back()->with('status', 'Encrypted email integration settings saved.');
    }

    public function testEmailConnection(Request $request, string $protocol): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('Developer') && $user->can('settings.manage'), 403);

        $setting = IntegrationSetting::query()->where('provider_key', 'email_smtp_imap')->first();
        $meta = $setting?->public_metadata ?? [];
        $host = $protocol === 'imap' ? ($meta['imap_host'] ?? '') : ($meta['smtp_host'] ?? '');
        $port = (int) ($protocol === 'imap' ? ($meta['imap_port'] ?? 993) : ($meta['smtp_port'] ?? 587));

        if (empty($host)) {
            return back()->withErrors(['email_test' => strtoupper($protocol).' host is not configured.']);
        }

        $errno = 0;
        $errstr = '';
        $sock = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 5);
        if (! $sock) {
            $setting?->update(['health_status' => 'error', 'last_error' => "{$protocol}: {$errstr}"]);
            return back()->withErrors(['email_test' => strtoupper($protocol)." connection failed: {$errstr}"]);
        }
        fclose($sock);
        $setting?->update(['health_status' => 'healthy', 'last_synced_at' => now(), 'last_error' => null]);

        return back()->with('status', strtoupper($protocol)." endpoint {$host}:{$port} reachable.");
    }
}
