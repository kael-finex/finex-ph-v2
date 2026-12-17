<?php

namespace Tests\Feature;

use App\Domain\Pipeline\PipelineTransitionService;
use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\LeadChecklistItem;
use App\Models\PipelineStage;
use App\Models\User;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadTransitionRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            Phase4PermissionSeeder::class,
            Phase5PermissionSeeder::class,
            EnterpriseOrgAndRbacSeeder::class,
            OfficialRolesSeeder::class,
            PipelineStageSeeder::class,
        ]);
    }

    public function test_sales_manager_and_cro_can_move_qualified_lead_with_zero_attachments_to_collect_requirements(): void
    {
        $salesManager = User::factory()->create(['account_status' => 'active']);
        $salesManager->assignRole('Sales Manager');

        $cro = User::factory()->create(['account_status' => 'active']);
        $cro->assignRole('Client Relations Officer');

        $lead = Lead::query()->create([
            'lead_code' => 'LD-SM-ZERO-1',
            'company_or_name' => 'Zero Docs Qualified Corp',
            'lead_source' => 'referral',
            'stage' => 'qualified',
            'priority' => 'normal',
            'assigned_cro_id' => $cro->id,
            'created_by' => $cro->id,
        ]);

        // Even with required pending endorsement items and zero uploads, entering Collect Requirements MUST succeed.
        LeadChecklistItem::query()->create([
            'lead_id' => $lead->id,
            'item_code' => 'E01',
            'title' => 'Loan Application Form',
            'pack_group' => 'endorsement',
            'requirement_level' => 'required',
            'is_provisional' => false,
            'status' => 'pending',
            'is_superseded' => false,
        ]);

        $this->actingAs($salesManager)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => 'requirements_collected',
                'version_lock' => $lead->version_lock,
            ])
            ->assertRedirect();

        $lead->refresh();
        $this->assertSame('requirements_collected', $lead->stage);
        $this->assertSame(2, $lead->version_lock);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'crm_lead.stage_updated',
            'resource_type' => Lead::class,
            'resource_id' => $lead->id,
        ]);

        // CRO can return and move back to requirements_collected
        $this->actingAs($cro)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => 'qualified',
                'version_lock' => $lead->version_lock,
            ])
            ->assertRedirect();

        $lead->refresh();
        $this->assertSame('qualified', $lead->stage);

        $this->actingAs($cro)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => 'requirements_collected',
                'version_lock' => $lead->version_lock,
            ])
            ->assertRedirect();

        $this->assertSame('requirements_collected', $lead->fresh()->stage);
    }

    public function test_restricted_user_scope_and_unauthorized_role_are_enforced(): void
    {
        $userA = User::factory()->create(['account_status' => 'active']);
        $userA->assignRole('User');

        $userB = User::factory()->create(['account_status' => 'active']);
        $userB->assignRole('User');

        $investigator = User::factory()->create(['account_status' => 'active']);
        $investigator->assignRole('Credit Investigator');

        $leadA = Lead::query()->create([
            'lead_code' => 'LD-USER-A',
            'company_or_name' => 'Assigned To User A',
            'lead_source' => 'referral',
            'stage' => 'qualified',
            'priority' => 'normal',
            'assigned_cro_id' => $userA->id,
            'created_by' => $userA->id,
        ]);

        $leadB = Lead::query()->create([
            'lead_code' => 'LD-USER-B',
            'company_or_name' => 'Assigned To User B',
            'lead_source' => 'referral',
            'stage' => 'qualified',
            'priority' => 'normal',
            'assigned_cro_id' => $userB->id,
            'created_by' => $userB->id,
        ]);

        // User A CAN move their own assigned Lead
        $this->actingAs($userA)
            ->post("/crm/leads/{$leadA->id}/stage", ['stage' => 'requirements_collected', 'version_lock' => $leadA->version_lock])
            ->assertRedirect();
        $this->assertSame('requirements_collected', $leadA->fresh()->stage);

        // User A CANNOT move User B's Lead
        $this->actingAs($userA)
            ->post("/crm/leads/{$leadB->id}/stage", ['stage' => 'requirements_collected', 'version_lock' => $leadB->version_lock])
            ->assertForbidden();
        $this->assertSame('qualified', $leadB->fresh()->stage);

        // Credit Investigator CANNOT transition Leads
        $this->actingAs($investigator)
            ->post("/crm/leads/{$leadA->id}/stage", ['stage' => 'qualified', 'version_lock' => $leadA->fresh()->version_lock])
            ->assertForbidden();
    }

    public function test_incomplete_requirements_block_complete_while_valid_allow_progression_and_return_and_stale_version_fails(): void
    {
        $salesManager = User::factory()->create(['account_status' => 'active']);
        $salesManager->assignRole('Sales Manager');

        $lead = Lead::query()->create([
            'lead_code' => 'LD-GATE-1',
            'company_or_name' => 'Gate Verification Corp',
            'lead_source' => 'referral',
            'stage' => 'requirements_collected',
            'priority' => 'normal',
            'assigned_cro_id' => $salesManager->id,
            'created_by' => $salesManager->id,
        ]);

        $item = LeadChecklistItem::query()->create([
            'lead_id' => $lead->id,
            'item_code' => 'E01',
            'title' => 'Loan Application Form',
            'pack_group' => 'endorsement',
            'requirement_level' => 'required',
            'is_provisional' => false,
            'status' => 'pending',
            'is_superseded' => false,
        ]);

        // Incomplete endorsement pack MUST fail transition to complete and preserve stage
        $this->actingAs($salesManager)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => 'complete',
                'version_lock' => $lead->version_lock,
            ])
            ->assertSessionHas('error');

        $this->assertSame('requirements_collected', $lead->fresh()->stage);

        // Mark endorsement item received -> progression to complete succeeds
        $item->update(['status' => 'received']);

        $this->actingAs($salesManager)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => 'complete',
                'version_lock' => $lead->fresh()->version_lock,
            ])
            ->assertRedirect();

        $lead->refresh();
        $this->assertSame('complete', $lead->stage);

        // Stale version_lock fails and preserves stage
        $this->actingAs($salesManager)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => 'requirements_collected',
                'version_lock' => $lead->version_lock - 1,
            ])
            ->assertSessionHas('error');
        $this->assertSame('complete', $lead->fresh()->stage);

        // Returning to Collect Requirements with current version_lock works
        $this->actingAs($salesManager)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => 'requirements_collected',
                'version_lock' => $lead->version_lock,
            ])
            ->assertRedirect();
        $this->assertSame('requirements_collected', $lead->fresh()->stage);

        // Move back to complete and test transactional, idempotent conversion
        $this->actingAs($salesManager)
            ->post("/crm/leads/{$lead->id}/stage", [
                'stage' => 'complete',
                'version_lock' => $lead->fresh()->version_lock,
            ])
            ->assertRedirect();

        $service = app(PipelineTransitionService::class);
        $opp1 = $service->convertLeadToOpportunity($lead->fresh(), $salesManager);
        $opp2 = $service->convertLeadToOpportunity($lead->fresh(), $salesManager);

        $this->assertSame($opp1->id, $opp2->id);
        $this->assertSame('converted', $lead->fresh()->stage);
        $this->assertSame('new', $opp1->opportunity_stage); // For Schedule
        $this->assertGreaterThan(0, AuditLog::query()->where('resource_id', $lead->id)->count());
    }

    public function test_lost_stage_is_visible_and_requires_reason_and_custom_stage_is_audited(): void
    {
        $manager = User::factory()->create(['account_status' => 'active']);
        $manager->assignRole('Sales Manager');
        $manager->givePermissionTo('workflows.update');
        $lead = Lead::query()->create([
            'lead_code' => 'LD-LOST-1', 'company_or_name' => 'Lost Test Corp', 'lead_source' => 'referral',
            'stage' => 'qualified', 'priority' => 'normal', 'assigned_cro_id' => $manager->id, 'created_by' => $manager->id,
        ]);

        $this->actingAs($manager)->get('/crm/leads')->assertInertia(fn ($page) => $page
            ->where('stages', fn ($stages) => collect($stages)->contains(fn ($stage) => $stage['stage_key'] === 'lost')));

        $this->actingAs($manager)->post("/crm/leads/{$lead->id}/stage", [
            'stage' => 'lost', 'version_lock' => $lead->version_lock,
        ])->assertSessionHas('error');
        $this->assertSame('qualified', $lead->fresh()->stage);

        $this->actingAs($manager)->post("/crm/leads/{$lead->id}/stage", [
            'stage' => 'lost', 'lost_reason' => 'Budget withdrawn', 'version_lock' => $lead->version_lock,
        ])->assertRedirect();
        $this->assertSame('lost', $lead->fresh()->stage);

        $this->actingAs($manager)->post('/crm/pipeline-stages', [
            'label' => 'Legal Review', 'color' => '#334155', 'description' => 'Custom review stage',
        ])->assertRedirect();
        $stage = PipelineStage::query()->where('stage_key', 'legal_review')->firstOrFail();
        $this->assertTrue($stage->is_provisional);

        $this->actingAs($manager)->post("/crm/pipeline-stages/{$stage->id}/archive")->assertRedirect();
        $this->assertNotNull($stage->fresh()->archived_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'pipeline_stage.archived', 'resource_id' => $stage->id]);
    }
}
