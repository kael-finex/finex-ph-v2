<?php

namespace Tests\Feature\Lending;

use App\Models\Client;
use App\Models\CreditApprovalMemo;
use App\Models\ExternalCiReport;
use App\Models\LargeTransactionReport;
use App\Models\LoanApplication;
use App\Models\LoanApplicationKycProfile;
use App\Models\PioneerInsuranceDeclaration;
use App\Models\User;
use Database\Seeders\CreditAssessmentWorkflowSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KycLtrMemoInsuranceTest extends TestCase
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

    public function test_kyc_external_ci_ltr_credit_memo_and_pioneer_insurance_workflows(): void
    {
        $cro = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $cro->assignRole('Client Relations Officer');

        $extCi = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $extCi->assignRole('External CAD Officer');

        $analyst = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $analyst->assignRole('Credit Analyst');

        $officeAdmin = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $officeAdmin->assignRole('Office Admin');

        $this->actingAs($cro)->post('/lending/clients', [
            'client_type' => 'corporate',
            'registered_name' => 'Sample Builders Corp.',
        ])->assertRedirect();

        $client = Client::query()->firstOrFail();

        $this->actingAs($cro)->post('/lending/applications', [
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Business Loan',
            'requested_amount' => '2000000.00',
            'requested_term_months' => 6,
            'loan_purpose' => 'Working Capital',
        ])->assertRedirect();

        $app = LoanApplication::query()->firstOrFail();

        // 4-page KYC
        $this->actingAs($cro)->post("/lending/applications/{$app->id}/kyc", [
            'use_of_proceeds' => ['Working Capital' => true],
            'business_profile' => ['type_of_business' => 'Corporation', 'filipino_owned_pct' => 100],
            'owners_officers' => [['full_name' => 'Test Owner', 'pct_owned' => 60]],
            'aml_background_declarations' => ['q1_pep' => 'N'],
        ])->assertRedirect();
        $this->assertSame(1, LoanApplicationKycProfile::query()->where('loan_application_id', $app->id)->count());

        // External CI
        $this->actingAs($extCi)->post("/lending/applications/{$app->id}/external-ci", [
            'report_type' => 'business_validation',
            'visit_date' => '2026-12-15',
            'recommendation' => 'Premises active and consistent.',
            'review_status' => 'submitted',
        ])->assertRedirect();
        $this->assertSame(1, ExternalCiReport::query()->count());

        // LTR keeps debt_sustainability as explicit Pending
        $this->actingAs($analyst)->post("/lending/applications/{$app->id}/ltr", [
            'source_type' => 'analyst',
            'monthly_metrics' => [['month' => '2026-09', 'revenue_credits' => 18246420]],
        ])->assertRedirect();
        $ltr = LargeTransactionReport::query()->firstOrFail();
        $this->assertSame('Pending', $ltr->debt_sustainability['debt_sustainability_score']);

        // Credit Approval Memo
        $this->actingAs($analyst)->post("/lending/applications/{$app->id}/credit-memo", [
            'existing_exposure' => 0,
            'proposed_exposure' => 2000000,
            'proposed_limit' => 3000000,
            'recommended_action' => 'Approve',
        ])->assertRedirect();
        $memo = CreditApprovalMemo::query()->firstOrFail();
        $this->assertSame('1000000.00', $memo->headroom_after);

        // Pioneer Insurance restricted health declaration
        $this->actingAs($cro)->post("/lending/applications/{$app->id}/pioneer-insurance", [
            'insured_person_name' => 'Test Signatory',
            'loan_amount' => 2000000,
            'loan_term_months' => 6,
        ])->assertForbidden();

        $this->actingAs($officeAdmin)->post("/lending/applications/{$app->id}/pioneer-insurance", [
            'insured_person_name' => 'Test Signatory',
            'loan_amount' => 2000000,
            'loan_term_months' => 6,
            'health_responses' => ['q1_actively_at_work' => 'Yes'],
        ])->assertRedirect();
        $this->assertSame(1, PioneerInsuranceDeclaration::query()->count());
    }
}
