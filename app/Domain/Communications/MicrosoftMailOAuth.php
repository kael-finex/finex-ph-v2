<?php

namespace App\Domain\Communications;

use App\Models\IntegrationSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class MicrosoftMailOAuth
{
    public const SCOPES = 'offline_access https://outlook.office.com/IMAP.AccessAsUser.All https://outlook.office.com/SMTP.Send';

    public const TOKEN_KEYS = ['microsoft_access_token', 'microsoft_refresh_token', 'microsoft_expires_at', 'microsoft_binding'];

    public function redirectUri(): string
    {
        return rtrim(config('app.url'), '/').'/admin/integrations/email/microsoft/callback';
    }

    public function scopes(IntegrationSetting $setting): string
    {
        return empty($setting->public_metadata['imap_host'])
            ? 'offline_access https://outlook.office.com/SMTP.Send'
            : self::SCOPES;
    }

    public function binding(IntegrationSetting $setting): string
    {
        $m = $setting->public_metadata ?? [];
        $c = $setting->encrypted_config ?? [];

        return hash('sha256', json_encode([
            $m['authentication_method'] ?? 'password',
            $m['microsoft_client_id'] ?? '', $m['microsoft_tenant'] ?? 'consumers',
            $m['smtp_host'] ?? '', $m['imap_host'] ?? '',
            $c['smtp_username'] ?? '', $c['imap_username'] ?? '',
            hash('sha256', $c['microsoft_client_secret'] ?? ''),
        ]));
    }

    public function authorizeUrl(IntegrationSetting $setting, string $state, string $verifier): string
    {
        $this->assertConfiguration($setting);

        return $this->endpoint($setting, 'authorize').'?'.http_build_query([
            'client_id' => $setting->public_metadata['microsoft_client_id'],
            'response_type' => 'code', 'response_mode' => 'query',
            'redirect_uri' => $this->redirectUri(), 'scope' => $this->scopes($setting),
            'state' => $state, 'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'login_hint' => $setting->encrypted_config['smtp_username'],
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(IntegrationSetting $setting, string $code, string $verifier): void
    {
        $tokens = $this->requestTokens($setting, ['grant_type' => 'authorization_code', 'code' => $code,
            'code_verifier' => $verifier, 'redirect_uri' => $this->redirectUri()]);
        if (empty($tokens['refresh_token'])) {
            throw new MicrosoftMailException('Microsoft did not grant offline access. Connect again and approve the requested email permissions.');
        }
        $this->storeTokens($setting, $tokens);
    }

    public function accessToken(IntegrationSetting $setting): string
    {
        $this->assertConfiguration($setting);

        return Cache::lock('microsoft-mail-refresh:'.$setting->id, 30)->block(5, function () use ($setting) {
            $setting->refresh();
            $this->assertConfiguration($setting);
            $c = $setting->encrypted_config ?? [];
            if (empty($c['microsoft_refresh_token']) || ! hash_equals($this->binding($setting), $c['microsoft_binding'] ?? '')) {
                throw new MicrosoftMailException('Connect Microsoft in Email Accounts before testing or sending email.');
            }
            if (! empty($c['microsoft_access_token']) && (int) ($c['microsoft_expires_at'] ?? 0) > time() + 60) {
                return $c['microsoft_access_token'];
            }
            $tokens = $this->requestTokens($setting, ['grant_type' => 'refresh_token', 'refresh_token' => $c['microsoft_refresh_token']]);
            $this->storeTokens($setting, $tokens);

            return $tokens['access_token'];
        });
    }

    public function assertConfiguration(IntegrationSetting $setting): void
    {
        $m = $setting->public_metadata ?? [];
        $c = $setting->encrypted_config ?? [];
        if (! preg_match('/^[a-f0-9-]{36}$/i', $m['microsoft_client_id'] ?? '') || empty($c['microsoft_client_secret'])) {
            throw new MicrosoftMailException('Save the Microsoft application client ID and client secret from your FINEX app registration first.');
        }
        $tenant = $m['microsoft_tenant'] ?? 'consumers';
        if (! in_array($tenant, ['consumers', 'common', 'organizations'], true) && ! preg_match('/^[a-f0-9-]{36}$/i', $tenant)) {
            throw new MicrosoftMailException('Select a valid Microsoft account type or tenant ID.');
        }
        if (! in_array(strtolower($m['smtp_host'] ?? ''), ['smtp-mail.outlook.com', 'smtp.office365.com'], true)
            || (int) ($m['smtp_port'] ?? 0) !== 587 || ($m['smtp_encryption'] ?? '') !== 'tls'
            || (! empty($m['imap_host']) && (strtolower($m['imap_host']) !== 'outlook.office365.com'
                || (int) ($m['imap_port'] ?? 0) !== 993 || ($m['imap_encryption'] ?? '') !== 'ssl'))) {
            throw new MicrosoftMailException('Microsoft OAuth requires a Microsoft mail server: SMTP 587 STARTTLS and IMAP outlook.office365.com:993 SSL/TLS.');
        }
        if (empty($c['smtp_username']) || (! empty($m['imap_host']) && strcasecmp($c['smtp_username'], $c['imap_username'] ?? '') !== 0)) {
            throw new MicrosoftMailException('Use the same Microsoft mailbox email address for SMTP and IMAP.');
        }
    }

    private function endpoint(IntegrationSetting $setting, string $action): string
    {
        $tenant = $setting->public_metadata['microsoft_tenant'] ?? 'consumers';

        return 'https://login.microsoftonline.com/'.rawurlencode($tenant).'/oauth2/v2.0/'.$action;
    }

    private function requestTokens(IntegrationSetting $setting, array $grant): array
    {
        $this->assertConfiguration($setting);
        try {
            $response = Http::asForm()->withoutRedirecting()->connectTimeout(5)->timeout(15)->post($this->endpoint($setting, 'token'), [
                'client_id' => $setting->public_metadata['microsoft_client_id'],
                'client_secret' => $setting->encrypted_config['microsoft_client_secret'],
                'scope' => $this->scopes($setting), ...$grant,
            ]);
        } catch (Throwable) {
            throw new MicrosoftMailException('Microsoft sign-in could not be reached. Check internet access and certificate trust, then try again.');
        }
        $data = $response->json();
        if (! $response->successful() || ! is_array($data) || empty($data['access_token']) || ($data['token_type'] ?? '') !== 'Bearer') {
            $message = match (is_array($data) ? ($data['error'] ?? '') : '') {
                'invalid_client' => 'Microsoft rejected the application credentials. Check the client ID, client secret value and account type.',
                'invalid_grant', 'interaction_required', 'consent_required' => 'Microsoft authorization expired or was revoked. Connect Microsoft again.',
                default => 'Microsoft did not authorize email access. Check the app registration, redirect URI and delegated SMTP/IMAP permissions.',
            };
            throw new MicrosoftMailException($message);
        }

        return $data;
    }

    private function storeTokens(IntegrationSetting $setting, array $tokens): void
    {
        $c = $setting->encrypted_config ?? [];
        $c['microsoft_access_token'] = $tokens['access_token'];
        $c['microsoft_refresh_token'] = $tokens['refresh_token'] ?? $c['microsoft_refresh_token'];
        $c['microsoft_expires_at'] = time() + max(60, min(86400, (int) ($tokens['expires_in'] ?? 3600)));
        $c['microsoft_binding'] = $this->binding($setting);
        $setting->update(['encrypted_config' => $c]);
    }
}
