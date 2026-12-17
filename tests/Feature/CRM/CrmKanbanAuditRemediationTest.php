<?php

namespace Tests\Feature\CRM;

use App\Domain\Pipeline\PipelineStageAdministrationService;
use App\Http\Middleware\EnsureMfaEnrolled;
use App\Models\Client;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\PipelineStage;
use App\Models\RecordActivity;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CrmKanbanAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureMfaEnrolled::class);
    }

    private function seedBaseline(): array
    {
        $this->seed([
            DepartmentSeeder::class,
            RolePermissionSeeder::class,
            Phase4PermissionSeeder::class,
            Phase5PermissionSeeder::class,
            EnterpriseOrgAndRbacSeeder::class,
            OfficialRolesSeeder::class,
            PipelineStageSeeder::class,
        ]);

        $dev = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $dev->assignRole('Developer');

        $ceo = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $ceo->assignRole('Chief Executive Officer');

        $cro = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $cro->assignRole('Client Relations Officer');

        $cad = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $cad->assignRole('Credit Assessment Department');

        $industry = Industry::query()->create([
            'code' => 'IND-TEST',
            'name' => 'Trading & Distribution',
            'is_active' => true,
        ]);

        return compact('dev', 'ceo', 'cro', 'cad', 'industry');
    }

    public function test_kan_001_003_opportunity_stage_migration_and_archival_updates_loan_applications(): void
    {
        ['dev' => $dev, 'cro' => $cro, 'industry' => $industry] = $this->seedBaseline();

        /** @var PipelineStageAdministrationService $service */
        $service = app(PipelineStageAdministrationService::class);

        $customStage = $service->createStage([
            'pipeline_key' => 'opportunities',
            'label' => 'Pre-Committee Hold',
            'color' => '#3B82F6',
        ], $dev);

        $client = Client::query()->create([
            'client_code' => 'CL-TEST-001',
            'client_type' => 'corporate',
            'display_name' => 'Remediation Test Corp',
            'assigned_cro_id' => $cro->id,
        ]);

        $app = LoanApplication::query()->create([
            'application_no' => 'APP-REM-001',
            'primary_client_id' => $client->id,
            'requested_amount' => '1500000.00',
            'loan_purpose' => 'Working Capital',
            'opportunity_stage' => $customStage->stage_key,
            'status' => 'submitted',
            'assigned_cro_id' => $cro->id,
            'industry_id' => $industry->id,
            'version_lock' => 1,
        ]);

        $destStage = PipelineStage::query()
            ->where('pipeline_key', 'opportunities')
            ->where('stage_key', 'new')
            ->firstOrFail();

        $preview = $service->previewMigration($customStage, $destStage);
        $this->assertSame(1, $preview['affected_count']);
        $this->assertSame([], $preview['blockers']);
        $this->assertNotEmpty($preview['preview_token']);

        $result = $service->migrateAndArchiveStage($customStage, 'new', $preview['preview_token'], $dev);
        $this->assertSame(1, $result['migrated_count']);

        $app->refresh();
        $customStage->refresh();

        $this->assertSame('new', $app->opportunity_stage);
        $this->assertNotNull($customStage->archived_at);
        $this->assertFalse($customStage->is_active);
    }

    public function test_kan_002_developer_only_stage_configuration_blocks_all_other_roles(): void
    {
        ['dev' => $dev, 'ceo' => $ceo, 'cro' => $cro, 'cad' => $cad] = $this->seedBaseline();

        foreach ([$ceo, $cro, $cad] as $nonDev) {
            $this->actingAs($nonDev)
                ->post('/crm/pipeline-stages', [
                    'pipeline_key' => 'leads_provisional',
                    'label' => 'Unauthorized Stage',
                ])
                ->assertForbidden();
        }

        $this->actingAs($dev)
            ->post('/crm/pipeline-stages', [
                'pipeline_key' => 'leads_provisional',
                'label' => 'Initial Screening',
                'color' => '#0D9F80',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pipeline_stages', [
            'pipeline_key' => 'leads_provisional',
            'label' => 'Initial Screening',
        ]);
    }

    public function test_kan_004_007_reorder_unicode_and_protected_stage_guards(): void
    {
        ['dev' => $dev] = $this->seedBaseline();
        /** @var PipelineStageAdministrationService $service */
        $service = app(PipelineStageAdministrationService::class);

        $unicodeStage = $service->createStage([
            'pipeline_key' => 'leads_provisional',
            'label' => '₱ — 日本語テスト',
            'color' => '#0D9F80',
        ], $dev);

        $this->assertNotEmpty($unicodeStage->stage_key);
        $this->assertStringStartsWith('custom_', $unicodeStage->stage_key);

        $protected = PipelineStage::query()
            ->where('pipeline_key', 'leads_provisional')
            ->where('is_protected', true)
            ->firstOrFail();

        $this->expectException(HttpException::class);
        $service->archiveStage($protected, $dev);
    }

    public function test_kan_006_persisted_stage_requirements_remarks_permissions_and_automation(): void
    {
        ['dev' => $dev, 'cro' => $cro, 'cad' => $cad, 'industry' => $industry] = $this->seedBaseline();
        /** @var PipelineStageAdministrationService $service */
        $service = app(PipelineStageAdministrationService::class);

        $customStage = $service->createStage([
            'pipeline_key' => 'leads_provisional',
            'label' => 'QA Verified Stage',
            'color' => '#0D9F80',
            'required_remarks' => true,
            'stage_requirements' => ['estimated_amount'],
            'stage_permissions' => ['Client Relations Officer'],
            'stage_automation' => ['create_follow_up_task' => true],
        ], $dev);

        $newStage = PipelineStage::query()
            ->where('pipeline_key', 'leads_provisional')
            ->where('stage_key', 'new')
            ->firstOrFail();
        $allowed = is_array($newStage->allowed_transitions) ? $newStage->allowed_transitions : [];
        $newStage->update(['allowed_transitions' => array_values(array_unique([...$allowed, $customStage->stage_key]))]);

        $lead = Lead::query()->create([
            'lead_code' => 'LD-KAN-006',
            'company_or_name' => 'Policy Guard Corp',
            'stage' => 'new',
            'estimated_amount' => '0.00',
            'assigned_cro_id' => $cro->id,
            'industry_id' => $industry->id,
            'version_lock' => 1,
        ]);

        // CAD is blocked by RBAC (403)
        $this->actingAs($cad)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => $customStage->stage_key,
                'remarks' => 'Attempt by CAD',
            ])
            ->assertForbidden();

        // Sales Manager has crm.update, but is not allowed by stage_permissions
        $salesManager = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $salesManager->assignRole('Sales Manager');
        $this->actingAs($salesManager)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => $customStage->stage_key,
                'remarks' => 'Attempt by Sales Manager',
            ])
            ->assertSessionHas('error');

        // CRO with zero estimated_amount fails stage_requirements
        $this->actingAs($cro)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => $customStage->stage_key,
                'remarks' => 'Moving with 0 amount',
            ])
            ->assertSessionHas('error');

        $lead->update(['estimated_amount' => '250000.00']);

        // CRO without remarks fails required_remarks
        $this->actingAs($cro)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => $customStage->stage_key,
            ])
            ->assertSessionHas('error');

        // CRO with remarks and valid amount succeeds and triggers follow-up task automation
        $this->actingAs($cro)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => $customStage->stage_key,
                'remarks' => 'Verified amount and ready',
            ])
            ->assertSessionHas('status');

        $lead->refresh();
        $this->assertSame($customStage->stage_key, $lead->stage);
        $this->assertTrue(
            RecordActivity::query()
                ->where('activitable_type', Lead::class)
                ->where('activitable_id', $lead->id)
                ->where('activity_type', 'follow_up')
                ->exists()
        );
    }

    public function test_crm_001_003_008_lead_validation_and_soft_delete_restore(): void
    {
        ['cro' => $cro, 'industry' => $industry] = $this->seedBaseline();
        $cro->givePermissionTo('crm.delete');

        // Invalid past follow-up date and negative amount rejected
        $this->actingAs($cro)
            ->post('/crm/leads', [
                'company_or_name' => 'Invalid Date Corp',
                'industry_id' => $industry->id,
                'estimated_amount' => '-500',
                'next_follow_up_at' => '1999-01-01 10:00:00',
            ])
            ->assertSessionHasErrors(['estimated_amount', 'next_follow_up_at']);

        // Valid lead creation
        $this->actingAs($cro)
            ->post('/crm/leads', [
                'company_or_name' => 'Valid Restore Corp',
                'lead_source' => 'referral',
                'industry_id' => $industry->id,
                'estimated_amount' => '500000',
                'email' => 'restore@example.com',
                'phone' => '+63 917 555 0101',
            ])
            ->assertRedirect();

        $lead = Lead::query()->where('company_or_name', 'Valid Restore Corp')->firstOrFail();

        // Soft delete & restore
        $this->actingAs($cro)
            ->delete("/crm/leads/{$lead->id}", ['deletion_reason' => 'Duplicate test record'])
            ->assertRedirect();

        $this->assertSoftDeleted('leads', ['id' => $lead->id]);

        $this->actingAs($cro)
            ->post("/crm/leads/{$lead->id}/restore")
            ->assertRedirect();

        $this->assertDatabaseHas('leads', [
            'id' => $lead->id,
            'deleted_at' => null,
        ]);
    }
}
