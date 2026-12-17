<?php

namespace Tests\Feature;

use App\Models\CommunicationMessage;
use App\Models\Conversation;
use App\Models\DevicePairingRequest;
use App\Models\MobileDevice;
use App\Models\User;
use Database\Seeders\OfficialRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class MobileGatewayCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OfficialRolesSeeder::class);
    }

    public function test_legacy_frappe_contract_can_pair_once_and_use_header_token(): void
    {
        Config::set('finex.mobile_gateway_base_url', 'https://gateway.example.test/');
        $developer = User::factory()->create([
            'account_status' => 'active',
            'two_factor_confirmed_at' => now(),
        ]);
        $developer->assignRole('Developer');

        $this->actingAs($developer)->post('/admin/integrations/pairing-codes', [
            'device_name' => 'Android Gateway 01',
            'company_number' => '+639171234567',
        ])->assertRedirect();

        $payload = session('pairingPayload');
        $this->assertSame('https://gateway.example.test', $payload['server_url']);

        $this->getJson('/api/method/ping')
            ->assertOk()
            ->assertJsonPath('message.status', 'ok');

        $pairingCount = DevicePairingRequest::query()->count();
        $pair = $this->postJson('/api/method/contact_hub.mobile_gateway.register_device', [
            'device_id' => 'android-device-01',
            'device_name' => 'Android Gateway 01',
            'business_mobile_number' => '+639171234567',
            'pairing_code' => $payload['pairing_code'],
            'app_version' => '1.0.0',
            'android_version' => '14',
        ])->assertOk();

        $token = $pair->json('message.device_token');
        $this->assertNotEmpty($token);
        $this->assertSame($pairingCount, DevicePairingRequest::query()->count());

        $this->withHeaders([
            'X-MG-Token' => $token,
            'X-MG-Device-Id' => 'android-device-01',
        ])->postJson('/api/method/contact_hub.mobile_gateway.heartbeat', [
            'battery_level' => 88,
            'network_type' => '5G',
        ])->assertOk()->assertJsonPath('message.status', 'ok');

        $this->withHeaders([
            'X-MG-Token' => $token,
            'X-MG-Device-Id' => 'wrong-device',
        ])->postJson('/api/method/contact_hub.mobile_gateway.heartbeat')->assertForbidden();

        $this->withHeaders([
            'X-MG-Token' => $token,
            'X-MG-Device-Id' => 'android-device-01',
        ])->postJson('/api/method/contact_hub.mobile_gateway.device_status')
            ->assertOk()
            ->assertJsonPath('message.status', 'online');

        $this->postJson('/api/method/contact_hub.mobile_gateway.register_device', [
            'device_id' => 'android-device-01',
            'device_name' => 'Android Gateway 01',
            'business_mobile_number' => '+639171234567',
            'pairing_code' => $payload['pairing_code'],
        ])->assertStatus(422);

        $this->withHeaders([
            'X-MG-Token' => $token,
            'X-MG-Device-Id' => 'android-device-01',
        ])->postJson('/api/method/contact_hub.mobile_gateway.deregister_device')
            ->assertOk()
            ->assertJsonPath('message.status', 'deregistered');

        $this->withHeaders(['X-MG-Token' => $token])
            ->postJson('/api/method/contact_hub.mobile_gateway.heartbeat')->assertForbidden();
    }

    public function test_legacy_sms_and_call_sync_is_idempotent_and_requires_device_authentication(): void
    {
        $developer = User::factory()->create([
            'account_status' => 'active',
            'two_factor_confirmed_at' => now(),
        ]);
        $developer->assignRole('Developer');
        $device = MobileDevice::query()->create([
            'device_uid' => 'android-device-02',
            'name' => 'Android Gateway 02',
            'company_number' => '+639171234568',
            'is_active' => true,
            'token_hash' => hash('sha256', 'test-gateway-token'),
        ]);

        $headers = [
            'X-MG-Token' => 'test-gateway-token',
            'X-MG-Device-Id' => $device->device_uid,
        ];
        $events = [[
            'event_id' => 'legacy-sms-001',
            'phone_number' => '+639179999999',
            'content' => 'Compatibility SMS',
        ]];

        $this->withHeaders($headers)->postJson('/api/method/contact_hub.mobile_gateway.sync_sms', [
            'events' => $events,
        ])->assertOk()->assertJsonPath('message.results.0.status', 'recorded');

        $this->withHeaders($headers)->postJson('/api/method/contact_hub.mobile_gateway.sync_sms', [
            'events' => $events,
        ])->assertOk()->assertJsonPath('message.results.0.status', 'duplicate_ignored');

        $this->withHeaders($headers)->postJson('/api/method/contact_hub.mobile_gateway.sync_calls', [
            'events' => [[
                'event_id' => 'legacy-call-001',
                'phone_number' => '+639179999999',
                'direction' => 'inbound',
                'status' => 'completed',
                'duration' => 42,
            ]],
        ])->assertOk()->assertJsonPath('message.results.0.status', 'recorded');

        $this->assertSame(2, CommunicationMessage::query()->whereIn('provider_event_id', [
            'legacy-sms-001',
            'legacy-call-001',
        ])->count());
        $this->assertSame(1, Conversation::query()->where('contact_phone', '+639179999999')->count());

        $this->withHeaders(['X-MG-Token' => '', 'X-MG-Device-Id' => ''])->postJson('/api/method/contact_hub.mobile_gateway.sync_sms', [
            'events' => $events,
        ])->assertUnauthorized();
    }
}
