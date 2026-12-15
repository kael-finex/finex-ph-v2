<?php

namespace Tests\Feature\Rbac;

use App\Domain\Security\SegregationOfDutiesService;
use App\Enums\AccountStatus;
use App\Models\ApprovalAuthority;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\TemporaryDelegation;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacAndSegregationOfDutiesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DepartmentSeeder::class, RolePermissionSeeder::class]);
    }

    public function test_deny_by_default_blocks_unauthorized_user_from_admin_routes(): void
    {
        $user = User::factory()->create(['account_status' => AccountStatus::Active]);

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/admin/roles')->assertForbidden();
        $this->actingAs($user)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($user)->get('/admin/security-events')->assertForbidden();
    }

    public function test_authorized_system_admin_with_mfa_can_access_users_and_departments(): void
    {
        $admin = User::factory()->create([
            'account_status' => AccountStatus::Active,
            'two_factor_confirmed_at' => now(),
        ]);
        $admin->assignRole('System Administrator');

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/departments')->assertOk();
    }

    public function test_last_system_administrator_cannot_have_role_removed(): void
    {
        $admin = User::factory()->create([
            'account_status' => AccountStatus::Active,
            'two_factor_confirmed_at' => now(),
        ]);
        $admin->assignRole('System Administrator');

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->put("/admin/users/{$admin->id}/roles", ['roles' => []])
            ->assertSessionHasErrors('roles');

        $this->assertTrue($admin->fresh()->hasRole('System Administrator'));
    }

    public function test_segregation_of_duties_prevents_self_approval_and_validates_authority(): void
    {
        $sod = app(SegregationOfDutiesService::class);
        $maker = User::factory()->create(['account_status' => AccountStatus::Active]);
        $checker = User::factory()->create(['account_status' => AccountStatus::Active]);

        $this->assertFalse($sod->canApproveMakerChecker($maker, $maker));
        $this->assertTrue($sod->canApproveMakerChecker($maker, $checker));
        $this->assertFalse($sod->hasIndependentApprovers([$maker->id, $maker->id], 2));
        $this->assertTrue($sod->hasIndependentApprovers([$maker->id, $checker->id], 2));

        ApprovalAuthority::query()->create([
            'user_id' => $checker->id,
            'authority_type' => 'disbursement',
            'max_approval_amount' => '100000.00',
            'is_active' => true,
        ]);

        $this->assertTrue($sod->hasValidApprovalAuthority($checker, 'disbursement', '50000.00'));
        $this->assertFalse($sod->hasValidApprovalAuthority($checker, 'disbursement', '150000.00'));
    }

    public function test_temporary_delegation_respects_expiration_and_department_scope(): void
    {
        $sod = app(SegregationOfDutiesService::class);
        $delegator = User::factory()->create(['account_status' => AccountStatus::Active]);
        $delegate = User::factory()->create(['account_status' => AccountStatus::Active]);
        $dept = Department::query()->where('code', 'DEPT-FIN')->firstOrFail();
        $role = Role::query()->where('name', 'System Administrator')->firstOrFail();

        $delegation = TemporaryDelegation::query()->create([
            'delegator_id' => $delegator->id,
            'delegate_id' => $delegate->id,
            'role_id' => $role->id,
            'department_id' => $dept->id,
            'reason' => 'Coverage',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);

        $this->assertTrue($sod->canApproveInDepartment($delegate, $dept->id, 'users.view'));

        $delegation->update(['ends_at' => now()->subMinute()]);
        $this->assertFalse($sod->canApproveInDepartment($delegate, $dept->id, 'users.view'));

        DepartmentMembership::query()->create([
            'user_id' => $delegate->id,
            'department_id' => $dept->id,
            'is_primary' => true,
            'is_active' => true,
        ]);
        $this->assertTrue($delegate->belongsToDepartment($dept->id));
    }
}
