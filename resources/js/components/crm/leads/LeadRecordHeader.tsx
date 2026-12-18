import { Link, router } from '@inertiajs/react';
import { ArrowLeft, ArrowRightCircle, Building2, PanelRightClose, PanelRightOpen } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

export function LeadRecordHeader({
    lead,
    stages,
    checklistSummary,
    endorsementMissingCount,
    activityOpen,
    onToggleActivity,
    onOpenLostModal,
    onConvertToOpportunity,
}: {
    lead: any;
    stages: Array<any>;
    checklistSummary: any;
    endorsementMissingCount: number;
    activityOpen: boolean;
    onToggleActivity: () => void;
    onOpenLostModal: () => void;
    onConvertToOpportunity: () => void;
}) {
    const currentStageObj = stages.find((s) => s.stage_key === lead.stage);
    const stageLabel = currentStageObj?.label ?? formatStatusLabel(lead.stage);
    const overall = checklistSummary?.overall ?? { collected: 0, total: 0, percent: 0 };

    return (
        <div className="space-y-3">
            {/* Breadcrumb & Top Bar */}
            <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                <div className="flex items-center gap-2">
                    <Link href="/crm/leads" className="inline-flex items-center gap-1 font-medium text-foreground hover:text-primary">
                        <ArrowLeft className="h-3.5 w-3.5" />
                        Leads
                    </Link>
                    <span>/</span>
                    <span className="font-mono font-medium text-foreground">{lead.lead_code}</span>
                </div>
                <div className="flex items-center gap-2">
                    {lead.updated_at && (
                        <span className="hidden sm:inline">Updated {formatDateTimeManila(lead.updated_at)}</span>
                    )}
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={onToggleActivity}
                        className="h-7 gap-1.5 text-xs"
                        aria-label={activityOpen ? 'Collapse activity panel' : 'Expand activity panel'}
                    >
                        {activityOpen ? <PanelRightClose className="h-3.5 w-3.5" /> : <PanelRightOpen className="h-3.5 w-3.5" />}
                        <span className="hidden md:inline">{activityOpen ? 'Hide Activity' : 'Show Activity'}</span>
                    </Button>
                </div>
            </div>

            {/* Record Header Card */}
            <div className="rounded-xl border border-border bg-card p-4 sm:p-5">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex min-w-0 items-start gap-3">
                        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary-subtle text-primary">
                            <Building2 className="h-5 w-5" />
                        </div>
                        <div className="min-w-0 space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="truncate text-lg font-bold tracking-tight sm:text-xl">
                                    {lead.company_or_name}
                                </h1>
                                <Badge variant={lead.stage === 'lost' ? 'destructive' : lead.stage === 'converted' ? 'default' : 'secondary'}>
                                    {stageLabel}
                                </Badge>
                                {lead.priority && (
                                    <Badge variant="outline">{formatStatusLabel(lead.priority)}</Badge>
                                )}
                                {lead.converted_opportunity?.status === 'returned_to_cro' && (
                                    <Badge variant="outline" className="border-amber-500/50 bg-amber-500/10 text-amber-700 dark:text-amber-300">
                                        ↩ Returned from Opportunity
                                    </Badge>
                                )}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                <span className="font-mono">{lead.lead_code}</span>
                                {' • '}
                                {lead.industry?.name ?? 'Industry Not Set'}
                                {' • '}
                                CRO: {lead.assigned_cro?.name ?? 'Unassigned'}
                                {lead.contact_person ? ` • Contact: ${lead.contact_person}` : ''}
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href={
                                lead.converted_client_id
                                    ? `/lending/clients/${lead.converted_client_id}`
                                    : `/lending/clients?search=${encodeURIComponent(lead.company_or_name ?? '')}`
                            }
                        >
                            <Button type="button" size="sm" variant="outline" className="h-8 text-xs">
                                Open Contact Inbox
                            </Button>
                        </Link>
                        {lead.stage !== 'converted' && (
                            <select
                                aria-label="Lead stage"
                                value={lead.stage}
                                onChange={(e) => {
                                    const next = e.target.value;
                                    if (next === 'lost') {
                                        onOpenLostModal();
                                        return;
                                    }
                                    router.post(`/crm/leads/${lead.id}/stage`, { stage: next, version_lock: lead.version_lock });
                                }}
                                className="h-8 rounded-md border border-input bg-background px-2.5 text-xs font-medium"
                            >
                                {stages
                                    .filter((s: any) => s.stage_key !== 'converted')
                                    .map((s: any) => (
                                        <option key={s.stage_key} value={s.stage_key}>{s.label}</option>
                                    ))}
                            </select>
                        )}

                        {lead.stage !== 'converted' && lead.stage !== 'lost' && (
                            <Button size="sm" variant="outline" className="h-8 text-xs text-destructive" onClick={onOpenLostModal}>
                                Mark Lost
                            </Button>
                        )}

                        {lead.converted_opportunity && lead.converted_opportunity.status !== 'returned_to_cro' ? (
                            <Link href={`/opportunities/${lead.converted_opportunity.id}`}>
                                <Button size="sm" variant="secondary" className="h-8 text-xs">
                                    Open Opportunity ({lead.converted_opportunity.application_no})
                                </Button>
                            </Link>
                        ) : lead.converted_opportunity?.status === 'returned_to_cro' ? null : (
                            <Button
                                size="sm"
                                className="h-8 gap-1.5 text-xs"
                                disabled={!['complete', 'requirements_collected'].includes(lead.stage)}
                                onClick={onConvertToOpportunity}
                                data-testid="convert-to-opportunity-btn"
                            >
                                <ArrowRightCircle className="h-3.5 w-3.5" /> Convert to Opportunity
                            </Button>
                        )}
                    </div>
                </div>

                {/* Compact Operational Metrics Strip */}
                <div className="mt-4 grid grid-cols-2 gap-3 border-t border-border/70 pt-3 text-xs sm:grid-cols-4">
                    <div>
                        <p className="text-muted-foreground">Estimated Amount</p>
                        <p className="mt-0.5 text-sm font-semibold tabular-nums">
                            {lead.estimated_amount ? formatPhp(lead.estimated_amount) : 'Not Set'}
                        </p>
                    </div>
                    <div>
                        <p className="text-muted-foreground">Next Follow-Up</p>
                        <p className="mt-0.5 text-sm font-semibold">
                            {lead.next_follow_up_at ? formatDateTimeManila(lead.next_follow_up_at) : 'Not Scheduled'}
                        </p>
                    </div>
                    <div>
                        <p className="text-muted-foreground">Missing Endorsement</p>
                        <p className="mt-0.5 text-sm font-semibold tabular-nums">{endorsementMissingCount}</p>
                    </div>
                    <div>
                        <p className="text-muted-foreground">Checklist Progress</p>
                        <p className="mt-0.5 text-sm font-semibold tabular-nums">
                            {overall.collected}/{overall.total} ({overall.percent}%)
                        </p>
                    </div>
                </div>
            </div>
        </div>
    );
}
