import { Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRightCircle,
    Building2,
    CalendarClock,
    CheckCircle2,
    FileCheck2,
    FolderCheck,
    Sparkles,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

const NEXT_STAGE_ACTION: Record<string, { nextStage?: string; label: string; section: string; guidance: string }> = {
    new: {
        nextStage: 'contacted',
        label: 'Start Contact Ongoing',
        section: 'Contact Information',
        guidance: 'Verify client & business profile, assign CRO, and initiate first borrower contact.',
    },
    contacted: {
        nextStage: 'qualified',
        label: 'Mark Qualified',
        section: 'Qualification & Interview',
        guidance: 'Log initial call notes, schedule follow-up, and confirm preliminary borrowing eligibility.',
    },
    qualified: {
        nextStage: 'requirements_collected',
        label: 'Move to Collect Requirements',
        section: 'Requirements & Documents',
        guidance: 'Proceed to document collection for the selected industry checklist.',
    },
    requirements_collected: {
        nextStage: 'complete',
        label: 'Mark Initial Requirements Completed',
        section: 'Requirements & Documents',
        guidance: 'Collect and verify required Endorsement Pack documents before conversion.',
    },
    complete: {
        label: 'Ready for Opportunity Conversion',
        section: 'Conversion Readiness',
        guidance: 'All initial endorsement requirements are ready. Convert this Lead to an Opportunity.',
    },
    converted: {
        label: 'Converted to Opportunity',
        section: 'Conversion Readiness',
        guidance: 'This Lead has been converted into an active lending Opportunity.',
    },
    lost: {
        label: 'Lead Marked Lost',
        section: 'Activity History',
        guidance: 'This Lead is closed as Lost. Review history or reopen if authorized.',
    },
};

export function LeadOverview({
    lead,
    stages,
    checklistSummary,
    endorsementMissingCount,
    potentialDuplicates,
    matchingClients,
    onSelectSection,
    onOpenLostModal,
    onConvertToOpportunity,
}: {
    lead: any;
    stages: Array<any>;
    checklistSummary: any;
    endorsementMissingCount: number;
    potentialDuplicates: Array<any>;
    matchingClients: Array<any>;
    onSelectSection: (section: string) => void;
    onOpenLostModal: () => void;
    onConvertToOpportunity: () => void;
}) {
    const isReturned = lead.converted_opportunity?.status === 'returned_to_cro';
    const stageMeta = isReturned
        ? {
              nextStage: undefined,
              label: 'Review Returned Requirements',
              section: 'Requirements & Documents',
              guidance: 'This Lead was returned from Opportunity review. Correct the required files before resubmitting.',
          }
        : (NEXT_STAGE_ACTION[lead.stage] ?? NEXT_STAGE_ACTION.new);
    const currentStageObj = stages.find((s) => s.stage_key === lead.stage);
    const overall = checklistSummary?.overall ?? { collected: 0, verified: 0, total: 0, percent: 0 };
    const endorsement = checklistSummary?.endorsement ?? { collected: 0, verified: 0, total: 0, percent: 0 };
    const completion = checklistSummary?.completion ?? { collected: 0, verified: 0, total: 0, percent: 0 };
    return (
        <div className="space-y-4">
            {/* Converted Banner */}
            {lead.stage === 'converted' && !isReturned && (
                <div
                    data-testid="lead-converted-banner"
                    className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4"
                >
                    <div className="flex items-center gap-3">
                        <CheckCircle2 className="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <div>
                            <p className="text-sm font-semibold text-foreground">
                                Lead Converted to Opportunity
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {lead.converted_opportunity?.application_number
                                    ? `Linked Application: ${lead.converted_opportunity.application_number}`
                                    : 'Opportunity record created and checklist carried over.'}
                                {lead.converted_at ? ` • Converted ${formatDateTimeManila(lead.converted_at)}` : ''}
                            </p>
                        </div>
                    </div>
                    {lead.converted_opportunity?.id && (
                        <Button asChild size="sm">
                            <Link href={`/opportunities/${lead.converted_opportunity.id}`}>
                                Open Opportunity
                                <ArrowRightCircle className="ml-1.5 h-3.5 w-3.5" />
                            </Link>
                        </Button>
                    )}
                </div>
            )}

            {/* Duplicate / Matching Client Warning */}
            {(potentialDuplicates.length > 0 || matchingClients.length > 0) && (
                <div className="rounded-xl border border-amber-500/30 bg-amber-500/10 p-4">
                    <div className="flex items-start gap-2.5">
                        <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                        <div className="space-y-1 text-xs">
                            <p className="font-semibold text-foreground">
                                Potential Duplicate / Existing Client Match Detected
                            </p>
                            {potentialDuplicates.length > 0 && (
                                <p className="text-muted-foreground">
                                    Matching Leads:{' '}
                                    {potentialDuplicates.map((d) => `${d.lead_code} (${d.company_or_name})`).join(', ')}
                                </p>
                            )}
                            {matchingClients.length > 0 && (
                                <p className="text-muted-foreground">
                                    Existing Clients:{' '}
                                    {matchingClients.map((c) => c.company_name || c.full_name || c.client_code).join(', ')}
                                </p>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {/* Stage Action Center */}
            <div className="rounded-xl border border-primary/25 bg-primary-subtle/40 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="space-y-1">
                        <div className="flex items-center gap-2">
                            <Sparkles className="h-4 w-4 text-primary" />
                            <span className="text-xs font-semibold tracking-wider text-primary uppercase">
                                Stage Action Center — {currentStageObj?.label ?? formatStatusLabel(lead.stage)}
                            </span>
                        </div>
                        <p className="text-sm font-medium text-foreground">{stageMeta.guidance}</p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button type="button" size="sm" variant="outline" onClick={() => onSelectSection(stageMeta.section)}>
                            Open {stageMeta.section}
                        </Button>
                        {stageMeta.nextStage && lead.stage !== 'converted' && lead.stage !== 'lost' && (
                            <Button
                                type="button"
                                size="sm"
                                onClick={() =>
                                    router.post(`/crm/leads/${lead.id}/stage`, {
                                        stage: stageMeta.nextStage,
                                        version_lock: lead.version_lock,
                                    })
                                }
                            >
                                {stageMeta.label}
                            </Button>
                        )}
                        {lead.stage === 'complete' && !lead.converted_opportunity_id && (
                            <Button
                                type="button"
                                size="sm"
                                onClick={onConvertToOpportunity}
                            >
                                Convert to Opportunity
                            </Button>
                        )}
                        {lead.stage !== 'converted' && lead.stage !== 'lost' && (
                            <Button type="button" size="sm" variant="ghost" onClick={onOpenLostModal}>
                                Mark Lost
                            </Button>
                        )}
                    </div>
                </div>
            </div>

            {/* 4-Card 360 Summary Grid */}
            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                {/* Card 1: Lead & Business */}
                <div className="rounded-xl border border-border bg-card p-4">
                    <div className="mb-3 flex items-center justify-between">
                        <div className="flex items-center gap-2">
                            <Building2 className="h-4 w-4 text-primary" />
                            <h3 className="text-sm font-semibold">Lead & Business</h3>
                        </div>
                        <button
                            type="button"
                            onClick={() => onSelectSection('Business Information')}
                            className="text-xs font-medium text-primary hover:underline"
                        >
                            Edit Details
                        </button>
                    </div>
                    <dl className="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs">
                        <div>
                            <dt className="text-muted-foreground">Registered Business</dt>
                            <dd className="mt-0.5 font-medium text-foreground">{lead.company_or_name}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">Industry</dt>
                            <dd className="mt-0.5 font-medium text-foreground">{lead.industry?.name ?? 'Not Set'}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">Primary Contact</dt>
                            <dd className="mt-0.5 font-medium text-foreground">{lead.contact_person || 'Not Set'}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">Assigned CRO</dt>
                            <dd className="mt-0.5 font-medium text-foreground">{lead.assigned_cro?.name ?? 'Unassigned'}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">Requested Amount</dt>
                            <dd className="mt-0.5 font-semibold text-foreground">{formatPhp(lead.estimated_amount ?? 0)}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">Entity Type</dt>
                            <dd className="mt-0.5 font-medium text-foreground">
                                {lead.business_entity_type ? formatStatusLabel(lead.business_entity_type) : 'Not Set'}
                            </dd>
                        </div>
                    </dl>
                </div>

                {/* Card 2: Document Readiness */}
                <div className="rounded-xl border border-border bg-card p-4">
                    <div className="mb-3 flex items-center justify-between">
                        <div className="flex items-center gap-2">
                            <FolderCheck className="h-4 w-4 text-primary" />
                            <h3 className="text-sm font-semibold">Document Readiness</h3>
                        </div>
                        <button
                            type="button"
                            onClick={() => onSelectSection('Requirements & Documents')}
                            className="text-xs font-medium text-primary hover:underline"
                        >
                            Open Checklist
                        </button>
                    </div>
                    <div className="space-y-3 text-xs">
                        <div>
                            <div className="mb-1 flex items-center justify-between">
                                <span className="text-muted-foreground">Overall Checklist ({overall.collected}/{overall.total} collected)</span>
                                <span className="font-semibold text-foreground">{overall.percent ?? 0}%</span>
                            </div>
                            <div className="h-2 overflow-hidden rounded-full bg-muted">
                                <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${overall.percent ?? 0}%` }} />
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-3 pt-1">
                            <div className="rounded-lg bg-muted/50 p-2.5">
                                <p className="text-[11px] text-muted-foreground">Endorsement Pack</p>
                                <p className="mt-0.5 text-sm font-semibold">
                                    {endorsement.collected}/{endorsement.total}
                                    <span className="ml-1 text-[11px] font-normal text-muted-foreground">
                                        ({endorsement.verified} verified)
                                    </span>
                                </p>
                            </div>
                            <div className="rounded-lg bg-muted/50 p-2.5">
                                <p className="text-[11px] text-muted-foreground">Completion Pack</p>
                                <p className="mt-0.5 text-sm font-semibold">
                                    {completion.collected}/{completion.total}
                                    <span className="ml-1 text-[11px] font-normal text-muted-foreground">
                                        ({completion.verified} verified)
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Card 3: Qualification & Follow-Up */}
                <div className="rounded-xl border border-border bg-card p-4">
                    <div className="mb-3 flex items-center justify-between">
                        <div className="flex items-center gap-2">
                            <CalendarClock className="h-4 w-4 text-primary" />
                            <h3 className="text-sm font-semibold">Qualification & Follow-Up</h3>
                        </div>
                        <button
                            type="button"
                            onClick={() => onSelectSection('Qualification & Interview')}
                            className="text-xs font-medium text-primary hover:underline"
                        >
                            Update Notes
                        </button>
                    </div>
                    <div className="space-y-2.5 text-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground">Next Follow-Up</span>
                            <span className="font-medium text-foreground">
                                {lead.next_follow_up_at ? formatDateTimeManila(lead.next_follow_up_at) : 'Not Scheduled'}
                            </span>
                        </div>
                        <div className="rounded-lg bg-muted/50 p-2.5">
                            <p className="text-[11px] font-medium text-muted-foreground">First Call / Interview Notes</p>
                            <p className="mt-1 line-clamp-2 text-foreground">
                                {lead.first_call_notes || 'No initial interview notes recorded yet.'}
                            </p>
                        </div>
                    </div>
                </div>

                {/* Card 4: Conversion Readiness */}
                <div className="rounded-xl border border-border bg-card p-4">
                    <div className="mb-3 flex items-center justify-between">
                        <div className="flex items-center gap-2">
                            <FileCheck2 className="h-4 w-4 text-primary" />
                            <h3 className="text-sm font-semibold">Conversion Readiness</h3>
                        </div>
                        <button
                            type="button"
                            onClick={() => onSelectSection('Conversion Readiness')}
                            className="text-xs font-medium text-primary hover:underline"
                        >
                            View Checklist
                        </button>
                    </div>
                    <div className="space-y-2 text-xs">
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground">Missing Endorsement Items</span>
                            <Badge variant={endorsementMissingCount > 0 ? 'secondary' : 'default'}>
                                {endorsementMissingCount} missing
                            </Badge>
                        </div>
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground">Industry Template</span>
                            <Badge variant="outline">{lead.industry ? 'Assigned' : 'Pending'}</Badge>
                        </div>
                        <div className="flex items-center justify-between">
                            <span className="text-muted-foreground">Conversion Status</span>
                            <span className="font-medium text-foreground">
                                {lead.stage === 'converted' ? 'Converted' : lead.stage === 'complete' ? 'Ready' : 'In Progress'}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}
