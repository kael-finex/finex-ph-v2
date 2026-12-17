<?php

namespace Tests\Feature\Lending;

use App\Domain\Lending\CreditWorkflowOverrideService;
use App\Domain\Lending\IndustryChecklistService;
use App\Domain\Lending\InvestigationSchedulingService;
use App\Models\ApplicationChecklistItem;
use App\Models\Client;
use App\Models\CreditInvestigation;
use App\Models\CreditWorkflowOverride;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\DocumentType;
use App\Models\LoanApplication;
use App\Models\RequirementCatalogItem;
use App\Models\User;
use App\Models\WorkflowDocumentRequirement;
use App\Models\WorkflowTransition;
use Database\Seeders\CreditAssessmentWorkflowSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Milestone1ControlsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            DepartmentSeeder::class,
            RolePermissionSeeder::class,
            Phase4PermissionSeeder::class,
            Phase5PermissionSeeder::class,
            EnterpriseOrgAndRbacSeeder::class,
            WorkflowTemplateSeeder::class,
            CreditAssessmentWorkflowSeeder::class,
        ]);
    }

    public function test_ceo_override_is_exactly_scoped_consumed_once_and_cannot_be_replayed(): void
    {
        [$cro, $cad, $ceo, $application] = $this->applicationFixture();
        $this->assertNotNull($cad);
        $instance = $application->workflowInstance()->firstOrFail();
        $transition = WorkflowTransition::query()
            ->where('from_step_id', $instance->current_step_id)
            ->where('workflow_version_id', $instance->workflow_version_id)
            ->firstOrFail();
        $transition->update(['requires_all_mandatory_docs' => true]);

        $documentTypeId = DocumentType::query()->firstOrFail()->id;
        WorkflowDocumentRequirement::query()->create([
            'workflow_version_id' => $instance->workflow_version_id,
            'workflow_step_id' => $instance->current_step_id,
            'document_type_id' => $documentTypeId,
            'is_mandatory' => true,
        ]);

        $this->actingAs($ceo)->post("/lending/applications/{$application->id}/overrides", [
            'transition_id' => $transition->id,
            'missing_requirements' => ['Board resolution'],
            'reason' => 'Executive exception approved while the original remains pending.',
        ])->assertRedirect();

        $override = CreditWorkflowOverride::query()->firstOrFail();

        $this->actingAs($cro)->post("/lending/applications/{$application->id}/transition", [
            'transition_id' => $transition->id,
            'version_lock' => $application->fresh()->version_lock,
            'override_id' => $override->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('credit_workflow_overrides', [
            'id' => $override->id,
            'status' => 'consumed',
            'consumed_by' => $cro->id,
        ]);

        $this->expectException(LogicException::class);
        app(CreditWorkflowOverrideService::class)->consume(
            $instance->fresh(),
            $transition,
            $override->id,
            $cro,
        );
    }

    public function test_override_rejects_non_executive_and_protected_requirements_and_is_immutable(): void
    {
        [$cro, $cad, $ceo, $application] = $this->applicationFixture();
        $instance = $application->workflowInstance()->firstOrFail();
        $transition = WorkflowTransition::query()->where('from_step_id', $instance->current_step_id)->firstOrFail();

        $this->actingAs($cro)->post("/lending/applications/{$application->id}/overrides", [
            'transition_id' => $transition->id,
            'missing_requirements' => ['Tax clearance'],
            'reason' => 'This must not be approved by an operational maker.',
        ])->assertForbidden();

        $this->actingAs($ceo)->post("/lending/applications/{$application->id}/overrides", [
            'transition_id' => $transition->id,
            'missing_requirements' => ['AML sanctions clearance'],
            'reason' => 'This protected compliance requirement cannot be waived.',
        ])->assertSessionHasErrors('override');

        $this->actingAs($ceo)->post("/lending/applications/{$application->id}/overrides", [
            'transition_id' => $transition->id,
            'missing_requirements' => ['Board resolution'],
            'reason' => 'Executive exception approved while the original remains pending.',
        ])->assertRedirect();

        $override = CreditWorkflowOverride::query()->firstOrFail();
        try {
            $override->update(['reason' => 'tampered']);
            $this->fail('Override evidence must be immutable.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }
    }

    public function test_application_requirement_review_requires_document_dates_and_actionable_return_reason(): void
    {
        [$cro, $cad, $ceo, $application] = $this->applicationFixture();
        $item = ApplicationChecklistItem::query()->create([
            'loan_application_id' => $application->id,
            'requirement_catalog_item_id' => RequirementCatalogItem::query()->firstOrCreate([
                'item_code' => 'QA-M1',
            ], [
                'pack_group' => 'endorsement',
                'title' => 'Synthetic Board Resolution',
                'default_requirement_level' => 'required',
                'cad_review_status' => 'agreed',
                'is_active' => true,
            ])->id,
            'requirement_level' => 'required',
            'status' => 'submitted',
        ]);

        $this->actingAs($cad)->post("/lending/applications/{$application->id}/checklist-items/{$item->id}/review", [
            'status' => 'resubmission_required',
            'reason' => 'Please upload a legible signed resolution.',
        ])->assertRedirect();

        $this->assertDatabaseHas('application_checklist_items', [
            'id' => $item->id,
            'status' => 'missing',
            'return_reason' => 'Please upload a legible signed resolution.',
        ]);

        $this->expectException(LogicException::class);
        app(IndustryChecklistService::class)->reviewApplicationChecklistItem(
            $application,
            $item->fresh(),
            'verified',
            null,
            now()->subDays(5)->toDateString(),
            now()->subDay()->toDateString(),
            $cad,
        );
    }

    public function test_investigation_scheduling_rejects_past_dates(): void
    {
        [$cro, $cad, $ceo, $application] = $this->applicationFixture();
        $investigator = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $investigatorRole = Role::findOrCreate('Credit Investigator', 'web');
        $investigatorRole->givePermissionTo('credit-investigations.manage');
        $investigator->assignRole($investigatorRole);

        $this->expectException(LogicException::class);
        app(InvestigationSchedulingService::class)->scheduleAppointment($application, [
            'assigned_investigator_id' => $investigator->id,
            'scheduled_date' => now()->subDay()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
            'visit_type' => 'business',
            'investigation_type' => 'external',
            'location' => 'Synthetic test location',
        ], $cad);
    }

    public function test_site_visit_verification_is_restricted_to_cad(): void
    {
        [$cro, $cad, $ceo, $application] = $this->applicationFixture();
        $investigator = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $investigator->assignRole(Role::findOrCreate('Credit Investigator', 'web'));
        $appointment = CreditInvestigation::query()->create([
            'loan_application_id' => $application->id,
            'investigation_type' => 'external',
            'subject_client_id' => $application->primary_client_id,
            'assigned_investigator_id' => $investigator->id,
            'visit_type' => 'business',
            'location_summary' => 'Synthetic QA location',
            'scheduled_date' => now()->addDay()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
            'location' => 'Synthetic QA location',
            'appointment_status' => 'scheduled',
            'status' => 'scheduled',
        ]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Credit Assessment Department');
        app(InvestigationSchedulingService::class)->verifyInvestigation($appointment, 'verified', null, $investigator);
    }

    /** @return array{0: User, 1: User, 2: User, 3: LoanApplication} */
    private function applicationFixture(): array
    {
        $cro = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $cro->assignRole('Client Relations Officer');
        $crDepartment = Department::query()->where('code', 'DEPT-CR')->firstOrFail();
        DepartmentMembership::query()->create([
            'user_id' => $cro->id,
            'department_id' => $crDepartment->id,
            'is_primary' => true,
            'is_active' => true,
        ]);
        $ceo = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $ceo->assignRole('Chief Executive Officer');
        $cad = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $cad->assignRole('Internal CAD Officer');

        $this->actingAs($cro)->post('/lending/clients', [
            'client_type' => 'corporate',
            'registered_name' => 'Synthetic Milestone 1 Corp.',
        ])->assertRedirect();
        $client = Client::query()->firstOrFail();

        $this->actingAs($cro)->post('/lending/applications', [
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Synthetic Working Capital',
            'requested_amount' => '2000000.00',
            'requested_term_months' => 6,
            'loan_purpose' => 'Synthetic test only',
        ])->assertRedirect();

        return [$cro, $cad, $ceo, LoanApplication::query()->firstOrFail()];
    }
}
