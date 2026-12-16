import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowRightCircle, CalendarClock, CheckCircle2, History, MessageSquare, PhoneCall, Save } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { LeadActivityPanel } from '@/components/crm/leads/LeadActivityPanel';
import { LeadDocumentWorkspace } from '@/components/crm/leads/LeadDocumentWorkspace';
import { LeadLifecycleStepper } from '@/components/crm/leads/LeadLifecycleStepper';
import { LeadOverview } from '@/components/crm/leads/LeadOverview';
import { LeadRecordHeader } from '@/components/crm/leads/LeadRecordHeader';
import { LeadWorkspaceNavigation } from '@/components/crm/leads/LeadWorkspaceNavigation';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { SearchableIndustryCombobox } from '@/components/lending/SearchableIndustryCombobox';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

export default function CrmLeadShow({
    lead,
    stages,
    industries,
    users,
    potentialDuplicates = [],
    matchingClients = [],
    history = [],
    checklistItems = [],
    checklistSummary,
    endorsementMissingCount = 0,
    canVerifyChecklist = false,
}: {
    lead: any;
    stages: Array<any>;
    industries: Array<any>;
    users: Array<any>;
    potentialDuplicates?: Array<any>;
    matchingClients?: Array<any>;
    history?: Array<any>;
    checklistItems?: Array<any>;
    checklistSummary?: any;
    endorsementMissingCount?: number;
    canVerifyChecklist?: boolean;
}) {
    const [activeTab, setActiveTab] = useState<string>('Overview');
    const [activityOpen, setActivityOpen] = useState<boolean>(true);
    const [confirmIndustryModal, setConfirmIndustryModal] = useState<boolean>(false);
    const [lostModalOpen, setLostModalOpen] = useState<boolean>(false);
    const [lostReason, setLostReason] = useState<string>('');
    const [previewOpen, setPreviewOpen] = useState<boolean>(false);
    const [previewDocId, setPreviewDocId] = useState<number | null>(null);

    const [commChannel, setCommChannel] = useState<'phone' | 'sms' | 'email' | 'field_visit' | 'letter'>('phone');
    const [commDirection, setCommDirection] = useState<'outbound' | 'inbound'>('outbound');
    const [commSummary, setCommSummary] = useState<string>('');
    const [commError, setCommError] = useState<string | null>(null);
    const [commSubmitting, setCommSubmitting] = useState<boolean>(false);

    const form = useForm({
        first_name: lead.first_name ?? '',
        last_name: lead.last_name ?? '',
        company_or_name: lead.company_or_name ?? '',
        contact_person: lead.contact_person ?? '',
        email: lead.email ?? '',
        phone: lead.phone ?? '',
        business_address: lead.business_address ?? '',
        industry_id: lead.industry_id ? String(lead.industry_id) : '',
        business_entity_type: lead.business_entity_type ?? '',
        estimated_amount: lead.estimated_amount ?? '',
        loan_purpose: lead.loan_purpose ?? '',
        priority: lead.priority ?? 'normal',
        assigned_cro_id: lead.assigned_cro_id ? String(lead.assigned_cro_id) : '',
        next_follow_up_at: lead.next_follow_up_at ? String(lead.next_follow_up_at).slice(0, 16) : '',
        first_call_notes: lead.first_call_notes ?? '',
        borrowing_data_notes: lead.borrowing_data_notes ?? '',
    });

    useEffect(() => {
        if (typeof window === 'undefined') return;
        const params = new URLSearchParams(window.location.search);
        const tab = params.get('tab');
        if (tab) setActiveTab(tab);
    }, []);

    const selectTab = (tab: string) => {
        setActiveTab(tab);
        if (typeof window !== 'undefined') {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url.toString());
        }
    };

    const activeItems = useMemo(() => checklistItems.filter((item) => !item.superseded_at), [checklistItems]);
    const industryChanged = String(form.data.industry_id || '') !== String(lead.industry_id || '');

    const submitLeadUpdate = (skipConfirm = false) => {
        if (!skipConfirm && industryChanged && activeItems.length > 0) {
            setConfirmIndustryModal(true);
            return;
        }
        form.put(`/crm/leads/${lead.id}`, {
            preserveScroll: true,
            onSuccess: () => setConfirmIndustryModal(false),
        });
    };

    const galleryItems = useMemo<GalleryDocumentItem[]>(() => {
        return checklistItems
            .filter((item) => Boolean(item.document))
            .map((item) => {
                const doc = item.document;
                return {
                    documentId: doc.id,
                    checklistItemId: item.id,
                    referenceNo: doc.reference_no ?? `DOC-${doc.id}`,
                    title: item.title,
                    requirementCode: item.requirement_code,
                    requirementName: item.title,
                    packGroup: item.pack_group,
                    status: item.status,
                    currentVersionNo: doc.current_version_no ?? 1,
                    remarks: item.remarks,
                    versions: doc.versions ?? [],
                    reviews: doc.reviews ?? [],
                };
            });
    }, [checklistItems]);

    const communicationHistory = useMemo(
        () => history.filter((entry) => String(entry.action).includes('communication') || String(entry.action).includes('note')),
        [history],
    );

    const counters = useMemo(
        () => ({
            'Requirements & Documents': activeItems.length,
            Communications: communicationHistory.length,
            'Activity History': history.length,
        }),
        [activeItems.length, communicationHistory.length, history.length],
    );

    const handleLogCommunication = (e: React.FormEvent) => {
        e.preventDefault();
        if (!commSummary.trim()) return;
        setCommSubmitting(true);
        setCommError(null);
        router.post(
            '/operations/communications',
            {
                loan_application_id: lead.converted_opportunity_id ?? null,
                client_id: lead.converted_client_id ?? null,
                channel: commChannel,
                direction: commDirection,
                summary: `[Lead ${lead.lead_code}] ${commSummary.trim()}`,
            },
            {
                preserveScroll: true,
                onSuccess: () => setCommSummary(''),
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    setCommError(typeof first === 'string' ? first : 'Failed to log communication.');
                },
                onFinish: () => setCommSubmitting(false),
            },
        );
    };

    const renderEditableFormActions = () => (
        <div className="flex flex-wrap items-center justify-end gap-2 border-t border-border pt-4">
            <Button
                type="button"
                data-testid="save-lead-changes-btn"
                disabled={form.processing}
                onClick={() => submitLeadUpdate(false)}
                className="gap-1.5"
            >
                <Save className="h-3.5 w-3.5" />
                {form.processing ? 'Saving...' : 'Save Changes'}
            </Button>
        </div>
    );

    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title={`${lead.company_or_name} (${lead.lead_code}) | FINEX.PH`} />

            <LeadRecordHeader
                lead={lead}
                stages={stages}
                checklistSummary={checklistSummary}
                endorsementMissingCount={endorsementMissingCount}
                activityOpen={activityOpen}
                onToggleActivity={() => setActivityOpen((prev) => !prev)}
                onOpenLostModal={() => setLostModalOpen(true)}
            />

            <LeadLifecycleStepper stages={stages} currentStage={lead.stage} onSelectSection={selectTab} />

            <div className="flex flex-col gap-4 xl:flex-row xl:items-start">
                <div className="flex min-w-0 flex-1 flex-col gap-4 lg:flex-row lg:items-start">
                    <LeadWorkspaceNavigation activeTab={activeTab} onSelectTab={selectTab} counters={counters} />

                    <main className="min-w-0 flex-1 space-y-4">
                    {activeTab === 'Overview' && (
                        <LeadOverview
                            lead={lead}
                            stages={stages}
                            checklistSummary={checklistSummary}
                            endorsementMissingCount={endorsementMissingCount}
                            potentialDuplicates={potentialDuplicates}
                            matchingClients={matchingClients}
                            onSelectSection={selectTab}
                            onOpenLostModal={() => setLostModalOpen(true)}
                        />
                    )}

                    {activeTab === 'Contact Information' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Contact Information</CardTitle>
                                <CardDescription>Primary borrower contact details and assigned Client Relations Officer.</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="lead-first-name">First Name</Label>
                                        <Input
                                            id="lead-first-name"
                                            value={form.data.first_name}
                                            onChange={(e) => form.setData('first_name', e.target.value)}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="lead-last-name">Last Name</Label>
                                        <Input
                                            id="lead-last-name"
                                            value={form.data.last_name}
                                            onChange={(e) => form.setData('last_name', e.target.value)}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="lead-contact-person">Primary Contact Person</Label>
                                        <Input
                                            id="lead-contact-person"
                                            value={form.data.contact_person}
                                            onChange={(e) => form.setData('contact_person', e.target.value)}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="lead-phone">Contact Number</Label>
                                        <Input
                                            id="lead-phone"
                                            value={form.data.phone}
                                            onChange={(e) => form.setData('phone', e.target.value)}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="lead-email">Email Address</Label>
                                        <Input
                                            id="lead-email"
                                            type="email"
                                            value={form.data.email}
                                            onChange={(e) => form.setData('email', e.target.value)}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="lead-cro">Assigned CRO</Label>
                                        <select
                                            id="lead-cro"
                                            value={form.data.assigned_cro_id}
                                            onChange={(e) => form.setData('assigned_cro_id', e.target.value)}
                                            className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="">Unassigned</option>
                                            {users.map((u) => (
                                                <option key={u.id} value={String(u.id)}>
                                                    {u.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                </div>
                                {renderEditableFormActions()}
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Business Information' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Business Information</CardTitle>
                                <CardDescription>Registered business profile and industry classification for dynamic checklist rules.</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5 sm:col-span-2">
                                        <Label htmlFor="lead-company">Registered Business / Borrower Name</Label>
                                        <Input
                                            id="lead-company"
                                            value={form.data.company_or_name}
                                            onChange={(e) => form.setData('company_or_name', e.target.value)}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label>Industry Template</Label>
                                        <SearchableIndustryCombobox
                                            industries={industries}
                                            value={form.data.industry_id}
                                            onChange={(val) => form.setData('industry_id', val)}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="lead-entity-type">Business Entity Type</Label>
                                        <select
                                            id="lead-entity-type"
                                            value={form.data.business_entity_type}
                                            onChange={(e) => form.setData('business_entity_type', e.target.value)}
                                            className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="">Select entity type</option>
                                            <option value="sole_proprietorship">Sole Proprietorship</option>
                                            <option value="partnership">Partnership</option>
                                            <option value="corporation">Corporation</option>
                                            <option value="opc">One Person Corporation (OPC)</option>
                                            <option value="cooperative">Cooperative</option>
                                        </select>
                                    </div>
                                    <div className="space-y-1.5 sm:col-span-2">
                                        <Label htmlFor="lead-address">Business Address</Label>
                                        <Input
                                            id="lead-address"
                                            value={form.data.business_address}
                                            onChange={(e) => form.setData('business_address', e.target.value)}
                                        />
                                    </div>
                                </div>
                                {renderEditableFormActions()}
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Borrowing Requirements' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Borrowing Requirements</CardTitle>
                                <CardDescription>Requested loan amount, purpose, priority, and initial financial notes.</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="lead-amount">Requested Loan Amount (PHP)</Label>
                                        <Input
                                            id="lead-amount"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            value={form.data.estimated_amount}
                                            onChange={(e) => form.setData('estimated_amount', e.target.value)}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="lead-priority">Priority</Label>
                                        <select
                                            id="lead-priority"
                                            value={form.data.priority}
                                            onChange={(e) => form.setData('priority', e.target.value)}
                                            className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="low">Low</option>
                                            <option value="normal">Normal</option>
                                            <option value="high">High</option>
                                            <option value="urgent">Urgent</option>
                                        </select>
                                    </div>
                                    <div className="space-y-1.5 sm:col-span-2">
                                        <Label htmlFor="lead-purpose">Loan Purpose</Label>
                                        <Input
                                            id="lead-purpose"
                                            value={form.data.loan_purpose}
                                            onChange={(e) => form.setData('loan_purpose', e.target.value)}
                                        />
                                    </div>
                                    <div className="space-y-1.5 sm:col-span-2">
                                        <Label htmlFor="lead-borrowing-notes">Borrowing Data Notes</Label>
                                        <textarea
                                            id="lead-borrowing-notes"
                                            rows={4}
                                            value={form.data.borrowing_data_notes}
                                            onChange={(e) => form.setData('borrowing_data_notes', e.target.value)}
                                            className="w-full rounded-md border border-input bg-background p-3 text-sm"
                                        />
                                    </div>
                                </div>
                                {renderEditableFormActions()}
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Qualification & Interview' && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <PhoneCall className="h-4 w-4 text-primary" />
                                    Qualification & Initial Interview
                                </CardTitle>
                                <CardDescription>Record first call findings, eligibility observations, and next scheduled follow-up.</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="lead-next-followup">Next Follow-Up Date & Time</Label>
                                        <Input
                                            id="lead-next-followup"
                                            type="datetime-local"
                                            value={form.data.next_follow_up_at}
                                            onChange={(e) => form.setData('next_follow_up_at', e.target.value)}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label>Current Pipeline Stage</Label>
                                        <div className="flex h-9 items-center rounded-md border border-border bg-muted/40 px-3 text-sm font-medium">
                                            {formatStatusLabel(lead.stage)}
                                        </div>
                                    </div>
                                    <div className="space-y-1.5 sm:col-span-2">
                                        <Label htmlFor="lead-first-call">First Call / Interview Notes</Label>
                                        <textarea
                                            id="lead-first-call"
                                            rows={5}
                                            value={form.data.first_call_notes}
                                            onChange={(e) => form.setData('first_call_notes', e.target.value)}
                                            className="w-full rounded-md border border-input bg-background p-3 text-sm"
                                        />
                                    </div>
                                </div>
                                {renderEditableFormActions()}
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Requirements & Documents' && (
                        <LeadDocumentWorkspace
                            lead={lead}
                            checklistItems={checklistItems}
                            checklistSummary={checklistSummary}
                            canVerifyChecklist={canVerifyChecklist}
                            onPreviewItem={(item) => {
                                setPreviewDocId(item.document?.id ?? null);
                                setPreviewOpen(true);
                            }}
                            onOpenGallery={() => {
                                setPreviewDocId(galleryItems[0]?.documentId ?? null);
                                setPreviewOpen(true);
                            }}
                        />
                    )}

                    {activeTab === 'Conversion Readiness' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Conversion Readiness</CardTitle>
                                <CardDescription>Pre-conversion gate summary before creating a formal Lending Opportunity.</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div className="rounded-xl border border-border p-3">
                                        <p className="text-xs text-muted-foreground">Industry Assigned</p>
                                        <p className="mt-1 text-sm font-semibold">{lead.industry?.name ?? 'Pending'}</p>
                                    </div>
                                    <div className="rounded-xl border border-border p-3">
                                        <p className="text-xs text-muted-foreground">Missing Endorsement Docs</p>
                                        <p className="mt-1 text-sm font-semibold">{endorsementMissingCount}</p>
                                    </div>
                                    <div className="rounded-xl border border-border p-3">
                                        <p className="text-xs text-muted-foreground">Requested Amount</p>
                                        <p className="mt-1 text-sm font-semibold">{formatPhp(lead.estimated_amount ?? 0)}</p>
                                    </div>
                                </div>

                                {lead.converted_opportunity_id ? (
                                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4">
                                        <div className="flex items-center gap-2.5 text-sm font-medium">
                                            <CheckCircle2 className="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                                            Already converted to Opportunity {lead.converted_opportunity?.application_number ?? ''}
                                        </div>
                                        <Button asChild size="sm">
                                            <Link href={`/opportunities/${lead.converted_opportunity_id}`}>
                                                Open Opportunity
                                                <ArrowRightCircle className="ml-1.5 h-3.5 w-3.5" />
                                            </Link>
                                        </Button>
                                    </div>
                                ) : (
                                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-muted/40 p-4">
                                        <p className="text-xs text-muted-foreground">
                                            Converting this Lead creates a linked Opportunity and carries over all uploaded checklist items.
                                        </p>
                                        <Button
                                            type="button"
                                            size="sm"
                                            onClick={() => router.post(`/crm/leads/${lead.id}/convert-opportunity`)}
                                        >
                                            Convert to Opportunity
                                        </Button>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Follow-Ups' && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <CalendarClock className="h-4 w-4 text-primary" />
                                    Scheduled Follow-Ups
                                </CardTitle>
                                <CardDescription>Manage the next borrower follow-up schedule for this Lead.</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="followup-dt">Next Follow-Up Date & Time</Label>
                                        <Input
                                            id="followup-dt"
                                            type="datetime-local"
                                            value={form.data.next_follow_up_at}
                                            onChange={(e) => form.setData('next_follow_up_at', e.target.value)}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label>Current Follow-Up</Label>
                                        <div className="flex h-9 items-center rounded-md border border-border bg-muted/40 px-3 text-sm">
                                            {lead.next_follow_up_at ? formatDateTimeManila(lead.next_follow_up_at) : 'Not Scheduled'}
                                        </div>
                                    </div>
                                </div>
                                {renderEditableFormActions()}
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Communications' && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <MessageSquare className="h-4 w-4 text-primary" />
                                    Communications Log
                                </CardTitle>
                                <CardDescription>Record outbound and inbound borrower calls, SMS, emails, or field visits.</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <form onSubmit={handleLogCommunication} className="space-y-3 rounded-xl border border-border bg-muted/30 p-3">
                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div className="space-y-1">
                                            <Label htmlFor="comm-channel">Channel</Label>
                                            <select
                                                id="comm-channel"
                                                value={commChannel}
                                                onChange={(e) => setCommChannel(e.target.value as any)}
                                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                            >
                                                <option value="phone">Phone</option>
                                                <option value="sms">SMS</option>
                                                <option value="email">Email</option>
                                                <option value="field_visit">Field Visit</option>
                                                <option value="letter">Letter</option>
                                            </select>
                                        </div>
                                        <div className="space-y-1">
                                            <Label htmlFor="comm-direction">Direction</Label>
                                            <select
                                                id="comm-direction"
                                                value={commDirection}
                                                onChange={(e) => setCommDirection(e.target.value as any)}
                                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                            >
                                                <option value="outbound">Outbound</option>
                                                <option value="inbound">Inbound</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div className="space-y-1">
                                        <Label htmlFor="comm-summary">Summary</Label>
                                        <textarea
                                            id="comm-summary"
                                            rows={3}
                                            value={commSummary}
                                            onChange={(e) => setCommSummary(e.target.value)}
                                            placeholder="Summarize borrower call or message..."
                                            className="w-full rounded-md border border-input bg-background p-2.5 text-sm"
                                        />
                                    </div>
                                    {commError && <p className="text-xs text-destructive">{commError}</p>}
                                    <div className="flex justify-end">
                                        <Button type="submit" size="sm" disabled={commSubmitting || !commSummary.trim()}>
                                            {commSubmitting ? 'Logging...' : 'Log Communication'}
                                        </Button>
                                    </div>
                                </form>

                                <div className="space-y-2">
                                    {communicationHistory.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">No communication entries logged yet.</p>
                                    ) : (
                                        communicationHistory.map((entry, idx) => (
                                            <div key={entry.id ?? idx} className="rounded-lg border border-border p-3 text-xs">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <span className="font-medium text-foreground">{formatStatusLabel(entry.action)}</span>
                                                    <span className="text-muted-foreground">
                                                        {entry.created_at ? formatDateTimeManila(entry.created_at) : ''}
                                                    </span>
                                                </div>
                                                <p className="mt-1 text-muted-foreground">{entry.actor?.name ?? 'System'}</p>
                                            </div>
                                        ))
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeTab === 'Activity History' && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <History className="h-4 w-4 text-primary" />
                                    Activity History
                                </CardTitle>
                                <CardDescription>Complete immutable audit trail for this Lead.</CardDescription>
                            </CardHeader>
                            <CardContent>
                                {history.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">No audit events recorded yet.</p>
                                ) : (
                                    <div className="divide-y divide-border">
                                        {history.map((entry, idx) => (
                                            <div key={entry.id ?? idx} className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-xs">
                                                <div>
                                                    <p className="font-medium text-foreground">{formatStatusLabel(entry.action)}</p>
                                                    <p className="text-muted-foreground">{entry.actor?.name ?? 'System'}</p>
                                                </div>
                                                <Badge variant="outline" className="text-[11px]">
                                                    {entry.created_at ? formatDateTimeManila(entry.created_at) : '—'}
                                                </Badge>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    )}
                </main>
                </div>

                {activityOpen && <LeadActivityPanel lead={lead} history={history} onSelectSection={selectTab} />}
            </div>

            {/* Confirm Industry Change Modal */}
            <Dialog open={confirmIndustryModal} onOpenChange={setConfirmIndustryModal}>
                <DialogContent className="w-[95vw] max-w-md">
                    <DialogHeader>
                        <DialogTitle>Confirm Industry Change</DialogTitle>
                        <DialogDescription>
                            Changing the industry will regenerate applicable industry-specific requirements while preserving existing uploaded files as superseded where needed.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={() => setConfirmIndustryModal(false)}>
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            data-testid="confirm-industry-change-btn"
                            disabled={form.processing}
                            onClick={() => submitLeadUpdate(true)}
                        >
                            Confirm Industry Change
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Mark Lost Modal */}
            <Dialog open={lostModalOpen} onOpenChange={setLostModalOpen}>
                <DialogContent className="w-[95vw] max-w-md">
                    <DialogHeader>
                        <DialogTitle>Mark Lead as Lost</DialogTitle>
                        <DialogDescription>Provide a reason before closing this Lead as Lost.</DialogDescription>
                    </DialogHeader>
                    <textarea
                        rows={3}
                        value={lostReason}
                        onChange={(e) => setLostReason(e.target.value)}
                        placeholder="Reason for marking Lead as lost..."
                        className="w-full rounded-md border border-input bg-background p-2.5 text-sm"
                    />
                    <DialogFooter className="flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={() => setLostModalOpen(false)}>
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={!lostReason.trim()}
                            onClick={() => {
                                router.post(
                                    `/crm/leads/${lead.id}/stage`,
                                    {
                                        stage: 'lost',
                                        version_lock: lead.version_lock,
                                        lost_reason: lostReason.trim(),
                                    },
                                    {
                                        onSuccess: () => {
                                            setLostModalOpen(false);
                                            setLostReason('');
                                        },
                                    },
                                );
                            }}
                        >
                            Confirm Mark Lost
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <DocumentPreviewModal
                open={previewOpen}
                onOpenChange={setPreviewOpen}
                initialDocumentId={previewDocId}
                items={galleryItems}
            />
        </PageContainer>
    );
}
