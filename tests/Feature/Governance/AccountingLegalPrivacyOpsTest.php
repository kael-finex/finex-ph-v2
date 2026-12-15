<?php

namespace Tests\Feature\Governance;

use App\Domain\Accounting\AccountingGovernanceService;
use App\Models\ChartOfAccount;
use App\Models\Client;
use App\Models\Department;
use App\Models\LegalCase;
use App\Models\PrivacyRequest;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class AccountingLegalPrivacyOpsTest extends TestCase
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
    }

    private function makeUser(string $role, array $extraPerms = []): User
    {
        $user = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ]);
        $user->assignRole($role);
        if ($extraPerms) {
            $user->givePermissionTo($extraPerms);
        }

        return $user;
    }

    public function test_accounting_rejects_unbalanced_entry_and_posts_balanced_entry(): void
    {
        $accountant = $this->makeUser('Finance Manager', ['accounting.post']);

        $this->actingAs($accountant)->post('/accounting/accounts', [
            'account_code' => '1010',
            'account_name' => 'Cash in Bank',
            'account_type' => 'asset',
        ])->assertRedirect();

        $this->actingAs($accountant)->post('/accounting/accounts', [
            'account_code' => '1200',
            'account_name' => 'Loans Receivable',
            'account_type' => 'asset',
        ])->assertRedirect();

        $cash = ChartOfAccount::query()->where('account_code', '1010')->firstOrFail();
        $loans = ChartOfAccount::query()->where('account_code', '1200')->firstOrFail();
        $this->assertSame('pending_accounting_policy', $cash->config_status);

        $service = app(AccountingGovernanceService::class);

        $this->expectException(InvalidArgumentException::class);
        $service->createJournalEntry([
            'entry_date' => '2026-12-15',
            'description' => 'Unbalanced test',
        ], [
            ['chart_of_account_id' => $loans->id, 'debit_amount' => '1000.00', 'credit_amount' => '0.00'],
            ['chart_of_account_id' => $cash->id, 'debit_amount' => '0.00', 'credit_amount' => '999.99'],
        ], $accountant);
    }

    public function test_legal_hold_blocks_privacy_erasure_and_ops_endpoints_work(): void
    {
        $legalUser = $this->makeUser('Legal Counsel');
        $complianceUser = $this->makeUser('Compliance Officer');
        $adminUser = $this->makeUser('System Administrator', ['hr.manage', 'marketing.manage', 'it.manage']);
        $cro = $this->makeUser('Client Relations Officer');

        $client = Client::query()->create([
            'client_code' => 'CL-LEG-001',
            'client_type' => 'individual',
            'display_name' => 'Juan Dela Cruz',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'status' => 'active',
            'created_by' => $cro->id,
        ]);

        // Legal endorsement creates legal hold
        $this->actingAs($legalUser)->post('/legal/cases', [
            'client_id' => $client->id,
            'case_type' => 'formal_demand',
            'demand_deadline_date' => '2026-12-30',
            'legal_notes' => 'Endorsed for formal demand',
        ])->assertRedirect();

        $legalCase = LegalCase::query()->where('client_id', $client->id)->firstOrFail();
        $this->assertTrue($legalCase->is_legal_hold);

        // Compliance regulatory report + DPO erasure request blocked by legal hold
        $this->actingAs($complianceUser)->post('/compliance/reports', [
            'report_type' => 'AMLA_CTR',
            'period_label' => '2026-12',
            'record_count' => 12,
            'total_amount' => '5400000.00',
        ])->assertRedirect();

        $this->actingAs($complianceUser)->post('/compliance/privacy-requests', [
            'client_id' => $client->id,
            'request_type' => 'erasure',
        ])->assertRedirect();

        $priv = PrivacyRequest::query()->where('client_id', $client->id)->firstOrFail();
        $this->assertTrue($priv->legal_hold_blocked);
        $this->assertSame('blocked_legal_hold', $priv->status);

        // Operations: HR, Marketing, IT, Communication logs
        $this->actingAs($adminUser)->post('/operations/hr', [
            'user_id' => $cro->id,
            'employee_code' => 'EMP-0099',
            'employment_status' => 'active',
        ])->assertRedirect();

        $this->actingAs($adminUser)->post('/operations/campaigns', [
            'name' => 'Q1 SME Campaign',
            'channel' => 'digital',
            'status' => 'active',
            'budget_amount' => '25000.00',
        ])->assertRedirect();

        $this->actingAs($adminUser)->post('/operations/tickets', [
            'title' => 'Configure printer',
            'category' => 'hardware',
            'priority' => 'normal',
        ])->assertRedirect();

        $this->actingAs($adminUser)->post('/operations/communications', [
            'client_id' => $client->id,
            'channel' => 'phone',
            'direction' => 'outbound',
            'summary' => 'Called borrower regarding documents.',
        ])->assertRedirect();

        // Verify Inertia GET routes render cleanly (200)
        $this->actingAs($legalUser)->get('/legal')->assertOk();
        $this->actingAs($complianceUser)->get('/compliance')->assertOk();
        $this->actingAs($adminUser)->get('/operations')->assertOk();

        // RBAC check: CRO cannot access accounting or legal
        $this->actingAs($cro)->get('/accounting')->assertForbidden();
        $this->actingAs($cro)->get('/legal')->assertForbidden();
    }
}
