<?php

namespace Tests\Feature\Lending;

use App\Domain\Lending\CreditAssessmentDomainService;
use App\Models\Client;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\LoanApplication;
use App\Models\User;
use App\Models\WorkflowDefinition;
use Database\Seeders\CreditAssessmentWorkflowSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CreditAssessmentTest extends TestCase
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

    private function makeUser(string $role, string $deptCode = 'DEPT-CR'): User
    {
        $dept = Department::query()->where('code', $deptCode)->firstOrFail();
        $user = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        DepartmentMembership::create([
            'user_id' => $user->id,
            'department_id' => $dept->id,
            'is_primary' => true,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_bp_001_workflow_has_7_phases_and_34_steps_published(): void
    {
        $bp001 = WorkflowDefinition::query()
            ->where('code', 'BP-001')
            ->with('versions.phases', 'versions.steps')
            ->firstOrFail();

        $this->assertSame('published', $bp001->status);
        $version = $bp001->versions->firstOrFail();
        $this->assertCount(7, $version->phases);
        $this->assertCount(34, $version->steps);
    }

    public function test_client_creation_masks_ids_and_flags_duplicates(): void
    {
        $cro = $this->makeUser('Client Relations Officer', 'DEPT-CR');
        $cad = $this->makeUser('Internal CAD Officer', 'DEPT-CAD');

        $this->actingAs($cro)->post('/lending/clients', [
            'client_type' => 'individual',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'id_type' => 'National ID',
            'id_number' => '1234-5678-9012',
        ])->assertRedirect();

        $first = Client::query()->with('individualBorrower')->firstOrFail();
        $this->assertSame('**********9012', $first->individualBorrower->id_number_masked);
        $this->assertSame('none', $first->duplicate_review_status);

        // Second client with same ID triggers duplicate_review_status = pending_review
        $this->actingAs($cro)->post('/lending/clients', [
            'client_type' => 'individual',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'id_type' => 'National ID',
            'id_number' => '1234-5678-9012',
        ])->assertRedirect();

        $second = Client::query()->latest('id')->firstOrFail();
        $this->assertSame('pending_review', $second->duplicate_review_status);
        $this->assertSame($first->id, $second->duplicate_of_client_id);

        // Authorized CAD officer reviews duplicate
        $this->actingAs($cad)->post("/lending/clients/{$second->id}/review-duplicate", [
            'decision' => 'confirmed_unique',
        ])->assertRedirect();

        $this->assertSame('confirmed_unique', $second->fresh()->duplicate_review_status);
    }

    public function test_full_origination_lifecycle_and_segregation_of_duties(): void
    {
        $cro = $this->makeUser('Client Relations Officer', 'DEPT-CR');
        $cad = $this->makeUser('Internal CAD Officer', 'DEPT-CAD');
        $analyst = $this->makeUser('Credit Analyst', 'DEPT-CAD');
        $compliance = $this->makeUser('Compliance Officer', 'DEPT-COMP');
        $committee = $this->makeUser('Chief Executive Officer', 'DEPT-EXEC');
        $sysAdmin = $this->makeUser('System Administrator', 'DEPT-IT');

        $this->actingAs($cro)->post('/lending/clients', [
            'client_type' => 'corporate',
            'registered_name' => 'Acme Logistics Corp.',
            'registration_number' => 'SEC-2026-8899',
        ])->assertRedirect();

        $client = Client::query()->firstOrFail();

        $this->actingAs($cro)->post('/lending/applications', [
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Working Capital Loan',
            'requested_amount' => '1500000.00',
            'requested_term_months' => 24,
            'loan_purpose' => 'Fleet expansion and working capital.',
        ])->assertRedirect();

        $app = LoanApplication::query()->firstOrFail();
        $this->assertSame('draft', $app->status);
        $this->assertNotNull($app->workflow_instance_id);
        $this->assertSame('PHASE-A', $app->current_phase_code);

        // CRO endorses to CAD
        $this->actingAs($cro)->post("/lending/applications/{$app->id}/endorse")->assertRedirect();
        $this->assertSame('endorsed', $app->fresh()->status);

        // CAD accepts intake
        $this->actingAs($cad)->post("/lending/applications/{$app->id}/cad-intake", [
            'decision' => 'accept',
        ])->assertRedirect();
        $this->assertSame('in_assessment', $app->fresh()->status);

        // System Administrator is blocked from compliance screening & financial assessments (SoD)
        $this->actingAs($sysAdmin)->post("/lending/applications/{$app->id}/compliance-screenings", [
            'screening_type' => 'aml',
            'status' => 'clear',
        ])->assertForbidden();

        $this->actingAs($sysAdmin)->post("/lending/applications/{$app->id}/financial-assessments", [
            'gross_income' => '500000.00',
        ])->assertForbidden();

        // Credit Analyst records financial assessment (pending_configuration when formula ref omitted)
        $this->actingAs($analyst)->post("/lending/applications/{$app->id}/financial-assessments", [
            'gross_income' => '500000.00',
            'operating_expenses' => '250000.00',
            'existing_debt_service' => '50000.00',
            'analyst_findings' => 'Cash flow verified against bank statements.',
        ])->assertRedirect();
        $this->assertSame('pending_configuration', $app->financialAssessments()->firstOrFail()->calculation_config_status);

        // Compliance Officer records AML screening & certifies
        $this->actingAs($compliance)->post("/lending/applications/{$app->id}/compliance-screenings", [
            'screening_type' => 'aml',
            'status' => 'certified',
            'findings' => 'No adverse AML/PEP/sanctions match.',
        ])->assertRedirect();
        $this->assertSame('certified', $app->complianceScreenings()->firstOrFail()->status);

        // CRO cannot decide Credit Committee (unauthorized + SoD)
        $this->actingAs($cro)->post("/lending/applications/{$app->id}/committee-decisions", [
            'decision' => 'approved',
        ])->assertForbidden();

        // The canonical executive approver decides; archived committee roles cannot approve.
        $this->actingAs($committee)->post("/lending/applications/{$app->id}/committee-decisions", [
            'decision' => 'approved',
            'decision_notes' => 'Approved subject to standard documentation.',
        ])->assertRedirect();
        $this->assertSame('approved', $app->fresh()->status);
    }

    public function test_archived_committee_role_cannot_decide_the_lending_approval_gate(): void
    {
        $archivedRoleUser = $this->makeUser('Credit Committee Approver', 'DEPT-EXEC');
        $client = Client::query()->create([
            'client_type' => 'corporate',
            'registered_name' => 'Approval Boundary Corp.',
            'display_name' => 'Approval Boundary Corp.',
            'created_by' => $archivedRoleUser->id,
        ]);
        $app = LoanApplication::query()->create([
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Working Capital',
            'requested_amount' => '100000.00',
            'requested_term_months' => 6,
            'loan_purpose' => 'Synthetic test only',
            'created_by' => $archivedRoleUser->id,
        ]);

        $this->expectException(InvalidArgumentException::class);
        app(CreditAssessmentDomainService::class)->recordCommitteeDecision(
            $app,
            ['decision' => 'approved'],
            $archivedRoleUser,
        );
    }
}
