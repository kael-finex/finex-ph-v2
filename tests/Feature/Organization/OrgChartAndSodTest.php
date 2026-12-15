<?php

namespace Tests\Feature\Organization;

use App\Models\BoardMembership;
use App\Models\Committee;
use App\Models\Department;
use App\Models\ReportingRelationship;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrgChartAndSodTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DepartmentSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(Phase4PermissionSeeder::class);
        $this->seed(Phase5PermissionSeeder::class);
        $this->seed(EnterpriseOrgAndRbacSeeder::class);
    }

    public function test_admin_and_ceo_separation_of_duties_and_org_chart_management(): void
    {
        $sysAdmin = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ]);
        $sysAdmin->assignRole('System Administrator');

        $ceo = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ]);
        $ceo->assignRole('Chief Executive Officer');

        $hrManager = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ]);
        $hrManager->assignRole('HR Manager');

        // System Administrator is NOT a financial/credit approver
        $this->assertFalse($sysAdmin->can('credit-committee.decide'));
        $this->assertFalse($sysAdmin->can('disbursements.approve'));
        $this->assertFalse($sysAdmin->can('accounting.post'));
        $this->assertFalse($sysAdmin->can('approval-authority.configure'));

        // CEO has executive dashboard without infrastructure RBAC admin
        $this->assertTrue($ceo->can('executive.dashboard'));
        $this->assertFalse($ceo->can('roles.manage'));
        $this->assertFalse($ceo->can('permissions.manage'));

        // Interactive Org Chart renders and manages reporting lines, board & committee members
        $this->actingAs($sysAdmin)->get('/organization/chart')->assertOk();

        $dept = Department::query()->where('code', 'DEPT-CAD')->firstOrFail();
        $this->actingAs($hrManager)->post('/organization/reporting-lines', [
            'supervisor_user_id' => $ceo->id,
            'subordinate_user_id' => $sysAdmin->id,
            'department_id' => $dept->id,
            'relationship_type' => 'solid_management',
        ])->assertRedirect();

        $this->assertDatabaseHas('reporting_relationships', [
            'supervisor_user_id' => $ceo->id,
            'subordinate_user_id' => $sysAdmin->id,
            'relationship_type' => 'solid_management',
        ]);

        $this->actingAs($ceo)->post('/organization/board-members', [
            'user_id' => $ceo->id,
            'board_title' => 'President & CEO',
        ])->assertRedirect();

        $this->assertSame(1, BoardMembership::query()->where('user_id', $ceo->id)->count());

        $crecom = Committee::query()->where('code', 'CRECOM')->firstOrFail();
        $this->actingAs($ceo)->post("/organization/committees/{$crecom->id}/members", [
            'user_id' => $ceo->id,
            'role_in_committee' => 'Chairperson',
        ])->assertRedirect();

        $this->assertDatabaseHas('committee_members', [
            'committee_id' => $crecom->id,
            'user_id' => $ceo->id,
            'role_in_committee' => 'Chairperson',
        ]);
    }
}
