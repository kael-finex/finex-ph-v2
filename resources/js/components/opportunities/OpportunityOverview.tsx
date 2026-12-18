import { Link } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, FileCheck2, FolderCheck, Landmark, SearchCheck, ShieldCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

const STAGE_GUIDANCE: Record<string, { title: string; summary: string; ctaLabel: string; targetTab: string }> = {
    review: { title: 'Review — Confirm Handover & CRAM Stack', summary: 'Confirm the physical file, CRAM stack, and Endorsement Pack evidence.', ctaLabel: 'Open Review Workspace', targetTab: 'Requirements & Documents' },
    verification: { title: 'Verification — Complete Credit & Compliance Checks', summary: 'Record credit bureau evidence and clear compliance screening before scheduling.', ctaLabel: 'Open Verification Workspace', targetTab: 'KYC & Compliance' },
    for_schedule: { title: 'For Schedule — Assign Investigator & Book Visit', summary: 'Choose on-site or virtual CI, assign the officer, and confirm the visit date.', ctaLabel: 'Open Investigation Workspace', targetTab: 'Credit Investigation' },
    scheduled: {
        title: 'Scheduled — Complete Investigation & Upload Findings',
        summary: 'Conduct the scheduled investigation visit and submit field verification findings.',
        ctaLabel: 'Open Investigation Workspace',
        targetTab: 'Credit Investigation',
    },
    analysis_compliance: {
        title: 'Analysis & Compliance — Complete Pack & Credit Memo',
        summary: 'Collect and verify remaining Completion Pack requirements, Financial Assessment, and Credit Memo.',
        ctaLabel: 'Open Documents & Checklist',
        targetTab: 'Requirements & Documents',
    },
    for_approval: {
        title: 'For Approval — Executive Review & Decision',
        summary: 'CEO / COO review of Credit Memo, LTR, financial analysis, and supporting evidence.',
        ctaLabel: 'Open Approval Workspace',
        targetTab: 'Credit Approval',
    },
    final_requirements: { title: 'Final Requirements — Confirm Conditions & Insurance Quote', summary: 'Complete committee conditions and verify final requirements.', ctaLabel: 'Open Requirements Workspace', targetTab: 'Requirements & Documents' },
    processing_contract: {
        title: 'Processing Contract — Preparation, Signing & Notarization',
        summary: 'Prepare contract references (LCPS, TILA, NOA), confirm client approval, and upload signed contract.',
        ctaLabel: 'Open Contract Processing',
        targetTab: 'Loan Documentation',
    },
    processing_insurance: {
        title: 'Processing Insurance — Policy & Declaration',
        summary: 'Coordinate insurance application with provider and confirm policy issuance.',
        ctaLabel: 'Open Insurance Processing',
        targetTab: 'Insurance',
    },
    disbursement: {
        title: 'Disbursement — Final Readiness & Accounting Handoff',
        summary: 'Verify contract, insurance, and checklist completeness prior to authorized disbursement release.',
        ctaLabel: 'Open Disbursement Workspace',
        targetTab: 'Disbursement',
    },
    closeout: { title: 'Closeout — Complete Regulatory and File Evidence', summary: 'Complete notarization, file transfer, AMLA, CIC, and DST evidence.', ctaLabel: 'Open Documentation Workspace', targetTab: 'Loan Documentation' },
    closed: { title: 'Closed — Opportunity Complete', summary: 'The Opportunity is closed; the associated loan remains active in servicing.', ctaLabel: 'View Audit History', targetTab: 'History' },
    lost: {
        title: 'Lost — Terminal Outcome',
        summary: 'This opportunity was closed as Lost and preserved for audit history.',
        ctaLabel: 'View Audit History',
        targetTab: 'History',
    },
};

