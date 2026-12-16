<?php

namespace App\Domain\Communications;

use App\Models\IntegrationSetting;
use Symfony\Component\Mailer\Transport\Smtp\Auth\LoginAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\PlainAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\XOAuth2Authenticator;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

class EmailTransportFactory
{
    public function credentials(IntegrationSetting $setting, string $protocol): array
    {
        $c = $setting->encrypted_config ?? [];
        $oauth = ($setting->public_metadata['authentication_method'] ?? 'password') === 'microsoft';
        if (! $oauth && in_array(strtolower($setting->public_metadata[$protocol.'_host'] ?? ''), ['smtp-mail.outlook.com', 'smtp.office365.com', 'outlook.office365.com'], true)) {
            throw new MicrosoftMailException('Microsoft mail requires OAuth2. Select Microsoft OAuth2 in Email Accounts, save the app registration details, and choose Connect Microsoft.');
        }

        return ['username' => $c[$protocol.'_username'] ?? '',
            'secret' => $oauth ? app(MicrosoftMailOAuth::class)->accessToken($setting) : ($c[$protocol.'_password'] ?? ''),
            'oauth' => $oauth];
    }

    public function smtp(IntegrationSetting $setting): EsmtpTransport
    {
        $m = $setting->public_metadata ?? [];
        $credentials = $this->credentials($setting, 'smtp');
        $transport = new EsmtpTransport($m['smtp_host'], (int) $m['smtp_port'], ($m['smtp_encryption'] ?? 'tls') === 'ssl',
            authenticators: $credentials['oauth'] ? [new XOAuth2Authenticator] : [new PlainAuthenticator, new LoginAuthenticator]);
        $transport->getStream()->setTimeout(15);
        $transport->setRequireTls(true);
        $transport->setUsername($credentials['username']);
        $transport->setPassword($credentials['secret']);

        return $transport;
    }
}
