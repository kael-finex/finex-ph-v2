<?php

namespace Tests\Feature\Auth;

use App\Domain\Pipeline\PipelineTransitionService;
use App\Models\Client;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\User;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OfficialRolesSimplificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            Phase4PermissionSeeder::class,
            Phase5PermissionSeeder::class,
            EnterpriseOrgAndRbacSeeder::class,
            PipelineStageSeeder::class,
            OfficialRolesSeeder::class,
        ]);
    }

    public function test_only_nine_official_roles_are_active_and_obsolete_roles_are_archived(): void
    {
        $activeRoles = Role::query()->where('is_active', true)->orderBy('name')->pluck('name')->all();
        $expected = OfficialRolesSeeder::OFFICIAL_ROLES;
        sort($expected);

        $this->assertSame($expected, $activeRoles);
        $this->assertCount(9, $activeRoles);

        $sysAdmin = Role::findByName('System Administrator', 'web');
        $this->assertFalse((bool) $sysAdmin->is_active);
        $this->assertNotNull($sysAdmin->archived_at);
    }

    public function test_developer_has_technical_admin_access_without_business_approval_powers(): void
    {
        $dev = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $dev->assignRole('Developer');

        $this->actingAs($dev)->get('/admin')->assertOk();
        $this->actingAs($dev)->get('/admin/users')->assertOk();
        $this->actingAs($dev)->get('/admin/roles')->assertOk();
        $this->actingAs($dev)->get('/settings/lending/industries')->assertOk();

        // Obsolete archived role cannot be assigned via UserManagementController
        $target = User::factory()->create(['account_status' => 'active']);
        $this->actingAs($dev)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->put("/admin/users/{$target->id}/roles", [
                'roles' => ['System Administrator'],
            ])->assertSessionHasErrors('roles.0');

        // Official role can be assigned
        $this->actingAs($dev)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->put("/admin/users/{$target->id}/roles", [
                'roles' => ['Client Relations Officer'],
            ])->assertSessionHasNoErrors();
        $this->assertTrue($target->fresh()->hasRole('Client Relations Officer'));
    }

    public function test_user_role_can_view_all_leads_but_can_mutate_only_assigned_leads(): void
    {
        $userA = User::factory()->create(['account_status' => 'active']);
        $userA->assignRole('User');

        $croB = User::factory()->create(['account_status' => 'active']);
        $croB->assignRole('Client Relations Officer');

        $leadOwn = Lead::query()->create([
            'company_or_name' => 'User A Lead Corp',
            'lead_source' => 'referral',
            'stage' => 'new',
            'assigned_cro_id' => $userA->id,
        ]);

        $leadOther = Lead::query()->create([
            'company_or_name' => 'CRO B Lead Corp',
            'lead_source' => 'referral',
            'stage' => 'new',
            'assigned_cro_id' => $croB->id,
        ]);

        $this->actingAs($userA)->get("/crm/leads/{$leadOwn->id}")->assertOk();
        $this->actingAs($userA)->get("/crm/leads/{$leadOther->id}")->assertOk();
        $this->actingAs($userA)
            ->put("/crm/leads/{$leadOther->id}", ['company_or_name' => 'Unauthorized mutation'])
            ->assertForbidden();
    }

    public function test_inertia_unauthorized_lead_mutation_returns_to_workspace_with_flash_error(): void
    {
        $owner = User::factory()->create(['account_status' => 'active']);
        $owner->assignRole('Client Relations Officer');
        $other = User::factory()->create(['account_status' => 'active']);
        $other->assignRole('Client Relations Officer');

        $lead = Lead::query()->create([
            'company_or_name' => 'Assigned Lead Corp',
            'lead_source' => 'referral',
            'stage' => 'new',
            'assigned_cro_id' => $owner->id,
        ]);

        $this->actingAs($other)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'text/html, application/xhtml+xml',
            ])
            ->put("/crm/leads/{$lead->id}", ['company_or_name' => 'Unauthorized mutation'])
            ->assertRedirect()
            ->assertSessionHas('error', 'Only the assigned officer or an authorized supervisor may update this Lead.');

        $this->assertSame('Assigned Lead Corp', $lead->fresh()->company_or_name);
    }

    public function test_opportunity_stage_transitions_enforce_target_docx_roles(): void
    {
        $cad = User::factory()->create(['account_status' => 'active']);
        $cad->assignRole('Credit Assessment Department');

        $ci = User::factory()->create(['account_status' => 'active']);
        $ci->assignRole('Credit Investigator');

        $ceo = User::factory()->create(['account_status' => 'active']);
        $ceo->assignRole('Chief Executive Officer');

        $hr = User::factory()->create(['account_status' => 'active']);
        $hr->assignRole('Human Resources');

        $client = Client::query()->create([
            'client_type' => 'corporate',
            'registered_name' => 'Target Workflow Corp',
            'display_name' => 'Target Workflow Corp',
            'created_by' => $cad->id,
        ]);

        $opp = LoanApplication::query()->create([
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Business Expansion Loan',
            'requested_amount' => '250000.00',
            'requested_term_months' => 12,
            'loan_purpose' => 'Working Capital',
            'opportunity_stage' => 'new',
            'status' => 'intake',
            'created_by' => $cad->id,
        ]);

        $service = app(PipelineTransitionService::class);

        // CI schedules & moves to ongoing -> for_approval
        $service->transitionOpportunity($opp, 'scheduled', $ci);
        $service->transitionOpportunity($opp->fresh(), 'ongoing', $ci);
        $service->transitionOpportunity($opp->fresh(), 'for_approval', $cad);

        // CI cannot approve For Approval -> Contracted
        $this->expectException(LogicException::class);
        $service->transitionOpportunity($opp->fresh(), 'contracted', $ci);
    }

    public function test_hr_and_cad_can_transition_insurance_and_disbursement_stages(): void
    {
        $cad = User::factory()->create(['account_status' => 'active']);
        $cad->assignRole('Credit Assessment Department');

        $ceo = User::factory()->create(['account_status' => 'active']);
        $ceo->assignRole('Chief Executive Officer');

        $hr = User::factory()->create(['account_status' => 'active']);
        $hr->assignRole('Human Resources');

        $client = Client::query()->create([
            'client_type' => 'corporate',
            'registered_name' => 'Insurance Stage Corp',
            'display_name' => 'Insurance Stage Corp',
            'created_by' => $cad->id,
        ]);

        $opp = LoanApplication::query()->create([
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Business Expansion Loan',
            'requested_amount' => '250000.00',
            'requested_term_months' => 12,
            'loan_purpose' => 'Working Capital',
            'opportunity_stage' => 'for_approval',
            'status' => 'for_decision',
            'created_by' => $cad->id,
        ]);

        $service = app(PipelineTransitionService::class);

        // CEO approves For Approval -> Processing Contract (without needing extra committee record if CEO has approvals.decide? Wait: contracted checks CreditCommitteeReview/Memo)
        \App\Models\CreditApprovalMemo::query()->create([
            'loan_application_id' => $opp->id,
            'recommended_amount' => '250000.00',
            'proposed_exposure' => '250000.00',
            'recommended_term_months' => 12,
            'status' => 'approved',
            'prepared_by' => $cad->id,
            'approved_by' => $ceo->id,
        ]);

        $service->transitionOpportunity($opp, 'contracted', $ceo);
        $this->assertSame('contracted', $opp->fresh()->opportunity_stage);

        // CAD moves Processing Contract -> Processing Insurance
        $service->transitionOpportunity($opp->fresh(), 'awaiting_insurance', $cad);
        $this->assertSame('awaiting_insurance', $opp->fresh()->opportunity_stage);

        \App\Models\LoanDocumentation::query()->create([
            'loan_application_id' => $opp->id,
            'client_approval_status' => 'client_approved',
            'signing_status' => 'signed',
            'updated_by' => $cad->id,
        ]);

        \App\Models\InsuranceRecord::query()->create([
            'loan_application_id' => $opp->id,
            'provider_or_broker' => 'Pioneer',
            'status' => 'policy_confirmed',
        ]);

        // HR moves Processing Insurance -> Disbursement
        $service->transitionOpportunity($opp->fresh(), 'for_disbursement', $hr);
        $this->assertSame('for_disbursement', $opp->fresh()->opportunity_stage);
    }
}
