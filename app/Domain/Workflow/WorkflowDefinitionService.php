<?php

namespace App\Domain\Workflow;

use App\Domain\Audit\AuditLogger;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowPhase;
use App\Models\WorkflowStage;
use App\Models\WorkflowStep;
use App\Models\WorkflowTransition;
use App\Models\WorkflowVersion;
use Illuminate\Support\Facades\DB;
use LogicException;

class WorkflowDefinitionService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function createDraft(array $data, User $actor): WorkflowDefinition
    {
        return DB::transaction(function () use ($data, $actor): WorkflowDefinition {
            $definition = WorkflowDefinition::query()->create([
                'code' => strtoupper($data['code']),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'domain' => $data['domain'],
                'owning_department_id' => $data['owning_department_id'] ?? null,
                'status' => 'draft',
                'is_template' => false,
                'created_by' => $actor->id,
            ]);

            WorkflowVersion::query()->create([
                'workflow_definition_id' => $definition->id,
                'version_no' => 1,
                'status' => 'draft',
                'is_locked' => false,
            ]);

            $this->auditLogger->log('workflow_definition.created', WorkflowDefinition::class, $definition->id, null, $data, $actor);

            return $definition;
        });
    }

    public function createNewDraftVersion(WorkflowDefinition $definition, User $actor): WorkflowVersion
    {
        return DB::transaction(function () use ($definition, $actor): WorkflowVersion {
            $latest = $definition->versions()->first();
            $nextNo = ($latest?->version_no ?? 0) + 1;

            $newVersion = WorkflowVersion::query()->create([
                'workflow_definition_id' => $definition->id,
                'version_no' => $nextNo,
                'status' => 'draft',
                'is_locked' => false,
            ]);

            if ($latest) {
                $phaseMap = [];
                foreach ($latest->phases as $p) {
                    $np = WorkflowPhase::query()->create([
                        'workflow_version_id' => $newVersion->id,
                        'code' => $p->code, 'name' => $p->name, 'sequence' => $p->sequence,
                        'color' => $p->color, 'description' => $p->description,
                    ]);
                    $phaseMap[$p->id] = $np->id;
                }

                $stageMap = [];
                foreach ($latest->stages as $s) {
                    $ns = WorkflowStage::query()->create([
                        'workflow_version_id' => $newVersion->id,
                        'workflow_phase_id' => $s->workflow_phase_id ? ($phaseMap[$s->workflow_phase_id] ?? null) : null,
                        'code' => $s->code, 'name' => $s->name, 'sequence' => $s->sequence,
                        'color' => $s->color, 'description' => $s->description, 'is_terminal' => $s->is_terminal,
                    ]);
                    $stageMap[$s->id] = $ns->id;
                }

                $stepMap = [];
                foreach ($latest->steps as $st) {
                    $nst = WorkflowStep::query()->create([
                        'workflow_version_id' => $newVersion->id,
                        'workflow_phase_id' => $st->workflow_phase_id ? ($phaseMap[$st->workflow_phase_id] ?? null) : null,
                        'workflow_stage_id' => $st->workflow_stage_id ? ($stageMap[$st->workflow_stage_id] ?? null) : null,
                        'step_code' => $st->step_code, 'title' => $st->title, 'sequence' => $st->sequence,
                        'responsible_role' => $st->responsible_role, 'responsible_department_id' => $st->responsible_department_id,
                        'is_mandatory_gate' => $st->is_mandatory_gate, 'requires_approval' => $st->requires_approval,
                        'required_approval_count' => $st->required_approval_count, 'tat_hours' => $st->tat_hours,
                    ]);
                    $stepMap[$st->id] = $nst->id;
                }

                foreach ($latest->transitions as $tr) {
                    if (isset($stepMap[$tr->from_step_id], $stepMap[$tr->to_step_id])) {
                        WorkflowTransition::query()->create([
                            'workflow_version_id' => $newVersion->id,
                            'from_step_id' => $stepMap[$tr->from_step_id],
                            'to_step_id' => $stepMap[$tr->to_step_id],
                            'code' => $tr->code, 'name' => $tr->name, 'transition_type' => $tr->transition_type,
                            'required_permission' => $tr->required_permission, 'requires_approval' => $tr->requires_approval,
                            'requires_all_mandatory_docs' => $tr->requires_all_mandatory_docs,
                            'requires_all_tasks' => $tr->requires_all_tasks, 'requires_reason' => $tr->requires_reason,
                        ]);
                    }
                }
            }

            $this->auditLogger->log('workflow_version.draft_created', WorkflowVersion::class, $newVersion->id, null, ['version_no' => $nextNo], $actor);

            return $newVersion;
        });
    }

    public function validateForPublish(WorkflowVersion $version): array
    {
        $errors = [];
        $steps = $version->steps()->orderBy('sequence')->get();

        if ($steps->isEmpty()) {
            $errors[] = 'Workflow version must contain at least one step.';
        }

        if ($steps->count() > 1 && $version->transitions()->count() === 0) {
            $errors[] = 'Multi-step workflow must define at least one transition.';
        }

        $firstStep = $steps->first();
        if ($firstStep) {
            $reachable = [$firstStep->id => true];
            $queue = [$firstStep->id];
            $transitions = $version->transitions()->get();

            while (! empty($queue)) {
                $curr = array_shift($queue);
                foreach ($transitions->where('from_step_id', $curr) as $t) {
                    if (! isset($reachable[$t->to_step_id])) {
                        $reachable[$t->to_step_id] = true;
                        $queue[] = $t->to_step_id;
                    }
                }
            }

            foreach ($steps->where('is_mandatory_gate', true) as $gate) {
                if (! isset($reachable[$gate->id])) {
                    $errors[] = "Mandatory gate [{$gate->step_code}] is unreachable from the initial step.";
                }
            }
        }

        return $errors;
    }

    public function publish(WorkflowVersion $version, User $actor): WorkflowVersion
    {
        if ($version->is_locked || $version->status === 'published') {
            throw new LogicException('Published workflow versions are immutable.');
        }

        $errors = $this->validateForPublish($version);
        if (! empty($errors)) {
            throw new LogicException(implode(' ', $errors));
        }

        return DB::transaction(function () use ($version, $actor): WorkflowVersion {
            $version->forceFill([
                'status' => 'published',
                'is_locked' => true,
                'published_at' => now(),
                'published_by' => $actor->id,
            ])->save();

            $version->definition()->update(['status' => 'published']);

            $this->auditLogger->log('workflow_version.published', WorkflowVersion::class, $version->id, null, ['version_no' => $version->version_no], $actor);

            return $version;
        });
    }

    public function retire(WorkflowVersion $version, User $actor): WorkflowVersion
    {
        return DB::transaction(function () use ($version, $actor): WorkflowVersion {
            $version->forceFill(['status' => 'retired', 'is_locked' => true])->save();
            $this->auditLogger->log('workflow_version.retired', WorkflowVersion::class, $version->id, null, null, $actor);

            return $version;
        });
    }
}
