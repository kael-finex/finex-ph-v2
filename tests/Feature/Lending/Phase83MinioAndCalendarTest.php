<?php

namespace Tests\Feature\Lending;

use App\Domain\Documents\PrivateDocumentService;
use App\Models\Client;
use App\Models\CreditInvestigation;
use App\Models\DocumentType;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\User;
use Database\Seeders\ChecklistCatalogSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\IndustryChecklist75Seeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase83MinioAndCalendarTest extends TestCase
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
            ChecklistCatalogSeeder::class,
            IndustryChecklist75Seeder::class,
        ]);
    }

    public function test_private_s3_upload_versioning_preview_download_and_unauthorized_rejection(): void
    {
        Storage::fake('s3');
        Config::set('filesystems.default', 's3');
        Config::set('filesystems.disks.s3.bucket', 'finex-documents');

        $cro = User::factory()->create(['account_status' => 'active']);
        $cro->assignRole('Client Relations Officer');

        $outsider = User::factory()->create(['account_status' => 'active']);

        $construction = Industry::query()->where('name', 'CONSTRUCTION')->firstOrFail();

        $this->actingAs($cro)->post(route('crm.leads.store'), [
            'company_or_name' => 'MinIO Storage Corp',
            'lead_source' => 'referral',
            'industry_id' => $construction->id,
        ])->assertRedirect();

        $lead = Lead::query()->where('company_or_name', 'MinIO Storage Corp')->firstOrFail();
        $item = $lead->checklistItems()->where('item_code', 'E01')->firstOrFail();

        // Version 1 upload
        $this->actingAs($cro)->post(route('crm.leads.checklist-items.upload', [$lead, $item]), [
            'file' => UploadedFile::fake()->create('app-v1.pdf', 100, 'application/pdf'),
            'remarks' => 'Initial PDF upload',
        ])->assertRedirect();

        $item->refresh();
        $doc = $item->document;
        $this->assertNotNull($doc);
        $this->assertSame(1, $doc->current_version_no);

        $v1 = $doc->versions()->firstOrFail();
        $this->assertSame('s3', $v1->storage_disk);
        $this->assertSame('finex-documents', $v1->bucket);
        $this->assertStringStartsWith("documents/{$lead->uuid}/E01/{$doc->uuid}/", $v1->storage_path);
        Storage::disk('s3')->assertExists($v1->storage_path);

        // Version 2 replacement upload
        $this->actingAs($cro)->post(route('crm.leads.checklist-items.upload', [$lead, $item]), [
            'file' => UploadedFile::fake()->create('app-v2.pdf', 120, 'application/pdf'),
            'remarks' => 'Updated PDF upload',
        ])->assertRedirect();

        $this->assertSame(2, $doc->fresh()->current_version_no);
        $this->assertSame(2, $doc->versions()->count());

        // Synthetic scanner fixture; actual scanner availability is verified separately.
        $doc->versions()->update(['scan_status' => 'clean']);
        // Authorized preview & download
        $this->actingAs($cro)->get(route('crm.leads.checklist-items.preview', [$lead, $item]))->assertOk();
        $this->actingAs($cro)->get(route('crm.leads.checklist-items.download', [$lead, $item]))->assertOk();

        // Unauthorized outsider blocked
        $this->actingAs($outsider)->get(route('crm.leads.checklist-items.preview', [$lead, $item]))->assertForbidden();
        $this->actingAs($outsider)->get(route('crm.leads.checklist-items.download', [$lead, $item]))->assertForbidden();
    }

    public function test_document_migration_command_dry_run_and_live_checksum_verification(): void
    {
        Storage::fake('local');
        Storage::fake('s3');
        Config::set('filesystems.default', 'local');
        Config::set('filesystems.disks.s3.bucket', 'finex-documents');

        $cro = User::factory()->create(['account_status' => 'active']);
        $cro->assignRole('Client Relations Officer');

        $docType = DocumentType::query()->firstOrCreate(
            ['code' => 'DOC-0006'],
            ['name' => 'File Checklist', 'category' => 'checklist', 'allowed_mimes' => 'application/pdf', 'max_size_kb' => 10240, 'is_active' => true],
        );

        $client = Client::query()->create([
            'client_type' => 'corporate',
            'registered_name' => 'Legacy Local Doc Corp',
            'display_name' => 'Legacy Local Doc Corp',
            'created_by' => $cro->id,
        ]);
        $opp = LoanApplication::query()->create([
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Business Expansion Loan',
            'requested_amount' => '200000.00',
            'requested_term_months' => 12,
            'loan_purpose' => 'Working Capital',
            'opportunity_stage' => 'new',
            'status' => 'intake',
            'created_by' => $cro->id,
        ]);

        $doc = app(PrivateDocumentService::class)->upload(
            UploadedFile::fake()->create('legacy.pdf', 80, 'application/pdf'),
            $docType,
            'loan_application',
            $opp->id,
            null,
            'Legacy Local Document',
            $cro,
        );

        $version = $doc->versions()->firstOrFail();
        $this->assertSame('local', $version->storage_disk);
        $localPath = $version->storage_path;

        // Dry run leaves DB untouched
        $this->artisan('documents:migrate-s3', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame('local', $version->fresh()->storage_disk);

        // Live migration moves to S3, verifies SHA-256, and retains original local file
        $this->artisan('documents:migrate-s3')->assertSuccessful();
        $version->refresh();
        $this->assertSame('s3', $version->storage_disk);
        $this->assertSame('finex-documents', $version->bucket);
        Storage::disk('s3')->assertExists($version->storage_path);
        Storage::disk('local')->assertExists($localPath);
    }

    public function test_investigation_scheduling_overlap_reschedule_cancel_and_calendar_access(): void
    {
        $cad = User::factory()->create(['account_status' => 'active']);
        $cad->assignRole('Credit Assessment Department');

        $ci = User::factory()->create(['account_status' => 'active']);
        $ci->assignRole('Credit Investigator');

        $hr = User::factory()->create(['account_status' => 'active']);
        $hr->assignRole('Human Resources');

        $client = Client::query()->create([
            'client_type' => 'corporate',
            'registered_name' => 'Calendar Test Corp',
            'display_name' => 'Calendar Test Corp',
            'created_by' => $cad->id,
        ]);

        $opp1 = LoanApplication::query()->create([
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Business Expansion Loan',
            'requested_amount' => '300000.00',
            'requested_term_months' => 12,
            'loan_purpose' => 'Expansion',
            'opportunity_stage' => 'new',
            'status' => 'intake',
            'created_by' => $cad->id,
        ]);

        $opp2 = LoanApplication::query()->create([
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Business Expansion Loan',
            'requested_amount' => '400000.00',
            'requested_term_months' => 12,
            'loan_purpose' => 'Equipment',
            'opportunity_stage' => 'new',
            'status' => 'intake',
            'created_by' => $cad->id,
        ]);

        // HR cannot schedule investigation
        $this->actingAs($hr)->post(route('loan-applications.investigations.schedule', $opp1), [
            'assigned_investigator_id' => $ci->id,
            'scheduled_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'visit_type' => 'business',
            'location' => 'Makati City',
        ])->assertForbidden();
        $this->assertDatabaseMissing('credit_investigations', ['loan_application_id' => $opp1->id]);

        // CAD schedules opp1 -> automatically moves opp1 to 'scheduled'
        $this->actingAs($cad)->post(route('loan-applications.investigations.schedule', $opp1), [
            'assigned_investigator_id' => $ci->id,
            'scheduled_date' => '2026-12-20',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'visit_type' => 'business',
            'location' => 'Makati City',
        ])->assertSessionHas('status');

        $this->assertSame('scheduled', $opp1->fresh()->opportunity_stage);
        $inv1 = CreditInvestigation::query()->where('loan_application_id', $opp1->id)->firstOrFail();

        // Overlapping schedule for same investigator rejected
        $this->actingAs($cad)->post(route('loan-applications.investigations.schedule', $opp2), [
            'assigned_investigator_id' => $ci->id,
            'scheduled_date' => '2026-12-20',
            'start_time' => '09:30',
            'end_time' => '10:30',
            'visit_type' => 'residence',
            'location' => 'Taguig City',
        ])->assertSessionHas('error');
        $this->assertSame('new', $opp2->fresh()->opportunity_stage);

        // Reschedule inv1
        $this->actingAs($ci)->post(route('investigations.reschedule', $inv1), [
            'scheduled_date' => '2026-12-21',
            'start_time' => '14:00',
            'end_time' => '15:00',
            'location' => 'Makati City HQ',
        ])->assertSessionHas('status');

        $this->assertSame('rescheduled', $inv1->fresh()->appointment_status);
        $inv2 = CreditInvestigation::query()->where('rescheduled_from_id', $inv1->id)->firstOrFail();
        $this->assertSame('scheduled', $inv2->appointment_status);

        // Calendar page loads for Credit Investigator
        $this->actingAs($ci)->get('/workflows/activities')->assertOk();

        // Cancel inv2 requires reason
        $this->actingAs($ci)->post(route('investigations.cancel', $inv2), [
            'cancellation_reason' => 'Client requested next week',
        ])->assertSessionHas('status');
        $this->assertSame('cancelled', $inv2->fresh()->appointment_status);
    }
}
