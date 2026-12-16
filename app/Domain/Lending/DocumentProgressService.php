<?php

namespace App\Domain\Lending;

use App\Models\ApplicationChecklistItem;
use App\Models\Lead;
use App\Models\LeadChecklistItem;
use App\Models\LoanApplication;
use Illuminate\Support\Collection;

class DocumentProgressService
{
    public const LEAD_COLLECTED_STATUSES = ['received', 'verified'];

    public const OPP_COLLECTED_STATUSES = ['submitted', 'verified'];

    /**
     * Calculate collection and verification progress for a Lead's checklist.
     *
     * Rules:
     * - Excludes superseded items (`is_superseded = true`).
     * - Excludes authorized Not Applicable items (`status = 'not_applicable'`) from denominator.
     * - Excludes unapproved optional/provisional industry requirements (`pack_group = 'industry_proposed'` or `requirement_level = 'optional'`, or `is_provisional = true`) from mandatory progress.
     * - Counts each applicable required checklist item at most once (multiple attachments do not inflate progress).
     * - Rejected / resubmission_required / pending items do not count as collected or verified.
     * - File upload alone (`received`) counts toward collection, NOT verification.
     *
     * @return array<string, mixed>
     */
    public function summarizeLead(Lead $lead): array
    {
        $items = LeadChecklistItem::query()
            ->where('lead_id', $lead->id)
            ->where('is_superseded', false)
            ->with('document.versions')
            ->get();

        return $this->computeLeadSummaryFromItems($items);
    }

    /**
     * Batch-compute progress summaries for a collection of Leads.
     *
     * @param  Collection<int, Lead>  $leads
     * @return array<int, array<string, mixed>>
     */
    public function summarizeLeadsBatch(Collection $leads): array
    {
        $ids = $leads->pluck('id')->all();
        if ($ids === []) {
            return [];
        }

        $grouped = LeadChecklistItem::query()
            ->whereIn('lead_id', $ids)
            ->where('is_superseded', false)
            ->with('document.versions')
            ->get()
            ->groupBy('lead_id');

        $out = [];
        foreach ($ids as $id) {
            $out[$id] = $this->computeLeadSummaryFromItems($grouped->get($id, collect()));
        }

        return $out;
    }

    /**
     * Calculate collection and verification progress for a LoanApplication (Opportunity).
     *
     * @return array<string, mixed>
     */
    public function summarizeOpportunity(LoanApplication $opportunity): array
    {
        $items = ApplicationChecklistItem::query()
            ->where('loan_application_id', $opportunity->id)
            ->with(['document.versions', 'catalogItem'])
            ->get();

        return $this->computeOpportunitySummaryFromItems($items);
    }

    /**
     * Batch-compute progress summaries for a collection of Opportunities.
     *
     * @param  Collection<int, LoanApplication>  $opportunities
     * @return array<int, array<string, mixed>>
     */
    public function summarizeOpportunitiesBatch(Collection $opportunities): array
    {
        $ids = $opportunities->pluck('id')->all();
        if ($ids === []) {
            return [];
        }

        $grouped = ApplicationChecklistItem::query()
            ->whereIn('loan_application_id', $ids)
            ->with(['document.versions', 'catalogItem'])
            ->get()
            ->groupBy('loan_application_id');

        $out = [];
        foreach ($ids as $id) {
            $out[$id] = $this->computeOpportunitySummaryFromItems($grouped->get($id, collect()));
        }

        return $out;
    }

    /**
     * @param  Collection<int, LeadChecklistItem>  $items
     * @return array<string, mixed>
     */
    private function computeLeadSummaryFromItems(Collection $items): array
    {
        $summary = [];
        foreach (['endorsement', 'completion', 'industry_proposed'] as $group) {
            $summary[$group] = $this->summarizeItems($items->where('pack_group', $group), self::LEAD_COLLECTED_STATUSES);
        }
        $summary['overall'] = $this->summarizeItems($items, self::LEAD_COLLECTED_STATUSES);

        return $summary;
    }

    private function computeOpportunitySummaryFromItems(Collection $items): array
    {
        return $this->summarizeItems($items, self::OPP_COLLECTED_STATUSES);
    }

    public function summarizeItems(Collection $items, array $collectedStatuses): array
    {
        $items = $items->filter(fn ($i) => ! $i->is_superseded);
        $required = $items->filter(fn ($i) => ! $i->is_provisional && $i->pack_group !== 'industry_proposed'
            && $i->status !== 'not_applicable'
            && ($i->requirement_level === 'required' || ($i->requirement_level === 'if_applicable' && $i->applicability_status === 'applicable')));
        $collected = $required->filter(fn ($i) => in_array($i->status, $collectedStatuses, true) && $this->hasEvidence($i))->count();
        $verified = $required->filter(fn ($i) => $i->status === 'verified' && $i->document?->status === 'verified' && $this->hasEvidence($i))->count();
        $total = $required->count();

        return [
            'total' => $total, 'raw_total' => $items->count(), 'collected' => $collected, 'verified' => $verified,
            'missing' => max(0, $total - $collected), 'percent' => $total ? (int) round(100 * $collected / $total) : 0,
            'verified_percent' => $total ? (int) round(100 * $verified / $total) : 0,
            'has_applicable_requirements' => $total > 0,
            'not_applicable' => $items->where('status', 'not_applicable')->count(),
            'unresolved_applicability' => $items->filter(fn ($i) => $i->requirement_level === 'if_applicable' && ! in_array($i->applicability_status, ['applicable', 'not_applicable'], true) && $i->status !== 'not_applicable')->count(),
            'optional_collected' => $items->filter(fn ($i) => $i->requirement_level === 'optional' && in_array($i->status, $collectedStatuses, true) && $this->hasEvidence($i))->count(),
            'rejected' => $items->where('status', 'rejected')->count(),
            'resubmission_required' => $items->where('status', 'resubmission_required')->count(),
        ];
    }

    private function hasEvidence($item): bool
    {
        $doc = $item->document;
        if (! $doc || ! in_array($doc->status, ['submitted', 'verified'], true)) {
            return false;
        }
        $latest = $doc->versions->sortByDesc('version_no')->first();

        return $latest && $latest->version_no === $doc->current_version_no
            && $latest->scan_status === 'clean' && $latest->size_bytes > 0 && strlen((string) $latest->sha256_hash) === 64;
    }
}
