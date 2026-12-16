<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\Conversation;
use App\Models\DevicePairingRequest;
use App\Models\MobileDevice;
use App\Models\User;
use Database\Seeders\OfficialRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Contact360ConversationsAndMobileGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OfficialRolesSeeder::class);
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create([
            'account_status' => 'active',
            'two_factor_confirmed_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_package_a_contracts_insurance_and_disbursement_workspaces_and_role_scoping(): void
    {
        $cad = $this->makeUser('Credit Assessment Department');
        $ceo = $this->makeUser('Chief Executive Officer');
        $hr = $this->makeUser('Human Resources');

        foreach ([$cad, $ceo] as $actor) {
            $this->actingAs($actor)->get('/lending/contracts')->assertOk();
            $this->actingAs($actor)->get('/lending/insurance')->assertOk();
            $this->actingAs($actor)->get('/lending/disbursement')->assertOk();
        }

        // HR can view Insurance but is blocked from Contracts and Disbursement
        $this->actingAs($hr)->get('/lending/insurance')->assertOk();
        $this->actingAs($hr)->get('/lending/contracts')->assertForbidden();
        $this->actingAs($hr)->get('/lending/disbursement')->assertForbidden();
    }

    public function test_package_b_and_c_contact_360_modal_and_unified_conversations(): void
    {
        $cro = $this->makeUser('Client Relations Officer');
        $ceo = $this->makeUser('Chief Executive Officer');

        $client = Client::query()->create([
            'client_type' => 'corporate',
            'display_name' => 'Contact 360 Test Corp',
            'assigned_cro_id' => $cro->id,
            'created_by' => $cro->id,
        ]);

        $this->actingAs($cro)->get('/lending/clients')->assertOk();
        $this->actingAs($cro)->get("/lending/clients/{$client->id}")->assertOk();
        $this->actingAs($cro)->get("/lending/clients/{$client->id}/workspace")
            ->assertOk()
            ->assertJsonPath('client.display_name', 'Contact 360 Test Corp');

        // CRO can send idempotent message
        $this->actingAs($cro)->post('/conversations/send', [
            'client_id' => $client->id,
            'channel' => 'sms',
            'body' => 'Hello from Contact 360',
            'idempotency_key' => 'idem-sms-001',
        ])->assertRedirect();

        $this->actingAs($cro)->post('/conversations/send', [
            'client_id' => $client->id,
            'channel' => 'sms',
            'body' => 'Hello from Contact 360',
            'idempotency_key' => 'idem-sms-001',
        ])->assertRedirect();

        $this->assertSame(1, CommunicationMessage::query()->where('idempotency_key', 'idem-sms-001')->count());

        // CEO is redirected from legacy /conversations to /lending/clients and cannot send messages
        $this->actingAs($ceo)->get('/conversations')->assertRedirect('/lending/clients');
        $this->actingAs($ceo)->post('/conversations/send', [
            'client_id' => $client->id,
            'channel' => 'note',
            'body' => 'Blocked executive send',
        ])->assertForbidden();

        // Protected contact (has conversation) cannot be deleted
        $this->actingAs($cro)->delete("/lending/clients/{$client->id}")->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'deleted_at' => null]);

        // Unlinked contact can be soft-deleted (archived)
        $disposable = Client::query()->create([
            'client_type' => 'individual',
            'display_name' => 'Disposable Contact',
            'assigned_cro_id' => $cro->id,
            'created_by' => $cro->id,
        ]);
        $this->actingAs($cro)->delete("/lending/clients/{$disposable->id}")->assertRedirect();
        $this->assertSoftDeleted('clients', ['id' => $disposable->id]);
    }

    public function test_package_d_and_e_device_pairing_single_use_sms_call_sync_and_revocation(): void
    {
        $dev = $this->makeUser('Developer');
        $ceo = $this->makeUser('Chief Executive Officer');

        // CEO cannot access Developer Integrations
        $this->actingAs($ceo)->get('/admin/integrations')->assertForbidden();
        $this->actingAs($dev)->get('/admin/integrations')->assertOk();

        // Generate 5-minute single-use pairing code
        $response = $this->actingAs($dev)->post('/admin/integrations/pairing-codes', [
            'device_name' => 'Android Gateway 01',
            'company_number' => '+639171234567',
        ]);
        $response->assertRedirect();
        $payload = session('pairingPayload');
        $this->assertNotEmpty($payload['pairing_code']);

        // Pair via Mobile Gateway API
        $pairRes = $this->postJson('/api/v1/mobile/pair', [
            'pairing_code' => $payload['pairing_code'],
            'device_name' => 'Android Gateway 01',
            'company_number' => '+639171234567',
        ])->assertOk()->json();

        $token = $pairRes['token'];
        $this->assertNotEmpty($token);

        // Replay of same single-use pairing code fails
        $this->postJson('/api/v1/mobile/pair', [
            'pairing_code' => $payload['pairing_code'],
            'device_name' => 'Android Gateway 01',
            'company_number' => '+639171234567',
        ])->assertStatus(422);

        // Heartbeat dispatches queued SMS & Call commands to owning device only
        $cro = $this->makeUser('Client Relations Officer');
        $client = Client::query()->create([
            'client_type' => 'corporate',
            'display_name' => 'Gateway Command Corp',
            'assigned_cro_id' => $cro->id,
            'created_by' => $cro->id,
        ]);
        $this->actingAs($cro)->post('/conversations/call', [
            'client_id' => $client->id,
            'phone_number' => '+639178888888',
        ])->assertRedirect();

        $hb = $this->withToken($token)->postJson('/api/v1/mobile/heartbeat', [
            'battery_level' => 88,
            'network_type' => '5G',
        ])->assertOk()->json();

        $this->assertCount(1, $hb['commands']);
        $cmdUuid = $hb['commands'][0]['command_uuid'];

        // Owning device acks command -> completed
        $this->withToken($token)->postJson("/api/v1/mobile/commands/{$cmdUuid}/ack", [
            'status' => 'completed',
        ])->assertOk()->assertJsonPath('status', 'completed');

        // Another device cannot ack this command (403)
        $otherDevice = MobileDevice::query()->create([
            'device_uid' => 'CHM-OTHER',
            'name' => 'Other Phone',
            'company_number' => '+639170000000',
            'is_active' => true,
            'token_hash' => hash('sha256', 'other-secret-token'),
        ]);
        $this->withToken('other-secret-token')->postJson("/api/v1/mobile/commands/{$cmdUuid}/ack", [
            'status' => 'failed',
        ])->assertForbidden();

        // Inbound SMS deduplicates by provider_event_id
        $this->withToken($token)->postJson('/api/v1/mobile/sms/inbound', [
            'provider_event_id' => 'evt-sms-100',
            'from_number' => '+639179999999',
            'body' => 'Inbound inquiry SMS',
        ])->assertStatus(201);

        $this->withToken($token)->postJson('/api/v1/mobile/sms/inbound', [
            'provider_event_id' => 'evt-sms-100',
            'from_number' => '+639179999999',
            'body' => 'Inbound inquiry SMS',
        ])->assertOk()->assertJsonPath('status', 'duplicate_ignored');

        // Call-log sync
        $this->withToken($token)->postJson('/api/v1/mobile/calls/sync', [
            'provider_event_id' => 'evt-call-200',
            'phone_number' => '+639179999999',
            'direction' => 'inbound',
            'status' => 'completed',
            'duration_seconds' => 45,
        ])->assertStatus(201);

        $this->assertSame(1, Conversation::query()->where('contact_phone', '+639179999999')->count());

        // Developer revokes device credentials -> subsequent API call fails with 403
        $device = MobileDevice::query()->firstOrFail();
        $this->actingAs($dev)->post("/admin/integrations/devices/{$device->id}/revoke")->assertRedirect();
        $this->assertNull($device->fresh()->token_hash);
        $this->withToken($token)->postJson('/api/v1/mobile/heartbeat')->assertForbidden();
    }
}
