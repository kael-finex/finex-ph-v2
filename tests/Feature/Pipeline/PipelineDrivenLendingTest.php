<?php

namespace Tests\Feature\Pipeline;

use App\Events\WorkflowSynchronized;
use App\Models\ComplianceScreening;
use App\Models\CreditApprovalMemo;
use App\Models\CreditCommitteeReview;
use App\Models\CreditInvestigation;
use App\Models\CreditVerification;
use App\Models\ExternalCiReport;
use App\Models\FinancialAssessment;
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
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PipelineDrivenLendingTest extends TestCase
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
        $u = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $u->assignRole($role);

        return $u;
    }

    public function test_leads_pipeline_conversion_idempotency_and_opportunities_gates(): void
    {
        $cro = $this->userWithRole('Client Relations Officer');
        $cadMgr = $this->userWithRole('Credit Assessment Department');

        $this->assertSame(6, PipelineStage::query()->where('pipeline_key', 'leads_provisional')->where('is_active', true)->where('stage_key', '!=', 'lost')->count());
        // The approved Opportunity revision has thirteen canonical active columns;
        // legacy aliases remain stored for historical/API compatibility only.
        $this->assertSame(13, PipelineStage::query()->where('pipeline_key', 'opportunities')->where('is_active', true)->count());

        // Create Lead
        $this->actingAs($cro)->post('/crm/leads', [
            'company_or_name' => 'Alpha Trading Corp',
            'contact_person' => 'Maria Santos',
            'lead_source' => 'referral',
            'estimated_amount' => '500000.00',
            'first_call_notes' => 'Interested in working capital facility.',
        ])->assertRedirect();

        $lead = Lead::query()->firstOrFail();
        $this->assertSame('new', $lead->stage);

        // View & Edit Lead Detail Workspace
        $this->actingAs($cro)->get("/crm/leads/{$lead->id}")->assertOk();
        $this->actingAs($cro)->put("/crm/leads/{$lead->id}", [
            'company_or_name' => 'Alpha Trading Corp',
            'contact_person' => 'Maria Santos',
            'loan_purpose' => 'Inventory Expansion',
        ])->assertRedirect();
        $this->assertSame('Inventory Expansion', $lead->fresh()->loan_purpose);

        // Move Lead through official stages: new -> contacted -> qualified -> requirements_collected -> complete
        Event::fake([WorkflowSynchronized::class]);
        foreach (['contacted', 'qualified', 'requirements_collected', 'complete'] as $stage) {
            $this->actingAs($cro)->post("/crm/leads/{$lead->id}/stage", [
                'stage' => $stage,
                'version_lock' => $lead->fresh()->version_lock,
            ])->assertRedirect();
            $this->assertSame($stage, $lead->fresh()->stage);
        }
        Event::assertDispatched(WorkflowSynchronized::class, fn ($e) => $e->eventType === 'lead.stage_updated');

        // Idempotent Lead-to-Opportunity conversion (calling twice creates only 1 Opportunity)
        $this->actingAs($cro)->post("/crm/leads/{$lead->id}/convert-opportunity")->assertRedirect();
        $this->actingAs($cro)->post("/crm/leads/{$lead->id}/convert-opportunity")->assertRedirect();

        $this->assertSame(1, LoanApplication::query()->where('lead_id', $lead->id)->count());
        $opportunity = LoanApplication::query()->where('lead_id', $lead->id)->firstOrFail();
        $this->assertSame('review', $opportunity->opportunity_stage);
        $this->assertSame('converted', $lead->fresh()->stage);

        // View Opportunities Kanban & Detail Workspace
        $this->actingAs($cro)->get('/opportunities')->assertOk();
        $this->actingAs($cro)->get("/opportunities/{$opportunity->id}")->assertOk();

        // Move through the canonical FLSC stages. Evidence is explicitly synthetic
        // and test-only; production policy configuration is not changed by this test.
        $this->actingAs($cadMgr)->post("/opportunities/{$opportunity->id}/workflow-milestones", ['milestone' => 'physical_file_received'])->assertRedirect();
        $this->actingAs($cadMgr)->post("/opportunities/{$opportunity->id}/workflow-milestones", ['milestone' => 'cram_stacked'])->assertRedirect();
        foreach (['verification'] as $nextStage) {
            $this->actingAs($cadMgr)->post("/opportunities/{$opportunity->id}/transition", [
                'stage' => $nextStage,
                'version_lock' => $opportunity->fresh()->version_lock,
            ])->assertRedirect();
            $this->assertSame($nextStage, $opportunity->fresh()->opportunity_stage);
        }

        CreditVerification::query()->create([
            'loan_application_id' => $opportunity->id,
            'provider' => 'CIC',
            'status' => 'completed',
            'completed_at' => now(),
            'assigned_to' => $cadMgr->id,
        ]);
        ComplianceScreening::query()->create([
            'loan_application_id' => $opportunity->id,
            'screening_type' => 'aml',
            'status' => 'certified',
            'screened_by' => $cadMgr->id,
            'screened_at' => now(),
            'certified_by' => $cadMgr->id,
            'certified_at' => now(),
        ]);

        foreach (['for_schedule', 'scheduled'] as $nextStage) {
            $this->actingAs($cadMgr)->post("/opportunities/{$opportunity->id}/transition", [
                'stage' => $nextStage,
                'version_lock' => $opportunity->fresh()->version_lock,
            ])->assertRedirect();
            $this->assertSame($nextStage, $opportunity->fresh()->opportunity_stage);
        }

        CreditInvestigation::query()->create([
            'loan_application_id' => $opportunity->id,
            'investigation_type' => 'internal',
            'visit_type' => 'on_site',
            'status' => 'submitted',
            'assigned_investigator_id' => $cadMgr->id,
        ]);
        foreach (['business_validation', 'residence_validation', 'bplo_verification', 'barangay_business'] as $reportType) {
            ExternalCiReport::query()->create([
                'loan_application_id' => $opportunity->id,
                'report_type' => $reportType,
                'investigator_id' => $cadMgr->id,
                'review_status' => 'approved',
                'report_date' => now()->toDateString(),
            ]);
        }
        $this->actingAs($cadMgr)->post("/opportunities/{$opportunity->id}/transition", [
            'stage' => 'analysis_compliance',
            'version_lock' => $opportunity->fresh()->version_lock,
        ])->assertRedirect();
        $this->assertSame('analysis_compliance', $opportunity->fresh()->opportunity_stage);

        FinancialAssessment::query()->create([
            'loan_application_id' => $opportunity->id,
            'version_no' => 1,
            'analyst_id' => $cadMgr->id,
            'status' => 'submitted',
            'gross_income' => 100000,
            'operating_expenses' => 40000,
            'net_cash_flow' => 60000,
            'bank_statement_summary' => 'Synthetic bank statement review.',
            'existing_borrowing_summary' => 'Synthetic borrowing review.',
        ]);
        CreditApprovalMemo::query()->create([
            'loan_application_id' => $opportunity->id,
            'proposed_exposure' => 500000,
            'recommended_amount' => 500000,
            'recommended_tenor_months' => 12,
            'status' => 'submitted',
            'prepared_by' => $cadMgr->id,
        ]);
        $this->actingAs($cadMgr)->post("/opportunities/{$opportunity->id}/transition", [
            'stage' => 'for_approval',
            'version_lock' => $opportunity->fresh()->version_lock,
        ])->assertRedirect();
        $this->assertSame('for_approval', $opportunity->fresh()->opportunity_stage);

        // Gate: CRO without approval authority cannot move opportunity to 'contracted'
        $this->actingAs($cro)->post("/opportunities/{$opportunity->id}/transition", [
            'stage' => 'processing_contract',
            'version_lock' => $opportunity->fresh()->version_lock,
        ])->assertForbidden();
        $this->assertSame('for_approval', $opportunity->fresh()->opportunity_stage);

        $ceo = $this->userWithRole('Chief Executive Officer');

        // A decision is required before leaving For Approval.
        $this->actingAs($ceo)->post("/opportunities/{$opportunity->id}/transition", [
            'stage' => 'final_requirements',
            'version_lock' => $opportunity->fresh()->version_lock,
        ])->assertSessionHas('error');
        $this->assertSame('for_approval', $opportunity->fresh()->opportunity_stage);

        // Record actual Credit Committee approval decision, then transition succeeds
        CreditCommitteeReview::query()->create([
            'loan_application_id' => $opportunity->id,
            'decision' => 'approved',
            'decided_by' => $ceo->id,
            'decided_at' => now(),
        ]);

        $this->actingAs($ceo)->post("/opportunities/{$opportunity->id}/transition", [
            'stage' => 'final_requirements',
            'version_lock' => $opportunity->fresh()->version_lock,
        ])->assertRedirect();
        $this->assertSame('final_requirements', $opportunity->fresh()->opportunity_stage);

        // Disbursed opportunity cannot be marked Lost
        $opportunity->update(['disbursed_outcome' => 'disbursed']);
        $this->actingAs($ceo)->post("/opportunities/{$opportunity->id}/transition", [
            'stage' => 'lost',
            'lost_reason' => 'Test invalid lost',
            'version_lock' => $opportunity->fresh()->version_lock,
        ])->assertSessionHas('error');
        $this->assertSame('final_requirements', $opportunity->fresh()->opportunity_stage);
    }
}
