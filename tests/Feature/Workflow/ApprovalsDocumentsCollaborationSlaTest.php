<?php

namespace Tests\Feature\Workflow;

use App\Domain\Collaboration\ActivityService;
use App\Domain\Collaboration\ChatterService;
use App\Domain\Documents\PrivateDocumentService;
use App\Domain\Workflow\ApprovalService;
use App\Domain\Workflow\SlaMonitorService;
use App\Domain\Workflow\WorkflowInstanceService;
use App\Enums\AccountStatus;
use App\Models\DocumentType;
use App\Models\User;
use App\Models\WorkflowDefinition;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class ApprovalsDocumentsCollaborationSlaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DepartmentSeeder::class, RolePermissionSeeder::class, Phase4PermissionSeeder::class, WorkflowTemplateSeeder::class]);
    }

    public function test_self_approval_and_duplicate_approvals_are_rejected(): void
    {
        $requester = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $requester->assignRole('CAD Manager');

        $approver = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $approver->assignRole('Finance Approver');

        $demoDef = WorkflowDefinition::query()->where('code', 'WF-DEMO')->firstOrFail();
        $instance = app(WorkflowInstanceService::class)->create($demoDef, ['title' => 'Approval Test'], $requester);

        $approvalService = app(ApprovalService::class);
        $req = $approvalService->requestApproval($instance, ['approval_type' => 'gate', 'required_count' => 2], $requester);

        try {
            $approvalService->decide($req, $requester, 'approved');
            $this->fail('Self-approval should have thrown LogicException');
        } catch (LogicException $e) {
            $this->assertStringContainsString('Self-approval', $e->getMessage());
        }

        $approvalService->decide($req, $approver, 'approved');

        $this->expectException(LogicException::class);
        $approvalService->decide($req->fresh(), $approver, 'approved');
    }

    public function test_private_document_rejects_executables_and_verifies_integrity_hash(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $user->assignRole('CAD Manager');

        $demoDef = WorkflowDefinition::query()->where('code', 'WF-DEMO')->firstOrFail();
        $instance = app(WorkflowInstanceService::class)->create($demoDef, ['title' => 'Doc Test'], $user);
        $docType = DocumentType::query()->where('code', 'DOC-DEMO-01')->firstOrFail();

        $badFile = UploadedFile::fake()->create('payload.php', 10, 'application/x-php');
        try {
            app(PrivateDocumentService::class)->upload($badFile, $docType, 'workflow_instance', $instance->id, $instance, 'Bad', $user);
            $this->fail('Executable upload should be rejected.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('prohibited', $e->getMessage());
        }

        $goodFile = UploadedFile::fake()->createWithContent('packet.txt', 'Synthetic Finex test document');
        $doc = app(PrivateDocumentService::class)->upload($goodFile, $docType, 'workflow_instance', $instance->id, $instance, 'Valid Packet', $user);

        $this->assertSame('scanner_unavailable', $doc->versions->first()->scan_status);
        $this->assertSame(64, strlen($doc->versions->first()->sha256_hash));

        $doc->versions()->update(['scan_status' => 'clean']); // Synthetic scanner fixture.
        app(PrivateDocumentService::class)->review($doc, $user, 'verified', 'Synthetic check passed');
        $this->assertSame('verified', $doc->fresh()->status);
    }

    public function test_chatter_sanitizes_html_and_sla_pause_resume_and_saved_views(): void
    {
        $user = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $user->assignRole('CAD Manager');

        $demoDef = WorkflowDefinition::query()->where('code', 'WF-DEMO')->firstOrFail();
        $instance = app(WorkflowInstanceService::class)->create($demoDef, ['title' => 'Collab Test'], $user);

        $comment = app(ChatterService::class)->postComment($instance, $user, '<script>alert(1)</script>Checked file', [$user->id]);
        $this->assertSame('alert(1)Checked file', $comment->body);

        $activity = app(ActivityService::class)->schedule($instance, [
            'activity_type' => 'call',
            'summary' => 'Follow up synthetic check',
            'scheduled_date' => now()->toDateString(),
        ], $user);
        $this->assertSame('planned', $activity->status);
        app(ActivityService::class)->complete($activity, $user, 'Done');
        $this->assertSame('done', $activity->fresh()->status);

        $sla = $instance->slaInstances()->firstOrFail();
        app(SlaMonitorService::class)->pause($sla, 'Waiting');
        $this->assertSame('paused', $sla->fresh()->status);
        app(SlaMonitorService::class)->resume($sla->fresh());
        $this->assertSame('on_track', $sla->fresh()->status);

        $this->actingAs($user)->post('/workflows/preferences', [
            'module_key' => 'workflows',
            'default_view' => 'kanban',
            'group_by' => 'phase',
        ])->assertRedirect();
    }
}
