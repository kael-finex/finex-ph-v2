<?php

namespace Tests\Feature\Workflow;

use App\Domain\Documents\PrivateDocumentService;
use App\Domain\Workflow\ApprovalService;
use App\Domain\Workflow\TaskService;
use App\Domain\Workflow\WorkflowInstanceService;
use App\Domain\Workflow\WorkflowTransitionService;
use App\Enums\AccountStatus;
use App\Events\WorkflowSynchronized;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\DocumentType;
use App\Models\User;
use App\Models\WorkflowDefinition;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndWorkflowDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DepartmentSeeder::class, RolePermissionSeeder::class, Phase4PermissionSeeder::class, WorkflowTemplateSeeder::class]);
    }

    public function test_complete_synthetic_end_to_end_workflow_demonstration(): void
    {
        Storage::fake('local');
        Event::fake([WorkflowSynchronized::class]);

        $cadDept = Department::query()->where('code', 'DEPT-CAD')->firstOrFail();

        $operator = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $operator->assignRole('CAD Manager');
        DepartmentMembership::query()->create(['user_id' => $operator->id, 'department_id' => $cadDept->id, 'is_primary' => true, 'is_active' => true]);

        $approver = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $approver->assignRole('Finance Approver');
        DepartmentMembership::query()->create(['user_id' => $approver->id, 'department_id' => $cadDept->id, 'is_primary' => true, 'is_active' => true]);

        $unauthorized = User::factory()->create(['account_status' => AccountStatus::Active]);

        $demoDef = WorkflowDefinition::query()->where('code', 'WF-DEMO')->firstOrFail();
        $instance = app(WorkflowInstanceService::class)->create($demoDef, [
            'title' => 'Synthetic E2E Demonstration Record',
            'assigned_department_id' => $cadDept->id,
            'assigned_user_id' => $operator->id,
            'is_demo' => true,
        ], $operator);

        // Unauthorized user is denied
        $this->actingAs($unauthorized)->get("/workflows/instances/{$instance->id}")->assertForbidden();

        // Step 1 -> Step 2 blocked until mandatory document verified
        $t1 = $instance->currentStep->outgoingTransitions()->firstOrFail();
        try {
            app(WorkflowTransitionService::class)->transition($instance, $t1, $operator);
            $this->fail('Should block without verified mandatory document.');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('mandatory documents', $e->getMessage());
        }

        // Upload & verify synthetic document
        $docType = DocumentType::query()->where('code', 'DOC-DEMO-01')->firstOrFail();
        $file = UploadedFile::fake()->createWithContent('demo.txt', 'Synthetic demo packet');
        $doc = app(PrivateDocumentService::class)->upload($file, $docType, 'workflow_instance', $instance->id, $instance, 'Demo Packet', $operator);
        $doc->versions()->update(['scan_status' => 'clean']); // Synthetic scanner fixture.
        app(PrivateDocumentService::class)->review($doc, $operator, 'verified');

        // Advance Step 1 -> Step 2
        $instance = app(WorkflowTransitionService::class)->transition($instance, $t1, $operator);
        $this->assertSame('WF-DEMO-S02', $instance->currentStep->step_code);

        // Step 2 -> Step 3 requires task completion
        $task = app(TaskService::class)->create($instance, ['title' => 'Verify Demo Checklist'], $operator);
        $t2 = $instance->currentStep->outgoingTransitions()->firstOrFail();
        app(TaskService::class)->complete($task, $operator);
        $instance = app(WorkflowTransitionService::class)->transition($instance, $t2, $operator);
        $this->assertSame('WF-DEMO-S03', $instance->currentStep->step_code);

        // Step 3 -> Step 4 requires independent approval
        $approvalReq = app(ApprovalService::class)->requestApproval($instance, ['approval_type' => 'demo_gate'], $operator);
        app(ApprovalService::class)->decide($approvalReq, $approver, 'approved', 'Independent sign-off');
        $t3 = $instance->currentStep->outgoingTransitions()->firstOrFail();
        $instance = app(WorkflowTransitionService::class)->transition($instance, $t3, $operator);

        $this->assertSame('WF-DEMO-S04', $instance->currentStep->step_code);
        $this->assertSame('completed', $instance->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'workflow_instance.transitioned', 'resource_id' => (string) $instance->id]);
        Event::assertDispatched(WorkflowSynchronized::class);
    }
}
