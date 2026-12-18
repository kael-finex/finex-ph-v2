<?php

namespace Tests\Feature;

use App\Domain\Communications\EmailConnectionTester;
use App\Domain\Communications\EmailTransportFactory;
use App\Domain\Communications\MicrosoftMailOAuth;
use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\Conversation;
use App\Models\IntegrationSetting;
use App\Models\User;
use Database\Seeders\OfficialRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmailIntegrationSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OfficialRolesSeeder::class);
    }

    private function actor(string $role = 'Developer'): User
    {
        $user = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $user->assignRole($role);

        return $user;
    }

    private function settings(): array
    {
        return ['account_name' => 'Synthetic Mail', 'smtp_host' => 'smtp.example.test', 'smtp_port' => 587,
            'smtp_encryption' => 'tls', 'smtp_username' => 'outgoing@example.test', 'smtp_password' => 'synthetic-outgoing-secret',
            'from_address' => 'sender@example.test', 'imap_host' => 'imap.example.test', 'imap_port' => 993,
            'imap_encryption' => 'ssl', 'imap_username' => 'incoming@example.test', 'imap_password' => 'synthetic-incoming-secret',
            'imap_folder' => 'INBOX', 'is_enabled' => true];
    }

    public function test_full_imap_configuration_is_encrypted_and_only_usernames_and_saved_flags_return(): void
    {
        $this->actingAs($this->actor())->from('/admin/integrations')->post('/admin/integrations/email', $this->settings())
            ->assertSessionHasNoErrors()->assertSessionHas('email_notice');
        $setting = IntegrationSetting::query()->firstOrFail();
        $this->assertTrue($setting->is_enabled);
        $this->assertSame('ssl', $setting->public_metadata['imap_encryption']);
        $this->assertSame(993, $setting->public_metadata['imap_port']);
        $this->assertSame('INBOX', $setting->public_metadata['imap_folder']);
        $this->assertSame('synthetic-incoming-secret', $setting->encrypted_config['imap_password']);
        $raw = DB::table('integration_settings')->value('encrypted_config');
        $this->assertStringNotContainsString('synthetic-incoming-secret', $raw);
        $this->get('/admin/integrations')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('emailAccount.imap_username', 'incoming@example.test')
            ->where('emailAccount.smtp_username', 'outgoing@example.test')
            ->where('emailAccount.imap_password_saved', true)
            ->where('emailAccount.smtp_password_saved', true)
            ->missing('emailAccount.imap_password')->missing('providers.0.encrypted_config'))
            ->assertDontSee('synthetic-incoming-secret', false)->assertDontSee('synthetic-outgoing-secret', false);
    }

    public function test_blank_credentials_preserve_both_saved_logins_and_unspecified_enable_state(): void
    {
        $this->actingAs($this->actor())->post('/admin/integrations/email', $this->settings())->assertSessionHasNoErrors();
        $setting = IntegrationSetting::query()->firstOrFail();
        $credentials = $setting->encrypted_config;
        $data = array_replace($this->settings(), ['smtp_username' => '', 'smtp_password' => '', 'imap_username' => '', 'imap_password' => '', 'imap_port' => 143, 'imap_encryption' => 'tls', 'imap_folder' => 'Archive']);
        unset($data['is_enabled']);
        $this->post('/admin/integrations/email', $data)->assertSessionHasNoErrors();
        $this->assertSame($credentials, $setting->fresh()->encrypted_config);
        $this->assertTrue($setting->fresh()->is_enabled);
        $this->assertSame(143, $setting->fresh()->public_metadata['imap_port']);
        $this->assertSame('Archive', $setting->fresh()->public_metadata['imap_folder']);
    }

    public function test_enabling_imap_without_credentials_and_invalid_values_leave_settings_unchanged(): void
    {
        $this->actingAs($this->actor())->post('/admin/integrations/email', array_replace($this->settings(), ['is_enabled' => false, 'imap_username' => '', 'imap_password' => '']))->assertSessionHasNoErrors();
        $this->post('/admin/integrations/email', array_replace($this->settings(), ['imap_username' => '', 'imap_password' => '']))
            ->assertSessionHasErrors(['imap_username', 'imap_password']);
        $this->assertFalse(IntegrationSetting::query()->firstOrFail()->is_enabled);
        $this->post('/admin/integrations/email', array_replace($this->settings(), ['imap_host' => 'ssl://invalid/path', 'imap_port' => 70000, 'imap_username' => "bad\r\nLOGIN"]))
            ->assertSessionHasErrors(['imap_host', 'imap_port', 'imap_username']);
        $this->assertSame('imap.example.test', IntegrationSetting::query()->firstOrFail()->public_metadata['imap_host']);
    }

    public function test_non_developer_cannot_read_config_save_or_start_a_network_test(): void
    {
        $this->mock(EmailConnectionTester::class)->shouldNotReceive('test');
        $this->actingAs($this->actor('Client Relations Officer'))->get('/admin/integrations')->assertForbidden();
        $this->post('/admin/integrations/email', $this->settings())->assertForbidden();
        $this->post('/admin/integrations/email/test/imap')->assertForbidden();
        $this->assertDatabaseCount('integration_settings', 0);
    }

    public function test_login_test_returns_visible_result_without_claiming_sync_or_enabling_account(): void
    {
        $this->actingAs($this->actor())->post('/admin/integrations/email', array_replace($this->settings(), ['is_enabled' => false]))->assertSessionHasNoErrors();
        $this->mock(EmailConnectionTester::class)->shouldReceive('test')->once()->withArgs(fn ($setting, $protocol) => $setting instanceof IntegrationSetting && $protocol === 'imap')
            ->andReturn(['success' => false, 'message' => 'IMAP login was rejected.']);
        $response = $this->from('/admin/integrations')->post('/admin/integrations/email/test/imap');
        $response->assertSessionHas('email_test_result.success', false);
        $this->followRedirects($response)->assertInertia(fn (Assert $page) => $page->where('emailTestResult.message', 'IMAP login was rejected.'));
        $setting = IntegrationSetting::query()->firstOrFail();
        $this->assertFalse($setting->is_enabled);
        $this->assertNull($setting->last_synced_at);
        $this->assertSame('not_configured', $setting->health_status);
        $this->assertFalse($setting->public_metadata['connection_checks']['imap']['success']);
    }

    public function test_test_without_saved_config_returns_actionable_result_without_opening_network(): void
    {
        $this->mock(EmailConnectionTester::class)->shouldNotReceive('test');
        $this->actingAs($this->actor())->from('/admin/integrations')->post('/admin/integrations/email/test/imap')
            ->assertSessionHas('email_test_result.message', 'Save the email settings before testing.');
    }

    public function test_changing_imap_server_cannot_reuse_an_unconfirmed_saved_password(): void
    {
        $this->actingAs($this->actor())->post('/admin/integrations/email', $this->settings())->assertSessionHasNoErrors();
        $this->post('/admin/integrations/email', array_replace($this->settings(), ['imap_host' => 'different.example.test', 'imap_password' => '']))
            ->assertSessionHasErrors('imap_password');
        $this->assertSame('imap.example.test', IntegrationSetting::query()->firstOrFail()->public_metadata['imap_host']);
    }

    public function test_saved_mail_passwords_preserve_leading_and_trailing_spaces_exactly(): void
    {
        $this->actingAs($this->actor())->post('/admin/integrations/email', array_replace($this->settings(), ['smtp_password' => ' synthetic-smtp ', 'imap_password' => ' synthetic-imap ']))->assertSessionHasNoErrors();
        $credentials = IntegrationSetting::query()->firstOrFail()->encrypted_config;
        $this->assertSame(' synthetic-smtp ', $credentials['smtp_password']);
        $this->assertSame(' synthetic-imap ', $credentials['imap_password']);
    }

    public function test_email_uses_current_contact_and_confirms_changed_replies_before_transport(): void
    {
        $cro = $this->actor('Client Relations Officer');
        $client = Client::create(['client_type' => 'corporate', 'display_name' => 'Synthetic', 'assigned_cro_id' => $cro->id, 'email' => 'new@business.test']);
        $thread = Conversation::create(['client_id' => $client->id, 'assigned_user_id' => $cro->id, 'contact_label' => 'Synthetic', 'channel' => 'email', 'contact_email' => 'old@example.test']);
        $parent = $thread->messages()->create(['channel' => 'email', 'direction' => 'inbound', 'body' => 'Question', 'status' => 'received', 'metadata' => ['from_email' => 'old@example.test'], 'occurred_at' => now()]);
        IntegrationSetting::updateOrCreate(['provider_key' => 'email_smtp_imap'], ['display_name' => 'Synthetic', 'is_enabled' => true, 'public_metadata' => ['smtp_host' => 'smtp.example.test', 'smtp_port' => 587, 'from_address' => 'sender@example.test']]);
        $addresses = [];
        $transport = $this->createMock(\Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport::class);
        $transport->expects($this->exactly(2))->method('send')->willReturnCallback(function ($message, $envelope) use (&$addresses) {
            $addresses[] = $message->getTo()[0]->getAddress();

            return new \Symfony\Component\Mailer\SentMessage($message, $envelope);
        });
        $this->mock(EmailTransportFactory::class)->shouldReceive('smtp')->twice()->andReturn($transport);
        $data = ['client_id' => $client->id, 'channel' => 'email', 'body' => 'Synthetic', 'expected_recipient' => $client->email];
        $this->actingAs($this->actor('Client Relations Officer'))->post('/conversations/send', $data)->assertForbidden();
        $this->actingAs($cro)->post('/conversations/send', $data)->assertSessionHasNoErrors();
        $reply = $data + ['reply_to_message_id' => $parent->id, 'action_mode' => 'reply'];
        $this->post('/conversations/send', $reply)->assertSessionHasErrors('expected_recipient');
        $reply['confirm_recipient_change'] = true;
        $this->post('/conversations/send', $reply)->assertSessionHasNoErrors();
        $this->assertSame(['new@business.test', 'new@business.test'], $addresses);
        $last = CommunicationMessage::latest('id')->firstOrFail();
        $this->assertSame('sent', $last->status);
        $this->assertSame($client->email, $last->metadata['recipient_email']);
        $this->assertSame('old@example.test', $thread->refresh()->contact_email);
        $client->update(['email' => 'changed@example.test']);
        $this->post('/conversations/send', $reply)->assertSessionHasErrors('expected_recipient');
        $this->assertSame(3, $thread->messages()->count());
    }

    public function test_disabled_email_is_never_recorded_as_successfully_sent(): void
    {
        Mail::fake();
        $actor = $this->actor('Client Relations Officer');
        $client = Client::query()->create(['client_type' => 'corporate', 'display_name' => 'Synthetic mail recipient', 'email' => 'recipient@example.test', 'assigned_cro_id' => $actor->id, 'created_by' => $actor->id]);
        $this->actingAs($actor)->post('/conversations/send', ['client_id' => $client->id, 'channel' => 'email', 'body' => 'Synthetic configuration regression', 'subject' => 'Synthetic test'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('communication_messages', ['channel' => 'email', 'status' => 'failed', 'failure_reason' => 'Email integration is disabled or not configured.']);
        Mail::assertNothingSent();
    }

    public function test_microsoft_settings_can_save_without_mailbox_passwords_and_app_secret_is_never_returned(): void
    {
        $data = array_replace($this->settings(), ['authentication_method' => 'microsoft',
            'smtp_host' => 'smtp-mail.outlook.com', 'imap_host' => 'outlook.office365.com',
            'smtp_username' => 'synthetic@outlook.com', 'imap_username' => 'synthetic@outlook.com',
            'smtp_password' => '', 'imap_password' => '', 'microsoft_client_id' => '11111111-1111-4111-8111-111111111111',
            'microsoft_tenant' => 'consumers', 'microsoft_client_secret' => ' synthetic-app-secret ']);
        $this->actingAs($this->actor())->post('/admin/integrations/email', $data)->assertSessionHasNoErrors();
        $setting = IntegrationSetting::query()->firstOrFail();
        $this->assertSame('microsoft', $setting->public_metadata['authentication_method']);
        $this->assertSame(' synthetic-app-secret ', $setting->encrypted_config['microsoft_client_secret']);
        $this->get('/admin/integrations')->assertInertia(fn (Assert $page) => $page
            ->where('emailAccount.microsoft_client_secret_saved', true)->where('emailAccount.microsoft_authorized', false)
            ->where('emailAccount.microsoft_redirect_uri', app(MicrosoftMailOAuth::class)->redirectUri())
            ->missing('emailAccount.microsoft_client_secret'))->assertDontSee('synthetic-app-secret', false);
    }

    public function test_saving_changed_microsoft_identity_invalidates_tokens_and_pending_authorization(): void
    {
        $data = array_replace($this->settings(), ['authentication_method' => 'microsoft',
            'smtp_host' => 'smtp-mail.outlook.com', 'imap_host' => 'outlook.office365.com',
            'smtp_username' => 'synthetic@outlook.com', 'imap_username' => 'synthetic@outlook.com',
            'microsoft_client_id' => '11111111-1111-4111-8111-111111111111', 'microsoft_client_secret' => 'synthetic-secret']);
        $this->actingAs($this->actor())->post('/admin/integrations/email', $data)->assertSessionHasNoErrors();
        $setting = IntegrationSetting::query()->firstOrFail();
        $credentials = $setting->encrypted_config;
        $credentials['microsoft_refresh_token'] = 'synthetic-refresh';
        $credentials['microsoft_access_token'] = 'synthetic-access';
        $credentials['microsoft_binding'] = app(MicrosoftMailOAuth::class)->binding($setting);
        $setting->update(['encrypted_config' => $credentials]);
        $this->withSession(['microsoft_mail_pending' => ['state' => 'synthetic']])->post('/admin/integrations/email', array_replace($data, [
            'smtp_username' => 'different@outlook.com', 'imap_username' => 'different@outlook.com', 'microsoft_client_secret' => '',
        ]))->assertSessionHasNoErrors()->assertSessionMissing('microsoft_mail_pending');
        $this->assertArrayNotHasKey('microsoft_refresh_token', $setting->fresh()->encrypted_config);
        $this->assertSame('synthetic-secret', $setting->fresh()->encrypted_config['microsoft_client_secret']);
    }

    public function test_validation_failure_never_flashes_mail_passwords_or_app_secret_into_the_session(): void
    {
        $this->actingAs($this->actor())->post('/admin/integrations/email', array_replace($this->settings(), [
            'imap_port' => 70000, 'microsoft_client_secret' => 'synthetic-app-secret',
        ]))->assertSessionHasErrors('imap_port')
            ->assertSessionMissing('_old_input.smtp_password')->assertSessionMissing('_old_input.imap_password')->assertSessionMissing('_old_input.microsoft_client_secret');
    }
}
