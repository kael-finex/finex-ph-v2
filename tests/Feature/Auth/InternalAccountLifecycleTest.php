<?php

namespace Tests\Feature\Auth;

use App\Domain\Identity\AccountLifecycleService;
use App\Enums\AccountStatus;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InternalAccountLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DepartmentSeeder::class, RolePermissionSeeder::class]);
    }

    public function test_public_registration_route_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'Password!1234',
            'password_confirmation' => 'Password!1234',
        ])->assertNotFound();
    }

    public function test_provisioned_user_can_activate_with_single_use_token(): void
    {
        $admin = User::factory()->create();
        $service = app(AccountLifecycleService::class);

        $provisioned = $service->provisionUser([
            'name' => 'Provisioned Staff',
            'email' => 'staff@finex.test',
        ], $admin);

        $user = $provisioned['user'];
        $token = $provisioned['activation_token'];

        $this->assertSame(AccountStatus::PendingActivation, $user->account_status);

        $response = $this->post('/activate-account', [
            'token' => $token,
            'password' => 'StrongPass!1234',
            'password_confirmation' => 'StrongPass!1234',
        ]);

        $response->assertRedirect(route('login'));
        $user->refresh();
        $this->assertSame(AccountStatus::Active, $user->account_status);
        $this->assertNull($user->activation_token_hash);

        // Token cannot be reused
        $this->post('/activate-account', [
            'token' => $token,
            'password' => 'AnotherPass!1234',
            'password_confirmation' => 'AnotherPass!1234',
        ])->assertSessionHasErrors('token');
    }

    public function test_suspended_user_is_blocked_and_sessions_revoked(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->create();
        $user = User::factory()->create(['account_status' => AccountStatus::Active]);

        DB::table('sessions')->insert([
            'id' => 'sess-123',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'test',
            'last_activity' => time(),
        ]);

        app(AccountLifecycleService::class)->transitionStatus($user, AccountStatus::Suspended, $admin, 'Policy review');

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);

        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_user_with_must_change_password_is_redirected(): void
    {
        $user = User::factory()->create([
            'account_status' => AccountStatus::Active,
            'must_change_password' => true,
        ]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('password.force-change'));
    }

    public function test_privileged_user_without_mfa_is_redirected_to_security_settings(): void
    {
        $user = User::factory()->create([
            'account_status' => AccountStatus::Active,
            'mfa_enforced' => true,
            'two_factor_confirmed_at' => null,
        ]);
        $user->assignRole('System Administrator');

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('security.edit'));
    }
}
