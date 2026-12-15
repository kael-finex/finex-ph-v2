<?php

namespace Tests\Feature\Auth;

use App\Domain\Auth\EnterpriseAuthorizationService;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EnterpriseRbacArchitectureTest extends TestCase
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

    public function test_application_catalog_routes_all_exist(): void
    {
        $service = app(EnterpriseAuthorizationService::class);
        $registeredUris = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true))
            ->map(fn ($r) => '/' . ltrim($r->uri(), '/'))
            ->all();

        foreach ($service->applicationCatalog() as $app) {
            $this->assertContains($app['route'], $registeredUris, "Route {$app['route']} for app {$app['id']} does not exist.");
        }
    }

    public function test_superadmin_and_ceo_access_and_sod_boundaries(): void
    {
        $service = app(EnterpriseAuthorizationService::class);

        $sysAdmin = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $sysAdmin->assignRole('System Administrator');

        $this->assertSame('/admin', $service->resolveDefaultDashboard($sysAdmin));
        $adminApps = collect($service->resolveAvailableApplications($sysAdmin))->pluck('id')->all();
        $this->assertContains('admin-dashboard', $adminApps);
        $this->assertContains('users', $adminApps);
        $this->assertContains('roles', $adminApps);
        $this->assertContains('permissions', $adminApps);
        $this->assertContains('departments', $adminApps);
        $this->assertContains('audit-logs', $adminApps);
        $this->assertContains('security-events', $adminApps);
        $this->assertContains('access-diagnostics', $adminApps);
        $this->assertContains('settings', $adminApps);

        foreach (EnterpriseAuthorizationService::RESTRICTED_FINANCIAL_APPROVAL_PERMISSIONS as $perm) {
            $this->assertFalse($sysAdmin->can($perm), "System Administrator must NOT have financial approval permission [{$perm}].");
        }

        $this->actingAs($sysAdmin)->get('/admin')->assertOk();
        $this->actingAs($sysAdmin)->get('/admin/access-diagnostics')->assertOk();

        $ceo = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $ceo->assignRole('Chief Executive Officer');

        $this->assertSame('/executive/dashboard', $service->resolveDefaultDashboard($ceo));
        foreach (EnterpriseAuthorizationService::RESTRICTED_TECH_ADMIN_PERMISSIONS as $perm) {
            $this->assertFalse($ceo->can($perm), "CEO must NOT have technical admin permission [{$perm}].");
        }
        $this->actingAs($ceo)->get('/executive/dashboard')->assertOk();
        $this->actingAs($ceo)->get('/admin/access-diagnostics')->assertForbidden();
    }

    public function test_all_22_roles_resolve_dashboards_and_enforce_route_access(): void
    {
        $service = app(EnterpriseAuthorizationService::class);
        $roles = Role::query()->orderBy('name')->get();
        $this->assertGreaterThanOrEqual(22, $roles->count());

        foreach ($roles as $role) {
            $user = User::factory()->create([
                'account_status' => 'active',
                'must_change_password' => false,
                'two_factor_confirmed_at' => now(),
            ]);
            $user->assignRole($role->name);

            $dashboard = $service->resolveDefaultDashboard($user);
            $this->assertNotEmpty($dashboard);

            $response = $this->actingAs($user)->get($dashboard);
            $this->assertTrue(
                in_array($response->status(), [200, 302], true),
                "Role [{$role->name}] dashboard [{$dashboard}] returned unexpected status {$response->status()}."
            );
        }
    }

    public function test_dev_quick_login_is_blocked_outside_local_environment(): void
    {
        // In APP_ENV=testing, /dev/quick-login is not registered and must return 404
        $this->post('/dev/quick-login', ['role' => 'System Administrator'])->assertNotFound();
    }
}
