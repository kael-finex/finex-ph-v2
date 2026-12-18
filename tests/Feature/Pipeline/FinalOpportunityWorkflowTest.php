<?php

namespace Tests\Feature\Pipeline;

use App\Models\Client;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\PipelineStage;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalOpportunityWorkflowTest extends TestCase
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
        $this->seed(OfficialRolesSeeder::class);
        $this->seed(PipelineStageSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_final_pipeline_contains_exactly_thirteen_active_columns_with_flsc_metadata(): void
    {
        $stages = PipelineStage::query()
            ->where('pipeline_key', 'opportunities')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $this->assertSame([
            'review', 'verification', 'for_schedule', 'scheduled', 'analysis_compliance',
            'for_approval', 'final_requirements', 'processing_contract', 'processing_insurance',
            'disbursement', 'closeout', 'closed', 'lost',
        ], $stages->pluck('stage_key')->all());
        $this->assertSame('For Approval', $stages->where('stage_key', 'for_approval')->first()->label);
        $this->assertSame('Phase B — Verification & Data Pull', $stages->where('stage_key', 'scheduled')->first()->flsc_phase);
        $this->assertTrue((bool) $stages->where('stage_key', 'closed')->first()->is_terminal);
    }

    public function test_lead_handover_starts_at_review_and_verification_requires_handover_evidence(): void
    {
        $cro = $this->userWithRole('Client Relations Officer');
        $cad = $this->userWithRole('Credit Assessment Department');

        $lead = Lead::query()->create([
            'company_or_name' => 'Canonical Review Applicant',
            'assigned_cro_id' => $cro->id,
            'stage' => 'complete',
            'first_call_notes' => 'Synthetic first call evidence',
            'borrowing_data_notes' => 'Synthetic borrowing data evidence',
        ]);

        $this->actingAs($cro)->post(route('crm.leads.convert-opportunity', $lead))->assertRedirect();
        $opportunity = LoanApplication::query()->where('lead_id', $lead->id)->firstOrFail();

        $this->assertSame('review', $opportunity->opportunity_stage);
        $this->assertNotNull($opportunity->handover_at);
        $this->assertSame('PHASE-A', $opportunity->current_phase_code);

        $this->actingAs($cad)->post(route('opportunities.workflow-milestones', $opportunity), [
            'milestone' => 'physical_file_received',
        ])->assertRedirect();
        $this->actingAs($cad)->post(route('opportunities.workflow-milestones', $opportunity), [
            'milestone' => 'cram_stacked',
        ])->assertRedirect();

        $opportunity = $opportunity->fresh();

        $this->actingAs($cad)->post(route('opportunities.transition', $opportunity), [
            'stage' => 'verification',
            'version_lock' => $opportunity->version_lock,
        ])->assertRedirect();

        $this->assertSame('verification', $opportunity->fresh()->opportunity_stage);
    }

    public function test_workflow_milestones_are_recorded_idempotently_and_audited(): void
    {
        $cad = $this->userWithRole('Credit Assessment Department');
        $client = Client::query()->create([
            'client_type' => 'corporate',
            'display_name' => 'Milestone Applicant',
            'assigned_cro_id' => $cad->id,
            'created_by' => $cad->id,
        ]);
        $opportunity = LoanApplication::query()->create([
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Business Loan',
            'requested_amount' => 100000,
            'loan_purpose' => 'Synthetic milestone test',
            'opportunity_stage' => 'review',
            'assigned_cad_id' => $cad->id,
            'status' => 'intake',
            'created_by' => $cad->id,
        ]);

        $this->actingAs($cad)->post(route('opportunities.workflow-milestones', $opportunity), [
            'milestone' => 'physical_file_received',
        ])->assertRedirect();
        $first = $opportunity->fresh();

        $this->actingAs($cad)->post(route('opportunities.workflow-milestones', $opportunity), [
            'milestone' => 'physical_file_received',
        ])->assertRedirect();

        $this->assertSame($first->physical_file_received_at?->toIso8601String(), $opportunity->fresh()->physical_file_received_at?->toIso8601String());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'opportunity.workflow_milestone_recorded',
            'resource_id' => $opportunity->id,
        ]);
    }
}
