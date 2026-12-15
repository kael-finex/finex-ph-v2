<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\AccountStatus;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\User;
use App\Notifications\SystemSecurityNotification;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

class InfrastructureReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DepartmentSeeder::class, RolePermissionSeeder::class]);
    }

    public function test_seeders_are_idempotent(): void
    {
        $deptCount = Department::query()->count();
        $this->seed([DepartmentSeeder::class, RolePermissionSeeder::class]);
        $this->assertSame($deptCount, Department::query()->count());
    }

    public function test_department_with_dependent_positions_cannot_be_deleted(): void
    {
        $dept = Department::query()->where('code', 'DEPT-IT')->firstOrFail();

        $this->expectException(LogicException::class);
        $dept->delete();
    }

    public function test_unique_department_membership_constraint_is_enforced(): void
    {
        $user = User::factory()->create();
        $dept = Department::query()->where('code', 'DEPT-CAD')->firstOrFail();

        DepartmentMembership::query()->create([
            'user_id' => $user->id,
            'department_id' => $dept->id,
            'is_primary' => true,
            'is_active' => true,
        ]);

        $this->expectException(QueryException::class);
        DepartmentMembership::query()->create([
            'user_id' => $user->id,
            'department_id' => $dept->id,
            'is_primary' => false,
            'is_active' => true,
        ]);
    }

    public function test_system_security_notification_is_queued_and_dispatched(): void
    {
        Notification::fake();
        $user = User::factory()->create(['account_status' => AccountStatus::Active]);

        $user->notify(new SystemSecurityNotification('Test Security Alert', 'security', 'info'));

        Notification::assertSentTo($user, SystemSecurityNotification::class);
    }

    public function test_private_websocket_channels_enforce_active_account_and_department_membership(): void
    {
        $dept = Department::query()->where('code', 'DEPT-FIN')->firstOrFail();
        $activeUser = User::factory()->create(['account_status' => AccountStatus::Active]);
        $otherUser = User::factory()->create(['account_status' => AccountStatus::Active]);
        $suspendedUser = User::factory()->create(['account_status' => AccountStatus::Suspended]);

        DepartmentMembership::query()->create([
            'user_id' => $activeUser->id,
            'department_id' => $dept->id,
            'is_primary' => true,
            'is_active' => true,
        ]);

        $channels = Broadcast::getChannels();
        $this->assertArrayHasKey('users.{userId}', $channels);
        $this->assertArrayHasKey('departments.{departmentId}', $channels);
        $this->assertArrayHasKey('security.administrators', $channels);

        $this->assertTrue(($channels['users.{userId}'])($activeUser, $activeUser->id));
        $this->assertFalse(($channels['users.{userId}'])($activeUser, $otherUser->id));
        $this->assertFalse(($channels['users.{userId}'])($suspendedUser, $suspendedUser->id));

        $this->assertTrue(($channels['departments.{departmentId}'])($activeUser, $dept->id));
        $this->assertFalse(($channels['departments.{departmentId}'])($otherUser, $dept->id));

        $activeUser->assignRole('Security Administrator');
        $this->assertTrue(($channels['security.administrators'])($activeUser));
        $this->assertFalse(($channels['security.administrators'])($otherUser));
    }

    public function test_department_context_switcher_validates_membership(): void
    {
        $finDept = Department::query()->where('code', 'DEPT-FIN')->firstOrFail();
        $cadDept = Department::query()->where('code', 'DEPT-CAD')->firstOrFail();
        $user = User::factory()->create(['account_status' => AccountStatus::Active]);

        DepartmentMembership::query()->create([
            'user_id' => $user->id,
            'department_id' => $finDept->id,
            'is_primary' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post('/context/department', ['department_id' => $finDept->id])
            ->assertRedirect();
        $this->assertSame($finDept->id, session('active_department_id'));

        $this->actingAs($user)
            ->post('/context/department', ['department_id' => $cadDept->id])
            ->assertForbidden();
    }
}
