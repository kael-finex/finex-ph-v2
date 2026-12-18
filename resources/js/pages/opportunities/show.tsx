import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { OpportunityActivityPanel } from '@/components/opportunities/OpportunityActivityPanel';
import { OpportunityDocumentWorkspace } from '@/components/opportunities/OpportunityDocumentWorkspace';
import { OpportunityLifecycleStepper } from '@/components/opportunities/OpportunityLifecycleStepper';
import { OpportunityOverview } from '@/components/opportunities/OpportunityOverview';
import { OpportunityRecordHeader } from '@/components/opportunities/OpportunityRecordHeader';
import { OpportunityWorkflowMilestones } from '@/components/opportunities/OpportunityWorkflowMilestones';
import { OpportunityWorkspaceNavigation } from '@/components/opportunities/OpportunityWorkspaceNavigation';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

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

type OpportunityTab = (typeof TABS)[number];

export default function OpportunityShow({
    opportunity,
    linkedLead = null,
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
    const STAGE_DEFAULT_TAB: Record<string, OpportunityTab> = {
        review: 'Overview',
        verification: 'KYC & Compliance',
        for_schedule: 'Credit Investigation',
        scheduled: 'Credit Investigation',
        analysis_compliance: 'Financial Assessment',
        for_approval: 'Credit Approval',
        final_requirements: 'Requirements & Documents',
        processing_contract: 'Loan Documentation',
        processing_insurance: 'Insurance',
        disbursement: 'Disbursement',
        closeout: 'Loan Documentation',
        closed: 'Overview',
        lost: 'Overview',
    };

    const storageKey = `finex.opp.${opportunity.id}.tab`;
    const resolveInitialTab = (): OpportunityTab => {
        if (typeof window === 'undefined') return 'Overview';
        const requested = new URLSearchParams(window.location.search).get('tab');
        if (requested && (TABS as readonly string[]).includes(requested)) {
            return requested as OpportunityTab;
        }
        try {
            const saved = window.localStorage.getItem(storageKey);
            if (saved && (TABS as readonly string[]).includes(saved)) {
                return saved as OpportunityTab;
            }
        } catch {
            // ignore storage errors
        }
        return STAGE_DEFAULT_TAB[opportunity.canonical_opportunity_stage ?? opportunity.opportunity_stage] ?? 'Overview';
    };

    const [activeTab, setActiveTabState] = useState<OpportunityTab>(resolveInitialTab);
    const [activityOpen, setActivityOpen] = useState<boolean>(true);
    const [previewOpen, setPreviewOpen] = useState(false);
    const [previewDocId, setPreviewDocId] = useState<number | null>(null);

    const setActiveTab = (tab: string) => {
        if (!(TABS as readonly string[]).includes(tab)) return;
        const next = tab as OpportunityTab;
        setActiveTabState(next);
        if (typeof window !== 'undefined') {
            try {
                window.localStorage.setItem(storageKey, next);
            } catch {
                // ignore
            }
            const url = new URL(window.location.href);
            url.searchParams.set('tab', next);
            window.history.pushState({ tab: next }, '', url.toString());
        }
    };

    useEffect(() => {
        const onPopState = () => {
            const param = new URLSearchParams(window.location.search).get('tab');
            if (param && (TABS as readonly string[]).includes(param)) {
                setActiveTabState(param as OpportunityTab);
            }
        };
        window.addEventListener('popstate', onPopState);
        return () => window.removeEventListener('popstate', onPopState);
    }, []);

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

    const activeInvestigations = useMemo(
        () => (investigations ?? []).filter((i: any) => i.appointment_status !== 'rescheduled'),
        [investigations],
    );

    const navCounters = useMemo<Record<string, number>>(() => ({
        'Requirements & Documents': Math.max(0, (progress?.mandatory_total ?? 0) - (progress?.mandatory_completed ?? 0)),
        'Credit Investigation': activeInvestigations.length,
        'Credit Approval': (committeeReviews ?? []).length,
        Tasks: (tasks ?? []).filter((t: any) => t.status !== 'completed').length,
        Communications: (communications ?? []).length,
    }), [progress, activeInvestigations, committeeReviews, tasks, communications]);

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
        pdc_collection_status: string;
        notarization_status: string;
        physical_custody_location: string;
        physical_file_transferred: boolean;
        amla_reported: boolean;
        cic_reported: boolean;
        dst_reported: boolean;
        approval_notification_sent: boolean;
        insurance_quote_confirmed: boolean;
        contract_stage: string;
        contract_file: File | null;
    }>({
        lcps_reference: documentations[0]?.lcps_reference ?? '',
        tila_reference: documentations[0]?.tila_reference ?? '',
        noa_reference: documentations[0]?.noa_reference ?? '',
        client_approval_status: documentations[0]?.client_approval_status ?? 'pending',
        signing_status: documentations[0]?.signing_status ?? 'pending',
        pdc_collection_status: documentations[0]?.pdc_collection_status ?? 'pending',
        notarization_status: documentations[0]?.notarization_status ?? 'pending',
        physical_custody_location: documentations[0]?.physical_custody_location ?? '',
        physical_file_transferred: Boolean(documentations[0]?.physical_file_transferred_at),
        amla_reported: Boolean(documentations[0]?.amla_reported),
        cic_reported: Boolean(documentations[0]?.cic_reported),
        dst_reported: Boolean(documentations[0]?.dst_reported),
        approval_notification_sent: Boolean(opportunity.approval_notification_sent_at),
        insurance_quote_confirmed: Boolean(opportunity.insurance_quote_confirmed_at),
        contract_stage: 'draft_contract',
        contract_file: null,
    });
    const commForm = useForm({ loan_application_id: opportunity.id, client_id: opportunity.primary_client_id, channel: 'phone', direction: 'outbound', summary: '' });

    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title={`${opportunity.application_no} — Opportunity`} />

            <OpportunityRecordHeader
                opportunity={opportunity}
                stages={stages}
                progress={progress}
                activityOpen={activityOpen}
                onToggleActivity={() => setActivityOpen((v) => !v)}
            />

            <OpportunityLifecycleStepper
                stages={stages}
                currentStage={opportunity.canonical_opportunity_stage ?? opportunity.opportunity_stage}
                onSelectSection={setActiveTab}
            />

            <OpportunityWorkflowMilestones opportunity={opportunity} canRecord={Boolean(capabilities?.record_milestone)} />

            <div className="flex flex-col gap-4 lg:flex-row lg:items-start">
                <OpportunityWorkspaceNavigation
                    activeTab={activeTab}
                    onSelectTab={setActiveTab}
                    counters={navCounters}
                />

                <main className="min-w-0 flex-1 space-y-4">
                    {activeTab === 'Overview' && (
                        <OpportunityOverview
                            opportunity={opportunity}
                            progress={progress}
                            checklistGroupSummary={checklistGroupSummary}
                            kycProfile={kycProfile}
                            complianceScreenings={complianceScreenings}
                            investigations={investigations}
                            financialAssessments={financialAssessments}
                            creditMemos={creditMemos}
                            committeeReviews={committeeReviews}
                            documentations={documentations}
                            insuranceRecords={insuranceRecords}
                            disbursements={disbursements}
                            loanAccount={loanAccount}
                            tasks={tasks}
                            onSelectTab={setActiveTab}
                        />
                    )}

                    {activeTab === 'Client & Business' && (
                        <Card>
                            <CardHeader><CardTitle className="text-sm">Client &amp; Business Profile</CardTitle></CardHeader>
                            <CardContent className="grid gap-3 text-sm sm:grid-cols-2">
                                <div><span className="text-xs text-muted-foreground">Client Code</span><p className="font-mono font-medium">{opportunity.primary_client?.client_code ?? 'Not Set'}</p></div>
                                <div><span className="text-xs text-muted-foreground">Client Name</span><p className="font-medium">{opportunity.primary_client?.display_name ?? 'Not Available'}</p></div>
                                <div><span className="text-xs text-muted-foreground">Industry</span><p>{opportunity.industry?.name ?? 'Not Set'}</p></div>
                                <div><span className="text-xs text-muted-foreground">Lead Reference</span><p className="font-mono">{opportunity.lead?.lead_code ?? 'Direct Application'}</p></div>
                                <div className="sm:col-span-2 pt-2">
                                    <Link href={`/lending/clients/${opportunity.primary_client_id}`}>
                                        <Button size="sm" variant="outline">Open Full Client Profile</Button>
                                    </Link>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Loan Application' && (
                        <Card>
                            <CardHeader><CardTitle className="text-sm">Application Terms &amp; Computations ({calculations.length})</CardTitle></CardHeader>
                            <CardContent className="grid gap-3 text-sm sm:grid-cols-2">
                                <div><span className="text-xs text-muted-foreground">Loan Product</span><p className="font-medium">{opportunity.loan_product_name ?? 'Not Set'}</p></div>
                                <div><span className="text-xs text-muted-foreground">Requested Amount</span><p className="font-semibold tabular-nums">{opportunity.requested_amount ? formatPhp(opportunity.requested_amount) : 'Not Set'}</p></div>
                                <div><span className="text-xs text-muted-foreground">Loan Purpose</span><p>{opportunity.loan_purpose ?? 'Not Set'}</p></div>
                                <div><span className="text-xs text-muted-foreground">Requested Term</span><p>{opportunity.requested_term_months ? `${opportunity.requested_term_months} months` : 'Not Set'}</p></div>
                                <div className="sm:col-span-2 pt-2">
                                    <Link href={`/lending/applications/${opportunity.id}`}>
                                        <Button size="sm" variant="outline">Open Application &amp; Computation Workspace</Button>
                                    </Link>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Requirements & Documents' && (
                        <OpportunityDocumentWorkspace
                            opportunityId={opportunity.id}
                            opportunityStatus={opportunity.status}
                            returnSummary={opportunity.return_summary ?? null}
                            linkedLead={linkedLead}
                            checklist={checklist}
                            checklistGroupSummary={checklistGroupSummary}
                            galleryItems={galleryItems}
                            canSelectApprovalRequirements={Boolean(capabilities?.select_approval_requirements)}
                            canReturnToLeads={Boolean(capabilities?.return_to_leads)}
                            onOpenPreview={(docId) => {
                                setPreviewDocId(docId);
                                setPreviewOpen(true);
                            }}
                        />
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
                                    {complianceScreenings.length === 0 ? (
                                        <p className="text-muted-foreground">No compliance screenings recorded yet.</p>
                                    ) : (
                                        complianceScreenings.map((s: any) => (
                                            <div key={s.id} className="flex justify-between rounded border p-2">
                                                <span className="uppercase">{s.screening_type}</span>
                                                <Badge variant="outline">{formatStatusLabel(s.status)}</Badge>
                                            </div>
                                        ))
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Credit Investigation' && (
                        <div className="grid gap-4 md:grid-cols-2">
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
                                    {verifications.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">No bureau verifications logged.</p>
                                    ) : (
                                        verifications.map((v: any) => (
                                            <div key={v.id} className="flex justify-between rounded border p-2 text-xs">
                                                <span>{v.provider} {v.reference_no}</span>
                                                <Badge variant="outline">{formatStatusLabel(v.status)}</Badge>
                                            </div>
                                        ))
                                    )}
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader className="flex flex-row items-center justify-between">
                                    <CardTitle className="text-sm">Investigations ({activeInvestigations.length}) &amp; External CI ({externalCiReports.length})</CardTitle>
                                    <Link href="/workflows/activities"><Button size="sm" variant="outline" className="h-7 text-xs">Calendar</Button></Link>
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
                                    {activeInvestigations.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">No active investigations.</p>
                                    ) : (
                                        activeInvestigations.map((i: any) => (
                                            <div key={i.id} className="flex items-center justify-between rounded border p-2 text-xs">
                                                <div>
                                                    <span className="font-medium">{formatStatusLabel(i.investigation_type)}</span>
                                                    {i.scheduled_date && (
                                                        <span className="ml-2 text-muted-foreground">{String(i.scheduled_date).slice(0, 10)}</span>
                                                    )}
                                                </div>
                                                <Badge variant="outline">{formatStatusLabel(i.status)}</Badge>
                                            </div>
                                        ))
                                    )}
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
                                {financialAssessments.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">No financial assessments recorded yet.</p>
                                ) : (
                                    financialAssessments.map((f: any) => (
                                        <div key={f.id} className="flex justify-between rounded border p-2 text-xs">
                                            <span>Version {f.version_no}</span>
                                            <span className="font-semibold tabular-nums">Net Cash Flow: {f.net_cash_flow ? formatPhp(f.net_cash_flow) : 'Not Set'}</span>
                                        </div>
                                    ))
                                )}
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
                                {committeeReviews.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">No committee decisions recorded yet.</p>
                                ) : (
                                    committeeReviews.map((r: any) => (
                                        <div key={r.id} className="flex justify-between rounded border p-2 text-xs">
                                            <span>{r.decision_notes ?? 'Committee Review'}</span>
                                            <Badge>{formatStatusLabel(r.decision)}</Badge>
                                        </div>
                                    ))
                                )}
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
                                {insuranceRecords.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">No insurance records created yet.</p>
                                ) : (
                                    insuranceRecords.map((ir: any) => (
                                        <div key={ir.id} className="flex justify-between rounded border p-2 text-xs">
                                            <span>{ir.provider_or_broker} ({ir.policy_number ?? 'No policy #'})</span>
                                            <Badge variant="outline">{formatStatusLabel(ir.status)}</Badge>
                                        </div>
                                    ))
                                )}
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
                                {capabilities.documentation && (opportunity.canonical_opportunity_stage ?? opportunity.opportunity_stage) === 'processing_contract' && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="secondary"
                                        onClick={() => router.post(`/opportunities/${opportunity.id}/transition`, { stage: 'processing_insurance', version_lock: opportunity.version_lock })}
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
                                            <Label className="text-xs">PDC Collection</Label>
                                            <select value={docForm.data.pdc_collection_status} onChange={(e) => docForm.setData('pdc_collection_status', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                                <option value="pending">Pending</option>
                                                <option value="collected">Collected</option>
                                                <option value="encoded">Encoded</option>
                                            </select>
                                        </div>
                                        <div className="sm:col-span-2">
                                            <Label className="text-xs">Physical Custody Location</Label>
                                            <Input value={docForm.data.physical_custody_location} onChange={(e) => docForm.setData('physical_custody_location', e.target.value)} placeholder="Vault / file room reference" />
                                        </div>
                                        <div className="sm:col-span-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                                            <label className="flex items-center gap-2 text-xs"><Checkbox checked={docForm.data.physical_file_transferred} onCheckedChange={(v) => docForm.setData('physical_file_transferred', v === true)} /> Physical file transferred</label>
                                            <label className="flex items-center gap-2 text-xs"><Checkbox checked={docForm.data.amla_reported} onCheckedChange={(v) => docForm.setData('amla_reported', v === true)} /> AMLA reported</label>
                                            <label className="flex items-center gap-2 text-xs"><Checkbox checked={docForm.data.cic_reported} onCheckedChange={(v) => docForm.setData('cic_reported', v === true)} /> CIC reported</label>
                                            <label className="flex items-center gap-2 text-xs"><Checkbox checked={docForm.data.dst_reported} onCheckedChange={(v) => docForm.setData('dst_reported', v === true)} /> DST reported</label>
                                            <label className="flex items-center gap-2 text-xs"><Checkbox checked={docForm.data.approval_notification_sent} onCheckedChange={(v) => docForm.setData('approval_notification_sent', v === true)} /> Approval notice sent</label>
                                            <label className="flex items-center gap-2 text-xs"><Checkbox checked={docForm.data.insurance_quote_confirmed} onCheckedChange={(v) => docForm.setData('insurance_quote_confirmed', v === true)} /> Insurance quote confirmed</label>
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
                                        Client Confirmation: <Badge variant="outline">{formatStatusLabel(d.client_approval_status)}</Badge> • Signing: <Badge variant="outline">{formatStatusLabel(d.signing_status)}</Badge> • Notarization: <Badge variant="outline">{formatStatusLabel(d.notarization_status ?? 'pending')}</Badge>
                                    </div>
                                ))}
                                {documents.filter((doc: any) => doc.requirement_uuid === 'draft_contract' || doc.requirement_uuid === 'signed_contract').map((doc: any) => (
                                    <div key={`contract-${doc.id}`} className="flex items-center justify-between rounded border p-2 text-xs">
                                        <span>{doc.title} ({doc.reference_no} v{doc.current_version_no ?? 1})</span>
                                        <div className="flex items-center gap-2">
                                            <button type="button" onClick={() => { setPreviewDocId(doc.id); setPreviewOpen(true); }} className="text-primary hover:underline">Preview</button>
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
                                {disbursements.length === 0 ? (
                                    <p className="text-muted-foreground">No disbursement requests prepared yet.</p>
                                ) : (
                                    disbursements.map((d: any) => (
                                        <div key={d.id} className="flex justify-between rounded border p-2">
                                            <span>{d.request_no}</span>
                                            <Badge variant="outline">{formatStatusLabel(d.status)}</Badge>
                                        </div>
                                    ))
                                )}
                                <Link href="/lending/servicing"><Button size="sm" variant="outline">Open Loan Servicing &amp; Disbursement</Button></Link>
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Tasks' && (
                        <Card>
                            <CardHeader><CardTitle className="text-sm">Tasks ({tasks.length})</CardTitle></CardHeader>
                            <CardContent className="space-y-2 text-xs">
                                {tasks.length === 0 ? <p className="text-muted-foreground">No tasks linked.</p> : tasks.map((t: any) => <div key={t.id} className="flex justify-between rounded border p-2"><span>{t.title}</span><Badge variant="outline">{formatStatusLabel(t.status)}</Badge></div>)}
                                <Link href="/workflows/tasks"><Button size="sm" variant="outline">Open Task Inbox</Button></Link>
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Activities' && (
                        <Card>
                            <CardHeader><CardTitle className="text-sm">Scheduled Activities ({activities.length})</CardTitle></CardHeader>
                            <CardContent className="space-y-2 text-xs">
                                {activities.length === 0 ? <p className="text-muted-foreground">No activities scheduled.</p> : activities.map((a: any) => <div key={a.id} className="flex justify-between rounded border p-2"><span>{a.summary ?? a.activity_type}</span><Badge variant="outline">{formatStatusLabel(a.status)}</Badge></div>)}
                                <Link href="/workflows/activities"><Button size="sm" variant="outline">Open Activity Calendar</Button></Link>
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'History' && (
                        <Card>
                            <CardHeader><CardTitle className="text-sm">Handoffs ({handoffs.length}) &amp; Immutable Audit Trail ({history.length})</CardTitle></CardHeader>
                            <CardContent className="space-y-2 text-xs">
                                {handoffs.map((h: any) => (
                                    <div key={`h-${h.id}`} className="flex items-center justify-between rounded border p-2">
                                        <span>Handoff: {h.from_department?.name ?? 'Start'} &rarr; {h.to_department?.name} ({formatStatusLabel(h.status)})</span>
                                        {capabilities.acknowledge_handoff && h.status === 'pending' && (
                                            <Button size="sm" variant="outline" onClick={() => router.post(`/lending/handoffs/${h.id}/acknowledge`)}>Acknowledge</Button>
                                        )}
                                    </div>
                                ))}
                                {history.map((h: any) => <div key={h.id} className="flex justify-between rounded border p-2"><span>{formatStatusLabel(h.action)}</span><span className="text-muted-foreground">{h.actor?.name ?? 'System'} • {formatDateTimeManila(h.created_at)}</span></div>)}
                            </CardContent>
                        </Card>
                    )}
                </main>

                {activityOpen && (
                    <OpportunityActivityPanel
                        opportunity={opportunity}
                        history={history}
                        tasks={tasks}
                        communications={communications}
                    />
                )}
            </div>

            <DocumentPreviewModal
                open={previewOpen}
                onOpenChange={setPreviewOpen}
                initialDocumentId={previewDocId}
                items={galleryItems}
            />
        </PageContainer>
    );
}
