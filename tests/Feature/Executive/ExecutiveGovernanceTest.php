<?php

namespace Tests\Feature\Executive;

use App\Models\ApprovalAuthorityRule;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutiveGovernanceTest extends TestCase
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
            EnterpriseOrgAndRbacSeeder::class,
        ]);
    }

    public function test_ceo_can_access_executive_dashboard_and_configure_authority_while_sysadmin_is_blocked(): void
    {
        $ceo = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $ceo->assignRole('Chief Executive Officer');

        $sysAdmin = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $sysAdmin->assignRole('System Administrator');

        $this->actingAs($ceo)->get('/executive/dashboard')->assertOk();
        $this->actingAs($sysAdmin)->get('/executive/dashboard')->assertForbidden();

        $rule = ApprovalAuthorityRule::query()->where('code', 'AUTH-CH')->firstOrFail();

        $this->actingAs($sysAdmin)->post("/executive/authority-rules/{$rule->id}", [
            'min_amount' => 0,
            'max_amount' => 500000,
            'config_status' => 'active',
        ])->assertForbidden();

        $this->actingAs($ceo)->post("/executive/authority-rules/{$rule->id}", [
            'min_amount' => 0,
            'max_amount' => 500000,
            'config_status' => 'active',
        ])->assertRedirect();

        $this->assertSame('active', $rule->fresh()->config_status);
    }
}
