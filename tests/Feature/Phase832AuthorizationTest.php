<?php

namespace Tests\Feature;

use App\Domain\Collaboration\RecordSync;
use App\Domain\Documents\DocumentAuthorizationService;
use App\Domain\Documents\PrivateDocumentService;
use App\Domain\Lending\DocumentProgressService;
use App\Domain\Pipeline\PipelineTransitionService;
use App\Events\WorkflowSynchronized;
use App\Models\ApplicationChecklistItem;
use App\Models\Client;
use App\Models\CreditApprovalMemo;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\InsuranceRecord;
use App\Models\Lead;
use App\Models\LeadChecklistItem;
use App\Models\LoanApplication;
use App\Models\LoanDocumentation;
use App\Models\RequirementCatalogItem;
use App\Models\User;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\EvidenceFixtures;
use Tests\TestCase;

class Phase832AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([Phase4PermissionSeeder::class, Phase5PermissionSeeder::class, EnterpriseOrgAndRbacSeeder::class, OfficialRolesSeeder::class, PipelineStageSeeder::class]);
    }

    public function test_independent_developer_cannot_persist_credit_approval(): void
    {
        $dev = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $dev->assignRole('Developer');
        $cad = User::factory()->create(['account_status' => 'active']);
        $client = Client::query()->create(['client_code' => 'CL-INDEPENDENT', 'display_name' => 'Synthetic QA', 'client_type' => 'business']);
        $opp = LoanApplication::query()->create(['application_no' => 'APP-INDEPENDENT', 'primary_client_id' => $client->id, 'requested_amount' => 1000, 'loan_purpose' => 'Synthetic QA', 'opportunity_stage' => 'for_approval', 'status' => 'submitted', 'created_by' => $cad->id]);
        $this->actingAs($dev)->post('/lending/applications/'.$opp->id.'/committee-decisions', ['decision' => 'approved']);
        $this->assertDatabaseMissing('credit_committee_reviews', ['loan_application_id' => $opp->id, 'decided_by' => $dev->id, 'decision' => 'approved']);
    }

    public function test_independent_developer_has_no_automatic_financial_permission(): void
    {
        $dev = User::factory()->create(['account_status' => 'active']);
        $dev->assignRole('Developer');
        $this->assertFalse($dev->can('approvals.decide'), 'Developer must not receive approvals.decide from a universal Gate bypass');
    }

    public function test_independent_progress_requires_applicable_required_evidence(): void
    {
        $items = collect([
            new LeadChecklistItem(['pack_group' => 'endorsement', 'requirement_level' => 'required', 'status' => 'received', 'is_provisional' => false, 'document_id' => null]),
            new LeadChecklistItem(['pack_group' => 'endorsement', 'requirement_level' => 'if_applicable', 'status' => 'pending', 'is_provisional' => false]),
        ]);
        $svc = app(DocumentProgressService::class);
        $method = new \ReflectionMethod($svc, 'computeLeadSummaryFromItems');
        $summary = $method->invoke($svc, $items);
        $this->assertSame(1, $summary['overall']['total'], 'Unresolved if_applicable item is not an applicable required item');
        $this->assertSame(0, $summary['overall']['collected'], 'Status received without evidence must not count as valid collected evidence');
    }

    public function test_independent_developer_cannot_access_unrelated_document(): void
    {
        $dev = User::factory()->create(['account_status' => 'active']);
        $dev->assignRole('Developer');
        $doc = new Document(['subject_type' => 'lead', 'subject_id' => 999999]);
        $this->expectException(HttpException::class);
        app(DocumentAuthorizationService::class)->authorizeDocument($dev, $doc);
    }

    private function actor(string $role): User
    {
        $user = User::factory()->create(['account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $user->assignRole($role);

        return $user;
    }

    private function opportunity(string $stage = 'new'): LoanApplication
    {
        $client = Client::query()->create(['client_code' => 'QA-'.uniqid(), 'display_name' => 'Synthetic QA', 'client_type' => 'business']);

        return LoanApplication::query()->create(['primary_client_id' => $client->id, 'requested_amount' => 999999, 'loan_purpose' => 'Synthetic private purpose', 'opportunity_stage' => $stage, 'status' => 'submitted']);
    }

    public function test_developer_administration_and_denied_self_executive_grant_leave_roles_unchanged(): void
    {
        $dev = $this->actor('Developer');
        $this->actingAs($dev)->get('/admin')->assertOk();
        $this->actingAs($dev)->get('/admin/roles')->assertOk();
        $this->actingAs($dev)->withSession(['auth.password_confirmed_at' => time()])
            ->put('/admin/users/'.$dev->id.'/roles', ['roles' => ['Developer', 'Chief Executive Officer']])->assertForbidden();
        $this->assertSame(['Developer'], $dev->fresh()->getRoleNames()->all());
        $this->assertTrue($dev->can('roles.manage'));
        $this->assertFalse($dev->can('approvals.decide'));
    }

    public function test_unrelated_investigator_cannot_manufacture_parent_access_or_receive_candidates(): void
    {
        $ci = $this->actor('Credit Investigator');
        $app = $this->opportunity();
        $this->actingAs($ci)->post('/lending/applications/'.$app->id.'/investigations/schedule', [
            'assigned_investigator_id' => $ci->id, 'scheduled_date' => '2026-12-22', 'start_time' => '09:00', 'end_time' => '10:00', 'visit_type' => 'business', 'location' => 'Synthetic QA',
        ])->assertForbidden();
        $this->assertDatabaseMissing('credit_investigations', ['loan_application_id' => $app->id]);
        $this->actingAs($ci)->get('/workflows/activities')->assertInertia(fn ($page) => $page->where('opportunitiesForScheduling', []));
    }

    public function test_hr_payload_contains_no_financial_or_unrelated_document_fields(): void
    {
        $hr = $this->actor('Human Resources');
        $cad = $this->actor('Credit Assessment Department');
        $app = $this->opportunity('awaiting_insurance');
        EvidenceFixtures::document('loan_application', $app->id, $cad, 'signed_contract');
        $this->actingAs($hr)->get('/opportunities')->assertInertia(fn ($page) => $page
            ->missing('opportunities.data.0.requested_amount')->missing('opportunities.data.0.credit_memos')->missing('opportunities.data.0.documentation'));
        $this->actingAs($hr)->get('/opportunities/'.$app->id)->assertInertia(fn ($page) => $page
            ->missing('opportunity.loan_purpose')->missing('opportunity.requested_amount')->where('documents', [])->where('creditMemos', []));
    }

    public function test_converted_evidence_requires_both_conversion_links_and_matching_category(): void
    {
        $cro = $this->actor('Client Relations Officer');
        $cad = $this->actor('Credit Assessment Department');
        $ci = $this->actor('Credit Investigator');
        $lead = Lead::query()->create(['company_or_name' => 'Synthetic conversion', 'lead_source' => 'referral', 'assigned_cro_id' => $cro->id, 'created_by' => $cro->id]);
        $app = $this->opportunity();
        $app->update(['lead_id' => $lead->id]);
        $lead->update(['converted_opportunity_id' => $app->id]);
        $catalog = RequirementCatalogItem::query()->create(['item_code' => 'QA-C17', 'title' => 'Synthetic CI evidence', 'pack_group' => 'completion', 'default_requirement_level' => 'required', 'cad_review_status' => 'approved', 'is_active' => true]);
        $doc = EvidenceFixtures::document('lead', $lead->id, $cro, 'C17');
        ApplicationChecklistItem::query()->create(['loan_application_id' => $app->id, 'requirement_catalog_item_id' => $catalog->id, 'document_id' => $doc->id, 'requirement_level' => 'required']);
        $original = $doc->versions()->first()->only(['storage_path', 'sha256_hash']);
        $this->actingAs($cad)->get('/workflows/documents/'.$doc->id.'/preview')->assertOk();
        $this->actingAs($cad)->get('/workflows/documents/'.$doc->id.'/download')->assertOk();
        $this->actingAs($ci)->getJson('/workflows/documents/'.$doc->id.'/meta')->assertForbidden();
        $lead->update(['converted_opportunity_id' => null]);
        $this->actingAs($cad)->get('/workflows/documents/'.$doc->id.'/preview')->assertForbidden();
        $this->assertSame($original, $doc->versions()->first()->only(['storage_path', 'sha256_hash']));
    }

    public function test_scan_allowlist_denies_unknown_null_and_all_unscanned_states(): void
    {
        $service = app(PrivateDocumentService::class);
        foreach ([null, 'unknown', 'pending', 'scan_failed', 'quarantined', 'scanner_unavailable'] as $state) {
            $denied = false;
            try {
                $service->assertScanAllowsOperation(new DocumentVersion(['scan_status' => $state]), 'preview');
            } catch (HttpException $e) {
                $denied = $e->getStatusCode() === 403;
            }
            $this->assertTrue($denied, 'Non-clean states must fail closed.');
        }
        $service->assertScanAllowsOperation(new DocumentVersion(['scan_status' => 'clean']), 'preview');
    }

    public function test_readiness_checks_each_prerequisite_and_preserves_stage_on_denial(): void
    {
        $cad = $this->actor('Credit Assessment Department');
        $app = $this->opportunity('contracted');
        $memo = CreditApprovalMemo::query()->create(['loan_application_id' => $app->id, 'status' => 'approved', 'recommended_amount' => 1000, 'proposed_exposure' => 1000, 'prepared_by' => $cad->id]);
        $contract = LoanDocumentation::query()->create(['loan_application_id' => $app->id, 'client_approval_status' => 'client_approved', 'signing_status' => 'signed']);
        $insurance = InsuranceRecord::query()->create(['loan_application_id' => $app->id, 'provider_or_broker' => 'Synthetic QA', 'status' => 'policy_confirmed']);
        $doc = EvidenceFixtures::document('loan_application', $app->id, $cad, 'signed_contract');
        $version = $doc->versions()->first();
        $cases = [[$memo, 'status', 'draft', 'approved'], [$contract, 'client_approval_status', 'pending', 'client_approved'], [$contract, 'signing_status', 'pending', 'signed'], [$insurance, 'status', 'pending', 'policy_confirmed'], [$doc, 'status', 'submitted', 'verified'], [$version, 'scan_status', 'scanner_unavailable', 'clean'], [$version, 'storage_path', 'missing-synthetic-object', $version->storage_path]];
        foreach ($cases as [$record,$field,$missing,$valid]) {
            $record->update([$field => $missing]);
            $denied = false;
            try {
                app(PipelineTransitionService::class)->transitionOpportunity($app->fresh(), 'for_disbursement', $cad);
            } catch (\LogicException) {
                $denied = true;
            }
            $this->assertTrue($denied, $field.' must be independently enforced');
            $this->assertSame('contracted', $app->fresh()->opportunity_stage);
            $record->refresh()->update([$field => $valid]);
        }
        app(PipelineTransitionService::class)->transitionOpportunity($app->fresh(), 'for_disbursement', $cad);
        $this->assertSame('for_disbursement', $app->fresh()->opportunity_stage);
    }

    public function test_conversion_preserves_evidence_and_applicability_and_required_only_metrics(): void
    {
        $cro = $this->actor('Client Relations Officer');
        $cad = $this->actor('Credit Assessment Department');
        $lead = Lead::query()->create(['company_or_name' => 'Synthetic conversion progress', 'lead_source' => 'referral', 'stage' => 'complete', 'assigned_cro_id' => $cro->id, 'created_by' => $cro->id]);
        foreach ([['required', 'endorsement', false, 'verified'], ['optional', 'completion', false, 'received'], ['if_applicable', 'completion', false, 'pending'], ['required', 'industry_proposed', true, 'verified']] as $n => [$level,$group,$draft,$status]) {
            $catalog = RequirementCatalogItem::query()->create(['item_code' => 'QA-P'.$n, 'title' => 'Synthetic requirement', 'pack_group' => $group, 'default_requirement_level' => $level, 'cad_review_status' => $draft ? 'provisional_draft' : 'approved', 'is_active' => true]);
            $item = LeadChecklistItem::query()->create(['lead_id' => $lead->id, 'requirement_catalog_item_id' => $catalog->id, 'item_code' => 'QA-P'.$n, 'title' => 'Synthetic requirement', 'pack_group' => $group, 'requirement_level' => $level, 'is_provisional' => $draft, 'status' => $status]);
            if ($status !== 'pending') {
                EvidenceFixtures::attach($item, $cro);
            }
        }
        $before = app(DocumentProgressService::class)->summarizeLead($lead)['overall'];
        $this->assertSame(1, $before['total']);
        $this->assertSame(1, $before['collected']);
        $this->assertSame(1, $before['verified']);
        $this->assertSame(1, $before['optional_collected']);
        $this->assertSame(1, $before['unresolved_applicability']);
        $original = $lead->checklistItems()->where('item_code', 'QA-P0')->first()->document;
        $version = $original->versions()->first()->only(['id', 'storage_path', 'sha256_hash']);
        $app = app(PipelineTransitionService::class)->convertLeadToOpportunity($lead, $cro);
        $after = app(DocumentProgressService::class)->summarizeOpportunity($app);
        foreach (['total', 'collected', 'verified', 'optional_collected', 'unresolved_applicability'] as $key) {
            $this->assertSame($before[$key], $after[$key]);
        }
        $this->assertSame(1, $app->checklistItems()->where('is_provisional', true)->count());
        $this->actingAs($cad)->get('/workflows/documents/'.$original->id.'/preview')->assertOk();
        $this->assertSame($version, $original->versions()->first()->only(['id', 'storage_path', 'sha256_hash']));
    }

    public function test_nested_upload_rollback_cleans_object_and_post_commit_events_never_escape_rollback(): void
    {
        Storage::fake('local');
        Event::fake([WorkflowSynchronized::class]);
        $cro = $this->actor('Client Relations Officer');
        $lead = Lead::query()->create(['company_or_name' => 'Synthetic rollback', 'lead_source' => 'referral', 'assigned_cro_id' => $cro->id, 'created_by' => $cro->id]);
        DB::beginTransaction();
        $doc = EvidenceFixtures::document('lead', $lead->id, $cro, 'fixture');
        $path = $doc->versions()->first()->storage_path;
        Storage::disk('local')->assertExists($path);
        Event::assertNotDispatched(WorkflowSynchronized::class);
        DB::rollBack();
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseMissing('documents', ['id' => $doc->id]);
        Event::assertNotDispatched(WorkflowSynchronized::class);
        DB::beginTransaction();
        RecordSync::queue($lead, 'synthetic.committed');
        Event::assertNotDispatched(WorkflowSynchronized::class);
        DB::commit();
        Event::assertDispatched(WorkflowSynchronized::class, fn ($event) => $event->eventType === 'synthetic.committed' && array_keys($event->broadcastWith()) === ['instance_uuid', 'event_type', 'stage_code', 'timestamp']);
    }

    public function test_developer_cannot_join_unrelated_private_channels(): void
    {
        $dev = $this->actor('Developer');
        $other = $this->actor('Client Relations Officer');
        $channels = Broadcast::getChannels();
        $this->assertTrue($channels['users.{userId}']($dev, $dev->id));
        $this->assertFalse($channels['users.{userId}']($dev, $other->id));
        $this->assertFalse($channels['departments.{departmentId}']($dev, 999999));
    }

    public function test_lead_creation_cannot_skip_workflow_and_cro_service_cannot_mutate_unassigned_lead(): void
    {
        $cro = $this->actor('Client Relations Officer');
        $other = $this->actor('Client Relations Officer');
        $this->actingAs($cro)->post('/crm/leads', ['company_or_name' => 'Synthetic skipped gate', 'lead_source' => 'referral', 'stage' => 'converted'])->assertSessionHasErrors('stage');
        $this->assertDatabaseMissing('leads', ['company_or_name' => 'Synthetic skipped gate']);
        $lead = Lead::query()->create(['company_or_name' => 'Synthetic unrelated service', 'lead_source' => 'referral', 'stage' => 'new', 'assigned_cro_id' => $other->id]);
        try {
            app(PipelineTransitionService::class)->transitionLead($lead, 'contacted', $cro);
            $this->fail('Unassigned CRO must be denied.');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('assigned', $e->getMessage());
        }
        $this->assertSame('new', $lead->fresh()->stage);
    }
}
