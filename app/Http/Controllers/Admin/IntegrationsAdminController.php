<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\AuditLogger;
use App\Domain\Communications\EmailConnectionTester;
use App\Domain\Communications\MicrosoftMailOAuth;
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
use Illuminate\Validation\ValidationException;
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

        $emailSetting = IntegrationSetting::query()->where('provider_key', 'email_smtp_imap')->first();
        $emailCredentials = $emailSetting?->encrypted_config ?? [];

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
            'emailAccount' => [
                'smtp_username' => $emailCredentials['smtp_username'] ?? '',
                'imap_username' => $emailCredentials['imap_username'] ?? '',
                'smtp_password_saved' => ! empty($emailCredentials['smtp_password']),
                'imap_password_saved' => ! empty($emailCredentials['imap_password']),
                'microsoft_client_secret_saved' => ! empty($emailCredentials['microsoft_client_secret']),
                'microsoft_authorized' => ! empty($emailCredentials['microsoft_refresh_token']) && hash_equals(app(MicrosoftMailOAuth::class)->binding($emailSetting), $emailCredentials['microsoft_binding'] ?? ''),
                'microsoft_redirect_uri' => app(MicrosoftMailOAuth::class)->redirectUri(),
            ],
            'emailNotice' => session('email_notice'),
            'emailTestResult' => session('email_test_result'),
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

        $serverUrl = trim((string) (config('finex.mobile_gateway_base_url') ?: config('app.url')));

        return back()->with('pairingPayload', [
            'server_url' => rtrim($serverUrl, '/'),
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
            'authentication_method' => ['nullable', 'in:password,microsoft'],
            'microsoft_client_id' => ['nullable', 'uuid'],
            'microsoft_tenant' => ['nullable', 'string', 'regex:/\A(?:consumers|common|organizations|[a-fA-F0-9-]{36})\z/'],
            'microsoft_client_secret' => ['nullable', 'string', 'max:2048', 'not_regex:/[\r\n\x00]/'],
            'smtp_host' => ['required', 'string', 'max:255', 'regex:/\A[a-zA-Z0-9.\-:]+\z/'],
            'smtp_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl'],
            'smtp_username' => ['nullable', 'string', 'max:255', 'not_regex:/[\r\n\x00]/'],
            'smtp_password' => ['nullable', 'string', 'max:255', 'not_regex:/[\r\n\x00]/'],
            'from_address' => ['required', 'email', 'max:255'],
            'imap_host' => ['nullable', 'string', 'max:255', 'regex:/\A[a-zA-Z0-9.\-:]+\z/'],
            'imap_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'imap_encryption' => ['nullable', 'in:ssl,tls'],
            'imap_username' => ['nullable', 'string', 'max:255', 'not_regex:/[\r\n\x00]/'],
            'imap_password' => ['nullable', 'string', 'max:255', 'not_regex:/[\r\n\x00]/'],
            'imap_folder' => ['nullable', 'string', 'max:255', 'not_regex:/[\r\n\x00]/'],
            'is_enabled' => ['boolean'],
        ]);

        $existing = IntegrationSetting::query()->where('provider_key', 'email_smtp_imap')->first();
        $secretConfig = $existing?->encrypted_config ?? [];
        $method = $validated['authentication_method'] ?? $existing?->public_metadata['authentication_method'] ?? 'password';
        foreach (['smtp_username', 'smtp_password', 'imap_username', 'imap_password', 'microsoft_client_secret'] as $key) {
            if (isset($validated[$key]) && $validated[$key] !== '') {
                $secretConfig[$key] = $validated[$key];
            }
        }
        if (empty($secretConfig['smtp_username'])) {
            throw ValidationException::withMessages(['smtp_username' => 'Enter the SMTP username for this account.']);
        }
        foreach (['smtp', 'imap'] as $protocol) {
            $old = $existing?->encrypted_config ?? [];
            $changedServer = ! empty($validated[$protocol.'_host']) && ($existing?->public_metadata[$protocol.'_host'] ?? '') !== $validated[$protocol.'_host'];
            $changedUsername = ($old[$protocol.'_username'] ?? '') !== ($secretConfig[$protocol.'_username'] ?? '');
            if ($method === 'password' && ! empty($old[$protocol.'_password']) && ($changedServer || $changedUsername) && empty($validated[$protocol.'_password'])) {
                throw ValidationException::withMessages([$protocol.'_password' => 'Enter the password again when changing the server or username.']);
            }
        }
        $enabled = (bool) ($validated['is_enabled'] ?? $existing?->is_enabled ?? false);
        if ($enabled) {
            $errors = [];
            if ($method === 'password' && empty($secretConfig['smtp_password'])) {
                $errors['smtp_password'] = 'Save an SMTP password before enabling email.';
            }
            if (! empty($validated['imap_host'])) {
                foreach (['imap_username', 'imap_password'] as $key) {
                    if ($method === 'microsoft' && $key === 'imap_password') {
                        continue;
                    }
                    if (empty($secretConfig[$key])) {
                        $errors[$key] = 'Enter the IMAP '.($key === 'imap_username' ? 'username' : 'password').' or leave email disabled while configuring it.';
                    }
                }
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        }

        $metadata = [
            'account_name' => $validated['account_name'] ?? 'FINEX Mail',
            'authentication_method' => $method,
            'microsoft_client_id' => $validated['microsoft_client_id'] ?? $existing?->public_metadata['microsoft_client_id'] ?? '',
            'microsoft_tenant' => $validated['microsoft_tenant'] ?? $existing?->public_metadata['microsoft_tenant'] ?? 'consumers',
            'smtp_host' => $validated['smtp_host'], 'smtp_port' => $validated['smtp_port'],
            'smtp_encryption' => $validated['smtp_encryption'] ?? 'tls', 'from_address' => $validated['from_address'],
            'imap_host' => $validated['imap_host'] ?? null, 'imap_port' => $validated['imap_port'] ?? 993,
            'imap_encryption' => $validated['imap_encryption'] ?? 'ssl', 'imap_folder' => $validated['imap_folder'] ?? 'INBOX',
        ];
        if (! empty($existing?->public_metadata['microsoft_client_id'])
            && $metadata['microsoft_client_id'] !== $existing->public_metadata['microsoft_client_id']
            && empty($validated['microsoft_client_secret'])) {
            throw ValidationException::withMessages(['microsoft_client_secret' => 'Enter the new app registration client secret when changing its client ID.']);
        }
        $candidate = new IntegrationSetting(['public_metadata' => $metadata, 'encrypted_config' => $secretConfig]);
        $oauth = app(MicrosoftMailOAuth::class);
        if ($existing && ($method !== ($existing->public_metadata['authentication_method'] ?? 'password') || ! hash_equals($oauth->binding($existing), $oauth->binding($candidate)))) {
            foreach (MicrosoftMailOAuth::TOKEN_KEYS as $key) {
                unset($secretConfig[$key]);
            }
        }
        $request->session()->forget('microsoft_mail_pending');

        IntegrationSetting::query()->updateOrCreate(
            ['provider_key' => 'email_smtp_imap'],
            [
                'display_name' => 'Company Email (SMTP / IMAP)',
                'is_enabled' => $enabled,
                'health_status' => $enabled ? 'configured' : 'not_configured',
                'encrypted_config' => $secretConfig,
                'public_metadata' => $metadata,
                'updated_by' => $user->id,
            ],
        );

        $auditLogger->log('integration.email_updated', IntegrationSetting::class, 0, null, ['smtp_host' => $validated['smtp_host']], $user);

        return back()->with('email_notice', 'Email settings saved. Passwords remain encrypted; blank password fields keep the saved values.');
    }

    public function testEmailConnection(Request $request, string $protocol, EmailConnectionTester $tester): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('Developer') && $user->can('settings.manage'), 403);

        $setting = IntegrationSetting::query()->where('provider_key', 'email_smtp_imap')->first();
        $result = $setting
            ? $tester->test($setting, $protocol)
            : ['success' => false, 'message' => 'Save the email settings before testing.'];
        if ($setting) {
            $metadata = $setting->public_metadata ?? [];
            $metadata['connection_checks'][$protocol] = [
                ...$result,
                'checked_at' => now()->toIso8601String(),
            ];
            $setting->update([
                'public_metadata' => $metadata,
                'last_error' => $result['success'] ? null : $result['message'],
                // A single connection test is not mailbox sync or overall integration health.
                'health_status' => $setting->is_enabled ? 'configured' : 'not_configured',
            ]);
        }

        return back()->with('email_test_result', [...$result, 'protocol' => $protocol]);
    }
}
