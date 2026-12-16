<?php

namespace Tests\Feature\Lending;

use App\Models\ApplicationChecklistItem;
use App\Models\AuditLog;
use App\Models\Industry;
use App\Models\IndustryChecklistTemplate;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\RequirementCatalogItem;
use App\Models\User;
use Database\Seeders\ChecklistCatalogSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\IndustryChecklist75Seeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\EvidenceFixtures;
use Tests\TestCase;

class IndustryChecklist75Test extends TestCase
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
            ChecklistCatalogSeeder::class,
            IndustryChecklist75Seeder::class,
        ]);
    }

    public function test_seeder_imports_all_75_industries_without_duplicating_48_common_requirements(): void
    {
        // Run seeder a second time to verify idempotency
        $this->seed(IndustryChecklist75Seeder::class);

        $this->assertGreaterThanOrEqual(75, Industry::query()->where('code', 'like', 'IND-%')->count());
        $this->assertSame(75, IndustryChecklistTemplate::query()->count());
        $this->assertSame(26, RequirementCatalogItem::query()->where('pack_group', 'endorsement')->count());
        $this->assertSame(22, RequirementCatalogItem::query()->where('pack_group', 'completion')->count());
        $this->assertSame(375, RequirementCatalogItem::query()->where('pack_group', 'industry_proposed')->count());
    }

    public function test_dynamic_preview_returns_exact_requirements_for_5_industries(): void
    {
        $user = User::factory()->create(['account_status' => 'active']);
        $user->assignRole('Client Relations Officer');

        $expected = [
            'CONSTRUCTION' => 'Applicable PCAB license',
            'TRANSPORT / LOGISTICS' => 'Fleet register',
            'TRADING / DISTRIBUTION' => 'Supplier and distributor agreements',
            'MEDICAL SUPPLIES' => 'Applicable FDA establishment authorization',
            'BANKING' => 'Applicable BSP authorization',
        ];

        foreach ($expected as $industryName => $firstProposedTitle) {
            $industry = Industry::query()->where('name', $industryName)->firstOrFail();

            $res = $this->actingAs($user)
                ->getJson(route('api.industries.checklist-preview', $industry));

            $res->assertOk();
            $res->assertJsonPath('counts.endorsement', 26);
            $res->assertJsonPath('counts.completion', 22);
            $res->assertJsonPath('counts.industry_proposed', 5);
            $res->assertJsonPath('counts.total', 53);
            $res->assertJsonPath('groups.industry_proposed.0.title', $firstProposedTitle);
            $res->assertJsonPath('groups.industry_proposed.0.is_provisional', true);
        }
    }

    public function test_lead_creation_succeeds_without_completed_docs_and_generates_checklist(): void
    {
        $cro = User::factory()->create(['account_status' => 'active']);
        $cro->assignRole('Client Relations Officer');

        $construction = Industry::query()->where('name', 'CONSTRUCTION')->firstOrFail();

        $this->actingAs($cro)
            ->post(route('crm.leads.store'), [
                'first_name' => 'Juan',
                'last_name' => 'Dela Cruz',
                'company_or_name' => 'BuildRight Corp',
                'email' => 'juan@buildright.test',
                'phone' => '09171234567',
                'lead_source' => 'referral',
                'industry_id' => $construction->id,
                'business_entity_type' => 'corporation',
                'estimated_amount' => 1500000,
                'loan_purpose' => 'Project Working Capital',
            ])
            ->assertRedirect();

        $lead = Lead::query()->where('company_or_name', 'BuildRight Corp')->firstOrFail();
        $this->assertNotNull($lead->checklist_template_id);
        $this->assertSame(53, $lead->checklistItems()->where('is_superseded', false)->count());
        $this->assertSame(53, $lead->checklistItems()->where('status', 'pending')->count());
    }

    public function test_industry_change_preserves_common_items_and_uploaded_documents_and_supersedes_obsolete_items(): void
    {
        Storage::fake('local');

        $cro = User::factory()->create(['account_status' => 'active']);
        $cro->assignRole('Client Relations Officer');

        $construction = Industry::query()->where('name', 'CONSTRUCTION')->firstOrFail();
        $medical = Industry::query()->where('name', 'MEDICAL SUPPLIES')->firstOrFail();

        $this->actingAs($cro)->post(route('crm.leads.store'), [
            'company_or_name' => 'Apex Builders Inc',
            'lead_source' => 'referral',
            'industry_id' => $construction->id,
        ]);

        $lead = Lead::query()->where('company_or_name', 'Apex Builders Inc')->firstOrFail();
        $commonItem = $lead->checklistItems()->where('item_code', 'E01')->firstOrFail();
        $pcabItem = $lead->checklistItems()->where('title', 'Applicable PCAB license')->firstOrFail();

        // Upload document to both common item and construction-specific item
        $this->actingAs($cro)->post(route('crm.leads.checklist-items.upload', [$lead, $commonItem]), [
            'file' => UploadedFile::fake()->create('loan-app.pdf', 120, 'application/pdf'),
            'remarks' => 'Signed application form',
        ])->assertRedirect();

        $this->actingAs($cro)->post(route('crm.leads.checklist-items.upload', [$lead, $pcabItem]), [
            'file' => UploadedFile::fake()->create('pcab.pdf', 100, 'application/pdf'),
            'remarks' => 'PCAB copy',
        ])->assertRedirect();

        $commonDocId = $commonItem->fresh()->document_id;
        $pcabDocId = $pcabItem->fresh()->document_id;
        $this->assertNotNull($commonDocId);
        $this->assertNotNull($pcabDocId);

        // Change industry from CONSTRUCTION to MEDICAL SUPPLIES
        $this->actingAs($cro)->put(route('crm.leads.update', $lead), [
            'company_or_name' => 'Apex Medical Trading',
            'industry_id' => $medical->id,
        ])->assertRedirect();

        // Common item + uploaded doc preserved
        $commonAfter = $commonItem->fresh();
        $this->assertFalse($commonAfter->is_superseded);
        $this->assertSame('received', $commonAfter->status);
        $this->assertSame($commonDocId, $commonAfter->document_id);

        // Obsolete PCAB item marked superseded, document preserved for audit
        $pcabAfter = $pcabItem->fresh();
        $this->assertTrue($pcabAfter->is_superseded);
        $this->assertSame($pcabDocId, $pcabAfter->document_id);

        // New Medical Supplies items added
        $this->assertSame(53, $lead->checklistItems()->where('is_superseded', false)->count());
        $this->assertTrue(
            $lead->checklistItems()
                ->where('is_superseded', false)
                ->where('title', 'Applicable FDA establishment authorization')
                ->exists()
        );

        $this->assertTrue(
            AuditLog::query()->where('action', 'crm_lead.industry_checklist_changed')->where('resource_id', $lead->id)->exists()
        );
    }

    public function test_role_separation_and_conversion_carryover_to_opportunity(): void
    {
        $cro = User::factory()->create(['account_status' => 'active']);
        $cro->assignRole('Client Relations Officer');

        $cad = User::factory()->create(['account_status' => 'active']);
        $cad->assignRole('Internal CAD Officer');

        $trading = Industry::query()->where('name', 'TRADING / DISTRIBUTION')->firstOrFail();

        $this->actingAs($cro)->post(route('crm.leads.store'), [
            'company_or_name' => 'Metro Trading Corp',
            'lead_source' => 'referral',
            'industry_id' => $trading->id,
            'estimated_amount' => 500000,
        ]);

        $lead = Lead::query()->where('company_or_name', 'Metro Trading Corp')->firstOrFail();
        $item = $lead->checklistItems()->where('item_code', 'E01')->firstOrFail();

        // CRO cannot verify
        $this->actingAs($cro)->post(route('crm.leads.checklist-items.status', [$lead, $item]), [
            'status' => 'verified',
        ])->assertSessionHas('error');
        $this->assertSame('pending', $item->fresh()->status);

        EvidenceFixtures::attach($item, $cro);
        // CAD can verify
        $this->actingAs($cad)->post(route('crm.leads.checklist-items.status', [$lead, $item]), [
            'status' => 'verified',
            'remarks' => 'Verified by CAD',
        ])->assertSessionHas('status');
        $this->assertSame('verified', $item->fresh()->status);

        // Cannot manually drag to converted
        $this->actingAs($cro)->post(route('crm.leads.stage', $lead), [
            'stage' => 'converted',
            'version_lock' => $lead->fresh()->version_lock,
        ])->assertSessionHas('error');
        $this->assertSame('new', $lead->fresh()->stage);

        // Cannot convert before reaching Complete stage
        $this->actingAs($cro)->post(route('crm.leads.convert-opportunity', $lead))->assertSessionHas('error');

        // Collect remaining core mandatory Endorsement Pack items (E02, E03, E26)
        foreach (['E02', 'E03', 'E26'] as $code) {
            $reqItem = $lead->checklistItems()->where('item_code', $code)->firstOrFail();
            EvidenceFixtures::attach($reqItem, $cro);
            $this->actingAs($cro)->post(route('crm.leads.checklist-items.status', [$lead, $reqItem]), [
                'status' => 'received',
            ])->assertSessionHas('status');
        }

        // Advance through official stages to Complete
        foreach (['contacted', 'qualified', 'requirements_collected', 'complete'] as $stage) {
            $this->actingAs($cro)->post(route('crm.leads.stage', $lead), [
                'stage' => $stage,
                'version_lock' => $lead->fresh()->version_lock,
            ])->assertSessionMissing('error');
            $this->assertSame($stage, $lead->fresh()->stage);
        }

        // Convert lead to opportunity (idempotent)
        $this->actingAs($cro)->post(route('crm.leads.convert-opportunity', $lead))->assertRedirect();
        $this->actingAs($cro)->post(route('crm.leads.convert-opportunity', $lead))->assertRedirect();

        $lead->refresh();
        $opportunity = LoanApplication::query()->findOrFail($lead->converted_opportunity_id);

        $this->assertSame($lead->checklist_template_id, $opportunity->checklist_template_id);
        $this->assertSame(53, ApplicationChecklistItem::query()->where('loan_application_id', $opportunity->id)->count());

        $carriedItem = ApplicationChecklistItem::query()
            ->where('loan_application_id', $opportunity->id)
            ->where('requirement_catalog_item_id', $item->requirement_catalog_item_id)
            ->firstOrFail();
        $this->assertSame('verified', $carriedItem->status);
        $this->assertSame('Verified by CAD', $carriedItem->notes);
    }

    public function test_admin_can_create_template_version_and_policy_approver_publishes_without_altering_existing_leads(): void
    {
        $admin = User::factory()->create(['account_status' => 'active']);
        $admin->assignRole('System Administrator');

        $ceo = User::factory()->create(['account_status' => 'active']);
        $ceo->assignRole('Chief Executive Officer');
        $ceo->givePermissionTo('industries.manage');

        $cro = User::factory()->create(['account_status' => 'active']);
        $cro->assignRole('Client Relations Officer');

        $industry = Industry::query()->where('name', 'CONSTRUCTION')->firstOrFail();

        // Create a lead on v1 before v2 is published
        $this->actingAs($cro)->post(route('crm.leads.store'), [
            'company_or_name' => 'Legacy V1 Construction',
            'lead_source' => 'referral',
            'industry_id' => $industry->id,
        ])->assertRedirect();
        $lead = Lead::query()->where('company_or_name', 'Legacy V1 Construction')->firstOrFail();
        $v1TemplateId = $lead->checklist_template_id;

        $this->actingAs($admin)
            ->get(route('settings.lending.industries', ['industry_id' => $industry->id]))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('settings.lending.industries.versions.store', $industry))
            ->assertRedirect();

        $v2 = IndustryChecklistTemplate::query()
            ->where('industry_id', $industry->id)
            ->where('version_no', 2)
            ->firstOrFail();

        $this->assertSame('draft_internal_approval', $v2->status);

        // Technical admin cannot unilaterally approve/publish policy template (403)
        $this->actingAs($admin)
            ->patch(route('settings.lending.templates.status', $v2), [
                'status' => 'approved',
                'is_active' => true,
            ])
            ->assertForbidden();

        // Business approver (with approvals.decide) can publish v2
        $this->actingAs($ceo)
            ->patch(route('settings.lending.templates.status', $v2), [
                'status' => 'approved',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertSame('approved', $v2->fresh()->status);
        $this->assertTrue($v2->fresh()->is_active);

        // Historical lead preserves v1 template
        $this->assertSame($v1TemplateId, $lead->fresh()->checklist_template_id);
        $this->assertNotSame($v2->id, $lead->fresh()->checklist_template_id);
    }

    public function test_na_requires_justification_and_unauthorized_user_cannot_download_checklist_document(): void
    {
        Storage::fake('local');

        $cro = User::factory()->create(['account_status' => 'active']);
        $cro->assignRole('Client Relations Officer');

        $cad = User::factory()->create(['account_status' => 'active']);
        $cad->assignRole('Internal CAD Officer');

        $outsider = User::factory()->create(['account_status' => 'active']);

        $construction = Industry::query()->where('name', 'CONSTRUCTION')->firstOrFail();

        $this->actingAs($cro)->post(route('crm.leads.store'), [
            'company_or_name' => 'IDOR Test Lead',
            'lead_source' => 'referral',
            'industry_id' => $construction->id,
        ])->assertRedirect();

        $lead = Lead::query()->where('company_or_name', 'IDOR Test Lead')->firstOrFail();
        $item = $lead->checklistItems()->where('item_code', 'E01')->firstOrFail();

        // N/A without justification remarks is rejected
        $this->actingAs($cad)->post(route('crm.leads.checklist-items.status', [$lead, $item]), [
            'status' => 'not_applicable',
            'remarks' => '',
        ])->assertSessionHas('error');
        $this->assertSame('pending', $item->fresh()->status);

        // N/A with justification remarks succeeds
        $this->actingAs($cad)->post(route('crm.leads.checklist-items.status', [$lead, $item]), [
            'status' => 'not_applicable',
            'remarks' => 'Sole proprietorship exempt from corporate GIS',
        ])->assertSessionHas('status');
        $this->assertSame('not_applicable', $item->fresh()->status);

        // Upload document then verify outsider cannot download (403)
        $this->actingAs($cro)->post(route('crm.leads.checklist-items.upload', [$lead, $item]), [
            'file' => UploadedFile::fake()->create('secret-id.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $this->actingAs($outsider)
            ->get(route('crm.leads.checklist-items.download', [$lead, $item]))
            ->assertForbidden();
    }
}
