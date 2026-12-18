<?php

namespace Tests\Feature\Pipeline;

use App\Domain\Pipeline\PipelineTransitionService;
use App\Models\ApplicationChecklistItem;
use App\Models\AuditLog;
use App\Models\ComplianceScreening;
use App\Models\CreditApprovalMemo;
use App\Models\CreditInvestigation;
use App\Models\CreditVerification;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\ExternalCiReport;
use App\Models\FinancialAssessment;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\LeadChecklistItem;
use App\Models\LoanApplication;
use App\Models\RequirementCatalogItem;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\IndustryChecklist75Seeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CadApprovalRequirementsAndReturnToLeadsTest extends TestCase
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
        $this->seed(IndustryChecklist75Seeder::class);
    }

    private function makeRoleUser(string $role, string $deptCode): User
    {
        $dept = Department::query()->where('code', $deptCode)->first();
        $user = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        if ($dept) {
            DepartmentMembership::query()->create([
                'user_id' => $user->id,
                'department_id' => $dept->id,
                'is_primary' => true,
                'is_active' => true,
            ]);
        }
        $user->assignRole($role);

        return $user;
    }

    public function test_cad_can_select_approval_requirements_gate_for_approval_and_return_incomplete_opportunity_to_leads(): void
    {
        $cro = $this->makeRoleUser('Client Relations Officer', 'DEPT-SALES');
        $cad = $this->makeRoleUser('Credit Assessment Department', 'DEPT-CAD');
        $ci = $this->makeRoleUser('Credit Investigator', 'DEPT-CAD');
        $dev = $this->makeRoleUser('Developer', 'DEPT-IT');

        $industry = Industry::query()->firstOrFail();

        $lead = Lead::query()->create([
            'lead_code' => 'LD-CADREQ01',
            'company_or_name' => 'CAD Gate Test Corp',
            'contact_person' => 'Jane Doe',
            'email' => 'jane@cadgate.test',
            'phone' => '+639171112233',
            'industry_id' => $industry->id,
            'stage' => 'complete',
            'assigned_cro_id' => $cro->id,
            'created_by' => $cro->id,
        ]);

        $catalogItems = RequirementCatalogItem::query()->where('pack_group', 'completion')->take(2)->get();
        $this->assertCount(2, $catalogItems);

        foreach ($catalogItems as $cat) {
            LeadChecklistItem::query()->create([
                'lead_id' => $lead->id,
                'requirement_catalog_item_id' => $cat->id,
                'pack_group' => $cat->pack_group,
                'item_code' => $cat->item_code,
                'title' => $cat->title,
                'requirement_level' => 'required',
                'status' => 'missing',
            ]);
        }

        // Attach a synthetic uploaded file with a version so the return path
        // proves that the existing document identity and version history are
        // carried through the Opportunity and back to the Lead.
        $documentType = DocumentType::query()->firstOrCreate(
            ['code' => 'QA-CAD-RETURN'],
            ['name' => 'QA CAD Return Evidence', 'category' => 'lending', 'is_active' => true],
        );
        $leadDocument = Document::query()->create([
            'document_type_id' => $documentType->id,
            'subject_type' => Lead::class,
            'subject_id' => $lead->id,
            'title' => 'Synthetic CAD requirement evidence',
            'status' => 'submitted',
            'current_version_no' => 1,
            'uploaded_by' => $cro->id,
        ]);
        $leadVersion = DocumentVersion::query()->create([
            'document_id' => $leadDocument->id,
            'version_no' => 1,
            'original_filename' => 'qa-cad-evidence.pdf',
            'safe_filename' => 'qa-cad-evidence.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'qa/cad/qa-cad-evidence.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 128,
            'sha256_hash' => hash('sha256', 'qa-cad-evidence'),
            'scan_status' => 'clean',
            'uploaded_by' => $cro->id,
        ]);
        LeadChecklistItem::query()->where('lead_id', $lead->id)->first()->update(['document_id' => $leadDocument->id]);

        $service = app(PipelineTransitionService::class);
        $opp = $service->convertLeadToOpportunity($lead, $cro);

        // Establish the canonical Review -> Analysis & Compliance path using
        // synthetic evidence only. This test must not rely on legacy aliases.
        $this->actingAs($cad)
            ->post("/opportunities/{$opp->id}/workflow-milestones", ['milestone' => 'physical_file_received'])
            ->assertRedirect();
        $this->actingAs($cad)
            ->post("/opportunities/{$opp->id}/workflow-milestones", ['milestone' => 'cram_stacked'])
            ->assertRedirect();
        $service->transitionOpportunity($opp->fresh(), 'verification', $cad);
        CreditVerification::query()->create([
            'loan_application_id' => $opp->id,
            'provider' => 'CIC',
            'status' => 'completed',
            'completed_at' => now(),
            'assigned_to' => $cad->id,
        ]);
        ComplianceScreening::query()->create([
            'loan_application_id' => $opp->id,
            'screening_type' => 'aml',
            'status' => 'certified',
            'screened_by' => $cad->id,
            'screened_at' => now(),
            'certified_by' => $cad->id,
            'certified_at' => now(),
        ]);
        $service->transitionOpportunity($opp->fresh(), 'for_schedule', $cad);
        $service->transitionOpportunity($opp->fresh(), 'scheduled', $cad);
        CreditInvestigation::query()->create([
            'loan_application_id' => $opp->id,
            'investigation_type' => 'internal',
            'visit_type' => 'on_site',
            'status' => 'submitted',
            'assigned_investigator_id' => $ci->id,
        ]);
        foreach (['business_validation', 'residence_validation', 'bplo_verification', 'barangay_business'] as $reportType) {
            ExternalCiReport::query()->create([
                'loan_application_id' => $opp->id,
                'report_type' => $reportType,
                'investigator_id' => $ci->id,
                'review_status' => 'approved',
                'report_date' => now()->toDateString(),
            ]);
        }
        $service->transitionOpportunity($opp->fresh(), 'analysis_compliance', $cad);

        $appItems = ApplicationChecklistItem::query()
            ->where('loan_application_id', $opp->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $appItems);

        $firstItem = $appItems[0];

        // Unauthorized roles cannot select approval requirements or return to leads
        $this->actingAs($cro)
            ->post("/opportunities/{$opp->id}/checklist-requirements", [
                'item_id' => $firstItem->id,
                'is_required_for_approval' => true,
            ])
            ->assertStatus(403);

        $this->actingAs($ci)
            ->post("/opportunities/{$opp->id}/return-to-leads", ['reason' => 'Missing completion pack'])
            ->assertStatus(403);

        $this->actingAs($dev)
            ->post("/opportunities/{$opp->id}/checklist-requirements", [
                'item_id' => $firstItem->id,
                'is_required_for_approval' => true,
            ])
            ->assertStatus(403);

        // CAD selects firstItem as required for Approval
        $this->actingAs($cad)
            ->post("/opportunities/{$opp->id}/checklist-requirements", [
                'item_id' => $firstItem->id,
                'is_required_for_approval' => true,
            ])
            ->assertRedirect();

        $this->assertTrue((bool) $firstItem->fresh()->is_required_for_approval);

        // CAD can verify and reject Opportunity checklist items
        $this->actingAs($cad)
            ->post("/opportunities/{$opp->id}/checklist-items/{$firstItem->id}/review", [
                'status' => 'rejected',
                'remarks' => 'Blurry scan',
            ])
            ->assertRedirect();
        $this->assertSame('rejected', $firstItem->fresh()->status);
        $this->assertSame('Blurry scan', $firstItem->fresh()->notes);

        $this->actingAs($cad)
            ->post("/opportunities/{$opp->id}/checklist-items/{$firstItem->id}/review", [
                'status' => 'verified',
                'remarks' => 'Verified clear copy',
            ])
            ->assertRedirect();
        $this->assertSame('verified', $firstItem->fresh()->status);

        // CAD flags item as resubmission_required with remarks, then returns Opportunity to Leads
        $this->actingAs($cad)
            ->post("/opportunities/{$opp->id}/checklist-items/{$firstItem->id}/review", [
                'status' => 'resubmission_required',
                'remarks' => 'Need clearer TIN scan',
            ])
            ->assertRedirect();

        FinancialAssessment::query()->create([
            'loan_application_id' => $opp->id,
            'version_no' => 1,
            'analyst_id' => $cad->id,
            'status' => 'submitted',
            'gross_income' => 100000,
            'operating_expenses' => 40000,
            'net_cash_flow' => 60000,
            'bank_statement_summary' => 'Synthetic bank statement review.',
            'existing_borrowing_summary' => 'Synthetic borrowing review.',
        ]);
        CreditApprovalMemo::query()->create([
            'loan_application_id' => $opp->id,
            'proposed_exposure' => 250000,
            'recommended_amount' => 250000,
            'recommended_tenor_months' => 12,
            'status' => 'submitted',
            'prepared_by' => $cad->id,
        ]);

        // Attempting to move to for_approval while CAD-required file is resubmission_required is blocked
        $resp = $this->actingAs($cad)
            ->post("/opportunities/{$opp->id}/transition", [
                'stage' => 'for_approval',
                'version_lock' => $opp->fresh()->version_lock,
            ]);
        $resp->assertStatus(302);
        $resp->assertSessionHas('error');

        $this->assertSame('analysis_compliance', $opp->fresh()->opportunity_stage);

        // CAD returns incomplete Opportunity back to Leads (Collect Requirements)
        $this->actingAs($cad)
            ->post("/opportunities/{$opp->id}/return-to-leads", [
                'reason' => 'Incomplete CAD-required documents; please collect and upload.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('returned_to_cro', $opp->fresh()->status);
        $this->assertSame('requirements_collected', $lead->fresh()->stage);
        $this->assertDatabaseHas('record_activities', [
            'activitable_type' => LoanApplication::class,
            'activitable_id' => $opp->id,
            'assigned_to' => $cro->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('record_activities', [
            'activitable_type' => Lead::class,
            'activitable_id' => $lead->id,
            'assigned_to' => $cro->id,
            'status' => 'pending',
        ]);
        $this->assertSame(1, AuditLog::query()->where('action', 'opportunity.returned_to_leads')->where('resource_id', $opp->id)->count());

        // Lead checklist item reflects CAD's resubmission_required status and remarks
        $syncedLeadItem = LeadChecklistItem::query()
            ->where('lead_id', $lead->id)
            ->where('requirement_catalog_item_id', $firstItem->requirement_catalog_item_id)
            ->firstOrFail();
        $this->assertSame('resubmission_required', $syncedLeadItem->status);
        $this->assertSame('Need clearer TIN scan', $syncedLeadItem->remarks);

        // Returned Opportunity is hidden from /opportunities Kanban and visible on /crm/leads (Collect Requirements)
        $this->actingAs($cad)
            ->get('/opportunities')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('opportunities.data', 0));

        $this->actingAs($cro)
            ->get('/crm/leads')
            ->assertOk()
            ->assertSee($lead->lead_code);

        // CRO collects the missing item on the Lead, marks Complete, and re-submits to Opportunity
        LeadChecklistItem::query()
            ->where('lead_id', $lead->id)
            ->where('requirement_catalog_item_id', $firstItem->requirement_catalog_item_id)
            ->update(['status' => 'verified']);

        $service->transitionLead($lead->fresh(), 'complete', $cro);
        $resubmittedOpp = $service->convertLeadToOpportunity($lead->fresh(), $cro);

        $this->assertSame($opp->id, $resubmittedOpp->id);
        $this->assertSame('in_assessment', $resubmittedOpp->status);
        $this->assertSame('converted', $lead->fresh()->stage);
        $this->assertSame('verified', $firstItem->fresh()->status);
        $this->assertTrue((bool) $firstItem->fresh()->is_required_for_approval);
        $this->assertSame($leadDocument->id, $firstItem->fresh()->document_id);
        $this->assertSame($leadVersion->id, DocumentVersion::query()->where('document_id', $leadDocument->id)->value('id'));

        // Evidence survives the return. Re-run the canonical stages and CAD can
        // proceed to For Approval after the corrected requirement is verified.
        $service->transitionOpportunity($resubmittedOpp->fresh(), 'verification', $cad);
        $service->transitionOpportunity($resubmittedOpp->fresh(), 'for_schedule', $cad);
        $service->transitionOpportunity($resubmittedOpp->fresh(), 'scheduled', $cad);
        $service->transitionOpportunity($resubmittedOpp->fresh(), 'analysis_compliance', $cad);
        $service->transitionOpportunity($resubmittedOpp->fresh(), 'for_approval', $cad);
        $this->assertSame('for_approval', $resubmittedOpp->fresh()->opportunity_stage);

        // A restricted User may not resubmit another officer's returned Lead.
        $unassignedUser = $this->makeRoleUser('User', 'DEPT-SALES');
        $this->actingAs($unassignedUser)
            ->post("/crm/leads/{$lead->id}/convert-opportunity")
            ->assertForbidden();
        $this->assertSame($opp->id, $lead->fresh()->converted_opportunity_id);
    }
}
