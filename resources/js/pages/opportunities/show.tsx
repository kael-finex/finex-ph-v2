import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatPhp } from '@/lib/format';

const TABS = [
    'Overview',
    'Client & Business',
    'Loan Application',
    'Requirements & Documents',
    'KYC & Compliance',
    'Credit Investigation',
    'Financial Assessment',
    'Credit Approval',
    'Insurance',
    'Loan Documentation',
    'Disbursement',
    'Tasks',
    'Activities',
    'Communications',
    'History',
] as const;

export default function OpportunityShow({
    opportunity,
    stages,
    progress,
    checklist,
    documents,
    kycProfile,
    complianceScreenings,
    investigations,
    externalCiReports,
    financialAssessments,
    creditMemos,
    pioneerDeclarations,
    documentations,
    disbursements,
    loanAccount,
    tasks,
    activities,
    communications,
    history,
}: any) {
    const [activeTab, setActiveTab] = useState<(typeof TABS)[number]>('Overview');

    return (
        <PageContainer width="wide" className="space-y-5 p-6">
            <Head title={`${opportunity.application_no} — Opportunity`} />

            {/* Compact Opportunity Header */}
            <div className="flex flex-wrap items-start justify-between gap-4 rounded-xl border bg-card p-5">
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="font-mono text-sm font-semibold text-primary">{opportunity.application_no}</span>
                        <Badge>{opportunity.opportunity_stage}</Badge>
                        {opportunity.disbursed_outcome && <Badge variant="secondary">{opportunity.disbursed_outcome}</Badge>}
                        <Badge variant="outline">{opportunity.current_phase_code} / {opportunity.current_step_code}</Badge>
                    </div>
                    <h1 className="text-xl font-bold">{opportunity.primary_client?.display_name ?? 'Opportunity'}</h1>
                    <p className="text-xs text-muted-foreground">
                        Owner: {opportunity.assigned_cro?.name ?? 'Unassigned'} • Dept: {opportunity.assigned_department?.name ?? 'Unassigned'} • Requested: <span className="font-mono font-semibold tabular-nums">{formatPhp(opportunity.requested_amount)}</span>
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <Link href={`/lending/applications/${opportunity.id}/forms`}>
                        <Button size="sm" variant="outline">Origination Source Forms</Button>
                    </Link>
                    <select
                        aria-label="Transition stage"
                        value={opportunity.opportunity_stage}
                        onChange={(e) => router.post(`/opportunities/${opportunity.id}/transition`, { stage: e.target.value, version_lock: opportunity.version_lock })}
                        className="h-8 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        {stages.map((s: any) => (
                            <option key={s.stage_key} value={s.stage_key}>{s.label}</option>
                        ))}
                    </select>
                </div>
            </div>

            {/* 15-Tab Strip */}
            <div className="flex gap-1 overflow-x-auto border-b pb-1">
                {TABS.map((tab) => (
                    <Button
                        key={tab}
                        type="button"
                        size="sm"
                        variant={activeTab === tab ? 'secondary' : 'ghost'}
                        className="h-8 shrink-0 text-xs"
                        onClick={() => setActiveTab(tab)}
                    >
                        {tab}
                    </Button>
                ))}
            </div>

            {activeTab === 'Overview' && (
                <div className="grid gap-4 md:grid-cols-3">
                    <Card><CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">Mandatory Checklist Progress</CardTitle></CardHeader><CardContent><p className="text-2xl font-bold tabular-nums">{progress.completed_mandatory ?? progress.mandatory_completed}/{progress.mandatory_total} ({progress.pct}%)</p></CardContent></Card>
                    <Card><CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">Linked Lead</CardTitle></CardHeader><CardContent><p className="font-mono text-sm">{opportunity.lead?.lead_code ?? 'Direct Application'}</p></CardContent></Card>
                    <Card><CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">Loan Account</CardTitle></CardHeader><CardContent><p className="font-mono text-sm">{loanAccount?.account_number ?? 'Not yet booked'}</p></CardContent></Card>
                </div>
            )}

            {activeTab === 'Client & Business' && (
                <Card><CardHeader><CardTitle className="text-sm">Client Profile</CardTitle></CardHeader><CardContent className="text-sm space-y-1"><p>Code: {opportunity.primary_client?.client_code}</p><p>Name: {opportunity.primary_client?.display_name}</p><p>Industry: {opportunity.industry?.name ?? '—'}</p></CardContent></Card>
            )}

            {activeTab === 'Loan Application' && (
                <Card><CardHeader><CardTitle className="text-sm">Application Terms</CardTitle></CardHeader><CardContent className="text-sm space-y-1"><p>Product: {opportunity.loan_product_name}</p><p>Purpose: {opportunity.loan_purpose}</p><p>Term: {opportunity.requested_term_months} months</p></CardContent></Card>
            )}

            {activeTab === 'Requirements & Documents' && (
                <Card><CardHeader><CardTitle className="text-sm">Checklist ({checklist.length}) &amp; Documents ({documents.length})</CardTitle></CardHeader><CardContent className="space-y-2 text-xs">{checklist.map((c: any) => <div key={c.id} className="flex justify-between rounded border p-2"><span>{c.item_code} — {c.title}</span><Badge variant="outline">{c.status}</Badge></div>)}</CardContent></Card>
            )}

            {activeTab === 'KYC & Compliance' && (
                <Card><CardHeader><CardTitle className="text-sm">KYC Profile &amp; Compliance Screenings ({complianceScreenings.length})</CardTitle></CardHeader><CardContent className="text-xs"><p>KYC Saved: {kycProfile ? 'Yes' : 'Pending'}</p></CardContent></Card>
            )}

            {activeTab === 'Credit Investigation' && (
                <Card><CardHeader><CardTitle className="text-sm">Internal ({investigations.length}) &amp; External CI ({externalCiReports.length})</CardTitle></CardHeader><CardContent className="text-xs"><p>Investigations logged: {investigations.length + externalCiReports.length}</p></CardContent></Card>
            )}

            {activeTab === 'Financial Assessment' && (
                <Card><CardHeader><CardTitle className="text-sm">Financial Assessments ({financialAssessments.length})</CardTitle></CardHeader><CardContent className="text-xs"><p>Assessments recorded: {financialAssessments.length}</p></CardContent></Card>
            )}

            {activeTab === 'Credit Approval' && (
                <Card><CardHeader><CardTitle className="text-sm">Credit Approval Memos ({creditMemos.length})</CardTitle></CardHeader><CardContent className="text-xs">{creditMemos.map((m: any) => <div key={m.id} className="rounded border p-2">{m.memo_number ?? m.id} — {m.status}</div>)}</CardContent></Card>
            )}

            {activeTab === 'Insurance' && (
                <Card><CardHeader><CardTitle className="text-sm">Pioneer Insurance Declarations ({pioneerDeclarations.length})</CardTitle></CardHeader><CardContent className="text-xs"><p>Declarations logged: {pioneerDeclarations.length}</p></CardContent></Card>
            )}

            {activeTab === 'Loan Documentation' && (
                <Card><CardHeader><CardTitle className="text-sm">Loan Documentation ({documentations.length})</CardTitle></CardHeader><CardContent className="text-xs"><p>Documentation records: {documentations.length}</p></CardContent></Card>
            )}

            {activeTab === 'Disbursement' && (
                <Card><CardHeader><CardTitle className="text-sm">Disbursement Requests ({disbursements.length})</CardTitle></CardHeader><CardContent className="text-xs">{disbursements.map((d: any) => <div key={d.id} className="rounded border p-2">{d.request_no} — {d.status}</div>)}</CardContent></Card>
            )}

            {activeTab === 'Tasks' && (
                <Card><CardHeader><CardTitle className="text-sm">Tasks ({tasks.length})</CardTitle></CardHeader><CardContent className="space-y-1 text-xs">{tasks.map((t: any) => <div key={t.id} className="rounded border p-2">{t.title} — {t.status}</div>)}</CardContent></Card>
            )}

            {activeTab === 'Activities' && (
                <Card><CardHeader><CardTitle className="text-sm">Scheduled Activities ({activities.length})</CardTitle></CardHeader><CardContent className="space-y-1 text-xs">{activities.map((a: any) => <div key={a.id} className="rounded border p-2">{a.title ?? a.activity_type} — {a.status}</div>)}</CardContent></Card>
            )}

            {activeTab === 'Communications' && (
                <Card><CardHeader><CardTitle className="text-sm">Communication Logs ({communications.length})</CardTitle></CardHeader><CardContent className="space-y-2 text-xs">{communications.map((c: any) => <div key={c.id} className="rounded border p-2"><p className="font-semibold uppercase">{c.channel} ({c.direction})</p><p>{c.summary}</p></div>)}</CardContent></Card>
            )}

            {activeTab === 'History' && (
                <Card><CardHeader><CardTitle className="text-sm">Immutable Audit History ({history.length})</CardTitle></CardHeader><CardContent className="space-y-1 text-xs">{history.map((h: any) => <div key={h.id} className="flex justify-between rounded border p-2"><span>{h.action}</span><span className="text-muted-foreground">{h.actor?.name ?? 'System'} • {h.created_at}</span></div>)}</CardContent></Card>
            )}
        </PageContainer>
    );
}
