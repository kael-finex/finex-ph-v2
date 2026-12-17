<?php

namespace Tests\Feature;

use App\Domain\Documents\PrivateDocumentService;
use App\Domain\Lending\InvestigationSchedulingService;
use App\Domain\Pipeline\PipelineTransitionService;
use App\Models\Client;
use App\Models\CreditApprovalMemo;
use App\Models\CreditInvestigation;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\InsuranceRecord;
use App\Models\Lead;
use App\Models\LeadChecklistItem;
use App\Models\LoanApplication;
use App\Models\LoanDocumentation;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use App\Models\WorkflowVersion;
use App\Models\User;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QaRemediationRegressionTest extends TestCase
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

    public function test_qa001_and_qa015_document_routes_enforce_subject_auth_canonical_id_and_parent_match(): void
    {
        Storage::fake('local');
        Config::set('filesystems.default', 'local');

        $userA = User::factory()->create(['account_status' => 'active']);
        $userA->assignRole('User');
        $userB = User::factory()->create(['account_status' => 'active']);
        $userB->assignRole('User');

        $leadA = Lead::query()->create([
            'lead_code' => 'LD-QA1-A',
            'company_or_name' => 'Lead A Corp',
            'lead_source' => 'referral',
            'stage' => 'new',
            'assigned_cro_id' => $userA->id,
            'created_by' => $userA->id,
        ]);
        $leadB = Lead::query()->create([
            'lead_code' => 'LD-QA1-B',
            'company_or_name' => 'Lead B Corp',
            'lead_source' => 'referral',
            'stage' => 'new',
            'assigned_cro_id' => $userB->id,
            'created_by' => $userB->id,
        ]);

        // Create a dummy WorkflowInstance so instance.id != leadB.id
        $def = WorkflowDefinition::query()->create([
            'code' => 'WF-TEST',
            'name' => 'Test WF',
            'domain' => 'crm',
            'subject_type' => 'lead',
            'version' => 1,
            'is_active' => true,
        ]);
        $ver = WorkflowVersion::query()->create([
            'workflow_definition_id' => $def->id,
            'version_no' => 1,
            'is_published' => true,
        ]);
        $instA = WorkflowInstance::query()->create([
            'workflow_definition_id' => $def->id,
            'workflow_version_id' => $ver->id,
            'subject_type' => 'lead',
            'subject_id' => $leadA->id,
            'reference_no' => 'WF-A',
            'title' => 'WF A',
            'status' => 'active',
            'initiated_by' => $userA->id,
        ]);
        $instB = WorkflowInstance::query()->create([
            'workflow_definition_id' => $def->id,
            'workflow_version_id' => $ver->id,
            'subject_type' => 'lead',
            'subject_id' => $leadB->id,
            'reference_no' => 'WF-B',
            'title' => 'WF B',
            'status' => 'active',
            'initiated_by' => $userB->id,
        ]);

        $docType = DocumentType::query()->firstOrCreate(
            ['code' => 'DOC-0006'],
            ['name' => 'Checklist', 'category' => 'checklist', 'allowed_mimes' => 'application/pdf', 'max_size_kb' => 5120, 'is_active' => true],
        );

        // QA-015: upload to instB stores canonical subject_id = leadB->id (NOT instB->id)
        $this->actingAs($userB)
            ->post("/workflows/instances/{$instB->id}/documents", [
                'document_type_id' => $docType->id,
                'title' => 'Lead B PDF',
                'file' => UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $docB = Document::query()->latest('id')->firstOrFail();
        $this->assertSame('lead', $docB->subject_type);
        $this->assertSame($leadB->id, (int) $docB->subject_id);

        // QA-001: User A (who has documents.download/upload) CANNOT download or replace User B's document
        $this->actingAs($userA)->get("/workflows/documents/{$docB->id}/download")->assertForbidden();

        $this->actingAs($userA)
            ->post("/workflows/instances/{$instA->id}/documents", [
                'document_type_id' => $docType->id,
                'title' => 'Cross Parent Attempt',
                'file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
                'existing_document_id' => $docB->id,
            ])
            ->assertForbidden();
    }

    public function test_qa002_and_qa010_opportunity_and_calendar_scoping(): void
    {
        $hr = User::factory()->create(['account_status' => 'active']);
        $hr->assignRole('Human Resources');

        $ciA = User::factory()->create(['account_status' => 'active']);
        $ciA->assignRole('Credit Investigator');

        $ciB = User::factory()->create(['account_status' => 'active']);
        $ciB->assignRole('Credit Investigator');

        $client = Client::query()->create(['client_code' => 'CL-QA2', 'display_name' => 'QA2 Borrower', 'client_type' => 'business']);
        $oppUnrelated = LoanApplication::query()->create([
            'application_no' => 'APP-QA2-1',
            'primary_client_id' => $client->id,
            'requested_amount' => 500000,
            'loan_purpose' => 'Working Capital',
            'opportunity_stage' => 'for_approval',
            'status' => 'submitted',
        ]);
        $oppInsurance = LoanApplication::query()->create([
            'application_no' => 'APP-QA2-2',
            'primary_client_id' => $client->id,
            'requested_amount' => 500000,
            'loan_purpose' => 'Working Capital',
            'opportunity_stage' => 'awaiting_insurance',
            'status' => 'submitted',
        ]);

        CreditInvestigation::query()->create([
            'loan_application_id' => $oppUnrelated->id,
            'investigation_type' => 'external',
            'visit_type' => 'business',
            'assigned_investigator_id' => $ciB->id,
            'scheduled_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'appointment_status' => 'scheduled',
            'status' => 'scheduled',
        ]);

        // Kanban/read visibility is global for authorized operational viewers;
        // role-specific fields and mutations remain protected below.
        $this->actingAs($hr)->get("/opportunities/{$oppUnrelated->id}")->assertOk();
        $this->actingAs($ciA)->get("/opportunities/{$oppUnrelated->id}")->assertOk();

        // HR allowed on awaiting_insurance Opportunity, but sensitive financial props are null/empty
        $this->actingAs($hr)
            ->get("/opportunities/{$oppInsurance->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('kycProfile', null)
                ->where('creditMemos', [])
                ->where('disbursements', [])
                ->where('financialAssessments', []));

        // QA-010: Calendar for CRO/HR omits scheduling candidates and unrelated investigations
        $cro = User::factory()->create(['account_status' => 'active']);
        $cro->assignRole('Client Relations Officer');

        $this->actingAs($cro)
            ->get('/workflows/activities')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('investigations', [])
                ->where('opportunitiesForScheduling', [])
                ->where('investigators', []));
    }

    public function test_qa003_restricted_user_cannot_mutate_unrelated_lead_checklist(): void
    {
        $userA = User::factory()->create(['account_status' => 'active']);
        $userA->assignRole('User');
        $userB = User::factory()->create(['account_status' => 'active']);
        $userB->assignRole('User');

        $leadB = Lead::query()->create([
            'lead_code' => 'LD-QA3-B',
            'company_or_name' => 'Unrelated Lead B',
            'lead_source' => 'referral',
            'stage' => 'requirements_collected',
            'assigned_cro_id' => $userB->id,
            'created_by' => $userB->id,
        ]);
        $itemB = LeadChecklistItem::query()->create([
            'lead_id' => $leadB->id,
            'item_code' => 'E01',
            'title' => 'Loan Form',
            'pack_group' => 'endorsement',
            'requirement_level' => 'required',
            'status' => 'pending',
        ]);

        $this->actingAs($userA)
            ->post("/crm/leads/{$leadB->id}/checklist-items/{$itemB->id}/status", ['status' => 'received'])
            ->assertForbidden();

        $this->actingAs($userA)
            ->post("/crm/leads/{$leadB->id}/checklist-items/{$itemB->id}/upload", [
                'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->assertSame('pending', $itemB->fresh()->status);
    }

    public function test_qa004_archived_roles_confer_zero_effective_privileges(): void
    {
        $archivedRole = Role::query()->where('is_active', false)->firstOrFail();
        $user = User::factory()->create(['account_status' => 'active']);
        $user->assignRole($archivedRole);

        $this->assertFalse($user->hasRole($archivedRole->name));
        $this->assertCount(0, $user->getRoleNames());
        $this->assertCount(0, $user->getPermissionsViaRoles());
        $this->assertFalse($user->can('loan-applications.approve'));
    }

    public function test_qa005_disbursement_readiness_invariant_blocks_bypass_from_any_stage(): void
    {
        $cad = User::factory()->create(['account_status' => 'active']);
        $cad->assignRole('Credit Assessment Department');
        $client = Client::query()->create(['client_code' => 'CL-QA5', 'display_name' => 'QA5 Client', 'client_type' => 'business']);

        $opp = LoanApplication::query()->create([
            'application_no' => 'APP-QA5',
            'primary_client_id' => $client->id,
            'requested_amount' => 250000,
            'loan_purpose' => 'Working Capital',
            'opportunity_stage' => 'contracted',
            'status' => 'submitted',
        ]);

        // Attempt contracted -> for_disbursement without approval/contract/insurance MUST fail
        $this->expectException(LogicException::class);
        app(PipelineTransitionService::class)->transitionOpportunity($opp, 'for_disbursement', $cad, $opp->version_lock);
    }

    public function test_qa008_and_qa009_appointment_validation_and_assignment_authorization(): void
    {
        $cad = User::factory()->create(['account_status' => 'active']);
        $cad->assignRole('Credit Assessment Department');
        $ciA = User::factory()->create(['account_status' => 'active']);
        $ciA->assignRole('Credit Investigator');
        $ciB = User::factory()->create(['account_status' => 'active']);
        $ciB->assignRole('Credit Investigator');
        $hr = User::factory()->create(['account_status' => 'active']);
        $hr->assignRole('Human Resources');

        $client = Client::query()->create(['client_code' => 'CL-QA8', 'display_name' => 'QA8 Client', 'client_type' => 'business']);
        $opp = LoanApplication::query()->create([
            'application_no' => 'APP-QA8',
            'primary_client_id' => $client->id,
            'requested_amount' => 100000,
            'loan_purpose' => 'Working Capital',
            'opportunity_stage' => 'new',
            'status' => 'submitted',
        ]);

        $svc = app(InvestigationSchedulingService::class);

        // Eligible CI scheduled 09:00-10:00
        $appt = $svc->scheduleAppointment($opp, [
            'assigned_investigator_id' => $ciA->id,
            'scheduled_date' => '2026-12-22',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'visit_type' => 'business',
            'location' => 'Makati',
        ], $cad);

        // Adjacent 10:00-11:00 succeeds
        $adj = $svc->scheduleAppointment($opp->fresh(), [
            'assigned_investigator_id' => $ciA->id,
            'scheduled_date' => '2026-12-22',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'visit_type' => 'residence',
            'location' => 'Makati',
        ], $cad);
        $this->assertSame('scheduled', $adj->appointment_status);

        // CI B cannot cancel CI A's appointment
        $this->expectException(LogicException::class);
        $svc->cancelAppointment($appt, 'Unauthorized cancel attempt', $ciB);
    }

    public function test_qa011_quarantined_and_fail_closed_unscanned_documents_are_blocked(): void
    {
        Storage::fake('local');
        Config::set('filesystems.default', 'local');
        Config::set('filesystems.allow_unscanned_in_dev', false);

        $cad = User::factory()->create(['account_status' => 'active']);
        $cad->assignRole('Credit Assessment Department');
        $docType = DocumentType::query()->firstOrCreate(
            ['code' => 'DOC-0006'],
            ['name' => 'Checklist', 'category' => 'checklist', 'allowed_mimes' => 'application/pdf', 'max_size_kb' => 5120, 'is_active' => true],
        );

        $svc = app(PrivateDocumentService::class);
        $doc = $svc->upload(
            UploadedFile::fake()->create('test.pdf', 10, 'application/pdf'),
            $docType,
            'lead',
            1,
            null,
            'Scan Test',
            $cad,
        );

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $svc->download($doc, $cad, '127.0.0.1');
    }

    public function test_qa016_role_controller_enforces_official_catalog_and_dev_sod(): void
    {
        $dev = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $dev->assignRole('Developer');

        $this->actingAs($dev)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post('/admin/roles', ['name' => 'Custom Rogue Role', 'permissions' => []])
            ->assertSessionHasErrors('name');

        $devRole = Role::query()->where('name', 'Developer')->firstOrFail();
        $this->actingAs($dev)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->put("/admin/roles/{$devRole->id}", [
                'name' => 'Developer',
                'permissions' => ['credit-committee.decide'],
            ])
            ->assertSessionHasErrors('permissions');
    }
}
