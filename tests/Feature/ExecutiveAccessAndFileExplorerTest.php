<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\OfficialRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutiveAccessAndFileExplorerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OfficialRolesSeeder::class);
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create([
            'account_status' => 'active',
            'two_factor_confirmed_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_ceo_and_coo_have_org_wide_business_viewing_but_are_blocked_from_tech_admin_and_lead_mutations(): void
    {
        $ceo = $this->makeUser('Chief Executive Officer');
        $coo = $this->makeUser('Chief Operating Officer');
        $cro = $this->makeUser('Client Relations Officer');

        $lead = Lead::query()->create([
            'company_or_name' => 'Executive Visibility Corp',
            'lead_source' => 'referral',
            'stage' => 'new',
            'assigned_cro_id' => $cro->id,
        ]);

        foreach ([$ceo, $coo] as $exec) {
            $this->actingAs($exec)->get('/files')->assertOk();
            $this->actingAs($exec)->get('/crm/leads')->assertOk();
            $this->actingAs($exec)->get("/crm/leads/{$lead->id}")->assertOk();
            $this->actingAs($exec)->get('/opportunities')->assertOk();
            $this->actingAs($exec)->get('/lending/clients')->assertOk();
            $this->actingAs($exec)->get('/lending/dashboard')->assertOk();
            $this->actingAs($exec)->get('/workflows/approvals')->assertOk();
            $this->actingAs($exec)->get('/lending/servicing')->assertOk();
            $this->actingAs($exec)->get('/collections')->assertOk();
            $this->actingAs($exec)->get('/accounting')->assertOk();
            $this->actingAs($exec)->get('/reports')->assertOk();
            $this->actingAs($exec)->get('/admin/audit-logs')->assertOk();

            // Technical administration must remain blocked
            $this->actingAs($exec)->get('/admin/users')->assertForbidden();
            $this->actingAs($exec)->get('/admin/settings')->assertForbidden();
            $this->actingAs($exec)->get('/settings/lending/industries')->assertForbidden();

            // Viewing vs Modification: CEO/COO cannot create/edit Leads or upload documents
            $this->actingAs($exec)->post('/crm/leads', [
                'company_or_name' => 'Blocked Exec Lead',
                'lead_source' => 'referral',
            ])->assertForbidden();

            $this->actingAs($exec)->put("/crm/leads/{$lead->id}", [
                'company_or_name' => 'Mutated Name',
            ])->assertForbidden();
        }
    }

    public function test_all_nine_official_roles_can_open_file_explorer_and_workflows_documents_redirects(): void
    {
        foreach (OfficialRolesSeeder::OFFICIAL_ROLES as $roleName) {
            $user = $this->makeUser($roleName);

            $this->actingAs($user)->get('/files')->assertOk();
            $this->actingAs($user)->get('/workflows/documents')->assertRedirect('/files');
        }
    }

    public function test_file_explorer_enforces_record_level_authorization_and_prevents_search_leakage(): void
    {
        $croA = $this->makeUser('Client Relations Officer');
        $croB = $this->makeUser('Client Relations Officer');
        $ceo = $this->makeUser('Chief Executive Officer');

        $leadA = Lead::query()->create([
            'company_or_name' => 'Alpha Borrower Secret',
            'lead_source' => 'referral',
            'stage' => 'new',
            'assigned_cro_id' => $croA->id,
        ]);

        $docType = DocumentType::query()->create([
            'code' => 'TEST-DOC',
            'name' => 'Test Document',
            'category' => 'General',
            'is_active' => true,
        ]);

        $docA = Document::query()->create([
            'document_type_id' => $docType->id,
            'subject_type' => Lead::class,
            'subject_id' => $leadA->id,
            'title' => 'Confidential Alpha Financial Statement',
            'status' => 'submitted',
            'current_version_no' => 1,
            'uploaded_by' => $croA->id,
        ]);

        DocumentVersion::query()->create([
            'document_id' => $docA->id,
            'version_no' => 1,
            'original_filename' => 'alpha-secret.pdf',
            'safe_filename' => 'alpha-secret-safe.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'private/test/alpha-secret.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'sha256_hash' => hash('sha256', 'alpha'),
            'scan_status' => 'scanner_unavailable',
            'uploaded_by' => $croA->id,
        ]);

        // CRO A and CEO see docA in /files
        $this->actingAs($croA)->get('/files?search=Confidential+Alpha')
            ->assertOk()
            ->assertSee('Confidential Alpha Financial Statement');

        $this->actingAs($ceo)->get('/files?search=Confidential+Alpha')
            ->assertOk()
            ->assertSee('Confidential Alpha Financial Statement');

        // CRO B cannot see docA in /files search, cannot star it, and cannot rename/download it
        $this->actingAs($croB)->get('/files?search=Confidential+Alpha')
            ->assertOk()
            ->assertDontSee('Confidential Alpha Financial Statement');

        $this->actingAs($croB)->post('/files/star', ['document_id' => $docA->id])->assertForbidden();
        $this->actingAs($croB)->patch("/files/{$docA->id}/rename", ['display_name' => 'Hacked'])->assertForbidden();
        $this->actingAs($croB)->get("/workflows/documents/{$docA->id}/download")->assertForbidden();
    }
}
