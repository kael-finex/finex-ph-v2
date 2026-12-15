<?php

namespace Tests\Feature\Reporting;

use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAnalyticsTest extends TestCase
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

    public function test_reports_workspace_and_csv_export_enforce_rbac(): void
    {
        $ceo = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ]);
        $ceo->assignRole('Chief Executive Officer');

        $cro = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ]);
        $cro->assignRole('Client Relations Officer');

        $this->actingAs($ceo)->get('/reports')->assertOk();
        $this->actingAs($ceo)->get('/reports/export')->assertOk();

        $this->actingAs($cro)->get('/reports')->assertForbidden();
        $this->actingAs($cro)->get('/reports/export')->assertForbidden();
    }
}
