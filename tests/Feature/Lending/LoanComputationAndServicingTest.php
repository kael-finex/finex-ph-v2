<?php

namespace Tests\Feature\Lending;

use App\Domain\LoanComputation\LoanComputationService;
use App\Domain\LoanServicing\LoanServicingService;
use App\Models\Client;
use App\Models\LoanApplication;
use App\Models\LoanCalculation;
use App\Models\User;
use Database\Seeders\CreditAssessmentWorkflowSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\Support\EvidenceFixtures;
use Tests\TestCase;

class LoanComputationAndServicingTest extends TestCase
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

    public function test_lcps_sample_schedule_reconciles_to_the_exact_centavo(): void
    {
        $service = app(LoanComputationService::class);
        $res = $service->computeSchedule(
            principalDecimal: '2000000.00',
            monthlyRateDecimal: '0.035',
            tenorMonths: 6,
            frequency: 'semi_monthly',
            loanDateStr: '2026-11-27',
            firstPaymentDateStr: '2027-01-10',
        );

        $this->assertSame(12, $res['number_of_payments']);
        $this->assertSame('100000.00', $res['processing_fee']);
        $this->assertSame('8630.14', $res['dst_amount']);
        $this->assertSame('11369.86', $res['insurance_fee']);
        $this->assertSame('120000.00', $res['total_deductions']);
        $this->assertSame('1880000.00', $res['net_proceeds']);
        $this->assertSame('487666.67', $res['total_interest']);
        $this->assertSame('2487666.67', $res['total_payable']);
        $this->assertSame('269333.34', $res['schedule'][0]['total_due']);
        $this->assertSame('201666.67', $res['schedule'][1]['total_due']);
        $this->assertSame('201666.63', $res['schedule'][11]['total_due']);
        $this->assertSame('0.00', $res['schedule'][11]['principal_balance']);
    }

    public function test_maker_checker_disbursement_booking_and_idempotent_payment(): void
    {
        $cro = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $cro->assignRole('Client Relations Officer');
        $finMgr = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $finMgr->assignRole('Finance Manager');

        $this->actingAs($cro)->post('/lending/clients', [
            'client_type' => 'corporate',
            'registered_name' => 'Servicing Test Corp.',
        ])->assertRedirect();
        $client = Client::query()->firstOrFail();

        $this->actingAs($cro)->post('/lending/applications', [
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Business Loan',
            'requested_amount' => '2000000.00',
            'requested_term_months' => 6,
            'loan_purpose' => 'Inventory',
        ])->assertRedirect();
        $app = LoanApplication::query()->firstOrFail();
        $app->update(['status' => 'approved']);

        $calcService = app(LoanComputationService::class);
        $res = $calcService->computeSchedule('2000000.00', '0.035', 6, 'semi_monthly', '2026-11-27', '2027-01-10');
        $calc = LoanCalculation::query()->create([
            'loan_application_id' => $app->id,
            'version_no' => 1,
            'principal_amount' => '2000000.00',
            'monthly_interest_rate' => '0.035',
            'tenor_months' => 6,
            'payment_frequency' => 'semi_monthly',
            'number_of_payments' => 12,
            'loan_date' => '2026-11-27',
            'first_payment_date' => '2027-01-10',
            'processing_fee' => $res['processing_fee'],
            'dst_amount' => $res['dst_amount'],
            'insurance_fee' => $res['insurance_fee'],
            'total_deductions' => $res['total_deductions'],
            'net_proceeds' => $res['net_proceeds'],
            'total_interest' => $res['total_interest'],
            'total_payable' => $res['total_payable'],
            'regular_installment' => $res['regular_installment'],
            'schedule_snapshot' => $res['schedule'],
        ]);

        EvidenceFixtures::readiness($app, $cro);
        $servicing = app(LoanServicingService::class);
        $disb = $servicing->prepareDisbursement($app, $calc, 'DISB-KEY-1', $cro);

        // Maker cannot approve own disbursement
        $this->expectException(LogicException::class);
        try {
            $servicing->approveDisbursement($disb, $cro);
        } catch (LogicException $e) {
            // Now Finance Manager approves & books
            $approved = $servicing->approveDisbursement($disb, $finMgr);
            $account = $servicing->releaseAndBookLoan($approved, $calc, 'FT-2026-0001', $finMgr);

            $this->assertSame('active', $account->operational_status);
            $this->assertCount(12, $account->installments);
            $this->assertSame('2487666.67', $account->total_receivable_outstanding);

            // Idempotent payment posting
            $r1 = $servicing->recordPayment($account, '269333.34', '2027-01-10', 'cheque', 'PAY-KEY-1', 'CHK-001', $finMgr);
            $r2 = $servicing->recordPayment($account, '269333.34', '2027-01-10', 'cheque', 'PAY-KEY-1', 'CHK-001', $finMgr);
            $this->assertSame($r1->id, $r2->id);
            $this->assertSame('2218333.33', $account->fresh()->total_receivable_outstanding);
            throw $e;
        }
    }
}
