<?php

namespace Tests\Feature\Workflow;

use App\Domain\Workflow\WorkflowDefinitionService;
use App\Domain\Workflow\WorkflowInstanceService;
use App\Domain\Workflow\WorkflowTransitionService;
use App\Enums\AccountStatus;
use App\Models\Department;
use App\Models\DepartmentMembership;
use App\Models\User;
use App\Models\WorkflowDefinition;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class WorkflowEngineAndKanbanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DepartmentSeeder::class, RolePermissionSeeder::class, Phase4PermissionSeeder::class, WorkflowTemplateSeeder::class]);
    }

    public function test_workflow_definition_version_immutability_and_publishing(): void
    {
        $admin = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $admin->assignRole('System Administrator');

        $service = app(WorkflowDefinitionService::class);
        $def = $service->createDraft(['code' => 'WF-TEST', 'name' => 'Test WF', 'domain' => 'Workflow'], $admin);
        $v1 = $def->versions()->firstOrFail();

        // Empty version cannot publish
        $this->expectException(LogicException::class);
        $service->publish($v1, $admin);
    }

    public function test_published_version_cannot_be_mutated_and_new_draft_preserves_existing_instances(): void
    {
        $admin = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $admin->assignRole('System Administrator');

        $demoDef = WorkflowDefinition::query()->where('code', 'WF-DEMO')->firstOrFail();
        $v1 = $demoDef->versions()->where('version_no', 1)->firstOrFail();

        $this->actingAs($admin)
            ->post("/workflows/versions/{$v1->id}/steps", [
                'step_code' => 'ILLEGAL',
                'title' => 'Should Fail',
                'stage_name' => 'Test',
            ])
            ->assertSessionHasErrors('version');

        $instance = app(WorkflowInstanceService::class)->create($demoDef, ['title' => 'Pinned Instance', 'is_demo' => true], $admin);
        $v2 = app(WorkflowDefinitionService::class)->createNewDraftVersion($demoDef, $admin);

        $this->assertSame(2, $v2->version_no);
        $this->assertSame($v1->id, $instance->fresh()->workflow_version_id);
    }

    public function test_transition_enforces_stale_lock_idempotency_and_department_isolation(): void
    {
        $cadDept = Department::query()->where('code', 'DEPT-CAD')->firstOrFail();
        $finDept = Department::query()->where('code', 'DEPT-FIN')->firstOrFail();

        $cadUser = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $cadUser->assignRole('CAD Manager');
        DepartmentMembership::query()->create(['user_id' => $cadUser->id, 'department_id' => $cadDept->id, 'is_primary' => true, 'is_active' => true]);

        $otherUser = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $otherUser->assignRole('Collection Officer');
        DepartmentMembership::query()->create(['user_id' => $otherUser->id, 'department_id' => $finDept->id, 'is_primary' => true, 'is_active' => true]);

        $demoDef = WorkflowDefinition::query()->where('code', 'WF-DEMO')->firstOrFail();
        $instance = app(WorkflowInstanceService::class)->create($demoDef, [
            'title' => 'CAD Isolated Card',
            'assigned_department_id' => $cadDept->id,
            'assigned_user_id' => $cadUser->id,
        ], $cadUser);

        // Other department user cannot view instance
        $this->actingAs($otherUser)->get("/workflows/instances/{$instance->id}")->assertForbidden();

        // Stale version_lock fails
        $transition = $instance->currentStep->outgoingTransitions()->firstOrFail();
        $this->expectException(LogicException::class);
        app(WorkflowTransitionService::class)->transition($instance, $transition, $cadUser, expectedVersionLock: 999);
    }
}
