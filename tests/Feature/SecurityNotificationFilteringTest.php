<?php

namespace Tests\Feature;

use App\Domain\Audit\AuditLogger;
use App\Domain\Audit\SecurityEventLogger;
use App\Domain\Notifications\RoleNotificationFeedService;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityNotificationFilteringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            DepartmentSeeder::class,
            RolePermissionSeeder::class,
            Phase4PermissionSeeder::class,
            Phase5PermissionSeeder::class,
            OfficialRolesSeeder::class,
        ]);
    }

    public function test_routine_login_logout_and_mfa_events_remain_audit_only(): void
    {
        $developer = $this->makeUser('Developer', 'security.dev@finex.test');
        $logger = app(SecurityEventLogger::class);
        $audit = app(AuditLogger::class);

        $login = $logger->record('auth.login.success', 'info', $developer);
        $logout = $logger->record('auth.logout', 'info', $developer);
        $mfa = $logger->record('auth.mfa.verified', 'info', $developer);
        $audit->log('auth.login', User::class, $developer->id, null, null, $developer);

        $feed = app(RoleNotificationFeedService::class)->getFeed($developer);
        $ids = collect($feed['items'])->pluck('id')->all();

        $this->assertDatabaseHas('security_events', ['id' => $login->id, 'event_type' => 'auth.login.success']);
        $this->assertDatabaseHas('security_events', ['id' => $logout->id, 'event_type' => 'auth.logout']);
        $this->assertDatabaseHas('security_events', ['id' => $mfa->id, 'event_type' => 'auth.mfa.verified']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'actor_id' => $developer->id]);
        $this->assertNotContains('sec-'.$login->id, $ids);
        $this->assertNotContains('sec-'.$logout->id, $ids);
        $this->assertNotContains('sec-'.$mfa->id, $ids);
    }

    public function test_high_risk_alerts_are_developer_only_and_human_readable(): void
    {
        $developer = $this->makeUser('Developer', 'security.high.dev@finex.test');
        $ceo = $this->makeUser('Chief Executive Officer', 'security.high.ceo@finex.test');
        app(RoleNotificationFeedService::class)->getFeed($developer);
        $event = app(SecurityEventLogger::class)->record(
            'auth.lockout',
            'high',
            null,
            ['email' => 'target@finex.test'],
            'blocked',
        );

        $developerItems = collect(app(RoleNotificationFeedService::class)->getFeed($developer)['items']);
        $ceoItems = collect(app(RoleNotificationFeedService::class)->getFeed($ceo)['items']);
        $alert = $developerItems->firstWhere('id', 'sec-'.$event->id);

        $this->assertNotNull($alert);
        $this->assertSame('Account Temporarily Locked', $alert['title']);
        $this->assertStringContainsString('Security HIGH', $alert['badge']);
        $this->assertFalse($ceoItems->contains(fn (array $item): bool => str_starts_with($item['id'], 'sec-')));
    }

    public function test_failed_logins_are_grouped_only_after_the_configured_threshold(): void
    {
        $developer = $this->makeUser('Developer', 'security.failed.dev@finex.test');
        $logger = app(SecurityEventLogger::class);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $logger->record('auth.login.failed', 'warning', null, ['email' => 'target@finex.test'], 'failed', request());
        }

        $beforeThreshold = collect(app(RoleNotificationFeedService::class)->getFeed($developer)['items']);
        $this->assertFalse($beforeThreshold->contains(fn (array $item): bool => str_starts_with($item['id'], 'sec-')));

        $logger->record('auth.login.failed', 'warning', null, ['email' => 'target@finex.test'], 'failed', request());
        app(RoleNotificationFeedService::class)->invalidateUserCache($developer->id);
        $afterThreshold = collect(app(RoleNotificationFeedService::class)->getFeed($developer)['items']);
        $alert = $afterThreshold->firstWhere('title', 'Multiple Failed Login Attempts');

        $this->assertNotNull($alert);
        $this->assertSame('Multiple Failed Login Attempts', $alert['title']);
        $this->assertStringContainsString('5 related occurrences', $alert['body']);
    }

    public function test_notification_feed_api_applies_the_same_developer_security_boundary(): void
    {
        $developer = $this->makeUser('Developer', 'security.api.dev@finex.test');
        $ceo = $this->makeUser('Chief Executive Officer', 'security.api.ceo@finex.test');
        app(SecurityEventLogger::class)->record('auth.lockout', 'critical', null, [], 'blocked');

        $developerResponse = $this->actingAs($developer)->getJson('/notifications/feed')->assertOk()->json();
        $ceoResponse = $this->actingAs($ceo)->getJson('/notifications/feed')->assertOk()->json();

        $this->assertGreaterThan(0, collect($developerResponse['items'])->filter(fn (array $item): bool => str_starts_with($item['id'], 'sec-'))->count());
        $this->assertSame(0, collect($ceoResponse['items'])->filter(fn (array $item): bool => str_starts_with($item['id'], 'sec-'))->count());
    }

    private function makeUser(string $role, string $email): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $user->assignRole($role);
        $department = Department::query()->first();
        if ($department) {
            DepartmentMembership::query()->create([
                'user_id' => $user->id,
                'department_id' => $department->id,
                'is_primary' => true,
                'is_active' => true,
            ]);
        }

        return $user;
    }
}
