<?php

namespace App\Http\Controllers\Workflow;

use App\Domain\Workflow\WorkflowDefinitionService;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowPhase;
use App\Models\WorkflowStage;
use App\Models\WorkflowStep;
use App\Models\WorkflowTransition;
use App\Models\WorkflowVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class WorkflowDefinitionController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('workflows.view'), 403);

        $definitions = WorkflowDefinition::query()
            ->with(['owningDepartment:id,name', 'versions' => fn ($q) => $q->withCount('steps')])
            ->orderBy('code')
            ->get();

        return Inertia::render('workflows/definitions/index', [
            'definitions' => $definitions,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, WorkflowDefinitionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('workflows.create'), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:workflow_definitions,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'domain' => ['required', 'string', 'max:80'],
            'owning_department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);

        $def = $service->createDraft($validated, $request->user());

        return redirect()->route('workflows.definitions.show', $def)->with('status', 'Workflow draft created.');
    }

    public function show(Request $request, WorkflowDefinition $definition): Response
    {
        abort_unless($request->user()?->can('workflows.view'), 403);

        $definition->load([
            'owningDepartment:id,name',
            'versions.phases',
            'versions.stages',
            'versions.steps',
            'versions.transitions.fromStep:id,step_code,title',
            'versions.transitions.toStep:id,step_code,title',
            'versions.slaPolicies',
        ]);

        return Inertia::render('workflows/definitions/show', [
            'definition' => $definition,
        ]);
    }

    public function addStep(Request $request, WorkflowVersion $version): RedirectResponse
    {
        abort_unless($request->user()?->can('workflows.update'), 403);
        if ($version->is_locked) {
            return back()->withErrors(['version' => 'Published versions are immutable. Create a new draft version first.']);
        }

        $validated = $request->validate([
            'step_code' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:160'],
            'phase_name' => ['nullable', 'string', 'max:120'],
            'stage_name' => ['required', 'string', 'max:120'],
            'is_mandatory_gate' => ['boolean'],
            'requires_approval' => ['boolean'],
            'tat_hours' => ['nullable', 'integer', 'min:1'],
        ]);

        $seq = $version->steps()->count() + 1;
        $phase = $validated['phase_name']
            ? WorkflowPhase::query()->firstOrCreate(
                ['workflow_version_id' => $version->id, 'code' => 'PH-'.strtoupper(substr(md5($validated['phase_name']), 0, 6))],
                ['name' => $validated['phase_name'], 'sequence' => $version->phases()->count() + 1]
            )
            : null;

        $stage = WorkflowStage::query()->firstOrCreate(
            ['workflow_version_id' => $version->id, 'code' => 'STG-'.strtoupper(substr(md5($validated['stage_name']), 0, 6))],
            ['name' => $validated['stage_name'], 'workflow_phase_id' => $phase?->id, 'sequence' => $version->stages()->count() + 1]
        );

        WorkflowStep::query()->create([
            'workflow_version_id' => $version->id,
            'workflow_phase_id' => $phase?->id,
            'workflow_stage_id' => $stage->id,
            'step_code' => strtoupper($validated['step_code']),
            'title' => $validated['title'],
            'sequence' => $seq,
            'is_mandatory_gate' => (bool) ($validated['is_mandatory_gate'] ?? false),
            'requires_approval' => (bool) ($validated['requires_approval'] ?? false),
            'tat_hours' => $validated['tat_hours'] ?? null,
        ]);

        return back()->with('status', 'Step added to draft version.');
    }

    public function addTransition(Request $request, WorkflowVersion $version): RedirectResponse
    {
        abort_unless($request->user()?->can('workflows.update'), 403);
        if ($version->is_locked) {
            return back()->withErrors(['version' => 'Published versions are immutable.']);
        }

        $validated = $request->validate([
            'from_step_id' => ['required', 'integer', 'exists:workflow_steps,id'],
            'to_step_id' => ['required', 'integer', 'exists:workflow_steps,id', 'different:from_step_id'],
            'code' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:120'],
            'requires_approval' => ['boolean'],
            'requires_all_mandatory_docs' => ['boolean'],
            'requires_all_tasks' => ['boolean'],
        ]);

        WorkflowTransition::query()->create([
            'workflow_version_id' => $version->id,
            ...$validated,
            'required_permission' => 'workflow-instances.transition',
        ]);

        return back()->with('status', 'Transition added.');
    }

    public function publish(Request $request, WorkflowVersion $version, WorkflowDefinitionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('workflows.publish'), 403);

        try {
            $service->publish($version, $request->user());
        } catch (LogicException $e) {
            return back()->withErrors(['publish' => $e->getMessage()]);
        }

        return back()->with('status', "Workflow version v{$version->version_no} published and locked.");
    }

    public function newVersion(Request $request, WorkflowDefinition $definition, WorkflowDefinitionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('workflows.update'), 403);
        $v = $service->createNewDraftVersion($definition, $request->user());

        return back()->with('status', "Created draft version v{$v->version_no}.");
    }

    public function retire(Request $request, WorkflowVersion $version, WorkflowDefinitionService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('workflows.retire'), 403);
        $service->retire($version, $request->user());

        return back()->with('status', "Version v{$version->version_no} retired.");
    }
}
