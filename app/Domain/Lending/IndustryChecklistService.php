<?php

namespace App\Domain\Lending;

use App\Domain\Audit\AuditLogger;
use App\Domain\Documents\PrivateDocumentService;
use App\Models\ApplicationChecklistItem;
use App\Models\DocumentType;
use App\Models\Industry;
use App\Models\IndustryChecklistTemplate;
use App\Models\Lead;
use App\Models\LeadChecklistItem;
use App\Models\LoanApplication;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use LogicException;

class IndustryChecklistService
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_NOT_APPLICABLE = 'not_applicable';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_RESUBMISSION_REQUIRED = 'resubmission_required';

    public const ALL_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_RECEIVED,
        self::STATUS_VERIFIED,
        self::STATUS_NOT_APPLICABLE,
        self::STATUS_REJECTED,
        self::STATUS_RESUBMISSION_REQUIRED,
    ];

    public const CAD_ONLY_STATUSES = [
        self::STATUS_VERIFIED,
        self::STATUS_NOT_APPLICABLE,
        self::STATUS_REJECTED,
        self::STATUS_RESUBMISSION_REQUIRED,
    ];

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PrivateDocumentService $privateDocumentService,
    ) {}

    public function activeTemplateForIndustry(int $industryId): ?IndustryChecklistTemplate
    {
        return IndustryChecklistTemplate::query()
            ->where('industry_id', $industryId)
            ->where('is_active', true)
            ->orderByDesc('version_no')
            ->first()
            ?? IndustryChecklistTemplate::query()
                ->where('industry_id', $industryId)
                ->orderByDesc('version_no')
                ->first();
    }

    /**
     * Dynamic checklist preview for an industry without saving a lead.
     *
     * @return array<string, mixed>|null
     */
    public function previewForIndustry(?int $industryId): ?array
    {
        if (! $industryId) {
            return null;
        }

        $industry = Industry::query()->find($industryId);
        if (! $industry) {
            return null;
        }

        $template = $this->activeTemplateForIndustry($industry->id);
        if (! $template) {
            return [
                'industry' => ['id' => $industry->id, 'code' => $industry->code, 'name' => $industry->name],
                'template' => null,
                'groups' => [
                    'endorsement' => [],
                    'completion' => [],
                    'industry_proposed' => [],
                ],
                'counts' => [
                    'endorsement' => 0,
                    'completion' => 0,
                    'industry_proposed' => 0,
                    'total' => 0,
                ],
            ];
        }

        $mappings = $template->mappings()
            ->with('requirementItem')
            ->orderBy('sort_order')
            ->get();

        $groups = [
            'endorsement' => [],
            'completion' => [],
            'industry_proposed' => [],
        ];

        foreach ($mappings as $mapping) {
            $catalog = $mapping->requirementItem;
            if (! $catalog) {
                continue;
            }

            $groupKey = array_key_exists($mapping->pack_group, $groups)
                ? $mapping->pack_group
                : 'industry_proposed';

            $groups[$groupKey][] = [
                'mapping_id' => $mapping->id,
                'requirement_catalog_item_id' => $catalog->id,
                'item_code' => $catalog->item_code,
                'title' => $catalog->title,
                'pack_group' => $groupKey,
                'requirement_level' => $mapping->requirement_level,
                'approval_status' => $mapping->approval_status,
                'is_provisional' => $mapping->approval_status === 'provisional_draft',
                'responsible_role' => $mapping->responsible_role,
                'sort_order' => $mapping->sort_order,
            ];
        }

        return [
            'industry' => [
                'id' => $industry->id,
                'code' => $industry->code,
                'name' => $industry->name,
            ],
            'template' => [
                'id' => $template->id,
                'version_no' => $template->version_no,
                'status' => $template->status,
                'source_reference' => $template->source_reference,
                'checklist_code' => $template->checklist_code,
                'is_active' => $template->is_active,
            ],
            'groups' => $groups,
            'counts' => [
                'endorsement' => count($groups['endorsement']),
                'completion' => count($groups['completion']),
                'industry_proposed' => count($groups['industry_proposed']),
                'total' => count($groups['endorsement']) + count($groups['completion']) + count($groups['industry_proposed']),
            ],
        ];
    }

    /**
     * Generate or synchronize lead checklist items when industry is assigned or changed.
     * Preserves common requirements, uploaded documents, statuses, and remarks.
     * Marks obsolete industry-specific items as superseded without deleting documents.
     */
    public function syncLeadChecklist(Lead $lead, ?int $industryId, User $actor, bool $isIndustryChange = false): void
    {
        if (! $industryId) {
            return;
        }

        $template = $this->activeTemplateForIndustry($industryId);
        if (! $template) {
            return;
        }

        DB::transaction(function () use ($lead, $template, $actor, $isIndustryChange): void {
            $oldTemplateId = $lead->checklist_template_id;
            if ((int) $oldTemplateId !== (int) $template->id) {
                $lead->forceFill(['checklist_template_id' => $template->id])->save();
            }

            $mappings = $template->mappings()
                ->with('requirementItem')
                ->orderBy('sort_order')
                ->get();

            $existingByCatalog = LeadChecklistItem::query()
                ->where('lead_id', $lead->id)
                ->get()
                ->keyBy('requirement_catalog_item_id');

            $activeCatalogIds = [];
            $addedCount = 0;
            $preservedCount = 0;

            foreach ($mappings as $mapping) {
                $catalog = $mapping->requirementItem;
                if (! $catalog) {
                    continue;
                }

                $activeCatalogIds[] = $catalog->id;
                $existing = $existingByCatalog->get($catalog->id);

                if ($existing) {
                    $existing->update([
                        'template_id' => $template->id,
                        'item_code' => $catalog->item_code,
                        'title' => $catalog->title,
                        'pack_group' => $mapping->pack_group,
                        'requirement_level' => $mapping->requirement_level,
                        'is_provisional' => $mapping->approval_status === 'provisional_draft',
                        'is_superseded' => false,
                    ]);
                    $preservedCount++;
                } else {
                    LeadChecklistItem::query()->create([
                        'lead_id' => $lead->id,
                        'template_id' => $template->id,
                        'requirement_catalog_item_id' => $catalog->id,
                        'item_code' => $catalog->item_code,
                        'title' => $catalog->title,
                        'pack_group' => $mapping->pack_group,
                        'requirement_level' => $mapping->requirement_level,
                        'is_provisional' => $mapping->approval_status === 'provisional_draft',
                        'status' => self::STATUS_PENDING,
                        'is_superseded' => false,
                    ]);
                    $addedCount++;
                }
            }

            $supersededCount = LeadChecklistItem::query()
                ->where('lead_id', $lead->id)
                ->where('is_superseded', false)
                ->when(count($activeCatalogIds) > 0, fn ($q) => $q->whereNotIn('requirement_catalog_item_id', $activeCatalogIds))
                ->update(['is_superseded' => true]);

            $this->auditLogger->log(
                $isIndustryChange ? 'crm_lead.industry_checklist_changed' : 'crm_lead.checklist_synced',
                Lead::class,
                $lead->id,
                ['checklist_template_id' => $oldTemplateId],
                [
                    'checklist_template_id' => $template->id,
                    'added' => $addedCount,
                    'preserved' => $preservedCount,
                    'superseded' => $supersededCount,
                ],
                $actor,
            );
        });
    }

    public function updateChecklistItemStatus(
        Lead $lead,
        LeadChecklistItem $item,
        string $status,
        ?string $remarks,
        User $actor,
    ): LeadChecklistItem {
        if ((int) $item->lead_id !== (int) $lead->id) {
            throw new LogicException('Checklist item does not belong to this lead.');
        }

        if ($this->isRestrictedLeadUser($actor) && (int) $lead->assigned_cro_id !== (int) $actor->id) {
            throw new LogicException('You may only update checklist items for Leads assigned to you.');
        }

        if (! in_array($status, self::ALL_STATUSES, true)) {
            throw new LogicException("Invalid checklist status [{$status}].");
        }

        if (in_array($status, self::CAD_ONLY_STATUSES, true)) {
            if (! $actor->can('documents.review') && ! $actor->can('documents.reject')) {
                throw new LogicException('Only authorized Credit Assessment reviewers may verify, reject, or mark requirements Not Applicable.');
            }
        } elseif (! $actor->can('crm.update') && ! $actor->can('documents.upload') && ! $actor->can('documents.review')) {
            throw new LogicException('Unauthorized to update lead checklist requirement.');
        }

        if ($status === self::STATUS_NOT_APPLICABLE && trim((string) $remarks) === '') {
            throw new LogicException('Justification remarks are required when marking a requirement Not Applicable.');
        }

        $oldStatus = $item->status;
        $updates = [
            'status' => $status,
            'remarks' => $remarks !== null ? trim($remarks) : $item->remarks,
        ];

        if ($status === self::STATUS_RECEIVED) {
            $updates['received_by'] = $actor->id;
            $updates['received_at'] = now();
        }

        if (in_array($status, [self::STATUS_VERIFIED, self::STATUS_NOT_APPLICABLE, self::STATUS_REJECTED, self::STATUS_RESUBMISSION_REQUIRED], true)) {
            $updates['verified_by'] = $actor->id;
            $updates['verified_at'] = now();
        }

        $item->update($updates);

        $this->auditLogger->log(
            'crm_lead.checklist_item_updated',
            LeadChecklistItem::class,
            $item->id,
            ['status' => $oldStatus],
            ['status' => $status, 'item_code' => $item->item_code, 'lead_id' => $lead->id],
            $actor,
        );

        return $item->fresh(['document', 'receiver', 'verifier']);
    }

    public function uploadDocumentForChecklistItem(
        Lead $lead,
        LeadChecklistItem $item,
        UploadedFile $file,
        ?string $remarks,
        User $actor,
    ): LeadChecklistItem {
        if ((int) $item->lead_id !== (int) $lead->id) {
            throw new LogicException('Checklist item does not belong to this lead.');
        }

        if ($this->isRestrictedLeadUser($actor) && (int) $lead->assigned_cro_id !== (int) $actor->id) {
            throw new LogicException('You may only upload documents for Leads assigned to you.');
        }

        if (! $actor->can('documents.upload') && ! $actor->can('crm.update')) {
            throw new LogicException('Unauthorized to upload documents for lead checklist.');
        }

        $docType = DocumentType::query()->where('code', 'DOC-0006')->first()
            ?? DocumentType::query()->firstOrCreate(
                ['code' => 'DOC-0006'],
                [
                    'name' => 'File Checklist',
                    'category' => 'checklist',
                    'allowed_mimes' => 'application/pdf,image/jpeg,image/png,text/plain',
                    'max_size_kb' => 10240,
                    'is_active' => true,
                ],
            );

        $existingDoc = $item->document_id ? $item->document : null;
        if ($existingDoc && $existingDoc->status === 'verified') {
            $existingDoc = null; // Create new document instead of overwriting verified document
        }

        $doc = $this->privateDocumentService->upload(
            file: $file,
            docType: $docType,
            subjectType: 'lead',
            subjectId: $lead->id,
            instance: null,
            title: "[{$item->item_code}] {$item->title}",
            actor: $actor,
            existingDocument: $existingDoc,
            recordUuid: $lead->uuid,
            requirementUuid: $item->item_code,
            checklistItemId: $item->id,
        );

        $item->update([
            'document_id' => $doc->id,
            'status' => self::STATUS_RECEIVED,
            'received_by' => $actor->id,
            'received_at' => now(),
            'remarks' => $remarks !== null && trim($remarks) !== '' ? trim($remarks) : $item->remarks,
        ]);

        $this->auditLogger->log(
            'crm_lead.checklist_document_uploaded',
            LeadChecklistItem::class,
            $item->id,
            null,
            ['document_id' => $doc->id, 'item_code' => $item->item_code, 'lead_id' => $lead->id],
            $actor,
        );

        return $item->fresh(['document', 'receiver', 'verifier']);
    }

    /**
     * Transactional carry-over from Lead checklist to canonical LoanApplication checklist.
     */
    public function carryOverChecklistToOpportunity(Lead $lead, LoanApplication $opportunity, User $actor): void
    {
        if ($lead->checklist_template_id && ! $opportunity->checklist_template_id) {
            $opportunity->forceFill(['checklist_template_id' => $lead->checklist_template_id])->save();
        } elseif ($lead->industry_id && ! $opportunity->checklist_template_id) {
            $template = $this->activeTemplateForIndustry($lead->industry_id);
            if ($template) {
                $opportunity->forceFill(['checklist_template_id' => $template->id])->save();
            }
        }

        $leadItems = LeadChecklistItem::query()
            ->where('lead_id', $lead->id)
            ->where('is_superseded', false)
            ->get();

        foreach ($leadItems as $leadItem) {
            if (! $leadItem->requirement_catalog_item_id) {
                continue;
            }

            $mappedStatus = match ($leadItem->status) {
                self::STATUS_VERIFIED => 'verified',
                self::STATUS_RECEIVED => 'submitted',
                self::STATUS_NOT_APPLICABLE => 'not_applicable',
                self::STATUS_REJECTED, self::STATUS_RESUBMISSION_REQUIRED => 'rejected',
                default => 'pending',
            };

            ApplicationChecklistItem::query()->updateOrCreate(
                [
                    'loan_application_id' => $opportunity->id,
                    'requirement_catalog_item_id' => $leadItem->requirement_catalog_item_id,
                ],
                [
                    'requirement_level' => $leadItem->requirement_level,
                    'status' => $mappedStatus,
                    'document_id' => $leadItem->document_id,
                    'reviewed_by' => $leadItem->verified_by ?? $leadItem->received_by,
                    'reviewed_at' => $leadItem->verified_at ?? $leadItem->received_at,
                    'notes' => $leadItem->remarks,
                ],
            );
        }

        $this->auditLogger->log(
            'loan_application.checklist_carried_over',
            LoanApplication::class,
            $opportunity->id,
            null,
            ['lead_id' => $lead->id, 'carried_items' => $leadItems->count()],
            $actor,
        );
    }

    /**
     * Sync CAD review statuses, remarks, and reviewer metadata from Opportunity back to Lead checklist.
     */
    public function syncOpportunityChecklistBackToLead(LoanApplication $opportunity, Lead $lead): void
    {
        $appItems = ApplicationChecklistItem::query()
            ->where('loan_application_id', $opportunity->id)
            ->get()
            ->keyBy('requirement_catalog_item_id');

        if ($appItems->isEmpty()) {
            return;
        }

        $leadItems = LeadChecklistItem::query()
            ->where('lead_id', $lead->id)
            ->where('is_superseded', false)
            ->get();

        foreach ($leadItems as $leadItem) {
            if (! $leadItem->requirement_catalog_item_id) {
                continue;
            }
            $appItem = $appItems->get($leadItem->requirement_catalog_item_id);
            if (! $appItem) {
                continue;
            }

            $mappedLeadStatus = match ($appItem->status) {
                'verified' => self::STATUS_VERIFIED,
                'submitted' => self::STATUS_RECEIVED,
                'not_applicable' => self::STATUS_NOT_APPLICABLE,
                'rejected' => self::STATUS_REJECTED,
                'resubmission_required' => self::STATUS_RESUBMISSION_REQUIRED,
                default => self::STATUS_PENDING,
            };

            $leadItem->update([
                'status' => $mappedLeadStatus,
                'remarks' => $appItem->notes !== null && trim((string) $appItem->notes) !== ''
                    ? $appItem->notes
                    : $leadItem->remarks,
                'verified_by' => $appItem->reviewed_by ?? $leadItem->verified_by,
                'verified_at' => $appItem->reviewed_at ?? $leadItem->verified_at,
            ]);
        }
    }

    /**
     * Summarize Lead checklist progress across all 3 groups.
     *
     * @return array<string, mixed>
     */
    public function summarizeLeadChecklist(Lead $lead): array
    {
        return app(DocumentProgressService::class)->summarizeLead($lead);
    }

    private function isRestrictedLeadUser(User $user): bool
    {
        return $user->hasRole('User')
            && ! $user->hasAnyRole([
                'Client Relations Officer',
                'Sales Manager',
                'Chief Executive Officer',
                'Chief Operating Officer',
                'Developer',
            ]);
    }
}
