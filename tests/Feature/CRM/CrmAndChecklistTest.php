<?php

namespace Tests\Feature\CRM;

use App\Models\Lead;
use App\Models\RequirementCatalogItem;
use App\Models\User;
use Database\Seeders\ChecklistCatalogSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmAndChecklistTest extends TestCase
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
            ChecklistCatalogSeeder::class,
        ]);
    }

    public function test_48_ecv_checklist_items_are_seeded_and_cad_can_review(): void
    {
        $this->assertSame(26, RequirementCatalogItem::query()->where('pack_group', 'endorsement')->count());
        $this->assertSame(14, RequirementCatalogItem::query()->where('pack_group', 'completion')->count());
        $this->assertSame(8, RequirementCatalogItem::query()->where('pack_group', 'cro_ci')->count());

        $cad = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $cad->assignRole('Internal CAD Officer');

        $item = RequirementCatalogItem::query()->where('item_code', 'E01')->firstOrFail();
        $this->actingAs($cad)->post("/lending/checklists/{$item->id}/review", [
            'title' => $item->title,
            'default_requirement_level' => 'required',
            'cad_review_status' => 'agreed',
        ])->assertRedirect();

        $this->assertSame('agreed', $item->fresh()->cad_review_status);
    }

    public function test_cro_can_create_and_convert_lead_to_client(): void
    {
        $cro = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $cro->assignRole('Client Relations Officer');

        $this->actingAs($cro)->post('/crm/leads', [
            'company_or_name' => 'Metro Freight Corp.',
            'contact_person' => 'Maria Santos',
            'lead_source' => 'referral',
            'estimated_amount' => '1200000.00',
        ])->assertRedirect();

        $lead = Lead::query()->firstOrFail();
        $this->assertSame('lead', $lead->stage);

        $this->actingAs($cro)->post("/crm/leads/{$lead->id}/convert")->assertRedirect();
        $this->assertSame('converted', $lead->fresh()->stage);
        $this->assertNotNull($lead->fresh()->converted_client_id);
    }
}
