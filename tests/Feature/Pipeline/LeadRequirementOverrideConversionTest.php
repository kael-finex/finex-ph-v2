<?php

namespace Tests\Feature\Pipeline;

use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\LeadChecklistItem;
use App\Models\LoanApplication;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadRequirementOverrideConversionTest extends TestCase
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
        $this->seed(PipelineStageSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function incompleteLead(User $cro): Lead
    {
        $lead = Lead::query()->create([
            'company_or_name' => 'Exception Applicant Corp',
            'contact_person' => 'Ana Santos',
            'lead_source' => 'referral',
            'stage' => 'requirements_collected',
            'stage_entered_at' => now(),
            'assigned_cro_id' => $cro->id,
            'first_call_notes' => 'Executive exception test.',
        ]);

        LeadChecklistItem::query()->create([
            'lead_id' => $lead->id,
            'item_code' => 'E-EXCEPTION',
            'title' => 'Pending initial requirement',
            'pack_group' => 'endorsement',
            'requirement_level' => 'required',
            'status' => 'pending',
            'is_superseded' => false,
        ]);

        return $lead;
    }

    public function test_ceo_can_confirm_an_initial_requirement_exception_and_opportunity_is_created_immediately(): void
    {
        $cro = $this->userWithRole('Client Relations Officer');
        $ceo = $this->userWithRole('Chief Executive Officer');
        $lead = $this->incompleteLead($cro);

        $this->actingAs($ceo)->post(route('crm.leads.convert-opportunity', $lead), [
            'allow_incomplete_requirements' => true,
            'requirement_override_reason' => 'Borrower will submit the remaining permit after the urgent credit intake; CEO approved follow-up.',
        ])->assertRedirect();

        $lead->refresh();
        $this->assertSame('converted', $lead->stage);
        $this->assertNotNull($lead->converted_at);
        $this->assertNotNull($lead->converted_opportunity_id);
        $this->assertSame(1, LoanApplication::query()->where('lead_id', $lead->id)->count());
        $this->assertDatabaseHas('record_activities', [
            'activitable_type' => LoanApplication::class,
            'activitable_id' => $lead->converted_opportunity_id,
            'activity_type' => 'workflow',
            'description' => 'Borrower will submit the remaining permit after the urgent credit intake; CEO approved follow-up.',
        ]);

        $audit = AuditLog::query()->where('action', 'crm_lead.converted_to_opportunity')->latest('id')->firstOrFail();
        $this->assertTrue((bool) ($audit->new_values['initial_requirements_override'] ?? false));
        $this->assertSame(1, $audit->new_values['missing_endorsement_requirements']);
    }

    public function test_cro_cannot_use_the_executive_exception_and_normal_conversion_remains_gated(): void
    {
        $cro = $this->userWithRole('Client Relations Officer');
        $lead = $this->incompleteLead($cro);

        $this->actingAs($cro)->post(route('crm.leads.convert-opportunity', $lead), [
            'allow_incomplete_requirements' => true,
            'requirement_override_reason' => 'Attempted exception without executive authority.',
        ])->assertSessionHas('error', 'Only the CEO or COO may approve conversion while required initial requirements remain incomplete.');

        $this->actingAs($cro)->post(route('crm.leads.convert-opportunity', $lead))
            ->assertSessionHas('error', 'Lead must be in the Complete stage before converting to an Opportunity.');

        $this->assertSame('requirements_collected', $lead->fresh()->stage);
        $this->assertDatabaseCount('loan_applications', 0);
    }
}
