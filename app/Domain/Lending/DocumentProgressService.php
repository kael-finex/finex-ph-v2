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
            $groupItems = $items->where('pack_group', $group);
            $notApplicable = $groupItems->where('status', 'not_applicable')->count();

            // For mandatory calculation on endorsement/completion, exclude N/A and optional items.
            // For industry_proposed group display, show its own non-N/A count, while overall excludes unapproved provisional/optional items.
            $applicableItems = $groupItems->filter(function (LeadChecklistItem $item) use ($group): bool {
                if ($item->status === 'not_applicable') {
                    return false;
                }
                if ($group !== 'industry_proposed' && ($item->requirement_level === 'optional' || $item->is_provisional)) {
                    return false;
                }

                return true;
            });

            $applicable = $applicableItems->count();
            $collected = $applicableItems->whereIn('status', self::LEAD_COLLECTED_STATUSES)->count();
            $verified = $applicableItems->where('status', 'verified')->count();
            $missing = max(0, $applicable - $collected);

            $summary[$group] = [
                'total' => $applicable,
                'raw_total' => $groupItems->count(),
                'not_applicable' => $notApplicable,
                'collected' => $collected,
                'verified' => $verified,
                'missing' => $missing,
                'percent' => $applicable > 0 ? (int) round(($collected / $applicable) * 100) : 0,
                'verified_percent' => $applicable > 0 ? (int) round(($verified / $applicable) * 100) : 0,
            ];
        }

        // Overall mandatory progress excludes: not_applicable, optional, and unapproved provisional industry_proposed items.
        $mandatoryApplicable = $items->filter(function (LeadChecklistItem $item): bool {
            if ($item->status === 'not_applicable') {
                return false;
            }
            if ($item->pack_group === 'industry_proposed' || $item->is_provisional || $item->requirement_level === 'optional') {
                return false;
            }

            return true;
        });

        $applicableAll = $mandatoryApplicable->count();
        $collectedAll = $mandatoryApplicable->whereIn('status', self::LEAD_COLLECTED_STATUSES)->count();
        $verifiedAll = $mandatoryApplicable->where('status', 'verified')->count();
        $missingAll = max(0, $applicableAll - $collectedAll);

        $summary['overall'] = [
            'total' => $applicableAll,
            'raw_total' => $items->count(),
            'not_applicable' => $items->where('status', 'not_applicable')->count(),
            'collected' => $collectedAll,
            'verified' => $verifiedAll,
            'missing' => $missingAll,
            'percent' => $applicableAll > 0 ? (int) round(($collectedAll / $applicableAll) * 100) : 0,
            'verified_percent' => $applicableAll > 0 ? (int) round(($verifiedAll / $applicableAll) * 100) : 0,
        ];

        return $summary;
    }

    /**
     * @param  Collection<int, ApplicationChecklistItem>  $items
     * @return array<string, mixed>
     */
    private function computeOpportunitySummaryFromItems(Collection $items): array
    {
        $applicableItems = $items->filter(function (ApplicationChecklistItem $item): bool {
            if ($item->status === 'not_applicable') {
                return false;
            }
            if ($item->requirement_level === 'optional') {
                return false;
            }

            return true;
        });

        $applicable = $applicableItems->count();
        $collected = $applicableItems->whereIn('status', self::OPP_COLLECTED_STATUSES)->count();
        $verified = $applicableItems->where('status', 'verified')->count();
        $missing = max(0, $applicable - $collected);

        return [
            'total' => $applicable,
            'raw_total' => $items->count(),
            'not_applicable' => $items->where('status', 'not_applicable')->count(),
            'collected' => $collected,
            'verified' => $verified,
            'missing' => $missing,
            'percent' => $applicable > 0 ? (int) round(($collected / $applicable) * 100) : 0,
            'verified_percent' => $applicable > 0 ? (int) round(($verified / $applicable) * 100) : 0,
        ];
    }
}
