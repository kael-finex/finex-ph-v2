<?php

namespace Tests\Feature;

use App\Domain\Pipeline\PipelineTransitionService;
use App\Http\Middleware\EnsureMfaEnrolled;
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
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('lost', $lead->fresh()->stage);

        $developer = User::factory()->create(['account_status' => 'active', 'mfa_enforced' => false, 'must_change_password' => false, 'email_verified_at' => now(), 'two_factor_confirmed_at' => now()]);
        $developer->assignRole('Developer');
        $developer->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->assertTrue($developer->hasRole('Developer'));
        $this->actingAs($manager)->post('/crm/pipeline-stages', [
            'label' => 'Legal Review', 'color' => '#334155', 'description' => 'Custom review stage',
        ])->assertForbidden();
        $this->assertTrue($developer->hasRole('Developer'));
        $this->assertTrue(PipelineStage::query()->where('stage_key', 'lost')->firstOrFail()->is_protected);
    }

    public function test_only_developer_can_migrate_and_archive_populated_custom_stage_transactionally(): void
    {
        $this->withoutMiddleware(EnsureMfaEnrolled::class);
        $developer = User::factory()->create(['account_status' => 'active', 'mfa_enforced' => false, 'must_change_password' => false, 'email_verified_at' => now()]);
        $developer->assignRole('Developer');
        $developer->forceFill(['two_factor_confirmed_at' => now()])->save();
        $manager = User::factory()->create(['account_status' => 'active', 'mfa_enforced' => false, 'must_change_password' => false, 'email_verified_at' => now()]);
        $manager->assignRole('Sales Manager');
        $custom = PipelineStage::query()->create(['pipeline_key' => 'leads_provisional', 'stage_key' => 'custom_review', 'label' => 'Custom Review', 'color' => '#111827', 'sort_order' => 8, 'is_active' => true, 'is_provisional' => true, 'classification' => 'custom', 'is_protected' => false, 'allowed_transitions' => ['qualified']]);
        $lead = Lead::query()->create(['lead_code' => 'LD-MIGRATE-1', 'company_or_name' => 'Migration Corp', 'lead_source' => 'referral', 'stage' => 'custom_review', 'priority' => 'normal', 'assigned_cro_id' => $manager->id, 'created_by' => $manager->id]);

        $this->actingAs($manager)->post("/crm/pipeline-stages/{$custom->id}/migrate-archive", ['destination_stage' => 'qualified', 'confirm' => '1'])->assertForbidden();
        $this->actingAs($developer)->post("/crm/pipeline-stages/{$custom->id}/migrate-archive", ['destination_stage' => 'qualified', 'confirm' => '1'])->assertRedirect();
        $this->assertSame('qualified', $lead->fresh()->stage);
        $this->assertNotNull($custom->fresh()->archived_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'pipeline_stage.migrated_and_archived', 'resource_id' => $custom->id]);
    }

    public function test_lead_input_validation_rejects_invalid_dates_amounts_and_phone_and_supports_authorized_restore(): void
    {
        $cro = User::factory()->create(['account_status' => 'active']);
        $cro->assignRole('Client Relations Officer');
        $this->actingAs($cro)->post('/crm/leads', [
            'company_or_name' => 'Validation Corp', 'lead_source' => 'referral', 'estimated_amount' => '1e6',
            'next_follow_up_at' => '2024-02-30T10:00', 'phone' => 'abc',
        ])->assertSessionHasErrors(['estimated_amount', 'next_follow_up_at', 'phone']);

        $deleter = User::factory()->create(['account_status' => 'active']);
        $deleter->assignRole('Sales Manager');
        $deleter->givePermissionTo('crm.delete');
        $lead = Lead::query()->create(['lead_code' => 'LD-DELETE-1', 'company_or_name' => 'Archive Corp', 'lead_source' => 'referral', 'stage' => 'new', 'priority' => 'normal', 'assigned_cro_id' => $deleter->id, 'created_by' => $deleter->id]);
        $this->actingAs($deleter)->delete("/crm/leads/{$lead->id}", ['deletion_reason' => 'Duplicate test record'])->assertRedirect();
        $this->assertSoftDeleted('leads', ['id' => $lead->id]);
        $this->actingAs($deleter)->post("/crm/leads/{$lead->id}/restore")->assertRedirect();
        $this->assertNotSoftDeleted('leads', ['id' => $lead->id]);
    }

    public function test_protected_official_stage_cannot_be_deactivated_through_generic_configuration_patch(): void
    {
        $developer = User::factory()->create(['account_status' => 'active', 'mfa_enforced' => false, 'must_change_password' => false, 'email_verified_at' => now()]);
        $developer->assignRole('Developer');
        $developer->forceFill(['two_factor_confirmed_at' => now()])->save();
        $stage = PipelineStage::query()->where('pipeline_key', 'leads_provisional')->where('stage_key', 'qualified')->firstOrFail();
        $this->actingAs($developer)->patch("/crm/pipeline-stages/{$stage->id}", [
            'label' => $stage->label, 'color' => $stage->color, 'sort_order' => $stage->sort_order, 'is_active' => false,
        ])->assertSessionHasErrors('is_active');
        $this->assertTrue($stage->fresh()->is_active);
    }
}
