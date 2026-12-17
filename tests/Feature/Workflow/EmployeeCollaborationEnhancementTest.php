<?php

namespace Tests\Feature\Workflow;

use App\Domain\Audit\AuditLogger;
use App\Domain\Collaboration\ChatterService;
use App\Domain\Workflow\TaskService;
use App\Domain\Workflow\WorkflowInstanceService;
use App\Enums\AccountStatus;
use App\Models\Client;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowTask;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WorkflowTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmployeeCollaborationEnhancementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DepartmentSeeder::class, RolePermissionSeeder::class, Phase4PermissionSeeder::class, WorkflowTemplateSeeder::class]);
    }

    public function test_task_role_is_snapshotted_and_wrong_role_assignment_is_rejected(): void
    {
        $creator = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $creator->assignRole('CAD Manager');
        $assignee = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $assignee->assignRole('CAD Manager');
        $wrongRole = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $wrongRole->assignRole('Finance Approver');

        $definition = WorkflowDefinition::query()->where('code', 'WF-DEMO')->firstOrFail();
        $instance = app(WorkflowInstanceService::class)->create($definition, ['title' => 'Employee identity test'], $creator);
        $task = app(TaskService::class)->create($instance, [
            'title' => 'Review synthetic packet',
            'required_role' => 'CAD Manager',
            'assigned_user_id' => $assignee->id,
            'priority' => 'normal',
        ], $creator);

        $this->assertSame('CAD Manager', $task->assignment_role_snapshot);
        $this->assertDatabaseHas('workflow_tasks', ['id' => $task->id, 'required_role' => 'CAD Manager']);

        $this->expectException(LogicException::class);
        app(TaskService::class)->create($instance, [
            'title' => 'Must reject wrong role',
            'required_role' => 'CAD Manager',
            'assigned_user_id' => $wrongRole->id,
            'priority' => 'normal',
        ], $creator);
    }

    public function test_record_details_are_available_only_to_authorized_record_users(): void
    {
        $owner = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $owner->assignRole('CAD Manager');
        $other = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $other->assignRole('CAD Manager');

        $definition = WorkflowDefinition::query()->where('code', 'WF-DEMO')->firstOrFail();
        $instance = app(WorkflowInstanceService::class)->create($definition, [
            'title' => 'Authorized details test',
            'assigned_user_id' => $owner->id,
        ], $owner);
        app(AuditLogger::class)->log('test.marker', 'workflow_instance', $instance->id, null, ['synthetic' => true], $owner);

        $this->actingAs($owner)
            ->getJson(route('workflows.instances.details', $instance))
            ->assertOk()
            ->assertJsonPath('instance.id', $instance->id)
            ->assertJsonStructure(['instance', 'tasks', 'comments']);

        $this->actingAs($other)
            ->getJson(route('workflows.instances.details', $instance))
            ->assertForbidden();
    }

    public function test_delegation_preserves_required_role_and_threaded_comments_stay_on_the_record(): void
    {
        $creator = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $creator->assignRole('CAD Manager');
        $delegate = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $delegate->assignRole('CAD Manager');

        $definition = WorkflowDefinition::query()->where('code', 'WF-DEMO')->firstOrFail();
        $instance = app(WorkflowInstanceService::class)->create($definition, ['title' => 'Delegation and thread test'], $creator);
        $task = app(TaskService::class)->create($instance, [
            'title' => 'Delegate this synthetic task',
            'required_role' => 'CAD Manager',
            'assigned_user_id' => $creator->id,
            'priority' => 'normal',
        ], $creator);

        app(TaskService::class)->delegate($task, $creator, $delegate, 'Coverage while the owner is away');
        $this->assertDatabaseHas('workflow_tasks', [
            'id' => $task->id,
            'assigned_user_id' => $delegate->id,
            'delegated_from_user_id' => $creator->id,
            'delegation_note' => 'Coverage while the owner is away',
        ]);

        $root = app(ChatterService::class)->postComment($instance, $creator, 'Root update');
        $reply = app(ChatterService::class)->postComment($instance, $delegate, 'Reply update', [], $root->id);
        $this->assertSame($root->id, $reply->parent_comment_id);
        $this->assertSame($instance->id, WorkflowTask::query()->findOrFail($task->id)->workflow_instance_id);
    }

    public function test_canonical_lead_and_opportunity_records_open_collaboration_surfaces(): void
    {
        $sales = User::factory()->create(['account_status' => AccountStatus::Active, 'two_factor_confirmed_at' => now()]);
        $sales->assignRole('CAD Manager');
        Permission::findOrCreate('crm.view', 'web');
        $sales->givePermissionTo(['crm.view', 'loan-applications.view']);
        Role::findOrCreate('Credit Assessment Department', 'web');
        $sales->assignRole('Credit Assessment Department');

        $lead = Lead::query()->create([
            'company_or_name' => 'Synthetic Collaboration Lead',
            'stage' => 'new',
            'assigned_cro_id' => $sales->id,
            'priority' => 'normal',
        ]);
        $this->actingAs($sales)
            ->getJson(route('crm.leads.collaboration', $lead))
            ->assertOk()
            ->assertJsonPath('instance.record_type', 'lead')
            ->assertJsonPath('instance.reference_no', $lead->lead_code);

        $client = Client::query()->create([
            'client_type' => 'corporate',
            'display_name' => 'Synthetic Collaboration Client',
            'assigned_cro_id' => $sales->id,
            'created_by' => $sales->id,
        ]);
        $opportunity = LoanApplication::query()->create([
            'primary_client_id' => $client->id,
            'loan_product_name' => 'Synthetic Working Capital',
            'requested_amount' => '100000.00',
            'requested_term_months' => 12,
            'loan_purpose' => 'Synthetic QA only',
            'opportunity_stage' => 'review',
            'status' => 'intake',
            'assigned_cro_id' => $sales->id,
            'created_by' => $sales->id,
        ]);

        $this->actingAs($sales)
            ->getJson(route('opportunities.collaboration', $opportunity))
            ->assertOk()
            ->assertJsonPath('instance.record_type', 'opportunity')
            ->assertJsonPath('instance.reference_no', $opportunity->application_no);

        $this->actingAs($sales)
            ->post(route('crm.leads.collaboration.comments', $lead), ['body' => 'Lead internal update'])
            ->assertRedirect();
        $this->assertDatabaseHas('record_comments', [
            'commentable_type' => Lead::class,
            'commentable_id' => $lead->id,
            'body' => 'Lead internal update',
        ]);
    }
}
