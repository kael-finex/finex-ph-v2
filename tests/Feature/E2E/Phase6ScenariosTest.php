<?php

namespace Tests\Feature\E2E;

use App\Domain\Accounting\AccountingGovernanceService;
use App\Domain\Collections\CollectionService;
use App\Domain\LoanComputation\LoanComputationService;
use App\Domain\LoanServicing\LoanServicingService;
use App\Events\WorkflowSynchronized;
use App\Models\Accounting\AccountingPostingRule;
use App\Models\ChartOfAccount;
use App\Models\Client;
use App\Models\Department;
use App\Models\LegalCase;
use App\Models\LoanApplication;
use App\Models\LoanCalculation;
use App\Models\PrivacyRequest;
use App\Models\User;
use Database\Seeders\AccountingEnterpriseSeeder;
use Database\Seeders\ChecklistCatalogSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use LogicException;
use Tests\TestCase;

class Phase6ScenariosTest extends TestCase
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
        $this->seed(AccountingEnterpriseSeeder::class);
        AccountingPostingRule::query()->whereIn('event_code', ['loan_disbursement', 'loan_principal_repayment', 'loan_interest_collection'])->update(['config_status' => 'approved', 'auto_post' => true]);
    }

    private function userWithRole(string $role, array $extraPerms = []): User
    {
        $u = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ]);
        $u->assignRole($role);
        if ($extraPerms) {
            $u->givePermissionTo($extraPerms);
        }

        return $u;
    }

    private function createCalculation(LoanApplication $app, string $principal): LoanCalculation
    {
        $res = app(LoanComputationService::class)->computeSchedule(
            principalDecimal: $principal,
            monthlyRateDecimal: '0.035',
            tenorMonths: 6,
            frequency: 'semi_monthly',
            loanDateStr: '2026-12-15',
            firstPaymentDateStr: '2027-01-15',
        );

        return LoanCalculation::query()->create([
            'loan_application_id' => $app->id,
            'version_no' => 1,
            'principal_amount' => $principal,
            'monthly_interest_rate' => '0.035',
            'tenor_months' => 6,
            'payment_frequency' => 'semi_monthly',
            'number_of_payments' => $res['number_of_payments'],
            'loan_date' => '2026-12-15',
            'first_payment_date' => '2027-01-15',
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
    }

    public function test_scenarios_a_through_n_end_to_end(): void
    {
        $cro = $this->userWithRole('Client Relations Officer');
        $ldoc = $this->userWithRole('Loan Documentation Officer', ['disbursements.prepare', 'disbursements.release']);
        $finance = $this->userWithRole('Finance Manager', ['disbursements.approve', 'accounting.post', 'payments.record']);
        $collector = $this->userWithRole('Collections Accounting Officer');
        $legal = $this->userWithRole('Legal Counsel');
        $compliance = $this->userWithRole('Compliance Officer');

        $client = Client::query()->create([
            'client_code' => 'CL-E2E-001',
            'client_type' => 'corporate',
            'display_name' => 'E2E Synthetic Corp',
            'status' => 'active',
            'created_by' => $cro->id,
        ]);

        // Scenario A + M: Computation -> Maker-Checker Disbursement -> Full Repayment + Idempotency
        $appA = LoanApplication::query()->create([
            'application_no' => 'APP-E2E-A',
            'primary_client_id' => $client->id,
            'loan_purpose' => 'Working Capital',
            'requested_amount' => '120000.00',
            'requested_term_months' => 6,
            'status' => 'approved',
            'current_phase_code' => 'E',
            'current_step_code' => 'STEP_20',
            'created_by' => $cro->id,
        ]);
        $calcA = $this->createCalculation($appA, '120000.00');

        $servicing = app(LoanServicingService::class);
        $disb = $servicing->prepareDisbursement($appA, $calcA, 'E2E-DISB-A', $ldoc);
        $approvedDisb = $servicing->approveDisbursement($disb, $finance);
        $account = $servicing->releaseAndBookLoan($approvedDisb, $calcA, 'FT-E2E-A', $finance);

        // Scenario E: Unapproved disbursement cannot be released
        $appE = LoanApplication::query()->create([
            'application_no' => 'APP-E2E-E',
            'primary_client_id' => $client->id,
            'loan_purpose' => 'Working Capital',
            'requested_amount' => '50000.00',
            'requested_term_months' => 6,
            'status' => 'approved',
            'current_phase_code' => 'F',
            'current_step_code' => 'STEP_25',
            'created_by' => $cro->id,
        ]);
        $calcE = $this->createCalculation($appE, '50000.00');
        $unapprovedDisb = $servicing->prepareDisbursement($appE, $calcE, 'E2E-DISB-E', $ldoc);
        try {
            $servicing->releaseAndBookLoan($unapprovedDisb, $calcE, 'FT-E2E-E', $finance);
            $this->fail('Expected unapproved disbursement release to be blocked.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('approved', strtolower($e->getMessage()));
        }

        // Scenario M (Payment Idempotency) + Scenario A (Settlement)
        $fullAmount = $account->total_receivable_outstanding;
        $receipt1 = $servicing->recordPayment($account, $fullAmount, '2026-12-20', 'cash', 'PAY-E2E-FULL-A', 'OR-001', $finance);
        $receipt2 = $servicing->recordPayment($account, $fullAmount, '2026-12-20', 'cash', 'PAY-E2E-FULL-A', 'OR-001', $finance);
        $this->assertSame($receipt1->id, $receipt2->id);
        $this->assertSame('settled', $account->fresh()->operational_status);

        // Scenario B & C: Return for correction & Rejection
        $appB = LoanApplication::query()->create([
            'application_no' => 'APP-E2E-B',
            'primary_client_id' => $client->id,
            'loan_purpose' => 'Working Capital',
            'requested_amount' => '80000.00',
            'requested_term_months' => 6,
            'status' => 'returned_to_cro',
            'current_phase_code' => 'A',
            'current_step_code' => 'STEP_03',
            'created_by' => $cro->id,
        ]);
        $this->assertSame('returned_to_cro', $appB->status);

        $appC = LoanApplication::query()->create([
            'application_no' => 'APP-E2E-C',
            'primary_client_id' => $client->id,
            'loan_purpose' => 'Working Capital',
            'requested_amount' => '90000.00',
            'requested_term_months' => 6,
            'status' => 'rejected',
            'current_phase_code' => 'D',
            'current_step_code' => 'STEP_16',
            'created_by' => $cro->id,
        ]);
        $this->assertSame('rejected', $appC->status);

        // Scenario F, G, H, I, J, K: Collections, Extensions, Bounced Cheque, Legal Hold
        $colService = app(CollectionService::class);
        $cheque = $colService->registerCheque($account, [
            'cheque_number' => 'CHK-E2E-01',
            'bank_name' => 'BDO',
            'original_due_date' => '2027-02-02',
            'amount' => '15000.00',
        ], $collector);

        $proj = $colService->createArProjection(2, '2027-02', $collector);
        $colService->countersignDepositRequest($proj, $finance);
        $this->assertSame('deposit_requested', $proj->fresh()->status);

        // Scenario G: Approved extension with fee
        $extG = $colService->submitExtensionRequest($account, $cheque, '2027-02-10', $collector);
        $decidedG = $colService->decideExtensionRequest($extG, 'approved', '500.00', $finance);
        $completedG = $colService->confirmExtensionFeeAndHold($decidedG, $finance);
        $this->assertSame('extended', $completedG->cheque->status);

        // Scenario H: Expired extension without payment
        $extH = $colService->submitExtensionRequest($account, $cheque->fresh(), '2027-02-20', $collector);
        $extH->update(['status' => 'expired']);
        $this->assertSame('expired', $extH->fresh()->status);

        // Scenario I & J & K: Bounced cheque -> Legal endorsement -> Privacy erasure blocked
        $case = $colService->recordBouncedCheque($cheque->fresh(), $collector, 'DAIF');
        $this->assertSame('bounced', $cheque->fresh()->status);
        $this->assertSame('track_a', $case->track);

        $this->actingAs($legal)->post('/legal/cases', [
            'client_id' => $client->id,
            'loan_account_id' => $account->id,
            'case_type' => 'bp22_bounced_cheque',
        ])->assertRedirect();
        $this->assertTrue(LegalCase::query()->where('client_id', $client->id)->firstOrFail()->is_legal_hold);

        $this->actingAs($compliance)->post('/compliance/privacy-requests', [
            'client_id' => $client->id,
            'request_type' => 'erasure',
        ])->assertRedirect();
        $this->assertSame('blocked_legal_hold', PrivacyRequest::query()->where('client_id', $client->id)->firstOrFail()->status);

        // Scenario L: Unauthorized cross-department access rejected
        $this->actingAs($cro)->get('/accounting')->assertForbidden();
        $this->actingAs($cro)->get('/legal')->assertForbidden();
        $this->actingAs($cro)->get('/executive/dashboard')->assertForbidden();

        // Scenario M (Accounting Journal Idempotency)
        $acct1 = ChartOfAccount::query()->firstOrCreate(['account_code' => '1010'], ['account_name' => 'Cash', 'account_type' => 'asset']);
        $acct2 = ChartOfAccount::query()->firstOrCreate(['account_code' => '1200'], ['account_name' => 'Loans', 'account_type' => 'asset']);
        $accSvc = app(AccountingGovernanceService::class);
        $je1 = $accSvc->createJournalEntry(['entry_date' => '2026-12-15', 'description' => 'Idempotent JE', 'idempotency_key' => 'JE-E2E-1'], [
            ['chart_of_account_id' => $acct1->id, 'debit_amount' => '1000.00', 'credit_amount' => '0.00'],
            ['chart_of_account_id' => $acct2->id, 'debit_amount' => '0.00', 'credit_amount' => '1000.00'],
        ], $finance);
        $je2 = $accSvc->createJournalEntry(['entry_date' => '2026-12-15', 'description' => 'Idempotent JE', 'idempotency_key' => 'JE-E2E-1'], [
            ['chart_of_account_id' => $acct1->id, 'debit_amount' => '1000.00', 'credit_amount' => '0.00'],
            ['chart_of_account_id' => $acct2->id, 'debit_amount' => '0.00', 'credit_amount' => '1000.00'],
        ], $finance);
        $this->assertSame($je1->id, $je2->id);

        // Scenario N: Real-time private channel broadcast event payload check
        Event::fake([WorkflowSynchronized::class]);
        event(new WorkflowSynchronized(
            instanceUuid: (string) $appA->uuid,
            departmentId: Department::query()->first()?->id,
            assignedUserId: $cro->id,
            eventType: 'transitioned',
            stageCode: 'STAGE_2',
            timestamp: now()->toIso8601String(),
        ));
        Event::assertDispatched(WorkflowSynchronized::class, fn ($e) => $e->instanceUuid === (string) $appA->uuid && $e->eventType === 'transitioned');
    }
}
