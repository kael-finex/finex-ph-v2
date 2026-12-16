import { Link, router } from '@inertiajs/react';
import {
    Briefcase,
    Building2,
    ExternalLink,
    FileText,
    GitBranch,
    History,
    Landmark,
    Mail,
    MessageSquare,
    PanelRightClose,
    PanelRightOpen,
    Phone,
    Send,
    User,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTimeManila, formatPhp, formatStatusLabel } from '@/lib/format';

const LEFT_SECTIONS = [
    { id: 'Overview', label: 'Overview', icon: User },
    { id: 'Personal / Business', label: 'Profile & Business', icon: Building2 },
    { id: 'Leads', label: 'Leads', icon: Briefcase },
    { id: 'Opportunities', label: 'Opportunities', icon: GitBranch },
    { id: 'Loan Accounts', label: 'Loan Accounts', icon: Landmark },
    { id: 'Documents', label: 'Documents', icon: FileText },
    { id: 'Activity History', label: 'Activity History', icon: History },
] as const;

export function Contact360Workspace({
    client,
    leads = [],
    loanAccounts = [],
    conversations = [],
    documents = [],
    history = [],
    templates = [],
    canCommunicate = false,
    initialAction = 'note',
    fullHeight = false,
    onMessageSent,
}: {
    client: any;
    leads?: Array<any>;
    loanAccounts?: Array<any>;
    conversations?: Array<any>;
    documents?: Array<any>;
    history?: Array<any>;
    templates?: Array<any>;
    canCommunicate?: boolean;
    initialAction?: 'sms' | 'email' | 'note' | 'call';
    fullHeight?: boolean;
    onMessageSent?: () => void;
}) {
    const [activeSection, setActiveSection] = useState<string>('Overview');
    const [rightOpen, setRightOpen] = useState<boolean>(true);
    const [commFilter, setCommFilter] = useState<'all' | 'sms' | 'email' | 'call' | 'note'>('all');
    const [inboxSearch, setInboxSearch] = useState<string>('');
    const [channel, setChannel] = useState<'sms' | 'email' | 'note'>(initialAction === 'sms' || initialAction === 'email' ? initialAction : 'note');
    const [subject, setSubject] = useState('');
    const [body, setBody] = useState('');
    const [sending, setSending] = useState(false);
    const [sendError, setSendError] = useState<string | null>(null);
    const [previewOpen, setPreviewOpen] = useState(false);
    const [previewDocId, setPreviewDocId] = useState<number | null>(null);

    useEffect(() => {
        if (initialAction === 'sms' || initialAction === 'email' || initialAction === 'note') {
            setChannel(initialAction);
        }
    }, [initialAction]);

    const allMessages = useMemo(() => {
        const msgs: Array<any> = [];
        for (const conv of conversations) {
            for (const m of conv.messages ?? []) {
                msgs.push({ ...m, conversation_uuid: conv.uuid });
            }
        }
        const q = inboxSearch.trim().toLowerCase();
        return msgs
            .filter((m) => commFilter === 'all' || m.channel === commFilter)
            .filter((m) => !q || String(m.body ?? '').toLowerCase().includes(q) || String(m.subject ?? '').toLowerCase().includes(q))
            .sort((a, b) => String(b.occurred_at ?? '').localeCompare(String(a.occurred_at ?? '')));
    }, [conversations, commFilter, inboxSearch]);

    const galleryItems = useMemo<GalleryDocumentItem[]>(() => {
        return documents.map((d) => ({
            documentId: d.id,
            referenceNo: d.reference_no ?? `DOC-${d.id}`,
            title: d.display_name || d.title,
            requirementName: d.document_type?.name ?? 'Document',
            status: d.status,
            currentVersionNo: d.current_version_no ?? 1,
            versions: d.versions ?? [],
        }));
    }, [documents]);

    const handleSend = (e: React.FormEvent) => {
        e.preventDefault();
        if (!body.trim() || !canCommunicate) return;
        setSending(true);
        setSendError(null);

        router.post(
            '/conversations/send',
            {
                client_id: client.id,
                channel,
                subject: channel === 'email' ? subject.trim() || `Message regarding ${client.display_name}` : null,
                body: body.trim(),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setBody('');
                    setSubject('');
                    onMessageSent?.();
                },
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    setSendError(typeof first === 'string' ? first : 'Failed to send message.');
                },
                onFinish: () => setSending(false),
            },
        );
    };

    const contactPhone = client.individual_borrower?.phone ?? client.corporate_client?.phone ?? null;
    const contactEmail = client.individual_borrower?.email ?? client.corporate_client?.email ?? null;
    const initials = String(client.display_name || 'C')
        .split(' ')
        .slice(0, 2)
        .map((s: string) => s[0])
        .join('')
        .toUpperCase();

    return (
        <div className={fullHeight ? 'flex min-h-0 flex-1 flex-col gap-4' : 'space-y-4'}>
            {/* Header */}
            <div className="shrink-0 rounded-xl border border-border bg-card p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="flex min-w-0 items-center gap-3">
                        <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary-subtle text-sm font-bold text-primary">
                            {initials}
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h2 className="truncate text-lg font-bold text-foreground">{client.display_name}</h2>
                                <Badge variant="secondary" className="text-[10px]">
                                    {formatStatusLabel(client.client_type)}
                                </Badge>
                                <Badge variant="outline" className="font-mono text-[10px]">
                                    {client.client_code}
                                </Badge>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                CRO: {client.assigned_cro?.name ?? 'Unassigned'}
                                {contactPhone ? ` • ${contactPhone}` : ''}
                                {contactEmail ? ` • ${contactEmail}` : ''}
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-1.5">
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            className="h-8 gap-1.5 text-xs"
                            disabled={!canCommunicate || !contactPhone}
                            title={!canCommunicate ? 'Read-only access' : !contactPhone ? 'No phone number on record' : 'Request cellular call via Contact Hub Mobile'}
                            onClick={() => {
                                router.post('/conversations/call', { client_id: client.id, phone_number: contactPhone }, { preserveScroll: true, onSuccess: () => onMessageSent?.() });
                            }}
                        >
                            <Phone className="h-3.5 w-3.5" />
                            Call
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            className="h-8 gap-1.5 text-xs"
                            disabled={!canCommunicate || !contactPhone}
                            title={!canCommunicate ? 'Read-only access' : !contactPhone ? 'No phone number on record' : 'Send SMS'}
                            onClick={() => setChannel('sms')}
                        >
                            <MessageSquare className="h-3.5 w-3.5" />
                            SMS
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            className="h-8 gap-1.5 text-xs"
                            disabled={!canCommunicate || !contactEmail}
                            title={!canCommunicate ? 'Read-only access' : !contactEmail ? 'No email on record' : 'Send Email'}
                            onClick={() => setChannel('email')}
                        >
                            <Mail className="h-3.5 w-3.5" />
                            Email
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            className="h-8 gap-1.5 text-xs"
                            onClick={() => setRightOpen((v) => !v)}
                        >
                            {rightOpen ? <PanelRightClose className="h-3.5 w-3.5" /> : <PanelRightOpen className="h-3.5 w-3.5" />}
                            <span className="hidden sm:inline">{rightOpen ? 'Hide Summary' : 'Show Summary'}</span>
                        </Button>
                    </div>
                </div>
            </div>

            {/* 3-Panel GoHighLevel-Style Workspace */}
            <div className={fullHeight ? 'flex min-h-0 flex-1 flex-col gap-4 xl:flex-row xl:items-stretch' : 'flex flex-col gap-4 xl:flex-row xl:items-start'}>
                {/* Left Panel — Contact Information */}
                <aside className={`w-full shrink-0 space-y-3 rounded-xl border border-border bg-card p-3 xl:w-64 ${fullHeight ? 'xl:h-full xl:overflow-y-auto' : ''}`}>
                    <div className="flex flex-wrap gap-1 xl:flex-col">
                        {LEFT_SECTIONS.map((sec) => {
                            const Icon = sec.icon;
                            const active = activeSection === sec.id;
                            return (
                                <button
                                    key={sec.id}
                                    type="button"
                                    onClick={() => setActiveSection(sec.id)}
                                    className={`flex items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-medium transition ${
                                        active ? 'bg-primary-subtle text-primary' : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                    }`}
                                >
                                    <Icon className="h-3.5 w-3.5 shrink-0" />
                                    <span className="truncate">{sec.label}</span>
                                </button>
                            );
                        })}
                    </div>

                    <div className="border-t border-border pt-3 text-xs">
                        {activeSection === 'Overview' && (
                            <dl className="space-y-2">
                                <div>
                                    <dt className="text-muted-foreground">Client Code</dt>
                                    <dd className="font-mono font-medium">{client.client_code}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground">Department</dt>
                                    <dd className="font-medium">{client.assigned_department?.name ?? 'Sales'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground">Duplicate Status</dt>
                                    <dd className="font-medium">{formatStatusLabel(client.duplicate_review_status ?? 'pending')}</dd>
                                </div>
                            </dl>
                        )}
                        {activeSection === 'Personal / Business' && (
                            <dl className="space-y-2">
                                {client.individual_borrower && (
                                    <>
                                        <div>
                                            <dt className="text-muted-foreground">Full Name</dt>
                                            <dd className="font-medium">
                                                {client.individual_borrower.first_name} {client.individual_borrower.last_name}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">Address</dt>
                                            <dd className="font-medium">{client.individual_borrower.residential_address || '—'}</dd>
                                        </div>
                                    </>
                                )}
                                {client.corporate_client && (
                                    <>
                                        <div>
                                            <dt className="text-muted-foreground">Registered Name</dt>
                                            <dd className="font-medium">{client.corporate_client.registered_name}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">Business Address</dt>
                                            <dd className="font-medium">{client.corporate_client.business_address || '—'}</dd>
                                        </div>
                                    </>
                                )}
                            </dl>
                        )}
                        {activeSection === 'Leads' && (
                            <div className="space-y-2">
                                {leads.length === 0 ? (
                                    <p className="text-muted-foreground">No linked Leads.</p>
                                ) : (
                                    leads.map((l) => (
                                        <Link
                                            key={l.id}
                                            href={`/crm/leads/${l.id}`}
                                            className="block rounded-lg border border-border p-2 hover:border-primary/60"
                                        >
                                            <p className="font-mono font-semibold text-primary">{l.lead_code}</p>
                                            <p className="truncate">{l.company_or_name}</p>
                                        </Link>
                                    ))
                                )}
                            </div>
                        )}
                        {activeSection === 'Opportunities' && (
                            <div className="space-y-2">
                                {(client.loan_applications ?? []).length === 0 ? (
                                    <p className="text-muted-foreground">No Opportunities.</p>
                                ) : (
                                    client.loan_applications.map((app: any) => (
                                        <Link
                                            key={app.id}
                                            href={`/opportunities/${app.id}`}
                                            className="block rounded-lg border border-border p-2 hover:border-primary/60"
                                        >
                                            <p className="font-mono font-semibold text-primary">{app.application_no}</p>
                                            <p>{formatStatusLabel(app.opportunity_stage)} • {formatPhp(app.requested_amount ?? 0)}</p>
                                        </Link>
                                    ))
                                )}
                            </div>
                        )}
                        {activeSection === 'Loan Accounts' && (
                            <div className="space-y-2">
                                {loanAccounts.length === 0 ? (
                                    <p className="text-muted-foreground">No active loan accounts.</p>
                                ) : (
                                    loanAccounts.map((acc: any) => (
                                        <Link
                                            key={acc.id}
                                            href={`/lending/servicing/${acc.id}`}
                                            className="block rounded-lg border border-border p-2 hover:border-primary/60"
                                        >
                                            <p className="font-mono font-semibold text-primary">{acc.account_number ?? `LN-${acc.id}`}</p>
                                            <p>{formatStatusLabel(acc.status ?? 'active')}</p>
                                        </Link>
                                    ))
                                )}
                            </div>
                        )}
                        {activeSection === 'Documents' && (
                            <div className="space-y-2">
                                {documents.length === 0 ? (
                                    <p className="text-muted-foreground">No authorized documents.</p>
                                ) : (
                                    documents.slice(0, 6).map((d: any) => (
                                        <button
                                            key={d.id}
                                            type="button"
                                            onClick={() => {
                                                setPreviewDocId(d.id);
                                                setPreviewOpen(true);
                                            }}
                                            className="block w-full truncate rounded-lg border border-border p-2 text-left hover:border-primary/60"
                                        >
                                            {d.display_name || d.title}
                                        </button>
                                    ))
                                )}
                            </div>
                        )}
                        {activeSection === 'Activity History' && (
                            <div className="space-y-2">
                                {history.length === 0 ? (
                                    <p className="text-muted-foreground">No activity recorded.</p>
                                ) : (
                                    history.slice(0, 6).map((h: any, i: number) => (
                                        <div key={h.id ?? i} className="rounded-lg bg-muted/40 p-2">
                                            <p className="font-medium">{formatStatusLabel(h.action)}</p>
                                            <p className="text-[10px] text-muted-foreground">{h.actor?.name ?? 'System'}</p>
                                        </div>
                                    ))
                                )}
                            </div>
                        )}
                    </div>
                </aside>

                {/* Center Panel — Unified Conversations */}
                <main className={`flex min-w-0 flex-1 flex-col rounded-xl border border-border bg-card p-4 ${fullHeight ? 'min-h-[420px] xl:h-full' : ''}`}>
                    <div className="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                        <div className="flex items-center gap-2">
                            <MessageSquare className="h-4 w-4 text-primary" />
                            <h3 className="text-sm font-semibold">Unified Contact Inbox</h3>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Input
                                value={inboxSearch}
                                onChange={(e) => setInboxSearch(e.target.value)}
                                placeholder="Search inbox..."
                                className="h-7 w-36 text-xs"
                            />
                            <div className="flex flex-wrap gap-1">
                                {(['all', 'sms', 'email', 'call', 'note'] as const).map((pill) => (
                                    <button
                                        key={pill}
                                        type="button"
                                        onClick={() => setCommFilter(pill)}
                                        className={`rounded-full px-2.5 py-1 text-[11px] font-medium transition ${
                                            commFilter === pill ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground hover:text-foreground'
                                        }`}
                                    >
                                        {pill === 'all' ? 'All' : pill.toUpperCase()}
                                    </button>
                                ))}
                            </div>
                        </div>
                    </div>

                    <div className={fullHeight ? 'min-h-[220px] flex-1 space-y-2.5 overflow-y-auto pr-1' : 'max-h-96 min-h-[220px] flex-1 space-y-2.5 overflow-y-auto pr-1'}>
                        {allMessages.length === 0 ? (
                            <div className="flex h-40 items-center justify-center text-xs text-muted-foreground">
                                No communications recorded for this contact yet.
                            </div>
                        ) : (
                            allMessages.map((msg) => {
                                const isNote = msg.channel === 'note';
                                const isInbound = msg.direction === 'inbound';
                                return (
                                    <div
                                        key={msg.id}
                                        className={`rounded-xl border p-3 text-xs ${
                                            isNote
                                                ? 'border-amber-500/30 bg-amber-500/10'
                                                : isInbound
                                                  ? 'border-border bg-muted/40'
                                                  : 'border-primary/25 bg-primary-subtle/30'
                                        }`}
                                    >
                                        <div className="mb-1 flex flex-wrap items-center justify-between gap-2">
                                            <div className="flex items-center gap-1.5">
                                                <Badge variant="outline" className="text-[10px]">
                                                    {msg.channel.toUpperCase()}
                                                </Badge>
                                                <span className="font-semibold text-foreground">
                                                    {msg.sender?.name ?? (isInbound ? client.display_name : 'System')}
                                                </span>
                                            </div>
                                            <span className="text-[10px] text-muted-foreground">
                                                {msg.occurred_at ? formatDateTimeManila(msg.occurred_at) : ''} • {formatStatusLabel(msg.status)}
                                            </span>
                                        </div>
                                        {msg.subject && <p className="mb-1 font-semibold text-foreground">{msg.subject}</p>}
                                        <p className="whitespace-pre-wrap text-foreground">{msg.body}</p>
                                    </div>
                                );
                            })
                        )}
                    </div>

                    {canCommunicate ? (
                        <form onSubmit={handleSend} className="mt-4 space-y-2 border-t border-border pt-3">
                            <div className="flex flex-wrap items-center gap-2">
                                <select
                                    aria-label="Message channel"
                                    value={channel}
                                    onChange={(e) => setChannel(e.target.value as any)}
                                    className="h-8 rounded-md border border-input bg-background px-2.5 text-xs"
                                >
                                    <option value="note">Internal Note</option>
                                    <option value="sms" disabled={!contactPhone}>SMS {contactPhone ? '' : '(No Phone)'}</option>
                                    <option value="email" disabled={!contactEmail}>Email {contactEmail ? '' : '(No Email)'}</option>
                                </select>
                                {templates.length > 0 && (
                                    <select
                                        aria-label="Insert template"
                                        defaultValue=""
                                        onChange={(e) => {
                                            const tpl = templates.find((t) => String(t.id) === e.target.value);
                                            if (tpl) {
                                                setBody(tpl.body);
                                                if (tpl.subject) setSubject(tpl.subject);
                                            }
                                        }}
                                        className="h-8 rounded-md border border-input bg-background px-2.5 text-xs"
                                    >
                                        <option value="">Insert Template...</option>
                                        {templates.map((t) => (
                                            <option key={t.id} value={String(t.id)}>
                                                {t.name} ({t.status})
                                            </option>
                                        ))}
                                    </select>
                                )}
                                {channel === 'sms' && (
                                    <span className="ml-auto text-[11px] text-muted-foreground">{body.length} chars</span>
                                )}
                            </div>
                            {channel === 'email' && (
                                <Input
                                    value={subject}
                                    onChange={(e) => setSubject(e.target.value)}
                                    placeholder="Email subject..."
                                    className="h-8 text-xs"
                                />
                            )}
                            <div className="flex items-end gap-2">
                                <textarea
                                    rows={2}
                                    value={body}
                                    onChange={(e) => setBody(e.target.value)}
                                    placeholder={channel === 'note' ? 'Add internal note...' : `Compose ${channel.toUpperCase()}...`}
                                    className="flex-1 rounded-md border border-input bg-background p-2 text-xs"
                                />
                                <Button type="submit" size="sm" disabled={sending || !body.trim()} className="h-9 gap-1.5">
                                    <Send className="h-3.5 w-3.5" />
                                    Send
                                </Button>
                            </div>
                            {sendError && <p className="text-xs text-destructive">{sendError}</p>}
                        </form>
                    ) : (
                        <p className="mt-3 border-t border-border pt-2 text-[11px] text-muted-foreground">
                            Read-only executive/audit view — sending external messages is restricted to authorized operational roles.
                        </p>
                    )}
                </main>

                {/* Right Panel — Relationship Summary */}
                {rightOpen && (
                    <aside className={`w-full shrink-0 space-y-3 rounded-xl border border-border bg-card p-4 xl:w-72 ${fullHeight ? 'xl:h-full xl:overflow-y-auto' : ''}`}>
                        <h3 className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">Relationship Summary</h3>
                        <div className="grid grid-cols-3 gap-2 text-center">
                            <div className="rounded-lg bg-muted/50 p-2">
                                <p className="text-base font-bold">{leads.length}</p>
                                <p className="text-[10px] text-muted-foreground">Leads</p>
                            </div>
                            <div className="rounded-lg bg-muted/50 p-2">
                                <p className="text-base font-bold">{(client.loan_applications ?? []).length}</p>
                                <p className="text-[10px] text-muted-foreground">Deals</p>
                            </div>
                            <div className="rounded-lg bg-muted/50 p-2">
                                <p className="text-base font-bold">{loanAccounts.length}</p>
                                <p className="text-[10px] text-muted-foreground">Loans</p>
                            </div>
                        </div>

                        {(client.loan_applications ?? []).slice(0, 3).map((app: any) => (
                            <div key={app.id} className="rounded-lg border border-border p-2.5 text-xs">
                                <div className="flex items-center justify-between">
                                    <span className="font-mono font-semibold text-primary">{app.application_no}</span>
                                    <Badge variant="outline" className="text-[10px]">{formatStatusLabel(app.opportunity_stage)}</Badge>
                                </div>
                                <p className="mt-1 text-muted-foreground">{formatPhp(app.requested_amount ?? 0)}</p>
                                <Link href={`/opportunities/${app.id}`} className="mt-1.5 inline-flex items-center gap-1 text-[11px] font-medium text-primary hover:underline">
                                    Open Opportunity <ExternalLink className="h-3 w-3" />
                                </Link>
                            </div>
                        ))}
                    </aside>
                )}
            </div>

            <DocumentPreviewModal open={previewOpen} onOpenChange={setPreviewOpen} initialDocumentId={previewDocId} items={galleryItems} />
        </div>
    );
}
