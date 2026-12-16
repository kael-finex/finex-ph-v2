<?php

namespace Tests\Feature;

use App\Domain\Documents\PrivateDocumentService;
use App\Models\DocumentType;
use App\Models\Lead;
use App\Models\User;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPreviewModalEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            Phase4PermissionSeeder::class,
            Phase5PermissionSeeder::class,
            EnterpriseOrgAndRbacSeeder::class,
            OfficialRolesSeeder::class,
        ]);
    }

    public function test_authorized_versioned_preview_download_meta_and_unauthorized_denial(): void
    {
        Storage::fake('local');
        Config::set('filesystems.default', 'local');
        Config::set('filesystems.allow_unscanned_in_dev', true);

        $userA = User::factory()->create(['account_status' => 'active']);
        $userA->assignRole('User');
        $userB = User::factory()->create(['account_status' => 'active']);
        $userB->assignRole('User');

        $leadA = Lead::query()->create([
            'lead_code' => 'LD-PREV-A',
            'company_or_name' => 'Preview A Corp',
            'lead_source' => 'referral',
            'stage' => 'new',
            'assigned_cro_id' => $userA->id,
            'created_by' => $userA->id,
        ]);

        $docType = DocumentType::query()->firstOrCreate(
            ['code' => 'DOC-0006'],
            ['name' => 'Checklist', 'category' => 'checklist', 'allowed_mimes' => 'application/pdf,text/plain', 'max_size_kb' => 5120, 'is_active' => true],
        );

        $svc = app(PrivateDocumentService::class);
        $doc = $svc->upload(UploadedFile::fake()->create('v1.txt', 2, 'text/plain'), $docType, 'lead', $leadA->id, null, 'Preview Test', $userA);
        $v1 = $doc->versions()->firstOrFail();
        $v1->update(['scan_status' => 'clean']); // Synthetic scanner fixture only.

        $doc = $svc->upload(UploadedFile::fake()->create('v2.txt', 2, 'text/plain'), $docType, 'lead', $leadA->id, null, 'Preview Test', $userA, $doc);
        $v2 = $doc->versions()->orderByDesc('version_no')->firstOrFail();
        $v2->update(['scan_status' => 'clean']); // Synthetic scanner fixture only.

        $this->actingAs($userA)
            ->get("/workflows/documents/{$doc->id}/preview?version_id={$v1->id}")
            ->assertOk();

        $this->actingAs($userA)
            ->get("/workflows/documents/{$doc->id}/download?version_id={$v2->id}")
            ->assertOk();

        $this->actingAs($userA)
            ->getJson("/workflows/documents/{$doc->id}/meta")
            ->assertOk()
            ->assertJsonPath('document.id', $doc->id);

        // Unrelated User B is denied preview, download, and meta
        $this->actingAs($userB)->get("/workflows/documents/{$doc->id}/preview")->assertForbidden();
        $this->actingAs($userB)->get("/workflows/documents/{$doc->id}/download")->assertForbidden();
        $this->actingAs($userB)->getJson("/workflows/documents/{$doc->id}/meta")->assertForbidden();

        // Quarantined version is blocked even for authorized User A
        $v2->update(['scan_status' => 'quarantined']);
        $this->actingAs($userA)->get("/workflows/documents/{$doc->id}/preview?version_id={$v2->id}")->assertForbidden();
    }
}
