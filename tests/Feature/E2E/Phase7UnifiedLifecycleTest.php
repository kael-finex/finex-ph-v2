<?php

namespace Tests\Feature\E2E;

use App\Domain\Collections\CollectionService;
use App\Domain\LoanComputation\LoanComputationService;
use App\Domain\LoanServicing\LoanServicingService;
use App\Models\InsuranceRecord;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\LoanCalculation;
use App\Models\User;
use Database\Seeders\ChecklistCatalogSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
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
        $cad = $this->roleUser('Internal CAD Officer', ['credit-verifications.manage', 'credit-investigations.manage', 'financial-assessments.manage']);
        $compliance = $this->roleUser('Compliance Officer');
        $crecom = $this->roleUser('Credit Committee Approver', ['loan-applications.update']);
        $ldoc = $this->roleUser('Loan Documentation Officer', ['insurance.manage', 'loan-documentation.manage', 'disbursements.prepare', 'loan-applications.update']);
        $finance = $this->roleUser('Finance Manager', ['disbursements.approve', 'disbursements.release', 'payments.record', 'loan-applications.update']);
        $collector = $this->roleUser('Collections Accounting Officer');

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
        $this->actingAs($compliance)->post("/lending/applications/{$opp->id}/compliance-screenings", ['screening_type' => 'aml', 'status' => 'certified'])->assertRedirect();

        // 8: Credit Committee decision
        $this->actingAs($crecom)->post("/lending/applications/{$opp->id}/committee-decisions", ['decision' => 'approved', 'decision_notes' => 'Approved by CRECOM'])->assertRedirect();

        // Move Opportunity through stages up to awaiting_insurance
        foreach (['scheduled', 'ongoing', 'for_approval', 'contracted', 'awaiting_insurance'] as $st) {
            $this->actingAs($crecom)->post("/opportunities/{$opp->id}/transition", ['stage' => $st, 'version_lock' => $opp->fresh()->version_lock])->assertRedirect();
        }

        // 9-10: Unconfirmed insurance must block transition to 'for_disbursement'
        $this->actingAs($ldoc)->post("/lending/applications/{$opp->id}/insurance", [
            'provider_or_broker' => 'Pioneer Insurance',
            'status' => 'pending_check',
        ])->assertRedirect();
        $this->actingAs($ldoc)->post("/opportunities/{$opp->id}/transition", ['stage' => 'for_disbursement', 'version_lock' => $opp->fresh()->version_lock])
            ->assertSessionHas('error');

        // Confirm insurance policy -> transition to for_disbursement succeeds
        InsuranceRecord::query()->where('loan_application_id', $opp->id)->update(['status' => 'policy_confirmed', 'policy_number' => 'POL-2026-01']);
        $this->actingAs($ldoc)->post("/opportunities/{$opp->id}/transition", ['stage' => 'for_disbursement', 'version_lock' => $opp->fresh()->version_lock])->assertRedirect();
        $this->assertSame('for_disbursement', $opp->fresh()->opportunity_stage);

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

        // 14-17: PDC Register, AR Projection, Extension, Post-Due Bounced Cheque
        $colSvc = app(CollectionService::class);
        $cheque = $colSvc->registerCheque($account, [
            'cheque_number' => 'CHK-P7-01',
            'bank_name' => 'BPI',
            'amount' => $res['regular_installment'],
            'original_due_date' => '2027-01-10',
        ], $collector);

        $proj = $colSvc->createArProjection(10, '2027-01', $collector);
        $colSvc->countersignDepositRequest($proj, $finance);

        $ext = $colSvc->submitExtensionRequest($account, $cheque, '2027-01-25', $collector);
        $colSvc->confirmExtensionFeeAndHold($colSvc->decideExtensionRequest($ext, 'approved', '2500.00', $finance), $finance);
        $this->assertSame('extended', $cheque->fresh()->status);

        $case = $colSvc->recordBouncedCheque($cheque->fresh(), $collector, 'DAIF');
        $this->assertSame('track_a', $case->track);

        // Departmental workspace renders cleanly
        $this->actingAs($cro)->get('/departments/workspace')->assertOk();
    }
}
