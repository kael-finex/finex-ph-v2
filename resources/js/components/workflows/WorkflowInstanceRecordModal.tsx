import { router } from '@inertiajs/react';
import { Activity, BriefcaseBusiness, Check, ChevronRight, FileCheck2, FileText, History, ListChecks, Maximize2, MessageSquare, Minimize2, NotebookPen, Paperclip, PanelRight, Save, Send, ShieldCheck, UserRound, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { EmployeeProfilePopover } from '@/components/employee-profile-popover';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { CurrencyInput } from '@/components/ui/currency-input';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

type RecordType = 'workflow' | 'lead' | 'opportunity';
type WorkspaceSide = 'record' | 'collaboration';
type CollaborationTab = 'updates' | 'tasks' | 'notes' | 'attachments' | 'activity';
type RecordSection = 'general' | 'requirements' | 'workflow' | 'history';
type RecordPayload = { instance: any; details?: any; tasks: any[]; comments: any[]; documents?: any[]; activities?: any[]; mention_candidates?: any[] };

const LEAD_SECTIONS: Array<{ id: RecordSection; label: string; icon: typeof UserRound }> = [
    { id: 'general', label: 'General & Client', icon: UserRound },
    { id: 'requirements', label: 'Requirements & Documents', icon: FileCheck2 },
    { id: 'workflow', label: 'Workflow Actions', icon: ShieldCheck },
    { id: 'history', label: 'Audit History', icon: History },
];
const OPPORTUNITY_SECTIONS: Array<{ id: RecordSection; label: string; icon: typeof UserRound }> = [
    { id: 'general', label: 'Application & Client', icon: UserRound },
    { id: 'requirements', label: 'Requirements & Documents', icon: FileCheck2 },
    { id: 'workflow', label: 'Credit & Workflow', icon: ShieldCheck },
    { id: 'history', label: 'Audit History', icon: History },
];
const COLLABORATION_TABS: Array<{ id: CollaborationTab; label: string; icon: typeof MessageSquare }> = [
    { id: 'updates', label: 'Updates', icon: MessageSquare },
    { id: 'tasks', label: 'Tasks', icon: ListChecks },
    { id: 'notes', label: 'Notes', icon: NotebookPen },
    { id: 'attachments', label: 'Attachments', icon: Paperclip },
    { id: 'activity', label: 'Activity', icon: Activity },
];

function label(value: unknown): string {
    return formatStatusLabel(value == null ? null : String(value));
}

function auditLabel(value: unknown): string {
    const normalized = value == null ? null : String(value).replace(/[.]+/g, ' ');
    return formatStatusLabel(normalized).replace(/^Crm\b/, 'CRM');
}

function mentionInitials(name: string): string {
    return name
        .replace(/\s*\([^)]*\)\s*$/, '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}

export function WorkflowInstanceRecordModal({
    instanceId,
    recordId,
    recordType = 'workflow',
    open,
    onClose,
    users = [],
}: {
    instanceId?: number | null;
    recordId?: number | null;
    recordType?: RecordType;
    open: boolean;
    onClose: () => void;
    users?: Array<{ id: number; name: string }>;
}) {
    const activeId = recordId ?? instanceId ?? null;
    const [payload, setPayload] = useState<RecordPayload | null>(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [comment, setComment] = useState('');
    const [mentions, setMentions] = useState<number[]>([]);
    const [replyTo, setReplyTo] = useState<number | null>(null);
    const [delegateTo, setDelegateTo] = useState<Record<number, string>>({});
    const [collaborationTab, setCollaborationTab] = useState<CollaborationTab>('updates');
    const [recordSection, setRecordSection] = useState<RecordSection>('general');
    const [mobileSide, setMobileSide] = useState<WorkspaceSide>('record');
    const [expanded, setExpanded] = useState(false);
    const [dirty, setDirty] = useState(false);
    const [leadForm, setLeadForm] = useState<Record<string, string>>({});
    const [note, setNote] = useState('');
    const [uploadingItemId, setUploadingItemId] = useState<number | null>(null);
    const [uploadErrors, setUploadErrors] = useState<Record<number, string>>({});
    const uploadInputRefs = useRef<Record<number, HTMLInputElement | null>>({});

    const endpoint = activeId
        ? recordType === 'lead'
            ? `/crm/leads/${activeId}/collaboration`
            : recordType === 'opportunity'
              ? `/opportunities/${activeId}/collaboration`
              : `/workflows/instances/${activeId}/details`
        : null;
    const commentEndpoint = activeId
        ? recordType === 'lead'
            ? `/crm/leads/${activeId}/collaboration/comments`
            : recordType === 'opportunity'
              ? `/opportunities/${activeId}/collaboration/comments`
              : `/workflows/instances/${activeId}/comments`
        : null;

    const load = async () => {
        if (!endpoint) return;
        setLoading(true);
        setError(null);
        try {
            const response = await fetch(endpoint, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error(response.status === 403 ? 'You are not authorized to view this record.' : 'Unable to load this record.');
            const next = (await response.json()) as RecordPayload;
            setPayload(next);
            const record = next.details?.record ?? {};
            setLeadForm({
                company_or_name: record.company_or_name ?? '', first_name: record.first_name ?? '', last_name: record.last_name ?? '', contact_person: record.contact_person ?? '',
                email: record.email ?? '', phone: record.phone ?? '', business_address: record.business_address ?? '', estimated_amount: record.estimated_amount ?? '',
                loan_purpose: record.loan_purpose ?? '', priority: record.priority ?? 'normal', first_call_notes: record.first_call_notes ?? '', borrowing_data_notes: record.borrowing_data_notes ?? '',
            });
            setDirty(false);
        } catch (reason) {
            setError(reason instanceof Error ? reason.message : 'Unable to load this record.');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        if (open) void load();
        else {
            setPayload(null); setComment(''); setMentions([]); setReplyTo(null); setCollaborationTab('updates'); setRecordSection('general'); setMobileSide('record'); setExpanded(false); setDirty(false);
        }
    }, [open, endpoint]);

    const candidates = payload?.mention_candidates ?? [];
    const mentionQuery = useMemo(() => {
        const match = comment.match(/(?:^|\s)@([^\s@]*)$/);
        return match ? match[1].toLowerCase() : null;
    }, [comment]);
    const mentionSuggestions = mentionQuery === null ? [] : candidates.filter((candidate) => candidate.name.toLowerCase().includes(mentionQuery)).slice(0, 6);
    const record = payload?.instance;
    const details = payload?.details ?? {};
    const recordData = details.record ?? {};
    const checklistItems = details.checklist_items ?? [];
    const documents = payload?.documents ?? [];
    const sections = recordType === 'opportunity' ? OPPORTUNITY_SECTIONS : LEAD_SECTIONS;
    const taskCount = payload?.tasks?.length ?? 0;
    const documentCount = documents.length;
    const requirementCount = checklistItems.length;
    const progress = details.progress ?? details.checklist_summary?.overall ?? {};
    const stageOptions = details.stage_options ?? [];
    const displayStage = record?.stage ?? details.stage_label ?? recordData.opportunity_stage;

    const postComment = (event: React.FormEvent) => {
        event.preventDefault();
        if (!commentEndpoint || !comment.trim()) return;
        router.post(commentEndpoint, { body: comment, mentions, parent_comment_id: replyTo }, { preserveScroll: true, onSuccess: () => { setComment(''); setMentions([]); setReplyTo(null); void load(); } });
    };
    const saveLead = (event: React.FormEvent) => {
        event.preventDefault();
        if (recordType !== 'lead' || !activeId) return;
        router.put(`/crm/leads/${activeId}`, leadForm, { preserveScroll: true, onSuccess: () => { setDirty(false); void load(); } });
    };
    const updateLeadField = (field: string, value: string) => { setLeadForm((current) => ({ ...current, [field]: value })); setDirty(true); };
    const updateStage = (nextStage: string) => {
        if (!activeId || !nextStage) return;
        const endpointPath = recordType === 'lead' ? `/crm/leads/${activeId}/stage` : `/opportunities/${activeId}/transition`;
        router.post(endpointPath, { stage: nextStage, version_lock: recordData.version_lock }, { preserveScroll: true, onSuccess: () => void load() });
    };
    const convertLead = () => { if (activeId) router.post(`/crm/leads/${activeId}/convert-opportunity`, {}, { preserveScroll: true, onSuccess: () => void load() }); };
    const returnOpportunity = () => {
        if (!activeId) return;
        const reason = window.prompt('Reason for returning this opportunity to the responsible CRO:');
        if (reason?.trim()) router.post(`/opportunities/${activeId}/return-to-leads`, { reason: reason.trim() }, { preserveScroll: true, onSuccess: () => void load() });
    };
    const uploadLeadRequirement = (itemId: number, file: File) => {
        if (!activeId) return;
        setUploadingItemId(itemId);
        setUploadErrors((current) => ({ ...current, [itemId]: '' }));
        router.post(`/crm/leads/${activeId}/checklist-items/${itemId}/upload`, { file }, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => void load(),
            onError: (errors) => setUploadErrors((current) => ({ ...current, [itemId]: Object.values(errors)[0] ?? 'Upload failed. Please try again.' })),
            onFinish: () => setUploadingItemId(null),
        });
    };
    const reviewOpportunityRequirement = (itemId: number, status: string) => { if (activeId) router.post(`/opportunities/${activeId}/checklist-items/${itemId}/review`, { status }, { preserveScroll: true, onSuccess: () => void load() }); };
    const completeTask = (taskId: number) => router.post(`/workflows/tasks/${taskId}/complete`, {}, { preserveScroll: true, onSuccess: () => void load() });
    const delegateTask = (taskId: number, value: string) => { setDelegateTo((current) => ({ ...current, [taskId]: value })); if (value) router.post(`/workflows/tasks/${taskId}/delegate`, { assigned_user_id: Number(value) }, { preserveScroll: true, onSuccess: () => void load() }); };
    const saveNote = (event: React.FormEvent) => {
        event.preventDefault();
        if (!note.trim() || !activeId) return;
        if (recordType === 'lead') {
            const existing = String(recordData.first_call_notes ?? '').trim();
            const next = existing ? `${existing}\n[Note] ${note.trim()}` : `[Note] ${note.trim()}`;
            router.put(`/crm/leads/${activeId}`, { company_or_name: recordData.company_or_name, first_call_notes: next }, { preserveScroll: true, onSuccess: () => { setNote(''); void load(); } });
        } else router.post('/operations/communications', { loan_application_id: activeId, channel: 'note', direction: 'internal', summary: note.trim() }, { preserveScroll: true, onSuccess: () => { setNote(''); void load(); } });
    };
    const chooseMention = (candidate: any) => { setComment((current) => current.replace(/(?:^|\s)@[^\s@]*$/, (match) => `${match.startsWith(' ') ? ' ' : ''}@${candidate.name} `)); setMentions((current) => current.includes(candidate.id) ? current : [...current, candidate.id]); };
    const close = () => { if (dirty && !window.confirm('Discard unsaved record changes?')) return; if (comment.trim() && !window.confirm('Discard the unsaved internal update?')) return; onClose(); };

    const renderGeneral = () => {
        if (recordType !== 'lead') return <div className="space-y-4"><SectionCard title="Application and client"><InfoGrid items={[
            ['Application', recordData.application_no ?? record?.reference_no], ['Client', record?.title], ['Industry', details.industry?.name], ['Required role', record?.required_role ?? 'Not specified'], ['Loan product', recordData.loan_product_name], ['Requested amount', recordData.requested_amount ? formatPhp(recordData.requested_amount) : 'Not set'], ['Approved amount', recordData.approved_amount ? formatPhp(recordData.approved_amount) : 'Not set'], ['Term', recordData.requested_term_months ? `${recordData.requested_term_months} months` : 'Not set'], ['Purpose', recordData.loan_purpose], ['Related Lead', details.linked_lead?.lead_code ?? (recordData.lead_id ? `Lead #${recordData.lead_id}` : 'Direct application')],
        ]} /></SectionCard><SectionCard title="Workflow context"><InfoGrid items={[["FLSC phase", record?.phase], ['Current step', record?.step ?? recordData.current_step_code], ['Stage entered', formatDateTimeManila(recordData.stage_entered_at)], ['Due / turnaround', formatDateTimeManila(recordData.due_at)]]} /></SectionCard></div>;
        const field = (name: string, placeholder?: string, type = 'text') => <Input type={type} value={leadForm[name] ?? ''} placeholder={placeholder} onChange={(event) => updateLeadField(name, event.target.value)} />;
        return <form onSubmit={saveLead} className="finex-record-form space-y-4"><SectionCard title="Business and client information" description="Manage the business, contact and loan information for this lead."><div className="finex-section-heading"><span><FileText className="size-5" /></span><div><h3>Business and Client Information</h3><p>Manage the business, contact and loan information for this lead.</p></div></div><div className="grid gap-3 sm:grid-cols-2"><Field label="Business / borrower" className="sm:col-span-2">{field('company_or_name', 'Business name')}</Field><Field label="First name">{field('first_name')}</Field><Field label="Last name">{field('last_name')}</Field><Field label="Contact person">{field('contact_person')}</Field><Field label="Email">{field('email', 'name@example.test', 'email')}</Field><Field label="Phone">{field('phone')}</Field><Field label="Priority"><select value={leadForm.priority ?? 'normal'} onChange={(event) => updateLeadField('priority', event.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"><option value="low">Low</option><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></Field><Field label="Estimated amount"><CurrencyInput value={leadForm.estimated_amount ?? ''} placeholder="0.00" onValueChange={(value) => updateLeadField('estimated_amount', value)} /></Field><Field label="Loan purpose" className="sm:col-span-2">{field('loan_purpose')}</Field><Field label="Business address" className="sm:col-span-2">{field('business_address')}</Field></div><div className="finex-form-footer mt-4 flex items-center justify-between border-t pt-3"><span className="text-xs text-muted-foreground">{dirty ? 'Unsaved changes' : 'All changes saved'}</span><div className="flex items-center gap-2"><Button type="button" size="sm" variant="outline" onClick={() => void load()}><X className="mr-1.5 h-3.5 w-3.5" />Reset</Button><Button type="submit" size="sm" disabled={!dirty}><Save className="mr-1.5 h-3.5 w-3.5" />Save changes</Button></div></div></SectionCard><SectionCard title="Qualification notes"><InfoGrid items={[["Lead source", recordData.lead_source], ['Next follow-up', formatDateTimeManila(recordData.next_follow_up_at)], ['Converted client', recordData.converted_client_id ? `Client #${recordData.converted_client_id}` : 'Not converted'], ['Converted opportunity', recordData.converted_opportunity_id ? `Opportunity #${recordData.converted_opportunity_id}` : 'Not converted']]} /></SectionCard></form>;
    };

    const renderRequirements = () => <div className="space-y-4">{Object.values(uploadErrors).some(Boolean) && <div role="alert" className="rounded-lg border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm text-destructive">{Object.values(uploadErrors).find(Boolean)}</div>}<SectionCard title="Requirement progress" description="Requirement progress and uploaded files are tracked separately."><div className="grid gap-2 sm:grid-cols-4"><Metric label="Total applicable" value={progress.total ?? requirementCount} /><Metric label="Collected" value={progress.collected ?? 0} /><Metric label="Verified" value={progress.verified ?? 0} /><Metric label="Missing" value={progress.missing ?? Math.max(0, (progress.total ?? requirementCount) - (progress.collected ?? 0))} /></div></SectionCard><SectionCard title="Checklist and document evidence"><div className="space-y-2">{checklistItems.length === 0 && <EmptyState text="No checklist requirements are available for this record." />}{checklistItems.map((item: any) => { const itemDoc = item.document; const isUploading = uploadingItemId === item.id; return <div key={item.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3 text-sm"><div className="min-w-0"><p className="font-medium">{item.requirement_code ?? item.item_code ?? item.catalog_item?.item_code ?? 'Requirement'} — {item.title ?? item.catalog_item?.title}</p><p className="text-xs text-muted-foreground">{label(item.pack_group ?? item.catalog_item?.pack_group)} • {label(item.status)}{itemDoc ? ` • ${itemDoc.current_version_no ?? 1} version(s)` : ' • No file uploaded'}</p></div><div className="flex items-center gap-2">{itemDoc && <a className="text-xs text-primary hover:underline" href={`/workflows/documents/${itemDoc.id}/download`}>Download</a>}{recordType === 'lead' && details.permissions?.upload && !item.superseded_at && <label data-testid={`upload-lead-requirement-${item.id}`} onClick={(event) => event.stopPropagation()} className={`inline-flex h-8 items-center rounded-md border px-2 text-xs ${isUploading ? 'cursor-wait opacity-60' : 'cursor-pointer hover:bg-muted'}`}><Paperclip className="mr-1 h-3.5 w-3.5" />{isUploading ? 'Uploading…' : 'Upload'}<input ref={(element) => { uploadInputRefs.current[item.id] = element; }} type="file" className="sr-only" disabled={isUploading} onChange={(event) => { const file = event.target.files?.[0]; event.target.value = ''; if (file) uploadLeadRequirement(item.id, file); }} /></label>}{recordType === 'opportunity' && details.permissions?.review_documents && <select aria-label={`Review ${item.title ?? 'requirement'}`} value={item.status ?? 'pending'} onChange={(event) => reviewOpportunityRequirement(item.id, event.target.value)} className="h-8 rounded-md border bg-background px-2 text-xs"><option value="pending">Pending</option><option value="submitted">Submitted</option><option value="verified">Verified</option><option value="rejected">Rejected</option></select>}</div></div>; })}</div></SectionCard>{documents.length > 0 && <SectionCard title="Uploaded document files"><div className="space-y-2">{documents.map((document: any) => <div key={document.id} className="flex items-center justify-between rounded-lg border p-3 text-sm"><span className="flex min-w-0 items-center gap-2"><FileText className="h-4 w-4 shrink-0 text-primary" /><span className="truncate">{document.title}</span></span><Badge variant="outline">{label(document.status)}</Badge></div>)}</div></SectionCard>}</div>;

    const renderWorkflow = () => <div className="space-y-4"><SectionCard title={recordType === 'lead' ? 'Lead lifecycle actions' : 'Opportunity workflow actions'} description="Actions are still enforced by the existing server-side gates and authorization policies."><div className="grid gap-3 sm:grid-cols-2"><InfoGrid items={[["Current stage", label(displayStage)], ['Status', label(record?.status)], ['Required role', record?.required_role ?? 'Not specified'], ['Department', record?.department]]} /><div className="space-y-2"><label className="text-xs font-medium">Move to stage</label><select aria-label="Move record to stage" defaultValue="" onChange={(event) => updateStage(event.target.value)} className="h-9 w-full rounded-md border bg-background px-2 text-xs"><option value="">Select authorized stage…</option>{stageOptions.map((stage: any) => <option key={stage.stage_key ?? stage.id} value={stage.stage_key ?? stage.id}>{stage.label ?? stage.name}</option>)}</select>{recordType === 'lead' && details.permissions?.convert && <Button type="button" size="sm" variant="outline" onClick={convertLead}>Convert to Opportunity</Button>}{recordType === 'opportunity' && details.permissions?.return_to_leads && <Button type="button" size="sm" variant="outline" onClick={returnOpportunity}>Return to CRO</Button>}</div></div></SectionCard><SectionCard title="Stage gates"><div className="space-y-2 text-sm"><GateRow label="Record-level authorization" complete /><GateRow label="Required documents and approvals" complete={Boolean(progress.verified >= progress.total && progress.total > 0)} /><GateRow label="Audit history retained" complete={Boolean(details.history?.length || payload?.activities?.length)} /></div></SectionCard></div>;
    const renderHistory = () => <SectionCard title="Immutable audit history" description="Security and workflow changes are recorded here and cannot be altered."><div className="space-y-2">{(details.history ?? []).length === 0 && <EmptyState text="No audit events are available for this record." />}{(details.history ?? []).map((entry: any) => <div key={entry.id} className="rounded-lg border p-3 text-sm"><div className="font-medium">{auditLabel(entry.action)}</div><div className="text-xs text-muted-foreground">{entry.actor?.name ?? 'System'} • {formatDateTimeManila(entry.created_at)}</div></div>)}</div></SectionCard>;
    const renderLeftPanel = () => recordSection === 'general' ? renderGeneral() : recordSection === 'requirements' ? renderRequirements() : recordSection === 'workflow' ? renderWorkflow() : renderHistory();

    const renderUpdates = () => <section className="space-y-3"><form onSubmit={postComment} className="finex-composer relative flex gap-2"><Input value={comment} onChange={(event) => setComment(event.target.value)} placeholder={replyTo ? 'Reply to update…' : 'Write an update or mention a teammate...'} maxLength={2000} /><Button type="submit" disabled={!comment.trim()}><Send className="mr-1.5 h-3.5 w-3.5" />Post</Button>{mentionSuggestions.length > 0 && <div className="absolute top-11 z-20 w-80 max-w-[calc(100vw-2rem)] rounded-lg border bg-popover p-1.5 shadow-xl">{mentionSuggestions.map((candidate: any) => <button type="button" key={candidate.id} className="flex w-full items-center gap-2 rounded-md px-2 py-2 text-left hover:bg-muted" onClick={() => chooseMention(candidate)}><span className="flex size-7 shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary/10 text-[10px] font-semibold text-primary">{candidate.avatar ? <img src={candidate.avatar} alt="" className="size-full object-cover" /> : mentionInitials(candidate.name)}</span><span className="min-w-0 flex-1"><span className="block truncate text-xs font-medium">{candidate.name}</span><span className="block truncate text-[11px] text-muted-foreground">{candidate.role ?? candidate.department ?? 'Employee'}</span></span></button>)}</div>}</form>{replyTo && <Button type="button" size="sm" variant="ghost" onClick={() => setReplyTo(null)}><X className="mr-1 h-3.5 w-3.5" />Cancel reply</Button>}<div className="space-y-3">{payload?.comments.length === 0 && <EmptyState text="No updates yet. Start the conversation by posting an update or mentioning a teammate." />}{payload?.comments.map((item) => <article key={item.id} className={`finex-update-card rounded-lg border text-sm ${item.parent ? 'finex-reply-card' : ''}`}><div className="flex items-start gap-3 p-3"><div className="shrink-0">{item.author ? <EmployeeProfilePopover employee={item.author} avatarOnly /> : <span className="flex size-9 items-center justify-center rounded-full bg-primary/10 font-semibold text-primary">S</span>}</div><div className="min-w-0 flex-1"><div className="flex flex-wrap items-center gap-x-2 gap-y-1"><span className="font-semibold">{item.author?.name ?? 'System'}</span>{item.author?.role && <span className="text-xs text-muted-foreground">{item.author.role}{item.author.department ? ` · ${item.author.department}` : ''}</span>}<span className="text-xs text-muted-foreground">{formatDateTimeManila(item.created_at)}</span></div><p className="mt-2 whitespace-pre-wrap leading-6">{item.body}</p></div></div>{item.parent && <div className="mx-3 mb-2 border-l-2 border-primary/40 pl-3 text-xs text-muted-foreground">Replying to: {item.parent.body}</div>} {!item.is_system_generated && <div className="finex-update-actions border-t px-3 py-2"><Button type="button" variant="ghost" size="sm" className="h-7 px-2 text-xs" onClick={() => setReplyTo(item.id)}><MessageSquare className="mr-1.5 size-3.5" />Reply</Button></div>}</article>)}</div></section>;
    const renderTasks = () => <section className="space-y-2">{taskCount === 0 && <EmptyState text="No workflow tasks are recorded for this record." />}{payload?.tasks.map((task) => <div key={task.id} className="rounded-lg border p-3 text-sm"><div className="flex flex-wrap items-start justify-between gap-2"><div className="min-w-0"><p className="font-medium">{task.reference_no}: {task.title}</p><p className="text-xs text-muted-foreground">{task.required_role ? `Required role: ${task.required_role}` : 'Role pending'}{task.due_date ? ` • Due ${task.due_date}` : ''}</p>{task.assigned_employee ? <EmployeeProfilePopover employee={task.assigned_employee} className="mt-2 text-xs" /> : <span className="mt-2 inline-flex text-xs text-muted-foreground">Unassigned</span>}{task.delegation && <p className="mt-1 text-xs text-primary">Delegated from {task.delegation.from_user}</p>}</div><div className="flex items-center gap-2"><Badge variant="outline">{label(task.status)}</Badge>{task.status !== 'completed' && task.status !== 'cancelled' && <Button size="sm" variant="outline" onClick={() => completeTask(task.id)}><Check className="mr-1 h-3.5 w-3.5" />Complete</Button>}<select aria-label={`Delegate ${task.title}`} className="h-8 max-w-36 rounded-md border bg-background px-1 text-xs" value={delegateTo[task.id] ?? ''} onChange={(event) => delegateTask(task.id, event.target.value)}><option value="">Delegate…</option>{users.map((user) => <option key={user.id} value={user.id}>{user.name}</option>)}</select></div></div></div>)}</section>;
    const renderNotes = () => <section className="space-y-3"><form onSubmit={saveNote} className="flex gap-2"><Input value={note} onChange={(event) => setNote(event.target.value)} placeholder="Add an internal note…" /><Button type="submit" disabled={!note.trim()}><Send className="mr-1.5 h-3.5 w-3.5" />Save</Button></form><div className="rounded-lg border bg-muted/20 p-3 text-sm"><p className="font-medium">Internal notes</p><p className="mt-1 whitespace-pre-wrap text-muted-foreground">{recordData.first_call_notes || 'No internal notes recorded yet.'}</p></div></section>;
    const renderAttachments = () => <section className="space-y-2">{documents.length === 0 && <EmptyState text="No uploaded attachments are recorded for this record." />}{documents.map((document: any) => <div key={document.id} className="flex items-center justify-between rounded-lg border p-3 text-sm"><span className="flex min-w-0 items-center gap-2"><Paperclip className="h-4 w-4 shrink-0 text-primary" /><span className="truncate">{document.title}</span></span><Badge variant="outline">v{document.current_version_no ?? 1}</Badge></div>)}</section>;
    const renderActivity = () => <section className="space-y-2">{(payload?.activities ?? []).length === 0 && (details.history ?? []).length === 0 && <EmptyState text="No activity is recorded yet." />}{[...(details.history ?? []), ...(payload?.activities ?? [])].map((entry: any, index: number) => <div key={entry.id ?? index} className="rounded-lg border p-3 text-sm"><p className="font-medium">{entry.summary ?? auditLabel(entry.action)}</p><p className="text-xs text-muted-foreground">{entry.actor?.name ?? entry.assigned_to ?? 'System'} • {formatDateTimeManila(entry.created_at ?? entry.scheduled_date)}</p></div>)}</section>;
    const renderCollaboration = () => collaborationTab === 'updates' ? renderUpdates() : collaborationTab === 'tasks' ? renderTasks() : collaborationTab === 'notes' ? renderNotes() : collaborationTab === 'attachments' ? renderAttachments() : renderActivity();

    return <Dialog open={open} onOpenChange={(next) => !next && close()}><DialogContent className={`finex-record-modal flex h-[92vh] w-[96vw] max-w-[1500px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1500px] ${expanded ? 'h-[calc(100vh-1rem)] w-[calc(100vw-1rem)]' : ''}`}>
        <DialogHeader className="finex-record-header shrink-0 border-b bg-background px-5 py-4 pr-14 text-left"><div className="flex flex-wrap items-center justify-between gap-4"><div className="flex min-w-0 items-center gap-4"><span className="finex-record-icon"><BriefcaseBusiness className="size-6" /></span><div className="min-w-0"><DialogTitle className="truncate text-lg">{record?.title ?? 'Record workspace'}</DialogTitle><DialogDescription className="mt-1 flex flex-wrap items-center gap-2"><span className="font-mono">{record?.reference_no ?? (loading ? 'Loading…' : 'Record details')}</span><span aria-hidden="true">•</span><Badge variant="outline">{label(displayStage)}</Badge><Badge variant={record?.priority === 'urgent' ? 'destructive' : 'secondary'}>{label(record?.priority)}</Badge></DialogDescription></div></div><div className="flex items-center gap-3">{record?.assigned_employee && <EmployeeProfilePopover employee={record.assigned_employee} /> }<Button type="button" size="icon" variant="ghost" aria-label={expanded ? 'Restore workspace' : 'Maximize workspace'} onClick={() => setExpanded((value) => !value)}>{expanded ? <Minimize2 className="h-4 w-4" /> : <Maximize2 className="h-4 w-4" />}</Button></div></div><div className="finex-record-meta mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground"><span>Pipeline: {recordType === 'lead' ? 'Leads' : recordType === 'opportunity' ? 'Opportunities' : 'Workflow'}</span>{record?.required_role && <span>Required Role: {record.required_role}</span>}{record?.phase && <span>Phase: {label(record.phase)}</span>}{record?.step && <span>Step: {label(record.step)}</span>}{record?.department && <span>Department: {record.department}</span>}{record?.turnaround && <span>Due: {formatDateTimeManila(record.turnaround)}</span>}</div></DialogHeader>
        <div className="flex shrink-0 border-b bg-muted/20 p-2 lg:hidden"><Button size="sm" variant={mobileSide === 'record' ? 'secondary' : 'ghost'} className="flex-1" onClick={() => setMobileSide('record')}>Record details</Button><Button size="sm" variant={mobileSide === 'collaboration' ? 'secondary' : 'ghost'} className="flex-1" onClick={() => setMobileSide('collaboration')}><PanelRight className="mr-1.5 h-3.5 w-3.5" />Collaboration</Button></div>
        {loading && <div className="flex flex-1 items-center justify-center text-sm text-muted-foreground">Loading record workspace…</div>}{error && <div role="alert" className="m-5 rounded-lg border border-destructive/40 bg-destructive/10 p-4 text-sm text-destructive">{error}</div>}
        {!loading && !error && payload && <div className="finex-record-panels grid min-h-0 flex-1 grid-cols-1 lg:grid-cols-[minmax(0,3fr)_minmax(20rem,2fr)]"><section className={`${mobileSide === 'collaboration' ? 'hidden lg:flex' : 'flex'} min-h-0 min-w-0 flex-col border-r`} aria-label="Record details"><div className="flex min-h-0 flex-1"><nav className="hidden w-52 shrink-0 overflow-y-auto border-r bg-muted/10 p-3 md:block">{sections.map((section) => { const Icon = section.icon; return <button key={section.id} type="button" className={`mb-1 flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-xs font-medium ${recordSection === section.id ? 'bg-primary/10 text-primary' : 'text-muted-foreground hover:bg-muted'}`} onClick={() => setRecordSection(section.id)}><Icon className="h-3.5 w-3.5 shrink-0" /><span className="min-w-0 truncate">{section.label}</span><ChevronRight className="ml-auto h-3 w-3" /></button>; })}</nav><div className="min-h-0 min-w-0 flex-1 overflow-y-auto p-4 sm:p-5"><div className="mb-4 md:hidden"><select aria-label="Record workspace section" value={recordSection} onChange={(event) => setRecordSection(event.target.value as RecordSection)} className="h-9 w-full rounded-md border bg-background px-3 text-sm">{sections.map((section) => <option key={section.id} value={section.id}>{section.label}</option>)}</select></div>{renderLeftPanel()}</div></div></section><section className={`${mobileSide === 'record' ? 'hidden lg:flex' : 'flex'} min-h-0 min-w-0 flex-col bg-muted/5`} aria-label="Collaboration panel"><div className="finex-collab-tabs flex shrink-0 gap-1 overflow-x-auto border-b p-2">{COLLABORATION_TABS.map((item) => { const Icon = item.icon; return <Button key={item.id} type="button" size="sm" variant={collaborationTab === item.id ? 'secondary' : 'ghost'} className={`shrink-0 text-xs ${collaborationTab === item.id ? 'finex-collab-active' : ''}`} onClick={() => setCollaborationTab(item.id)}><Icon className="mr-1.5 size-4" />{item.label}{item.id === 'tasks' ? ` (${taskCount})` : item.id === 'attachments' ? ` (${documentCount})` : item.id === 'updates' ? ` (${payload.comments.length})` : ''}</Button>; })}</div><div className="min-h-0 flex-1 overflow-y-auto p-4 sm:p-5"><div className="mb-3 flex items-center justify-between"><h3 className="text-sm font-semibold">{COLLABORATION_TABS.find((item) => item.id === collaborationTab)?.label}</h3><span className="text-[11px] text-muted-foreground">Record-scoped and audited</span></div>{renderCollaboration()}</div></section></div>}
    </DialogContent></Dialog>;
}

function SectionCard({ title, description, children }: { title: string; description?: string; children: React.ReactNode }) { return <div className="rounded-xl border bg-card p-4"><div className="mb-3"><h3 className="text-sm font-semibold">{title}</h3>{description && <p className="mt-1 text-xs text-muted-foreground">{description}</p>}</div>{children}</div>; }
function Field({ label: fieldLabel, className, children }: { label: string; className?: string; children: React.ReactNode }) { return <label className={`space-y-1.5 ${className ?? ''}`}><span className="text-xs font-medium">{fieldLabel}</span>{children}</label>; }
function InfoGrid({ items }: { items: Array<[string, unknown]> }) { return <div className="grid gap-3 sm:grid-cols-2">{items.map(([key, value]) => <div key={key} className="min-w-0"><div className="text-[11px] text-muted-foreground">{key}</div><div className="mt-0.5 break-words text-sm font-medium">{value == null || value === '' ? 'Not set' : String(value)}</div></div>)}</div>; }
function Metric({ label: metricLabel, value }: { label: string; value: unknown }) { return <div className="rounded-lg border bg-muted/20 p-3"><div className="text-[11px] text-muted-foreground">{metricLabel}</div><div className="mt-1 text-lg font-semibold tabular-nums">{String(value ?? 0)}</div></div>; }
function GateRow({ label: gateLabel, complete }: { label: string; complete: boolean }) { return <div className="flex items-center justify-between rounded-lg border px-3 py-2"><span>{gateLabel}</span><Badge variant={complete ? 'default' : 'secondary'}>{complete ? 'Satisfied' : 'Pending'}</Badge></div>; }
function EmptyState({ text }: { text: string }) { return <div className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">{text}</div>; }
