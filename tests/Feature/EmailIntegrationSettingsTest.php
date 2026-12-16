<?php

namespace Tests\Feature;

use App\Domain\Communications\EmailConnectionTester;
use App\Models\Client;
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

    public function test_disabled_email_is_never_recorded_as_successfully_sent(): void
    {
        Mail::fake();
        $actor = $this->actor('Client Relations Officer');
        $client = Client::query()->create(['client_type' => 'corporate', 'display_name' => 'Synthetic mail recipient', 'email' => 'recipient@example.test', 'assigned_cro_id' => $actor->id, 'created_by' => $actor->id]);
        $this->actingAs($actor)->post('/conversations/send', ['client_id' => $client->id, 'channel' => 'email', 'body' => 'Synthetic configuration regression', 'subject' => 'Synthetic test'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('communication_messages', ['channel' => 'email', 'status' => 'failed', 'failure_reason' => 'Email integration is disabled or not configured.']);
        Mail::assertNothingSent();
    }
}
