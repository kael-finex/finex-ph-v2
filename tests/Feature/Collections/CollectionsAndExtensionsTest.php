<?php

namespace Tests\Feature\Collections;

use App\Domain\Collections\CollectionService;
use App\Domain\LoanComputation\LoanComputationService;
use App\Domain\LoanServicing\LoanServicingService;
use App\Models\Accounting\AccountingPostingRule;
use App\Models\Client;
use App\Models\LoanApplication;
use App\Models\LoanCalculation;
use App\Models\User;
use Database\Seeders\AccountingEnterpriseSeeder;
use Database\Seeders\CreditAssessmentWorkflowSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class CollectionsAndExtensionsTest extends TestCase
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
            AccountingEnterpriseSeeder::class,
        ]);
        AccountingPostingRule::query()->whereIn('event_code', ['loan_disbursement', 'loan_principal_repayment', 'loan_interest_collection'])->update(['config_status' => 'approved', 'auto_post' => true]);
    }

    public function test_dual_signature_ar_projection_extension_lifecycle_and_bounced_cheque_escalation(): void
    {
        $cro = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $cro->assignRole('Client Relations Officer');
        $finMgr = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $finMgr->assignRole('Finance Manager');
        $colAcc = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $colAcc->assignRole('Collections Accounting Officer');

        $this->actingAs($cro)->post('/lending/clients', ['client_type' => 'corporate', 'registered_name' => 'Col Test Corp'])->assertRedirect();
        $client = Client::query()->firstOrFail();

        $this->actingAs($cro)->post('/lending/applications', [
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Business Loan',
            'requested_amount' => '1000000.00',
            'requested_term_months' => 6,
            'loan_purpose' => 'Operations',
        ])->assertRedirect();
        $app = LoanApplication::query()->firstOrFail();
        $app->update(['status' => 'approved']);

        $calcSvc = app(LoanComputationService::class);
        $res = $calcSvc->computeSchedule('1000000.00', '0.035', 6, 'monthly', '2026-12-01', '2027-02-02');
        $calc = LoanCalculation::query()->create([
            'loan_application_id' => $app->id, 'version_no' => 1, 'principal_amount' => '1000000.00',
            'monthly_interest_rate' => '0.035', 'tenor_months' => 6, 'payment_frequency' => 'monthly',
            'number_of_payments' => 6, 'loan_date' => '2026-12-01', 'first_payment_date' => '2027-02-02',
            'processing_fee' => $res['processing_fee'], 'dst_amount' => $res['dst_amount'],
            'insurance_fee' => $res['insurance_fee'], 'total_deductions' => $res['total_deductions'],
            'net_proceeds' => $res['net_proceeds'], 'total_interest' => $res['total_interest'],
            'total_payable' => $res['total_payable'], 'regular_installment' => $res['regular_installment'],
            'schedule_snapshot' => $res['schedule'],
        ]);

        $servicing = app(LoanServicingService::class);
        $disb = $servicing->prepareDisbursement($app, $calc, 'DISB-COL-1', $cro);
        $account = $servicing->releaseAndBookLoan($servicing->approveDisbursement($disb, $finMgr), $calc, 'FT-COL-1', $finMgr);

        $colSvc = app(CollectionService::class);
        $cheque = $colSvc->registerCheque($account, [
            'cheque_number' => 'CHK-10001',
            'bank_name' => 'BDO',
            'amount' => '180000.00',
            'original_due_date' => '2027-02-02',
        ], $colAcc);

        $projection = $colSvc->createArProjection(2, '2027-02', $colAcc);
        $this->assertCount(1, $projection->items);

        // Two signatures required: preparer cannot countersign own deposit request
        $thrown = false;
        try {
            $colSvc->countersignDepositRequest($projection, $colAcc);
        } catch (LogicException) {
            $thrown = true;
        }
        $this->assertTrue($thrown);

        $countersigned = $colSvc->countersignDepositRequest($projection, $finMgr);
        $this->assertSame('deposit_requested', $countersigned->status);
        $this->assertSame('deposit_requested', $cheque->fresh()->status);

        // Extension E1-E9
        $ext = $colSvc->submitExtensionRequest($account, $cheque, '2027-02-10', $colAcc);
        $this->assertSame('eligible', $ext->eligibility_status);
        $decided = $colSvc->decideExtensionRequest($ext, 'approved', '10000.00', $finMgr);
        $completed = $colSvc->confirmExtensionFeeAndHold($decided, $finMgr);
        $this->assertSame('extended', $completed->cheque->status);

        // Bounced cheque -> Track A, 2nd bounce -> Track B + Legal notice
        $case = $colSvc->recordBouncedCheque($cheque->fresh(), $colAcc, 'DAIF');
        $this->assertSame('track_a', $case->track);
        $case2 = $colSvc->recordBouncedCheque($cheque->fresh(), $colAcc, '2nd bounce');
        $this->assertSame('track_b', $case2->track);
        $this->assertNotNull($case2->second_bounce_legal_notified_at);
    }
}
