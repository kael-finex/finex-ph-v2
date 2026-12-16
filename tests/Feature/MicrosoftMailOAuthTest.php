<?php

namespace Tests\Feature;

use App\Domain\Communications\EmailConnectionTester;
use App\Domain\Communications\EmailTransportFactory;
use App\Domain\Communications\MicrosoftMailOAuth;
use App\Models\IntegrationSetting;
use App\Models\User;
use Database\Seeders\OfficialRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MicrosoftMailOAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OfficialRolesSeeder::class);
        Http::preventStrayRequests();
    }

    private function actor(string $role = 'Developer'): User
    {
        $user = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $user->assignRole($role);

        return $user;
    }

    private function setting(): IntegrationSetting
    {
        return IntegrationSetting::query()->create(['provider_key' => 'email_smtp_imap', 'display_name' => 'Synthetic Microsoft mailbox', 'is_enabled' => false,
            'public_metadata' => ['authentication_method' => 'microsoft', 'microsoft_client_id' => '11111111-1111-4111-8111-111111111111', 'microsoft_tenant' => 'consumers',
                'smtp_host' => 'smtp-mail.outlook.com', 'smtp_port' => 587, 'smtp_encryption' => 'tls', 'imap_host' => 'outlook.office365.com', 'imap_port' => 993, 'imap_encryption' => 'ssl'],
            'encrypted_config' => ['smtp_username' => 'synthetic@outlook.com', 'imap_username' => 'synthetic@outlook.com', 'microsoft_client_secret' => 'synthetic-client-secret']]);
    }

    private function begin(): array
    {
        $response = $this->withHeader('X-Inertia', 'true')->post('/admin/integrations/email/microsoft/connect');
        $response->assertStatus(409);
        parse_str(parse_url($response->headers->get('X-Inertia-Location'), PHP_URL_QUERY), $query);

        return $query;
    }

    private function fakeToken(array $extra = []): void
    {
        Http::fake(['https://login.microsoftonline.com/consumers/oauth2/v2.0/token' => Http::response(array_replace([
            'access_token' => 'synthetic-access-token', 'refresh_token' => 'synthetic-refresh-token', 'token_type' => 'Bearer', 'expires_in' => 3600,
        ], $extra))]);
    }

    public function test_authorization_request_uses_pkce_state_and_only_delegated_mail_scopes_without_secret(): void
    {
        $this->setting();
        $this->actingAs($this->actor());
        $query = $this->begin();
        $pending = session('microsoft_mail_pending');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $pending['verifier'], true)), '+/', '-_'), '=');
        $this->assertSame($challenge, $query['code_challenge']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame($pending['state'], $query['state']);
        $this->assertSame(MicrosoftMailOAuth::SCOPES, $query['scope']);
        $this->assertSame(app(MicrosoftMailOAuth::class)->redirectUri(), $query['redirect_uri']);
        $this->assertArrayNotHasKey('client_secret', $query);
        Http::assertNothingSent();
    }

    public function test_callback_stores_tokens_encrypted_and_does_not_serialize_them_or_replay_code(): void
    {
        $setting = $this->setting();
        $this->fakeToken();
        $this->actingAs($this->actor());
        $query = $this->begin();
        $this->withoutHeader('X-Inertia')->get('/admin/integrations/email/microsoft/callback?'.http_build_query(['state' => $query['state'], 'code' => 'synthetic-code']))->assertRedirect('/admin/integrations');
        $credentials = $setting->fresh()->encrypted_config;
        $this->assertSame('synthetic-refresh-token', $credentials['microsoft_refresh_token']);
        $this->assertStringNotContainsString('synthetic-refresh-token', DB::table('integration_settings')->value('encrypted_config'));
        $this->get('/admin/integrations')->assertOk()->assertDontSee('synthetic-access-token', false)->assertDontSee('synthetic-client-secret', false)->assertDontSee('synthetic-refresh-token', false);
        $this->get('/admin/integrations/email/microsoft/callback?'.http_build_query(['state' => $query['state'], 'code' => 'synthetic-code']))->assertForbidden();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['grant_type'] === 'authorization_code' && strlen($request['code_verifier']) >= 43 && $request['client_secret'] === 'synthetic-client-secret');
    }

    public function test_invalid_state_and_other_actor_cannot_exchange_an_authorization_code(): void
    {
        $setting = $this->setting();
        $this->actingAs($this->actor());
        $query = $this->begin();
        $this->withoutHeader('X-Inertia')->get('/admin/integrations/email/microsoft/callback?state=invalid&code=synthetic')->assertForbidden();
        $this->actingAs($this->actor())->get('/admin/integrations/email/microsoft/callback?'.http_build_query(['state' => $query['state'], 'code' => 'synthetic']))->assertForbidden();
        Http::assertNothingSent();
        $this->assertArrayNotHasKey('microsoft_access_token', $setting->fresh()->encrypted_config);
    }

    public function test_changed_configuration_or_expired_state_rejects_callback(): void
    {
        $setting = $this->setting();
        $this->actingAs($this->actor());
        $query = $this->begin();
        $pending = session('microsoft_mail_pending');
        $pending['expires_at'] = time() - 1;
        $this->withoutHeader('X-Inertia')->withSession(['microsoft_mail_pending' => $pending])->get('/admin/integrations/email/microsoft/callback?'.http_build_query(['state' => $query['state'], 'code' => 'synthetic']))->assertForbidden();
        $query = $this->begin();
        $credentials = $setting->encrypted_config;
        $credentials['smtp_username'] = 'different@outlook.com';
        $setting->update(['encrypted_config' => $credentials]);
        $this->withoutHeader('X-Inertia')->get('/admin/integrations/email/microsoft/callback?'.http_build_query(['state' => $query['state'], 'code' => 'synthetic']))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_refresh_rotates_encrypted_tokens_and_smtp_uses_access_token_instead_of_password(): void
    {
        $setting = $this->setting();
        $oauth = app(MicrosoftMailOAuth::class);
        $credentials = $setting->encrypted_config;
        $credentials += ['smtp_password' => 'old-mailbox-password', 'microsoft_refresh_token' => 'old-refresh', 'microsoft_access_token' => 'old-access', 'microsoft_expires_at' => time() - 5, 'microsoft_binding' => $oauth->binding($setting)];
        $setting->update(['encrypted_config' => $credentials]);
        $this->fakeToken();
        $transport = app(EmailTransportFactory::class)->smtp($setting);
        $this->assertSame('synthetic-access-token', $transport->getPassword());
        $this->assertSame('synthetic@outlook.com', $transport->getUsername());
        $this->assertSame('synthetic-refresh-token', $setting->fresh()->encrypted_config['microsoft_refresh_token']);
        $this->assertSame('synthetic-access-token', $oauth->accessToken($setting));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['grant_type'] === 'refresh_token' && $request['refresh_token'] === 'old-refresh');
    }

    public function test_oauth_bearer_token_is_never_sent_to_a_non_microsoft_configured_host(): void
    {
        $setting = $this->setting();
        $metadata = $setting->public_metadata;
        $metadata['smtp_host'] = 'unrelated.example.test';
        $setting->update(['public_metadata' => $metadata]);
        $result = app(EmailConnectionTester::class)->test($setting, 'smtp');
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('requires a Microsoft mail server', $result['message']);
        Http::assertNothingSent();
    }

    public function test_microsoft_connection_errors_are_safe_actionable_and_missing_registration_opens_no_network(): void
    {
        $setting = $this->setting();
        $setting->update(['encrypted_config' => ['smtp_username' => 'synthetic@outlook.com', 'imap_username' => 'synthetic@outlook.com']]);
        $result = app(EmailConnectionTester::class)->test($setting, 'imap');
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('client ID and client secret', $result['message']);
        Http::assertNothingSent();
    }

    public function test_microsoft_password_login_is_blocked_with_oauth_setup_instructions_and_no_token_request(): void
    {
        $setting = $this->setting();
        $metadata = $setting->public_metadata;
        $metadata['authentication_method'] = 'password';
        $credentials = $setting->encrypted_config;
        $credentials['smtp_password'] = 'synthetic-password';
        $setting->update(['public_metadata' => $metadata, 'encrypted_config' => $credentials]);
        $result = app(EmailConnectionTester::class)->test($setting, 'smtp');
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Microsoft mail requires OAuth2', $result['message']);
        Http::assertNothingSent();
    }

    public function test_outgoing_only_oauth_does_not_request_imap_mailbox_access(): void
    {
        $setting = $this->setting();
        $metadata = $setting->public_metadata;
        $metadata['imap_host'] = null;
        $setting->update(['public_metadata' => $metadata]);
        $this->actingAs($this->actor());
        $query = $this->begin();
        $this->assertStringNotContainsString('IMAP.AccessAsUser.All', $query['scope']);
        $this->assertStringContainsString('SMTP.Send', $query['scope']);
    }

    public function test_disconnect_removes_tokens_and_non_developer_cannot_connect_callback_or_disconnect(): void
    {
        $setting = $this->setting();
        $this->fakeToken();
        app(MicrosoftMailOAuth::class)->exchange($setting, 'synthetic-code', str_repeat('v', 64));
        $this->actingAs($this->actor())->from('/admin/integrations')->post('/admin/integrations/email/microsoft/disconnect')->assertRedirect('/admin/integrations');
        $this->assertArrayNotHasKey('microsoft_refresh_token', $setting->fresh()->encrypted_config);
        $this->assertSame('synthetic-client-secret', $setting->fresh()->encrypted_config['microsoft_client_secret']);
        $this->actingAs($this->actor('Client Relations Officer'))->post('/admin/integrations/email/microsoft/connect')->assertForbidden();
        $this->get('/admin/integrations/email/microsoft/callback?state=invalid&code=synthetic')->assertForbidden();
        $this->post('/admin/integrations/email/microsoft/disconnect')->assertForbidden();
    }
}
