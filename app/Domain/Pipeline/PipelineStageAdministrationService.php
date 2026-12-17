<?php

namespace App\Domain\Pipeline;

use App\Domain\Audit\AuditLogger;
use App\Events\WorkflowSynchronized;
use App\Models\CreditApprovalMemo;
use App\Models\CreditCommitteeReview;
use App\Models\Department;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PipelineStageAdministrationService
{
    public const RESERVED_KEYS = [
        'new', 'contacted', 'qualified', 'requirements_collected', 'complete', 'converted', 'lost',
        'scheduled', 'ongoing', 'for_approval', 'contracted', 'awaiting_insurance', 'for_disbursement',
    ];

    public const VALID_CARD_FIELDS = [
        'amount', 'industry', 'assigned_cro', 'progress', 'due_at', 'documents_count', 'priority',
    ];

    public const VALID_STAGE_REQUIREMENTS = [
        'industry_id', 'estimated_amount', 'assigned_cro_id', 'email', 'phone', 'required_remarks',
    ];

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function assertDeveloper(User $actor): void
    {
        if (! $actor->hasRole('Developer')) {
            throw new HttpException(403, 'Only the Developer role may modify organizational Kanban configuration.');
        }
    }

    public function recordCountForStage(PipelineStage $stage): int
    {
        return $this->affectedQueryForStage($stage)->count();
    }

    /**
     * @return Builder<Lead>|Builder<LoanApplication>
     */
    public function affectedQueryForStage(PipelineStage $stage): Builder
    {
        if ($stage->pipeline_key === 'opportunities') {
            return LoanApplication::query()->where('opportunity_stage', $stage->stage_key);
        }

        return Lead::query()->where('stage', $stage->stage_key);
    }

    public function generateSafeStageKey(string $pipelineKey, string $label): string
    {
        $trimmed = trim($label);
        if ($trimmed === '') {
            throw ValidationException::withMessages(['label' => 'Stage name cannot be empty or whitespace-only.']);
        }

        $slug = Str::slug($trimmed, '_');
        if ($slug === '' || in_array($slug, self::RESERVED_KEYS, true)) {
            if (preg_match('/^[\p{P}\p{S}\s]+$/u', $trimmed) === 1) {
                throw ValidationException::withMessages(['label' => 'Stage name must contain letters or numbers.']);
            }
            $slug = 'custom_'.substr(sha1(mb_strtolower($trimmed, 'UTF-8')), 0, 8);
        }

        $slug = substr($slug, 0, 40);
        if (PipelineStage::query()->where('pipeline_key', $pipelineKey)->where('stage_key', $slug)->exists()) {
            throw ValidationException::withMessages(['label' => 'A stage with this semantic key already exists in this pipeline.']);
        }

        return $slug;
    }

    public function createStage(array $data, User $actor): PipelineStage
    {
        $this->assertDeveloper($actor);
        $pipelineKey = (string) ($data['pipeline_key'] ?? 'leads_provisional');

        return DB::transaction(function () use ($data, $pipelineKey, $actor): PipelineStage {
            $stageKey = $this->generateSafeStageKey($pipelineKey, (string) $data['label']);
            $maxOrder = (int) PipelineStage::query()->where('pipeline_key', $pipelineKey)->max('sort_order');

            $stage = PipelineStage::query()->create([
                'pipeline_key' => $pipelineKey,
                'stage_key' => $stageKey,
                'label' => trim((string) $data['label']),
                'color' => (string) ($data['color'] ?? '#0D9F80'),
                'sort_order' => (int) ($data['sort_order'] ?? ($maxOrder + 1)),
                'is_active' => true,
                'is_provisional' => true,
                'classification' => 'custom',
                'is_protected' => false,
                'description' => $data['description'] ?? null,
                'required_remarks' => (bool) ($data['required_remarks'] ?? false),
                'turnaround_hours' => $data['turnaround_hours'] ?? null,
                'allowed_transitions' => $this->filterSamePipelineKeys($pipelineKey, $data['allowed_transitions'] ?? []),
                'stage_requirements' => $this->sanitizeStageRequirements($data['stage_requirements'] ?? []),
                'stage_permissions' => $this->sanitizeStagePermissions($data['stage_permissions'] ?? []),
                'stage_automation' => $this->sanitizeStageAutomation($data['stage_automation'] ?? []),
                'card_fields' => $this->sanitizeCardFields($data['card_fields'] ?? []),
                'version_lock' => 1,
            ]);

            $this->auditLogger->log('pipeline_stage.created', PipelineStage::class, $stage->id, null, [
                'pipeline_key' => $stage->pipeline_key,
                'stage_key' => $stage->stage_key,
                'label' => $stage->label,
            ], $actor);

            $this->broadcastPipelineChange($pipelineKey, 'pipeline_stage.created', $stage->stage_key);

            return $stage->fresh();
        });
    }

    public function updateStage(PipelineStage $stage, array $data, User $actor): PipelineStage
    {
        $this->assertDeveloper($actor);

        if (array_key_exists('is_active', $data) || array_key_exists('archived_at', $data) || array_key_exists('stage_key', $data) || array_key_exists('pipeline_key', $data)) {
            throw new HttpException(422, 'Lifecycle state, pipeline, and stage key cannot be modified via generic stage configuration; use dedicated archive or restore actions.');
        }

        return DB::transaction(function () use ($stage, $data, $actor): PipelineStage {
            /** @var PipelineStage $locked */
            $locked = PipelineStage::query()->whereKey($stage->id)->lockForUpdate()->firstOrFail();

            if (isset($data['expected_version_lock']) && (int) $locked->version_lock !== (int) $data['expected_version_lock']) {
                throw new HttpException(409, 'Stage configuration was modified by another session. Refresh and retry.');
            }

            if ($locked->is_protected && isset($data['label']) && trim((string) $data['label']) !== $locked->label) {
                throw new HttpException(422, 'Protected official stages retain their official label.');
            }

            $before = $locked->only(['label', 'color', 'sort_order', 'description', 'required_remarks', 'turnaround_hours', 'allowed_transitions']);

            $locked->update([
                'label' => $locked->is_protected ? $locked->label : trim((string) ($data['label'] ?? $locked->label)),
                'color' => (string) ($data['color'] ?? $locked->color),
                'sort_order' => (int) ($data['sort_order'] ?? $locked->sort_order),
                'description' => array_key_exists('description', $data) ? $data['description'] : $locked->description,
                'required_remarks' => array_key_exists('required_remarks', $data) ? (bool) $data['required_remarks'] : $locked->required_remarks,
                'turnaround_hours' => array_key_exists('turnaround_hours', $data) ? $data['turnaround_hours'] : $locked->turnaround_hours,
                'allowed_transitions' => array_key_exists('allowed_transitions', $data)
                    ? $this->filterSamePipelineKeys($locked->pipeline_key, $data['allowed_transitions'] ?? [])
                    : $locked->allowed_transitions,
                'stage_requirements' => array_key_exists('stage_requirements', $data)
                    ? $this->sanitizeStageRequirements($data['stage_requirements'] ?? [])
                    : $locked->stage_requirements,
                'stage_permissions' => array_key_exists('stage_permissions', $data)
                    ? $this->sanitizeStagePermissions($data['stage_permissions'] ?? [])
                    : $locked->stage_permissions,
                'stage_automation' => array_key_exists('stage_automation', $data)
                    ? $this->sanitizeStageAutomation($data['stage_automation'] ?? [])
                    : $locked->stage_automation,
                'card_fields' => array_key_exists('card_fields', $data)
                    ? $this->sanitizeCardFields($data['card_fields'] ?? [])
                    : $locked->card_fields,
                'version_lock' => (int) $locked->version_lock + 1,
            ]);

            $this->auditLogger->log('pipeline_stage.updated', PipelineStage::class, $locked->id, $before, $locked->only(array_keys($before)), $actor);
            $this->broadcastPipelineChange($locked->pipeline_key, 'pipeline_stage.updated', $locked->stage_key);

            return $locked->fresh();
        });
    }

    /**
     * @param  array<int, int>  $orderedIds
     */
    public function reorderStages(string $pipelineKey, array $orderedIds, User $actor, ?int $expectedConfigVersion = null): void
    {
        $this->assertDeveloper($actor);

        DB::transaction(function () use ($pipelineKey, $orderedIds, $actor, $expectedConfigVersion): void {
            $stages = PipelineStage::query()
                ->where('pipeline_key', $pipelineKey)
                ->where('is_active', true)
                ->whereNull('archived_at')
                ->orderBy('sort_order')
                ->lockForUpdate()
                ->get();

            $activeIds = $stages->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $submittedIds = collect($orderedIds)->map(fn ($id) => (int) $id)->unique()->sort()->values()->all();

            if ($activeIds !== $submittedIds || count($orderedIds) !== count($activeIds)) {
                throw new HttpException(422, 'Reorder payload must include every active stage in this pipeline exactly once.');
            }

            $currentVersionSum = (int) $stages->sum('version_lock');
            if ($expectedConfigVersion !== null && $expectedConfigVersion !== $currentVersionSum) {
                throw new HttpException(409, 'Pipeline order was modified by another session. Refresh and retry.');
            }

            $byId = $stages->keyBy('id');
            foreach (array_values($orderedIds) as $index => $stageId) {
                /** @var PipelineStage $s */
                $s = $byId->get((int) $stageId);
                $s->update([
                    'sort_order' => $index + 1,
                    'version_lock' => (int) $s->version_lock + 1,
                ]);
            }

            $this->auditLogger->log('pipeline_stage.reordered', PipelineStage::class, (int) $orderedIds[0], null, [
                'pipeline_key' => $pipelineKey,
                'ordered_ids' => array_values(array_map('intval', $orderedIds)),
            ], $actor);

            $this->broadcastPipelineChange($pipelineKey, 'pipeline_stage.reordered', 'order');
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function previewMigration(PipelineStage $sourceStage, PipelineStage $destinationStage): array
    {
        if ($sourceStage->is_protected || $sourceStage->stage_key === 'lost') {
            throw new HttpException(422, 'Protected official stages cannot be archived or migrated.');
        }

        if ($sourceStage->id === $destinationStage->id) {
            throw new HttpException(422, 'Destination stage must differ from the source stage.');
        }

        if ($sourceStage->pipeline_key !== $destinationStage->pipeline_key) {
            throw new HttpException(422, 'Cross-pipeline stage migration is prohibited.');
        }

        if (! $destinationStage->is_active || $destinationStage->archived_at !== null) {
            throw new HttpException(422, 'Destination stage must be active and not archived.');
        }

        $records = $this->affectedQueryForStage($sourceStage)->get();
        $affectedCount = $records->count();
        $blockedCount = 0;
        $blockerReasons = [];

        $transitionAllowed = ! is_array($sourceStage->allowed_transitions)
            || $sourceStage->allowed_transitions === []
            || in_array($destinationStage->stage_key, $sourceStage->allowed_transitions, true);

        if (! $transitionAllowed && $affectedCount > 0) {
            $blockedCount = $affectedCount;
            $blockerReasons[] = "Source stage [{$sourceStage->label}] transition rules do not allow moving to [{$destinationStage->label}].";
        } elseif ($sourceStage->pipeline_key === 'opportunities' && $affectedCount > 0) {
            foreach ($records as $opp) {
                /** @var LoanApplication $opp */
                if ($destinationStage->stage_key === 'for_approval' && $opp->status === 'returned_to_cro') {
                    $blockedCount++;
                    $blockerReasons['returned'] = 'One or more applications are returned to CRO for missing documents.';
                } elseif ($destinationStage->stage_key === 'contracted') {
                    $hasDecision = CreditCommitteeReview::query()
                        ->where('loan_application_id', $opp->id)
                        ->whereIn('decision', ['approved', 'conditionally_approved'])
                        ->exists()
                        || CreditApprovalMemo::query()
                            ->where('loan_application_id', $opp->id)
                            ->where('status', 'approved')
                            ->exists();
                    if (! $hasDecision) {
                        $blockedCount++;
                        $blockerReasons['contracted'] = 'Target stage [Processing Contract] requires an approved Credit Committee decision or Credit Approval Memo.';
                    }
                } elseif ($destinationStage->stage_key === 'for_disbursement') {
                    $blockedCount++;
                    $blockerReasons['disbursement'] = 'Bulk migration into [Disbursement] is blocked; disbursement readiness gates must be satisfied individually.';
                }
            }
        }

        $eligibleCount = max(0, $affectedCount - $blockedCount);
        $versionFingerprint = $records->pluck('version_lock')->implode(',');
        $previewToken = hash('sha256', implode('|', [
            $sourceStage->id,
            $sourceStage->version_lock,
            $destinationStage->id,
            $destinationStage->version_lock,
            $affectedCount,
            $versionFingerprint,
        ]));

        return [
            'pipeline_key' => $sourceStage->pipeline_key,
            'source_stage' => [
                'id' => $sourceStage->id,
                'stage_key' => $sourceStage->stage_key,
                'label' => $sourceStage->label,
                'version_lock' => (int) $sourceStage->version_lock,
            ],
            'destination_stage' => [
                'id' => $destinationStage->id,
                'stage_key' => $destinationStage->stage_key,
                'label' => $destinationStage->label,
                'version_lock' => (int) $destinationStage->version_lock,
            ],
            'affected_count' => $affectedCount,
            'eligible_count' => $eligibleCount,
            'blocked_count' => $blockedCount,
            'blockers' => array_values($blockerReasons),
            'config_version' => (int) $sourceStage->version_lock,
            'requires_confirmation' => true,
            'preview_token' => $previewToken,
        ];
    }

    public function archiveStage(PipelineStage $stage, User $actor): PipelineStage
    {
        $this->assertDeveloper($actor);

        if ($stage->is_protected || $stage->stage_key === 'lost') {
            throw new HttpException(422, 'Protected lifecycle stages cannot be archived.');
        }

        return DB::transaction(function () use ($stage, $actor): PipelineStage {
            /** @var PipelineStage $locked */
            $locked = PipelineStage::query()->whereKey($stage->id)->lockForUpdate()->firstOrFail();

            $affected = $this->affectedQueryForStage($locked)->lockForUpdate()->count();
            if ($affected > 0) {
                throw new HttpException(422, "Stage contains {$affected} record(s); preview and use the migration workflow before archiving.");
            }

            $locked->update([
                'is_active' => false,
                'archived_at' => now(),
                'version_lock' => (int) $locked->version_lock + 1,
            ]);

            $this->auditLogger->log('pipeline_stage.archived', PipelineStage::class, $locked->id, null, [
                'pipeline_key' => $locked->pipeline_key,
                'stage_key' => $locked->stage_key,
            ], $actor);

            $this->broadcastPipelineChange($locked->pipeline_key, 'pipeline_stage.archived', $locked->stage_key);

            return $locked->fresh();
        });
    }

    public function migrateAndArchiveStage(
        PipelineStage $sourceStage,
        string $destinationStageKey,
        ?string $expectedPreviewToken,
        User $actor,
    ): array {
        $this->assertDeveloper($actor);

        if ($sourceStage->is_protected || $sourceStage->stage_key === 'lost') {
            throw new HttpException(422, 'Protected lifecycle stages cannot be archived.');
        }

        return DB::transaction(function () use ($sourceStage, $destinationStageKey, $expectedPreviewToken, $actor): array {
            /** @var PipelineStage $lockedSource */
            $lockedSource = PipelineStage::query()->whereKey($sourceStage->id)->lockForUpdate()->firstOrFail();
            /** @var PipelineStage $lockedDest */
            $lockedDest = PipelineStage::query()
                ->where('pipeline_key', $lockedSource->pipeline_key)
                ->where('stage_key', $destinationStageKey)
                ->where('is_active', true)
                ->whereNull('archived_at')
                ->lockForUpdate()
                ->firstOrFail();

            $records = $this->affectedQueryForStage($lockedSource)->lockForUpdate()->get();
            $preview = $this->previewMigration($lockedSource, $lockedDest);

            if ($expectedPreviewToken !== null && $expectedPreviewToken !== '' && ! hash_equals($preview['preview_token'], $expectedPreviewToken)) {
                throw new HttpException(409, 'Migration preview is stale because records or stage configuration changed. Re-run preview.');
            }

            if ($preview['blocked_count'] > 0) {
                throw new HttpException(422, implode(' ', $preview['blockers']) ?: 'One or more records are blocked from migrating to the selected destination.');
            }

            $stageField = $lockedSource->pipeline_key === 'opportunities' ? 'opportunity_stage' : 'stage';
            foreach ($records as $record) {
                $updates = [
                    $stageField => $lockedDest->stage_key,
                    'version_lock' => (int) $record->version_lock + 1,
                ];
                if ($lockedSource->pipeline_key === 'leads_provisional') {
                    $updates['stage_entered_at'] = now();
                }
                $record->update($updates);
            }

            $lockedSource->update([
                'is_active' => false,
                'archived_at' => now(),
                'version_lock' => (int) $lockedSource->version_lock + 1,
            ]);

            $this->auditLogger->log('pipeline_stage.migrated_and_archived', PipelineStage::class, $lockedSource->id, null, [
                'pipeline_key' => $lockedSource->pipeline_key,
                'source_stage' => $lockedSource->stage_key,
                'destination_stage' => $lockedDest->stage_key,
                'affected_records' => $records->count(),
            ], $actor);

            $this->broadcastPipelineChange($lockedSource->pipeline_key, 'pipeline_stage.migrated_and_archived', $lockedSource->stage_key);

            return [
                'stage' => $lockedSource->fresh(),
                'migrated_count' => $records->count(),
                'destination_stage' => $lockedDest->stage_key,
            ];
        });
    }

    public function restoreStage(PipelineStage $stage, User $actor): PipelineStage
    {
        $this->assertDeveloper($actor);

        return DB::transaction(function () use ($stage, $actor): PipelineStage {
            /** @var PipelineStage $locked */
            $locked = PipelineStage::query()->whereKey($stage->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'is_active' => true,
                'archived_at' => null,
                'version_lock' => (int) $locked->version_lock + 1,
            ]);

            $this->auditLogger->log('pipeline_stage.restored', PipelineStage::class, $locked->id, null, [
                'pipeline_key' => $locked->pipeline_key,
                'stage_key' => $locked->stage_key,
            ], $actor);

            $this->broadcastPipelineChange($locked->pipeline_key, 'pipeline_stage.restored', $locked->stage_key);

            return $locked->fresh();
        });
    }

    private function filterSamePipelineKeys(string $pipelineKey, array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        return PipelineStage::query()
            ->where('pipeline_key', $pipelineKey)
            ->whereIn('stage_key', array_values(array_unique(array_map('strval', $keys))))
            ->pluck('stage_key')
            ->values()
            ->all();
    }

    private function sanitizeStageRequirements(array $requirements): array
    {
        return array_values(array_intersect(array_map('strval', $requirements), self::VALID_STAGE_REQUIREMENTS));
    }

    private function sanitizeStagePermissions(array $roles): array
    {
        $official = [
            'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager',
            'Client Relations Officer', 'User', 'Credit Assessment Department',
            'Credit Investigator', 'Human Resources',
        ];

        return array_values(array_intersect(array_map('strval', $roles), $official));
    }

    private function sanitizeStageAutomation(array $automation): array
    {
        return [
            'create_follow_up_task' => (bool) ($automation['create_follow_up_task'] ?? false),
            'sla_hours' => isset($automation['sla_hours']) && is_numeric($automation['sla_hours'])
                ? max(1, min(8760, (int) $automation['sla_hours']))
                : null,
        ];
    }

    private function sanitizeCardFields(array $fields): array
    {
        $clean = array_values(array_intersect(array_map('strval', $fields), self::VALID_CARD_FIELDS));

        return $clean !== [] ? $clean : ['amount', 'industry', 'assigned_cro', 'progress', 'due_at', 'documents_count'];
    }

    private function broadcastPipelineChange(string $pipelineKey, string $eventType, string $stageCode): void
    {
        $deptCodes = $pipelineKey === 'opportunities'
            ? ['DEPT-CAD', 'DEPT-EXEC', 'DEPT-SALES', 'DEPT-HR']
            : ['DEPT-SALES', 'DEPT-EXEC'];

        $deptIds = Department::query()->whereIn('code', $deptCodes)->pluck('id')->all();

        DB::afterCommit(function () use ($pipelineKey, $eventType, $stageCode, $deptIds): void {
            foreach ($deptIds as $deptId) {
                event(new WorkflowSynchronized(
                    instanceUuid: "pipeline-{$pipelineKey}",
                    departmentId: (int) $deptId,
                    assignedUserId: null,
                    eventType: $eventType,
                    stageCode: $stageCode,
                    timestamp: now()->toIso8601String(),
                ));
            }
        });
    }
}
