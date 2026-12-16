import { Head, Link, router, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTimeManila, formatPhp } from '@/lib/format';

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
    checklistGroupSummary,
    documents,
    kycProfile,
    complianceScreenings,
    verifications,
    investigations,
    externalCiReports,
    financialAssessments,
    committeeReviews,
    creditMemos,
    insuranceRecords,
    pioneerDeclarations,
    documentations,
    calculations,
    disbursements,
    loanAccount,
    handoffs,
    tasks,
    activities,
    communications,
    history,
    capabilities,
}: any) {
    const STAGE_DEFAULT_TAB: Record<string, (typeof TABS)[number]> = {
        new: 'Credit Investigation',
        scheduled: 'Credit Investigation',
        ongoing: 'Requirements & Documents',
        for_approval: 'Credit Approval',
        contracted: 'Loan Documentation',
        awaiting_insurance: 'Insurance',
        for_disbursement: 'Disbursement',
        lost: 'Overview',
    };
    const requestedTab = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('tab') : null;
    const initialTab: (typeof TABS)[number] =
        requestedTab && (TABS as readonly string[]).includes(requestedTab)
            ? (requestedTab as (typeof TABS)[number])
            : (STAGE_DEFAULT_TAB[opportunity.opportunity_stage] ?? 'Overview');

    const [activeTab, setActiveTab] = useState<(typeof TABS)[number]>(initialTab);
    const [previewOpen, setPreviewOpen] = useState(false);
    const [previewDocId, setPreviewDocId] = useState<number | null>(null);

    const galleryItems = useMemo<GalleryDocumentItem[]>(() => {
        const map = new Map<number, GalleryDocumentItem>();
        for (const c of (checklist ?? []) as any[]) {
            if (c.document && c.document.versions?.length > 0) {
                map.set(c.document.id, {
                    documentId: c.document.id,
                    checklistItemId: c.id,
                    referenceNo: c.document.reference_no,
                    title: c.document.title,
                    requirementCode: c.catalog_item?.item_code ?? c.item_code,
                    requirementName: c.catalog_item?.title ?? c.title,
                    packGroup: c.catalog_item?.pack_group ?? c.pack_group ?? 'completion',
                    status: c.status,
                    currentVersionNo: c.document.current_version_no ?? 1,
                    remarks: c.notes,
                    versions: c.document.versions ?? [],
                    reviews: c.document.reviews ?? [],
                });
            }
        }
        for (const d of (documents ?? []) as any[]) {
            if (!map.has(d.id) && d.versions?.length > 0) {
                map.set(d.id, {
                    documentId: d.id,
                    referenceNo: d.reference_no,
                    title: d.title,
                    requirementCode: d.document_type?.code ?? null,
                    requirementName: d.title,
                    packGroup: d.requirement_uuid === 'draft_contract' || d.requirement_uuid === 'signed_contract' ? 'contract' : 'completion',
                    status: d.status,
                    currentVersionNo: d.current_version_no ?? 1,
                    versions: d.versions ?? [],
                    reviews: d.reviews ?? [],
                });
            }
        }
        return Array.from(map.values());
    }, [checklist, documents]);

    const compForm = useForm({ screening_type: 'aml', status: 'clear', findings: '' });
    const verForm = useForm({ provider: 'CIC', reference_no: '', status: 'completed', findings: '' });
    const invForm = useForm({ investigation_type: 'internal', visit_type: 'desk', status: 'submitted', findings: '' });
    const finForm = useForm({ gross_income: '', operating_expenses: '', net_cash_flow: '', analyst_findings: '', recommendation: '' });
    const comForm = useForm({ decision: 'approved', conditions: '', decision_notes: '' });
    const insForm = useForm({ provider_or_broker: 'Pioneer Insurance', application_reference: '', status: 'policy_confirmed', policy_number: '' });
    const docForm = useForm<{
        lcps_reference: string;
        tila_reference: string;
        noa_reference: string;
        client_approval_status: string;
        signing_status: string;
        notarization_status: string;
        contract_stage: string;
        contract_file: File | null;
    }>({
        lcps_reference: documentations[0]?.lcps_reference ?? '',
        tila_reference: documentations[0]?.tila_reference ?? '',
        noa_reference: documentations[0]?.noa_reference ?? '',
        client_approval_status: documentations[0]?.client_approval_status ?? 'pending',
        signing_status: documentations[0]?.signing_status ?? 'pending',
        notarization_status: documentations[0]?.notarization_status ?? 'pending',
        contract_stage: 'draft_contract',
        contract_file: null,
    });
    const commForm = useForm({ loan_application_id: opportunity.id, client_id: opportunity.primary_client_id, channel: 'phone', direction: 'outbound', summary: '' });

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

            {/* Unified Progress Strip */}
            <div className="grid gap-3 rounded-lg border bg-muted/20 p-3 text-xs sm:grid-cols-4">
                <div><span className="text-muted-foreground">Commercial Stage:</span> <span className="font-semibold">{stages.find((s: any) => s.stage_key === opportunity.opportunity_stage)?.label ?? opportunity.opportunity_stage}</span></div>
                <div><span className="text-muted-foreground">Internal Step:</span> <span className="font-mono font-semibold">{opportunity.current_phase_code} / {opportunity.current_step_code}</span></div>
                <div><span className="text-muted-foreground">Mandatory Checklist:</span> <span className="font-mono font-semibold">{progress.mandatory_completed}/{progress.mandatory_total} ({progress.pct}%)</span></div>
                <div><span className="text-muted-foreground">SLA / Time in Stage:</span> <span className="font-mono font-semibold">{progress.time_in_stage_hours}h</span></div>
            </div>

            {/* Stage-Aware Priority Action Banner */}
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-primary/30 bg-primary/5 px-4 py-2.5 text-xs" data-testid="opportunity-stage-guidance">
                <div>
                    <span className="font-semibold text-primary">Current Stage Focus: </span>
                    {opportunity.opportunity_stage === 'new' && 'For Schedule — Assign a Credit Investigator and schedule the site/residence appointment.'}
                    {opportunity.opportunity_stage === 'scheduled' && 'Scheduled — Complete the investigation appointment and upload field findings.'}
                    {opportunity.opportunity_stage === 'ongoing' && 'Gather Complete Documents — Collect remaining Completion Pack items, LTR, and Credit Memo.'}
                    {opportunity.opportunity_stage === 'for_approval' && 'For Approval — CEO / COO review of Credit Memo, LTR, and supporting documents.'}
                    {opportunity.opportunity_stage === 'contracted' && 'Processing Contract — Prepare contract documents and record client signing confirmation.'}
                    {opportunity.opportunity_stage === 'awaiting_insurance' && 'Processing Insurance — Process Pioneer insurance application and confirm policy issuance.'}
                    {opportunity.opportunity_stage === 'for_disbursement' && 'Disbursement — Verify final checklist, contract, and insurance readiness for Accounting handoff.'}
                    {opportunity.opportunity_stage === 'lost' && 'Lost — Terminal unsuccessful outcome preserved for audit.'}
                </div>
                <div className="flex flex-wrap gap-2">
                    {(opportunity.opportunity_stage === 'new' || opportunity.opportunity_stage === 'scheduled') && (
                        <>
                            <Button type="button" size="sm" variant="outline" className="h-7 text-xs" onClick={() => setActiveTab('Credit Investigation')}>
                                Open Investigation Tab
                            </Button>
                            <Link href="/workflows/activities">
                                <Button type="button" size="sm" className="h-7 text-xs">Open Calendar</Button>
                            </Link>
                        </>
                    )}
                    {opportunity.opportunity_stage === 'ongoing' && (
                        <Button type="button" size="sm" className="h-7 text-xs" onClick={() => setActiveTab('Requirements & Documents')}>
                            Review Documents &amp; LTR
                        </Button>
                    )}
                    {opportunity.opportunity_stage === 'for_approval' && (
                        <Button type="button" size="sm" className="h-7 text-xs" onClick={() => setActiveTab('Credit Approval')}>
                            Open Approval Decision
                        </Button>
                    )}
                    {opportunity.opportunity_stage === 'contracted' && (
                        <Button type="button" size="sm" className="h-7 text-xs" onClick={() => setActiveTab('Loan Documentation')}>
                            Open Contract Processing
                        </Button>
                    )}
                    {opportunity.opportunity_stage === 'awaiting_insurance' && (
                        <Button type="button" size="sm" className="h-7 text-xs" onClick={() => setActiveTab('Insurance')}>
                            Open Insurance Processing
                        </Button>
                    )}
                    {opportunity.opportunity_stage === 'for_disbursement' && (
                        <Button type="button" size="sm" className="h-7 text-xs" onClick={() => setActiveTab('Disbursement')}>
                            Open Disbursement Readiness
                        </Button>
                    )}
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
                    <Card><CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">Mandatory Checklist Progress</CardTitle></CardHeader><CardContent><p className="text-2xl font-bold tabular-nums">{progress.mandatory_completed}/{progress.mandatory_total} ({progress.pct}%)</p></CardContent></Card>
                    <Card><CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">Linked Lead</CardTitle></CardHeader><CardContent><p className="font-mono text-sm">{opportunity.lead?.lead_code ?? 'Direct Application'}</p></CardContent></Card>
                    <Card><CardHeader className="pb-2"><CardTitle className="text-xs text-muted-foreground">Loan Account</CardTitle></CardHeader><CardContent><p className="font-mono text-sm">{loanAccount?.account_number ?? 'Not yet booked'}</p></CardContent></Card>
                </div>
            )}

            {activeTab === 'Client & Business' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">Client Profile</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        <p>Code: <span className="font-mono">{opportunity.primary_client?.client_code}</span></p>
                        <p>Name: {opportunity.primary_client?.display_name}</p>
                        <p>Industry: {opportunity.industry?.name ?? '—'}</p>
                        <Link href={`/lending/clients/${opportunity.primary_client_id}`}><Button size="sm" variant="outline">Open Full Client Profile</Button></Link>
                    </CardContent>
                </Card>
            )}

            {activeTab === 'Loan Application' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">Application Terms &amp; Computations ({calculations.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        <p>Product: {opportunity.loan_product_name}</p>
                        <p>Purpose: {opportunity.loan_purpose}</p>
                        <p>Term: {opportunity.requested_term_months} months</p>
                        <Link href={`/lending/applications/${opportunity.id}`}><Button size="sm" variant="outline">Open Application Workspace</Button></Link>
                    </CardContent>
                </Card>
            )}

            {activeTab === 'Requirements & Documents' && (
                <Card data-testid="opportunity-requirements-tab">
                    <CardHeader className="space-y-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <CardTitle className="text-sm">Checklist ({checklist.length}) &amp; Documents ({documents.length})</CardTitle>
                                <CardDescription>Endorsement Pack, Completion Pack &amp; Industry-Specific Requirements</CardDescription>
                            </div>
                            <div className="flex items-center gap-2">
                                {galleryItems.length > 0 && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="default"
                                        data-testid="open-opp-gallery-btn"
                                        onClick={() => {
                                            setPreviewDocId(galleryItems[0]?.documentId ?? null);
                                            setPreviewOpen(true);
                                        }}
                                    >
                                        Open Gallery ({galleryItems.length})
                                    </Button>
                                )}
                                <Link href="/workflows/documents"><Button size="sm" variant="outline">Open Document Vault</Button></Link>
                            </div>
                        </div>

                        {checklistGroupSummary && (
                            <div className="grid gap-3 sm:grid-cols-4">
                                {[
                                    { key: 'endorsement', label: 'Endorsement Pack' },
                                    { key: 'completion', label: 'Completion Pack' },
                                    { key: 'industry_proposed', label: 'Industry-Specific (Draft)' },
                                    { key: 'overall', label: 'Overall Progress' },
                                ].map((g) => {
                                    const s = checklistGroupSummary[g.key] ?? { collected: 0, verified: 0, total: 0, percent: 0, verified_percent: 0 };
                                    return (
                                        <div key={g.key} className="rounded-lg border border-border bg-muted/20 p-3 text-xs">
                                            <div className="mb-1 flex items-center justify-between">
                                                <span className="font-medium">{g.label}</span>
                                                <span className="font-mono">{s.collected}/{s.total} ({s.percent}%)</span>
                                            </div>
                                            <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                                <div className="h-full bg-primary transition-all" style={{ width: `${s.percent}%` }} />
                                            </div>
                                            <p className="mt-1 text-[10px] text-muted-foreground">
                                                CAD Verified: {s.verified}/{s.total} ({s.verified_percent}%)
                                            </p>
                                        </div>
                                    );
                                })}
                            </div>
                        )}
                    </CardHeader>
                    <CardContent className="space-y-4 text-xs">
                        {[
                            { key: 'endorsement', label: '1. Endorsement Pack' },
                            { key: 'completion', label: '2. Completion Pack' },
                            { key: 'industry_proposed', label: '3. Industry-Specific Requirements (Non-blocking Draft)' },
                        ].map((group) => {
                            const items = (checklist as any[]).filter((c) => (c.catalog_item?.pack_group ?? c.pack_group ?? 'completion') === group.key);
                            return (
                                <div key={group.key} className="space-y-1.5">
                                    <p className="font-semibold text-muted-foreground">{group.label} ({items.length})</p>
                                    {items.length === 0 ? (
                                        <p className="text-[11px] text-muted-foreground">No items in this group.</p>
                                    ) : (
                                        items.map((c: any) => (
                                            <div key={c.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-2">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="font-mono text-[11px] text-muted-foreground">
                                                        {c.catalog_item?.item_code ?? c.item_code}
                                                    </span>
                                                    <span className="font-medium">{c.catalog_item?.title ?? c.title}</span>
                                                    {c.catalog_item?.cad_review_status === 'provisional_draft' && (
                                                        <Badge variant="secondary" className="text-[10px]">Draft</Badge>
                                                    )}
                                                    {c.document && (
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                setPreviewDocId(c.document.id);
                                                                setPreviewOpen(true);
                                                            }}
                                                            className="font-mono text-[10px] text-primary hover:underline"
                                                        >
                                                            Preview ({c.document.reference_no})
                                                        </button>
                                                    )}
                                                </div>
                                                <Badge variant={c.status === 'verified' ? 'default' : 'outline'} className="capitalize">
                                                    {String(c.status).replace(/_/g, ' ')}
                                                </Badge>
                                            </div>
                                        ))
                                    )}
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'KYC & Compliance' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">KYC Profile ({kycProfile ? 'Saved' : 'Pending'}) &amp; Compliance Screenings ({complianceScreenings.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-4">
                        {capabilities.compliance && (
                            <form onSubmit={(e) => { e.preventDefault(); compForm.post(`/lending/applications/${opportunity.id}/compliance-screenings`); }} className="grid gap-2 sm:grid-cols-3">
                                <select value={compForm.data.screening_type} onChange={(e) => compForm.setData('screening_type', e.target.value)} className="h-9 rounded-md border border-input bg-background px-2 text-xs">
                                    <option value="aml">AML</option><option value="kyc">KYC</option><option value="pep">PEP</option><option value="sanctions">Sanctions</option>
                                </select>
                                <select value={compForm.data.status} onChange={(e) => compForm.setData('status', e.target.value)} className="h-9 rounded-md border border-input bg-background px-2 text-xs">
                                    <option value="clear">Clear</option><option value="potential_match">Potential Match</option><option value="certified">Certified</option>
                                </select>
                                <Button type="submit" size="sm" disabled={compForm.processing}>Record Screening</Button>
                            </form>
                        )}
                        <div className="space-y-1.5 text-xs">
                            {complianceScreenings.map((s: any) => <div key={s.id} className="flex justify-between rounded border p-2"><span className="uppercase">{s.screening_type}</span><Badge variant="outline">{s.status}</Badge></div>)}
                        </div>
                    </CardContent>
                </Card>
            )}

            {activeTab === 'Credit Investigation' && (
                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader><CardTitle className="text-sm">Credit Bureau Verifications ({verifications.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-3">
                            {capabilities.verify && (
                                <form onSubmit={(e) => { e.preventDefault(); verForm.post(`/lending/applications/${opportunity.id}/verifications`); }} className="grid gap-2 sm:grid-cols-2">
                                    <select value={verForm.data.provider} onChange={(e) => verForm.setData('provider', e.target.value)} className="h-9 rounded-md border border-input bg-background px-2 text-xs">
                                        <option value="CIC">CIC</option><option value="CRIF">CRIF</option><option value="NFIS">NFIS</option><option value="BAP">BAP</option><option value="Bank">Bank</option>
                                    </select>
                                    <Input value={verForm.data.reference_no} onChange={(e) => verForm.setData('reference_no', e.target.value)} placeholder="Reference #" className="h-9 text-xs" />
                                    <div className="sm:col-span-2"><Button type="submit" size="sm" disabled={verForm.processing}>Log Verification</Button></div>
                                </form>
                            )}
                            {verifications.map((v: any) => <div key={v.id} className="flex justify-between rounded border p-2 text-xs"><span>{v.provider} {v.reference_no}</span><Badge variant="outline">{v.status}</Badge></div>)}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-sm">
                                Investigations ({investigations.filter((i: any) => i.appointment_status !== 'rescheduled').length}) &amp; External CI ({externalCiReports.length})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {capabilities.investigate && (
                                <form onSubmit={(e) => { e.preventDefault(); invForm.post(`/lending/applications/${opportunity.id}/investigations`); }} className="grid gap-2 sm:grid-cols-2">
                                    <select value={invForm.data.investigation_type} onChange={(e) => invForm.setData('investigation_type', e.target.value)} className="h-9 rounded-md border border-input bg-background px-2 text-xs">
                                        <option value="internal">Internal CI</option><option value="external_business">External Business</option><option value="external_residence">External Residence</option>
                                    </select>
                                    <Input value={invForm.data.findings} onChange={(e) => invForm.setData('findings', e.target.value)} placeholder="Findings" className="h-9 text-xs" />
                                    <div className="sm:col-span-2"><Button type="submit" size="sm" disabled={invForm.processing}>Log Investigation</Button></div>
                                </form>
                            )}
                            {investigations
                                .filter((i: any) => i.appointment_status !== 'rescheduled')
                                .map((i: any) => (
                                    <div key={i.id} className="flex items-center justify-between rounded border p-2 text-xs">
                                        <div>
                                            <span className="font-medium capitalize">{String(i.investigation_type ?? '').replace(/_/g, ' ')}</span>
                                            {i.scheduled_date && (
                                                <span className="ml-2 text-muted-foreground">{String(i.scheduled_date).slice(0, 10)}</span>
                                            )}
                                        </div>
                                        <Badge variant="outline">{i.status}</Badge>
                                    </div>
                                ))}
                        </CardContent>
                    </Card>
                </div>
            )}

            {activeTab === 'Financial Assessment' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">Financial Assessments ({financialAssessments.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-3">
                        {capabilities.assess && (
                            <form onSubmit={(e) => { e.preventDefault(); finForm.post(`/lending/applications/${opportunity.id}/financial-assessments`); }} className="grid gap-2 sm:grid-cols-3">
                                <Input type="number" step="0.01" value={finForm.data.gross_income} onChange={(e) => finForm.setData('gross_income', e.target.value)} placeholder="Gross Income" />
                                <Input type="number" step="0.01" value={finForm.data.operating_expenses} onChange={(e) => finForm.setData('operating_expenses', e.target.value)} placeholder="Operating Expenses" />
                                <Input type="number" step="0.01" value={finForm.data.net_cash_flow} onChange={(e) => finForm.setData('net_cash_flow', e.target.value)} placeholder="Net Cash Flow" />
                                <div className="sm:col-span-3"><Button type="submit" size="sm" disabled={finForm.processing}>Save Financial Assessment</Button></div>
                            </form>
                        )}
                        {financialAssessments.map((f: any) => <div key={f.id} className="rounded border p-2 text-xs">v{f.version_no} — Net Cash Flow: {f.net_cash_flow ?? '—'}</div>)}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'Credit Approval' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">Credit Committee Decisions ({committeeReviews.length}) &amp; CAM ({creditMemos.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-3">
                        {capabilities.decide_committee && (
                            <form onSubmit={(e) => { e.preventDefault(); comForm.post(`/lending/applications/${opportunity.id}/committee-decisions`); }} className="grid gap-2 sm:grid-cols-3">
                                <select value={comForm.data.decision} onChange={(e) => comForm.setData('decision', e.target.value)} className="h-9 rounded-md border border-input bg-background px-2 text-xs">
                                    <option value="approved">Approved</option><option value="conditionally_approved">Conditionally Approved</option><option value="deferred">Deferred</option><option value="rejected">Rejected</option>
                                </select>
                                <Input value={comForm.data.decision_notes} onChange={(e) => comForm.setData('decision_notes', e.target.value)} placeholder="Decision notes" className="sm:col-span-2" />
                                <div className="sm:col-span-3"><Button type="submit" size="sm" disabled={comForm.processing}>Record Committee Decision</Button></div>
                            </form>
                        )}
                        {committeeReviews.map((r: any) => <div key={r.id} className="flex justify-between rounded border p-2 text-xs"><span>{r.decision_notes ?? 'Committee Review'}</span><Badge>{r.decision}</Badge></div>)}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'Insurance' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">Insurance Coordination ({insuranceRecords.length}) &amp; Pioneer ({pioneerDeclarations.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-3">
                        {capabilities.insurance && (
                            <form onSubmit={(e) => { e.preventDefault(); insForm.post(`/lending/applications/${opportunity.id}/insurance`); }} className="grid gap-2 sm:grid-cols-3">
                                <Input value={insForm.data.provider_or_broker} onChange={(e) => insForm.setData('provider_or_broker', e.target.value)} required />
                                <Input value={insForm.data.policy_number} onChange={(e) => insForm.setData('policy_number', e.target.value)} placeholder="Policy #" />
                                <select value={insForm.data.status} onChange={(e) => insForm.setData('status', e.target.value)} className="h-9 rounded-md border border-input bg-background px-2 text-xs">
                                    <option value="pending_check">Pending Check</option><option value="quoted">Quoted</option><option value="policy_confirmed">Policy Confirmed</option>
                                </select>
                                <div className="sm:col-span-3"><Button type="submit" size="sm" disabled={insForm.processing}>Save Insurance Record</Button></div>
                            </form>
                        )}
                        {insuranceRecords.map((ir: any) => <div key={ir.id} className="flex justify-between rounded border p-2 text-xs"><span>{ir.provider_or_broker} ({ir.policy_number ?? 'No policy #'})</span><Badge variant="outline">{ir.status}</Badge></div>)}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'Loan Documentation' && (
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <div>
                            <CardTitle className="text-sm">Contract &amp; Loan Documentation ({documentations.length})</CardTitle>
                            <CardDescription>Prepare contract references, record client confirmation &amp; signing, and attach draft/signed contracts.</CardDescription>
                        </div>
                        {capabilities.documentation && opportunity.opportunity_stage === 'contracted' && (
                            <Button
                                type="button"
                                size="sm"
                                variant="secondary"
                                onClick={() => router.post(`/opportunities/${opportunity.id}/transition`, { stage: 'awaiting_insurance', version_lock: opportunity.version_lock })}
                            >
                                Proceed to Processing Insurance
                            </Button>
                        )}
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {capabilities.documentation && (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    docForm.post(`/lending/applications/${opportunity.id}/documentation`, { forceFormData: true });
                                }}
                                className="grid gap-3 sm:grid-cols-3"
                            >
                                <div><Label className="text-xs">LCPS Ref #</Label><Input value={docForm.data.lcps_reference} onChange={(e) => docForm.setData('lcps_reference', e.target.value)} placeholder="LCPS Ref #" /></div>
                                <div><Label className="text-xs">TILA Ref #</Label><Input value={docForm.data.tila_reference} onChange={(e) => docForm.setData('tila_reference', e.target.value)} placeholder="TILA Ref #" /></div>
                                <div><Label className="text-xs">NOA Ref #</Label><Input value={docForm.data.noa_reference} onChange={(e) => docForm.setData('noa_reference', e.target.value)} placeholder="NOA Ref #" /></div>
                                <div>
                                    <Label className="text-xs">Client Confirmation</Label>
                                    <select value={docForm.data.client_approval_status} onChange={(e) => docForm.setData('client_approval_status', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                        <option value="pending">Pending</option>
                                        <option value="email_sent">Email Sent</option>
                                        <option value="client_approved">Client Approved</option>
                                        <option value="declined">Declined / Return for Correction</option>
                                    </select>
                                </div>
                                <div>
                                    <Label className="text-xs">Signing Status</Label>
                                    <select value={docForm.data.signing_status} onChange={(e) => docForm.setData('signing_status', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                        <option value="pending">Pending</option>
                                        <option value="scheduled">Scheduled</option>
                                        <option value="signed">Signed</option>
                                    </select>
                                </div>
                                <div>
                                    <Label className="text-xs">Notarization</Label>
                                    <select value={docForm.data.notarization_status} onChange={(e) => docForm.setData('notarization_status', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                        <option value="pending">Pending</option>
                                        <option value="notarized">Notarized</option>
                                        <option value="uploaded">Uploaded</option>
                                    </select>
                                </div>
                                <div>
                                    <Label className="text-xs">Contract Attachment Type</Label>
                                    <select value={docForm.data.contract_stage} onChange={(e) => docForm.setData('contract_stage', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                        <option value="draft_contract">Draft Contract</option>
                                        <option value="signed_contract">Signed Contract</option>
                                    </select>
                                </div>
                                <div className="sm:col-span-2">
                                    <Label className="text-xs">Upload Draft / Signed Contract</Label>
                                    <Input type="file" onChange={(e) => docForm.setData('contract_file', e.target.files?.[0] ?? null)} />
                                </div>
                                <div className="sm:col-span-3">
                                    <Button type="submit" size="sm" disabled={docForm.processing}>Save Contract &amp; Documentation</Button>
                                </div>
                            </form>
                        )}
                        {documentations.map((d: any) => (
                            <div key={d.id} className="rounded border p-2.5 text-xs">
                                Client Confirmation: <Badge variant="outline">{d.client_approval_status}</Badge> • Signing: <Badge variant="outline">{d.signing_status}</Badge> • Notarization: <Badge variant="outline">{d.notarization_status ?? 'pending'}</Badge>
                            </div>
                        ))}
                        {documents.filter((doc: any) => doc.requirement_uuid === 'draft_contract' || doc.requirement_uuid === 'signed_contract').map((doc: any) => (
                            <div key={`contract-${doc.id}`} className="flex items-center justify-between rounded border p-2 text-xs">
                                <span>{doc.title} ({doc.reference_no} v{doc.current_version_no ?? 1})</span>
                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setPreviewDocId(doc.id);
                                            setPreviewOpen(true);
                                        }}
                                        className="text-primary hover:underline"
                                    >
                                        Preview
                                    </button>
                                    <a href={`/workflows/documents/${doc.id}/download`} className="text-primary hover:underline">Download</a>
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'Disbursement' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">Disbursement Requests ({disbursements.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {disbursements.map((d: any) => <div key={d.id} className="flex justify-between rounded border p-2"><span>{d.request_no}</span><Badge variant="outline">{d.status}</Badge></div>)}
                        <Link href="/lending/servicing"><Button size="sm" variant="outline">Open Loan Servicing &amp; Disbursement</Button></Link>
                    </CardContent>
                </Card>
            )}

            {activeTab === 'Tasks' && (
                <Card><CardHeader><CardTitle className="text-sm">Tasks ({tasks.length})</CardTitle></CardHeader><CardContent className="space-y-2 text-xs">{tasks.map((t: any) => <div key={t.id} className="rounded border p-2">{t.title} — {t.status}</div>)}<Link href="/workflows/tasks"><Button size="sm" variant="outline">Open Task Inbox</Button></Link></CardContent></Card>
            )}

            {activeTab === 'Activities' && (
                <Card><CardHeader><CardTitle className="text-sm">Scheduled Activities ({activities.length})</CardTitle></CardHeader><CardContent className="space-y-2 text-xs">{activities.map((a: any) => <div key={a.id} className="rounded border p-2">{a.summary ?? a.activity_type} — {a.status}</div>)}<Link href="/workflows/activities"><Button size="sm" variant="outline">Open Activity Calendar</Button></Link></CardContent></Card>
            )}

            {activeTab === 'Communications' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">Communication Logs ({communications.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-3">
                        <form onSubmit={(e) => { e.preventDefault(); commForm.post('/operations/communications', { onSuccess: () => commForm.reset('summary') }); }} className="grid gap-2 sm:grid-cols-4">
                            <select value={commForm.data.channel} onChange={(e) => commForm.setData('channel', e.target.value)} className="h-9 rounded-md border border-input bg-background px-2 text-xs">
                                <option value="phone">Phone</option><option value="email">Email</option><option value="sms">SMS</option><option value="field_visit">Field Visit</option>
                            </select>
                            <Input value={commForm.data.summary} onChange={(e) => commForm.setData('summary', e.target.value)} placeholder="Log interaction..." className="sm:col-span-2" required />
                            <Button type="submit" size="sm" disabled={commForm.processing}>Log Interaction</Button>
                        </form>
                        {communications.map((c: any) => <div key={c.id} className="rounded border p-2 text-xs"><p className="font-semibold uppercase">{c.channel} ({c.direction})</p><p>{c.summary}</p></div>)}
                    </CardContent>
                </Card>
            )}

            {activeTab === 'History' && (
                <Card>
                    <CardHeader><CardTitle className="text-sm">Handoffs ({handoffs.length}) &amp; Immutable Audit Trail ({history.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {handoffs.map((h: any) => (
                            <div key={`h-${h.id}`} className="flex items-center justify-between rounded border p-2">
                                <span>Handoff: {h.from_department?.name ?? 'Start'} &rarr; {h.to_department?.name} ({h.status})</span>
                                {capabilities.acknowledge_handoff && h.status === 'pending' && (
                                    <Button size="sm" variant="outline" onClick={() => router.post(`/lending/handoffs/${h.id}/acknowledge`)}>Acknowledge</Button>
                                )}
                            </div>
                        ))}
                        {history.map((h: any) => <div key={h.id} className="flex justify-between rounded border p-2"><span>{h.action}</span><span className="text-muted-foreground">{h.actor?.name ?? 'System'} • {formatDateTimeManila(h.created_at)}</span></div>)}
                    </CardContent>
                </Card>
            )}
            <DocumentPreviewModal
                open={previewOpen}
                onOpenChange={setPreviewOpen}
                initialDocumentId={previewDocId}
                items={galleryItems}
            />
        </PageContainer>
    );
}