export function OpportunityOverview({
    opportunity,
    progress,
    checklistGroupSummary,
    kycProfile,
    complianceScreenings,
    investigations,
    financialAssessments,
    creditMemos,
    committeeReviews,
    documentations,
    insuranceRecords,
    disbursements,
    loanAccount,
    tasks,
    onSelectTab,
}: {
    opportunity: any;
    progress: { mandatory_completed: number; mandatory_total: number; pct: number; time_in_stage_hours: number };
    checklistGroupSummary: Record<string, any>;
    kycProfile: any;
    complianceScreenings: Array<any>;
    investigations: Array<any>;
    financialAssessments: Array<any>;
    creditMemos: Array<any>;
    committeeReviews: Array<any>;
    documentations: Array<any>;
    insuranceRecords: Array<any>;
    disbursements: Array<any>;
    loanAccount: any;
    tasks: Array<any>;
    onSelectTab: (tab: string) => void;
}) {
    const currentStage = opportunity.canonical_opportunity_stage ?? opportunity.opportunity_stage;
    const guidance = STAGE_GUIDANCE[currentStage] ?? STAGE_GUIDANCE.analysis_compliance;
    const activeInvestigations = (investigations ?? []).filter((i) => i.appointment_status !== 'rescheduled');
    const openTasksCount = (tasks ?? []).filter((t) => t.status !== 'completed').length;

    return (
        <div className="space-y-5">
            {/* Stage-Specific Action Center */}
            <div
                className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-primary/30 bg-primary-subtle/40 p-4"
                data-testid="opportunity-stage-guidance"
            >
                <div className="space-y-1">
                    <div className="flex items-center gap-2 text-xs font-semibold text-primary uppercase">
                        <CheckCircle2 className="h-4 w-4" />
                        Stage Action Center
                    </div>
                    <h2 className="text-base font-semibold text-foreground">{guidance.title}</h2>
                    <p className="text-xs text-muted-foreground">{guidance.summary}</p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    {(currentStage === 'review' || currentStage === 'verification' || currentStage === 'for_schedule' || currentStage === 'scheduled') && (
                        <Link href="/workflows/activities">
                            <Button type="button" size="sm" variant="outline">Open Calendar</Button>
                        </Link>
                    )}
                    <Button type="button" size="sm" onClick={() => onSelectTab(guidance.targetTab)} className="gap-1.5">
                        {guidance.ctaLabel}
                        <ArrowRight className="h-3.5 w-3.5" />
                    </Button>
                </div>
            </div>

            {/* 360° Summary Grid */}
            <div className="grid gap-4 md:grid-cols-2">
                {/* Application Summary */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between pb-2">
                        <div>
                            <CardTitle className="text-sm">Application Summary</CardTitle>
                            <CardDescription>Borrower, product &amp; requested terms</CardDescription>
                        </div>
                        <Button size="sm" variant="ghost" className="h-7 text-xs" onClick={() => onSelectTab('Loan Application')}>Open</Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        <div className="flex justify-between"><span className="text-muted-foreground">Application #</span><span className="font-mono font-medium">{opportunity.application_no}</span></div>
                        <div className="flex justify-between"><span className="text-muted-foreground">Client</span><span className="font-medium">{opportunity.primary_client?.display_name ?? 'Not Available'}</span></div>
                        <div className="flex justify-between"><span className="text-muted-foreground">Industry</span><span>{opportunity.industry?.name ?? 'Not Set'}</span></div>
                        <div className="flex justify-between"><span className="text-muted-foreground">Loan Product</span><span>{opportunity.loan_product_name ?? 'Not Set'}</span></div>
                        <div className="flex justify-between"><span className="text-muted-foreground">Requested Amount</span><span className="font-semibold tabular-nums">{opportunity.requested_amount ? formatPhp(opportunity.requested_amount) : 'Not Set'}</span></div>
                        <div className="flex justify-between"><span className="text-muted-foreground">Term / Purpose</span><span>{opportunity.requested_term_months ? `${opportunity.requested_term_months} mos` : 'Not Set'} • {opportunity.loan_purpose ?? 'Not Set'}</span></div>
                        <div className="flex justify-between"><span className="text-muted-foreground">Created</span><span>{formatDateTimeManila(opportunity.created_at)}</span></div>
                    </CardContent>
                </Card>

                {/* Document Readiness */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between pb-2">
                        <div>
                            <CardTitle className="flex items-center gap-1.5 text-sm"><FolderCheck className="h-4 w-4 text-primary" /> Document Readiness</CardTitle>
                            <CardDescription>Canonical evidence-based checklist</CardDescription>
                        </div>
                        <Button size="sm" variant="ghost" className="h-7 text-xs" onClick={() => onSelectTab('Requirements & Documents')}>Open</Button>
                    </CardHeader>
                    <CardContent className="space-y-3 text-xs">
                        <div>
                            <div className="mb-1 flex justify-between">
                                <span className="font-medium">Mandatory Progress</span>
                                <span className="font-mono font-semibold">{progress.mandatory_completed}/{progress.mandatory_total} ({progress.pct}%)</span>
                            </div>
                            <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div className="h-full bg-primary transition-all" style={{ width: `${progress.pct}%` }} />
                            </div>
                        </div>
                        {(['endorsement', 'completion', 'industry_proposed'] as const).map((g) => {
                            const item = checklistGroupSummary?.[g] ?? { collected: 0, verified: 0, total: 0 };
                            const label = g === 'endorsement' ? 'Endorsement Pack' : g === 'completion' ? 'Completion Pack' : 'Industry-Specific (Draft)';
                            return (
                                <div key={g} className="flex items-center justify-between rounded border border-border/60 px-2.5 py-1.5">
                                    <span>{label}</span>
                                    <span className="font-mono text-[11px]">Collected {item.collected}/{item.total} • Verified {item.verified}</span>
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>

                {/* Credit Assessment Summary */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between pb-2">
                        <div>
                            <CardTitle className="flex items-center gap-1.5 text-sm"><SearchCheck className="h-4 w-4 text-primary" /> Credit Assessment</CardTitle>
                            <CardDescription>KYC, CI, financial analysis &amp; approval</CardDescription>
                        </div>
                        <Button size="sm" variant="ghost" className="h-7 text-xs" onClick={() => onSelectTab('Credit Approval')}>Open</Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        <div className="flex items-center justify-between"><span className="text-muted-foreground">KYC &amp; Compliance</span><Badge variant="outline">{kycProfile ? 'KYC Saved' : 'Pending'} ({complianceScreenings.length} screenings)</Badge></div>
                        <div className="flex items-center justify-between"><span className="text-muted-foreground">Credit Investigation</span><Badge variant="outline">{activeInvestigations.length} active</Badge></div>
                        <div className="flex items-center justify-between"><span className="text-muted-foreground">Financial Assessment</span><Badge variant="outline">{financialAssessments.length > 0 ? `v${financialAssessments[0].version_no} Saved` : 'Pending'}</Badge></div>
                        <div className="flex items-center justify-between"><span className="text-muted-foreground">Credit Memo (CAM)</span><Badge variant="outline">{creditMemos.length > 0 ? 'Prepared' : 'Pending'}</Badge></div>
                        <div className="flex items-center justify-between"><span className="text-muted-foreground">Committee Decision</span><Badge variant={committeeReviews[0]?.decision === 'approved' ? 'default' : 'outline'}>{committeeReviews[0] ? formatStatusLabel(committeeReviews[0].decision) : 'Pending'}</Badge></div>
                    </CardContent>
                </Card>

                {/* Loan Processing & Operations */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between pb-2">
                        <div>
                            <CardTitle className="flex items-center gap-1.5 text-sm"><Landmark className="h-4 w-4 text-primary" /> Loan Processing &amp; Operations</CardTitle>
                            <CardDescription>Contract, insurance, disbursement &amp; tasks</CardDescription>
                        </div>
                        <Button size="sm" variant="ghost" className="h-7 text-xs" onClick={() => onSelectTab('Loan Documentation')}>Open</Button>
                    </CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        <div className="flex items-center justify-between"><span className="text-muted-foreground">Contract &amp; Signing</span><Badge variant="outline">{documentations[0] ? formatStatusLabel(documentations[0].signing_status) : 'Pending'}</Badge></div>
                        <div className="flex items-center justify-between"><span className="text-muted-foreground">Insurance</span><Badge variant="outline">{insuranceRecords[0] ? formatStatusLabel(insuranceRecords[0].status) : 'Pending'}</Badge></div>
                        <div className="flex items-center justify-between"><span className="text-muted-foreground">Disbursement</span><Badge variant="outline">{disbursements[0] ? formatStatusLabel(disbursements[0].status) : 'Not Prepared'}</Badge></div>
                        <div className="flex items-center justify-between"><span className="text-muted-foreground">Loan Account</span><span className="font-mono">{loanAccount?.account_no ?? 'Not yet booked'}</span></div>
                        <div className="flex items-center justify-between"><span className="text-muted-foreground">Open Tasks</span><Badge variant="secondary">{openTasksCount}</Badge></div>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}

export { FileCheck2, ShieldCheck };
