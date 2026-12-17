<?php

namespace Tests\Feature\CRM;

use App\Models\User;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LostStageKanbanVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_leads_kanban_includes_empty_canonical_lost_column(): void
    {
        $this->seed([
            Phase4PermissionSeeder::class,
            Phase5PermissionSeeder::class,
            EnterpriseOrgAndRbacSeeder::class,
            OfficialRolesSeeder::class,
            PipelineStageSeeder::class,
        ]);

        $cro = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $cro->assignRole('Client Relations Officer');

        $this->actingAs($cro)
            ->get('/crm/leads')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('crm/leads/index')
                ->where('stages', fn ($stages) => collect($stages)->pluck('stage_key')->all() === [
                    'new', 'contacted', 'qualified', 'requirements_collected', 'complete', 'converted', 'lost',
                ])
            );
    }
}
