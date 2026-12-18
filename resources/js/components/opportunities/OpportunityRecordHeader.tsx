import { Link, router } from '@inertiajs/react';
import { ArrowLeft, Building2, FileText, PanelRightClose, PanelRightOpen } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

const NEXT_ACTION_BY_STAGE: Record<string, string> = {
    review: 'Review physical file & CRAM stack',
    verification: 'Complete verification evidence',
    for_schedule: 'Schedule Credit Investigation',
    scheduled: 'Complete Investigation',
    analysis_compliance: 'Verify analysis & compliance',
    for_approval: 'Executive Review',
    final_requirements: 'Collect final requirements',
    processing_contract: 'Contract & Signing',
    processing_insurance: 'Confirm Insurance Policy',
    disbursement: 'Disbursement Readiness',
    closeout: 'Complete closeout evidence',
    closed: 'Closed',
    lost: 'Closed (Lost)',
};

export function OpportunityRecordHeader({
    opportunity,
    stages,
    progress,
    activityOpen,
    onToggleActivity,
}: {
    opportunity: any;
    stages: Array<any>;
    progress: { time_in_stage_hours?: number; turnaround_label?: string; is_overdue?: boolean };
    activityOpen: boolean;
    onToggleActivity: () => void;
}) {
    const currentStage = opportunity.canonical_opportunity_stage ?? opportunity.opportunity_stage;
    const currentStageObj = stages.find((s) => s.stage_key === currentStage);
    const stageLabel = currentStageObj?.label ?? formatStatusLabel(currentStage);

    return (
        <div className="space-y-3">
            {/* Breadcrumb & Top Bar */}
            <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                <div className="flex items-center gap-2">
                    <Link href="/opportunities" className="inline-flex items-center gap-1 font-medium text-foreground hover:text-primary">
                        <ArrowLeft className="h-3.5 w-3.5" />
                        Opportunities
                    </Link>
                    <span>/</span>
                    <span className="font-mono font-medium text-foreground">{opportunity.application_no}</span>
                </div>
                <div className="flex items-center gap-2">
                    {opportunity.updated_at && (
                        <span className="hidden sm:inline">Updated {formatDateTimeManila(opportunity.updated_at)}</span>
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

            {/* Sticky Record Header Card */}
            <div className="rounded-xl border border-border bg-card p-4 sm:p-5">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex min-w-0 items-start gap-3">
                        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary-subtle text-primary">
                            <Building2 className="h-5 w-5" />
                        </div>
                        <div className="min-w-0 space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="truncate text-lg font-bold tracking-tight sm:text-xl">
                                    {opportunity.primary_client?.display_name ?? 'Opportunity'}
                                </h1>
                                <Badge variant={currentStage === 'lost' ? 'destructive' : 'secondary'}>
                                    {stageLabel}
                                </Badge>
                                {opportunity.status === 'returned_to_cro' && (
                                    <Badge variant="outline" className="border-amber-500/40 bg-amber-500/15 text-amber-700 dark:text-amber-300">
                                        Returned to Leads
                                    </Badge>
                                )}
                                {opportunity.disbursed_outcome && (
                                    <Badge variant="default">{formatStatusLabel(opportunity.disbursed_outcome)}</Badge>
                                )}
                            </div>
                            <p className="text-xs text-muted-foreground">
                                <span className="font-mono">{opportunity.application_no}</span>
                                {' • '}
                                {opportunity.industry?.name ?? 'Industry Not Set'}
                                {' • '}
                                Owner: {opportunity.assigned_cro?.name ?? 'Unassigned'}
                                {opportunity.assigned_cad?.name ? ` • CAD: ${opportunity.assigned_cad.name}` : ''}
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {opportunity.primary_client_id && (
                            <Link href={`/lending/clients/${opportunity.primary_client_id}`}>
                                <Button size="sm" variant="outline" className="h-8 gap-1.5 text-xs">
                                    Open Contact Inbox
                                </Button>
                            </Link>
                        )}
                        <Link href={`/lending/applications/${opportunity.id}/forms`}>
                            <Button size="sm" variant="outline" className="h-8 gap-1.5 text-xs">
                                <FileText className="h-3.5 w-3.5" />
                                Source Forms
                            </Button>
                        </Link>
                        <select
                            aria-label="Transition stage"
                            value={currentStage}
                            onChange={(e) =>
                                router.post(`/opportunities/${opportunity.id}/transition`, {
                                    stage: e.target.value,
                                    version_lock: opportunity.version_lock,
                                })
                            }
                            className="h-8 rounded-md border border-input bg-background px-2.5 text-xs font-medium"
                        >
                            {stages.map((s: any) => (
                                <option key={s.stage_key} value={s.stage_key}>
                                    {s.label}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                {/* Compact Financial & Stage Metrics Strip */}
                <div className="mt-4 grid grid-cols-2 gap-3 border-t border-border/70 pt-3 text-xs sm:grid-cols-4">
                    <div>
                        <p className="text-muted-foreground">Requested Amount</p>
                        <p className="mt-0.5 text-sm font-semibold tabular-nums">
                            {opportunity.requested_amount ? formatPhp(opportunity.requested_amount) : 'Not Set'}
                        </p>
                    </div>
                    <div>
                        <p className="text-muted-foreground">Loan Term</p>
                        <p className="mt-0.5 text-sm font-semibold">
                            {opportunity.requested_term_months ? `${opportunity.requested_term_months} months` : 'Not Set'}
                        </p>
                    </div>
                    <div>
                        <p className="text-muted-foreground">Time in Stage</p>
                        <p className="mt-0.5 text-sm font-semibold tabular-nums">
                            {progress?.time_in_stage_hours !== undefined ? `${progress.time_in_stage_hours}h` : 'Not Available'}
                        </p>
                        <p className={progress?.is_overdue ? 'text-[10px] font-medium text-destructive' : 'text-[10px] text-muted-foreground'}>
                            SLA: {progress?.turnaround_label ?? 'Not configured'}{progress?.is_overdue ? ' • Overdue' : ''}
                        </p>
                    </div>
                    <div>
                        <p className="text-muted-foreground">Next Action</p>
                        <p className="mt-0.5 text-sm font-semibold text-primary">
                            {NEXT_ACTION_BY_STAGE[currentStage] ?? 'Review'}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    );
}
