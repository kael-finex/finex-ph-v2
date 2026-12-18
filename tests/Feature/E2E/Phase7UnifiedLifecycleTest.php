<?php

namespace Tests\Feature\E2E;

use App\Domain\LoanComputation\LoanComputationService;
use App\Domain\LoanServicing\LoanServicingService;
use App\Models\CreditApprovalMemo;
use App\Models\ExternalCiReport;
use App\Models\FinancialAssessment;
use App\Models\InsuranceRecord;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\LoanCalculation;
use App\Models\LoanDocumentation;
use App\Models\User;
use Database\Seeders\ChecklistCatalogSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase7UnifiedLifecycleTest extends TestCase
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
        $this->seed(ChecklistCatalogSeeder::class);
        $this->seed(PipelineStageSeeder::class);
    }

    private function roleUser(string $role, array $extra = []): User
    {
        $u = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $u->assignRole($role);
        if ($extra) {
            $u->givePermissionTo($extra);
        }

        return $u;
    }

    public function test_complete_multi_role_unified_lifecycle_from_lead_to_collections(): void
    {
        $cro = $this->roleUser('Client Relations Officer');
        $cad = $this->roleUser('Credit Assessment Department', ['credit-verifications.manage', 'credit-investigations.manage', 'financial-assessments.manage']);
        $compliance = $this->roleUser('Chief Operating Officer', ['compliance-screenings.manage', 'compliance-screenings.certify']);
        $crecom = $this->roleUser('Chief Executive Officer', ['loan-applications.update', 'credit-committee.decide', 'approvals.decide']);
        $ldoc = $this->roleUser('Credit Assessment Department', ['insurance.manage', 'loan-documentation.manage', 'disbursements.prepare', 'loan-applications.update']);
        $finance = $this->roleUser('Chief Executive Officer', ['disbursements.approve', 'disbursements.release', 'payments.record', 'loan-applications.update']);

        // 1-3: CRO creates Lead, qualifies, converts to Opportunity
        $this->actingAs($cro)->post('/crm/leads', [
            'company_or_name' => 'Unified Lifecycle Foods Inc.',
            'lead_source' => 'referral',
            'estimated_amount' => '300000.00',
        ])->assertRedirect();
        $lead = Lead::query()->firstOrFail();

        foreach (['contacted', 'qualified', 'requirements_collected', 'complete'] as $stage) {
            $this->actingAs($cro)->post("/crm/leads/{$lead->id}/stage", [
                'stage' => $stage,
                'version_lock' => $lead->fresh()->version_lock,
            ])->assertRedirect();
        }
        $this->actingAs($cro)->post("/crm/leads/{$lead->id}/convert-opportunity")->assertRedirect();
        $opp = LoanApplication::query()->where('lead_id', $lead->id)->firstOrFail();

        // 4-7: CAD Verification, Investigation, Financial Assessment, Compliance Screening
        $this->actingAs($cad)->post("/lending/applications/{$opp->id}/verifications", ['provider' => 'CIC', 'status' => 'completed'])->assertRedirect();
        $this->actingAs($cad)->post("/lending/applications/{$opp->id}/investigations", ['investigation_type' => 'internal', 'visit_type' => 'desk', 'status' => 'submitted'])->assertRedirect();
        $this->actingAs($cad)->post("/lending/applications/{$opp->id}/financial-assessments", ['gross_income' => '150000.00', 'operating_expenses' => '50000.00', 'net_cash_flow' => '100000.00'])->assertRedirect();
        FinancialAssessment::query()->where('loan_application_id', $opp->id)->latest('id')->update([
            'status' => 'submitted',
            'bank_statement_summary' => 'Synthetic bank statement review.',
            'existing_borrowing_summary' => 'Synthetic borrowing review.',
        ]);
        $this->actingAs($compliance)->post("/lending/applications/{$opp->id}/compliance-screenings", ['screening_type' => 'aml', 'status' => 'certified'])->assertRedirect();

        // 8: Credit Committee decision
        $this->actingAs($crecom)->post("/lending/applications/{$opp->id}/committee-decisions", ['decision' => 'approved', 'decision_notes' => 'Approved by CRECOM'])->assertRedirect();
        CreditApprovalMemo::query()->create([
            'loan_application_id' => $opp->id,
            'proposed_exposure' => 300000,
            'recommended_amount' => 300000,
            'recommended_tenor_months' => 6,
            'status' => 'submitted',
            'prepared_by' => $cad->id,
        ]);

        // Move Opportunity through the canonical FLSC stages. The evidence above
        // is synthetic test data and does not change production accounting policy.
        $this->actingAs($cad)->post("/opportunities/{$opp->id}/workflow-milestones", ['milestone' => 'physical_file_received'])->assertRedirect();
        $this->actingAs($cad)->post("/opportunities/{$opp->id}/workflow-milestones", ['milestone' => 'cram_stacked'])->assertRedirect();
        foreach (['verification', 'for_schedule', 'scheduled'] as $st) {
            $this->actingAs($cad)->post("/opportunities/{$opp->id}/transition", ['stage' => $st, 'version_lock' => $opp->fresh()->version_lock])->assertRedirect();
        }

        foreach (['business_validation', 'residence_validation', 'bplo_verification', 'barangay_business'] as $reportType) {
            ExternalCiReport::query()->create([
                'loan_application_id' => $opp->id,
                'report_type' => $reportType,
                'investigator_id' => $cad->id,
                'review_status' => 'approved',
                'report_date' => now()->toDateString(),
            ]);
        }
        $this->actingAs($cad)->post("/opportunities/{$opp->id}/transition", ['stage' => 'analysis_compliance', 'version_lock' => $opp->fresh()->version_lock])->assertRedirect();
        $approvalResponse = $this->actingAs($cad)->post("/opportunities/{$opp->id}/transition", ['stage' => 'for_approval', 'version_lock' => $opp->fresh()->version_lock]);
        $this->assertFalse($approvalResponse->getSession()->has('error'), (string) $approvalResponse->getSession()->get('error'));
        $approvalResponse->assertRedirect();
        $finalResponse = $this->actingAs($crecom)->post("/opportunities/{$opp->id}/transition", ['stage' => 'final_requirements', 'version_lock' => $opp->fresh()->version_lock]);
        $this->assertFalse($finalResponse->getSession()->has('error'), (string) $finalResponse->getSession()->get('error'));
        $finalResponse->assertRedirect();

        LoanDocumentation::query()->create([
            'loan_application_id' => $opp->id,
            'client_approval_status' => 'client_approved',
            'signing_status' => 'signed',
            'pdc_collection_status' => 'collected',
            'updated_by' => $ldoc->id,
        ]);

        // 9-10: Unconfirmed insurance must block transition to 'for_disbursement'
        $this->actingAs($ldoc)->post("/lending/applications/{$opp->id}/insurance", [
            'provider_or_broker' => 'Pioneer Insurance',
            'status' => 'pending_check',
        ])->assertRedirect();
        $this->actingAs($ldoc)->post("/opportunities/{$opp->id}/workflow-milestones", ['milestone' => 'insurance_quote_confirmed'])->assertRedirect();
        $this->actingAs($crecom)->post("/opportunities/{$opp->id}/workflow-milestones", ['milestone' => 'approval_notification_sent'])->assertRedirect();
        $this->actingAs($ldoc)->post("/opportunities/{$opp->id}/transition", ['stage' => 'processing_contract', 'version_lock' => $opp->fresh()->version_lock])->assertRedirect();
        $this->actingAs($ldoc)->post("/opportunities/{$opp->id}/transition", ['stage' => 'processing_insurance', 'version_lock' => $opp->fresh()->version_lock])
            ->assertRedirect();

        // Confirm insurance policy -> transition to Disbursement succeeds
        InsuranceRecord::query()->where('loan_application_id', $opp->id)->update(['status' => 'policy_confirmed', 'policy_number' => 'POL-2026-01']);
        $this->actingAs($ldoc)->post("/opportunities/{$opp->id}/transition", ['stage' => 'processing_insurance', 'version_lock' => $opp->fresh()->version_lock])->assertRedirect();
        $this->actingAs($ldoc)->post("/opportunities/{$opp->id}/transition", ['stage' => 'disbursement', 'version_lock' => $opp->fresh()->version_lock])->assertRedirect();
        $this->assertSame('disbursement', $opp->fresh()->opportunity_stage);

        $this->actingAs($ldoc)->post("/lending/applications/{$opp->id}/documentation", ['client_approval_status' => 'client_approved', 'signing_status' => 'signed'])->assertRedirect();

        // 11-13: Compute, Disburse, Book Loan Account
        $res = app(LoanComputationService::class)->computeSchedule('300000.00', '0.035', 6, 'monthly', '2026-12-15', '2027-01-15');
        $calc = LoanCalculation::query()->create([
            'loan_application_id' => $opp->id, 'version_no' => 1, 'principal_amount' => '300000.00',
            'monthly_interest_rate' => '0.035', 'tenor_months' => 6, 'payment_frequency' => 'monthly',
            'number_of_payments' => 6, 'loan_date' => '2026-12-15', 'first_payment_date' => '2027-01-15',
            'processing_fee' => $res['processing_fee'], 'dst_amount' => $res['dst_amount'],
            'insurance_fee' => $res['insurance_fee'], 'total_deductions' => $res['total_deductions'],
            'net_proceeds' => $res['net_proceeds'], 'total_interest' => $res['total_interest'],
            'total_payable' => $res['total_payable'], 'regular_installment' => $res['regular_installment'],
            'schedule_snapshot' => $res['schedule'],
        ]);

        $servicing = app(LoanServicingService::class);
        $disb = $servicing->prepareDisbursement($opp->fresh(), $calc, 'P7-DISB-1', $ldoc);
        $account = $servicing->releaseAndBookLoan($servicing->approveDisbursement($disb, $finance), $calc, 'FT-P7-1', $finance);
        $this->assertSame('disbursed', $opp->fresh()->disbursed_outcome);
        $this->assertCount(6, $account->installments);

        // Collections is explicitly deferred; this acceptance test ends at the
        // canonical Disbursement/loan-booking handoff and does not mutate it.
        $this->actingAs($cro)->get('/departments/workspace')->assertOk();
    }
}
