<?php

namespace Tests\Feature\Infrastructure;

use App\Events\WorkflowSynchronized;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RealtimeChannelAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_channel_authorization_enforces_ownership_department_and_account_status(): void
    {
        $deptA = Department::create([
            'code' => 'DEPT-T1',
            'name' => 'Test Dept 1',
            'is_active' => true,
        ]);
        $deptB = Department::create([
            'code' => 'DEPT-T2',
            'name' => 'Test Dept 2',
            'is_active' => true,
        ]);

        $activeUser = User::factory()->create([
            'account_status' => 'active',
        ]);
        DepartmentMembership::create([
            'user_id' => $activeUser->id,
            'department_id' => $deptA->id,
            'is_primary' => true,
            'is_active' => true,
        ]);

        $suspendedUser = User::factory()->create([
            'account_status' => 'suspended',
        ]);
        DepartmentMembership::create([
            'user_id' => $suspendedUser->id,
            'department_id' => $deptA->id,
            'is_primary' => true,
            'is_active' => true,
        ]);

        Permission::findOrCreate('security-events.view', 'web');
        $secAdmin = User::factory()->create([
            'account_status' => 'active',
        ]);
        $secAdmin->givePermissionTo('security-events.view');

        $channels = Broadcast::getChannels();

        $userChannelCallback = $channels['users.{userId}'];
        $this->assertTrue($userChannelCallback($activeUser, $activeUser->id));
        $this->assertFalse($userChannelCallback($activeUser, $suspendedUser->id));
        $this->assertFalse($userChannelCallback($suspendedUser, $suspendedUser->id));

        $deptChannelCallback = $channels['departments.{departmentId}'];
        $this->assertTrue($deptChannelCallback($activeUser, $deptA->id));
        $this->assertFalse($deptChannelCallback($activeUser, $deptB->id));
        $this->assertFalse($deptChannelCallback($suspendedUser, $deptA->id));

        $secChannelCallback = $channels['security.administrators'];
        $this->assertTrue($secChannelCallback($secAdmin));
        $this->assertFalse($secChannelCallback($activeUser));
    }

    public function test_workflow_synchronized_payload_excludes_sensitive_data(): void
    {
        $event = new WorkflowSynchronized(
            '11111111-1111-1111-1111-111111111111',
            1,
            2,
            'workflow.transitioned',
            'STAGE-B',
            '2026-12-15T00:00:00Z',
        );

        $payload = $event->broadcastWith();
        $this->assertSame([
            'instance_uuid',
            'event_type',
            'stage_code',
            'timestamp',
        ], array_keys($payload));
        $this->assertCount(3, $event->broadcastOn());
    }
}
