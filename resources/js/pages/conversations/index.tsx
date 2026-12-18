import { Head, Link, router } from '@inertiajs/react';
import { ExternalLink, MessageSquare, Phone, Search, Send } from 'lucide-react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useRealtimeSync } from '@/hooks/use-realtime-sync';
import { formatDateTimeManila, formatStatusLabel } from '@/lib/format';

const TABS = [
    { id: 'all', label: 'All' },
    { id: 'mine', label: 'My Conversations' },
    { id: 'unassigned', label: 'Unassigned' },
    { id: 'unread', label: 'Unread' },
    { id: 'unmatched', label: 'Unmatched' },
    { id: 'closed', label: 'Closed' },
    { id: 'archived', label: 'Archived' },
] as const;

export default function UnifiedConversationsPage({
    conversations,
    activeConversation,
    filters,
    templates = [],
    agents = [],
    canCommunicate = false,
}: {
    conversations: { data: Array<any>; total: number };
    activeConversation: any | null;
    filters: Record<string, any>;
    templates: Array<any>;
    agents: Array<{ id: number; name: string }>;
    canCommunicate: boolean;
}) {
    useRealtimeSync();

    const [search, setSearch] = useState(filters.search ?? '');
    const [channel, setChannel] = useState<'sms' | 'email' | 'note'>('note');
    const [subject, setSubject] = useState('');
    const [body, setBody] = useState('');
    const [sending, setSending] = useState(false);

    const navigate = (overrides: Record<string, any>) => {
        const merged = { ...filters, ...overrides };
        const clean: Record<string, any> = {};
        for (const [k, v] of Object.entries(merged)) {
            if (v !== '' && v !== null && v !== undefined) clean[k] = v;
        }
        router.get('/conversations', clean, { preserveState: true, preserveScroll: true });
    };

    const handleSend = (e: React.FormEvent) => {
        e.preventDefault();
        if (!activeConversation || !body.trim() || !canCommunicate) return;
        setSending(true);
        router.post(
            '/conversations/send',
            {
                conversation_id: activeConversation.id,
                channel,
                expected_recipient: channel === 'email' ? activeConversation.recipient_email : undefined,
                subject: channel === 'email' ? subject.trim() || 'FINEX Update' : null,
                body: body.trim(),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setBody('');
                    setSubject('');
                },
                onFinish: () => setSending(false),
            },
        );
    };

    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title="Conversations | FINEX.PH" />

            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card p-4">
                <div>
                    <h1 className="text-lg font-bold tracking-tight sm:text-xl">Unified Conversations</h1>
                    <p className="text-xs text-muted-foreground">
                        Centralized permission-scoped SMS, Email, Call Logs &amp; Internal Notes ({conversations.total} conversations)
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-1.5">
                    {TABS.map((t) => (
                        <Button
                            key={t.id}
                            type="button"
                            size="sm"
                            variant={(filters.tab ?? 'all') === t.id ? 'default' : 'outline'}
                            className="h-8 text-xs"
                            onClick={() => navigate({ tab: t.id, conversation_id: null })}
                        >
                            {t.label}
                        </Button>
                    ))}
                </div>
            </div>

            {/* GoHighLevel-style 3-column layout */}
            <div className="flex flex-col gap-4 xl:flex-row xl:items-start">
                {/* Left Column: Conversation List */}
                <aside className="w-full shrink-0 space-y-3 rounded-xl border border-border bg-card p-3 xl:w-80">
                    <div className="flex items-center gap-2">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && navigate({ search })}
                                placeholder="Search contacts or messages..."
                                className="h-8 pl-8 text-xs"
                            />
                        </div>
                        <select
                            aria-label="Filter by channel"
                            value={filters.channel ?? ''}
                            onChange={(e) => navigate({ channel: e.target.value })}
                            className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                        >
                            <option value="">All</option>
                            <option value="sms">SMS</option>
                            <option value="email">Email</option>
                            <option value="call">Calls</option>
                        </select>
                    </div>

                    <div className="max-h-[540px] space-y-1.5 overflow-y-auto pr-1">
                        {conversations.data.length === 0 ? (
                            <p className="py-8 text-center text-xs text-muted-foreground">No conversations match this filter.</p>
                        ) : (
                            conversations.data.map((c) => {
                                const isActive = activeConversation?.id === c.id;
                                return (
                                    <button
                                        key={c.id}
                                        type="button"
                                        onClick={() => navigate({ conversation_id: c.id })}
                                        className={`w-full rounded-lg border p-2.5 text-left transition ${
                                            isActive ? 'border-primary bg-primary-subtle/40' : 'border-border hover:bg-muted/40'
                                        }`}
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="truncate text-xs font-semibold text-foreground">
                                                {c.contact_label || c.client?.display_name || c.contact_phone || 'Unknown Contact'}
                                            </span>
                                            {c.unread_count > 0 && <Badge className="h-4 px-1.5 text-[10px]">{c.unread_count}</Badge>}
                                        </div>
                                        <p className="mt-0.5 truncate text-[11px] text-muted-foreground">
                                            {c.last_message_preview || 'No messages yet'}
                                        </p>
                                        <div className="mt-1 flex items-center justify-between text-[10px] text-muted-foreground">
                                            <span>{String(c.channel ?? 'sms').toUpperCase()}</span>
                                            <span>{c.last_message_at ? formatDateTimeManila(c.last_message_at) : ''}</span>
                                        </div>
                                    </button>
                                );
                            })
                        )}
                    </div>
                </aside>

                {/* Center Column: Timeline & Composer */}
                <main className="flex min-w-0 flex-1 flex-col rounded-xl border border-border bg-card p-4">
                    {!activeConversation ? (
                        <div className="flex h-80 flex-col items-center justify-center text-center text-xs text-muted-foreground">
                            <MessageSquare className="mb-2 h-6 w-6" />
                            Select a conversation to view its timeline.
                        </div>
                    ) : (
                        <>
                            <div className="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                                <div>
                                    <h2 className="text-sm font-bold text-foreground">
                                        {activeConversation.contact_label || activeConversation.client?.display_name || 'Conversation'}
                                    </h2>
                                    <p className="text-[11px] text-muted-foreground">
                                        {activeConversation.contact_phone ?? 'No phone'} • <span data-preserve-case>{activeConversation.recipient_email ?? 'No email'}</span>
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    {canCommunicate && (
                                        <select
                                            aria-label="Conversation status"
                                            value={activeConversation.status}
                                            onChange={(e) =>
                                                router.post(`/conversations/${activeConversation.id}/status`, { status: e.target.value }, { preserveScroll: true })
                                            }
                                            className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                                        >
                                            <option value="open">Open</option>
                                            <option value="closed">Closed</option>
                                            <option value="archived">Archived</option>
                                        </select>
                                    )}
                                </div>
                            </div>

                            <div className="max-h-[380px] min-h-[240px] flex-1 space-y-2.5 overflow-y-auto pr-1">
                                {(activeConversation.messages ?? []).length === 0 ? (
                                    <p className="py-10 text-center text-xs text-muted-foreground">No messages in this thread yet.</p>
                                ) : (
                                    activeConversation.messages.map((m: any) => (
                                        <div
                                            key={m.id}
                                            className={`rounded-xl border p-3 text-xs ${
                                                m.channel === 'note'
                                                    ? 'border-amber-500/30 bg-amber-500/10'
                                                    : m.direction === 'inbound'
                                                      ? 'border-border bg-muted/40'
                                                      : 'border-primary/25 bg-primary-subtle/30'
                                            }`}
                                        >
                                            <div className="mb-1 flex flex-wrap items-center justify-between gap-2">
                                                <div className="flex items-center gap-1.5">
                                                    <Badge variant="outline" className="text-[10px]">
                                                        {m.channel === 'call' && <Phone className="mr-1 h-2.5 w-2.5" />}
                                                        {String(m.channel).toUpperCase()}
                                                    </Badge>
                                                    <span className="font-semibold">
                                                        {m.sender?.name ?? (m.direction === 'inbound' ? activeConversation.contact_label : 'System')}
                                                    </span>
                                                </div>
                                                <span className="text-[10px] text-muted-foreground">
                                                    {m.occurred_at ? formatDateTimeManila(m.occurred_at) : ''} • {formatStatusLabel(m.status)}
                                                </span>
                                            </div>
                                            {m.subject && <p className="mb-1 font-semibold">{m.subject}</p>}
                                            <p className="whitespace-pre-wrap">{m.body}</p>
                                            {typeof m.call_duration_seconds === 'number' && (
                                                <p className="mt-1 text-[10px] text-muted-foreground">Duration: {m.call_duration_seconds}s</p>
                                            )}
                                        </div>
                                    ))
                                )}
                            </div>

                            {canCommunicate && (
                                <form onSubmit={handleSend} className="mt-4 space-y-2 border-t border-border pt-3">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <select
                                            aria-label="Channel"
                                            value={channel}
                                            onChange={(e) => setChannel(e.target.value as any)}
                                            className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                                        >
                                            <option value="note">Internal Note</option>
                                            <option value="sms">SMS</option>
                                            <option value="email">Email</option>
                                        </select>
                                        {templates.length > 0 && (
                                            <select
                                                aria-label="Template"
                                                defaultValue=""
                                                onChange={(e) => {
                                                    const t = templates.find((x) => String(x.id) === e.target.value);
                                                    if (t) {
                                                        setBody(t.body);
                                                        if (t.subject) setSubject(t.subject);
                                                    }
                                                }}
                                                className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                                            >
                                                <option value="">Template...</option>
                                                {templates.map((t) => (
                                                    <option key={t.id} value={String(t.id)}>{t.name}</option>
                                                ))}
                                            </select>
                                        )}
                                        {channel === 'sms' && (
                                            <span className="ml-auto text-[11px] text-muted-foreground">{body.length} chars</span>
                                        )}
                                    </div>
                                    {channel === 'email' && (
                                        <>
                                            <p className="text-xs">To <strong data-preserve-case>{activeConversation.recipient_email || 'No current email address'}</strong></p>
                                        <Input value={subject} onChange={(e) => setSubject(e.target.value)} placeholder="Email subject..." className="h-8 text-xs" />
                                        </>
                                    )}
                                    <div className="flex items-end gap-2">
                                        <textarea
                                            rows={2}
                                            value={body}
                                            onChange={(e) => setBody(e.target.value)}
                                            placeholder="Type message or internal note..."
                                            className="flex-1 rounded-md border border-input bg-background p-2 text-xs"
                                        />
                                        <Button type="submit" size="sm" disabled={sending || !body.trim() || (channel === 'email' && !activeConversation.recipient_email)} className="h-9 gap-1.5">
                                            <Send className="h-3.5 w-3.5" />
                                            Send
                                        </Button>
                                    </div>
                                </form>
                            )}
                        </>
                    )}
                </main>

                {/* Right Column: Linked Context */}
                {activeConversation && (
                    <aside className="w-full shrink-0 space-y-3 rounded-xl border border-border bg-card p-4 xl:w-72">
                        <h3 className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">Linked Record</h3>
                        {activeConversation.client && (
                            <Link href={`/lending/clients/${activeConversation.client.id}`} className="flex items-center justify-between rounded-lg border border-border p-2.5 text-xs hover:border-primary/60">
                                <div>
                                    <p className="font-semibold">{activeConversation.client.display_name}</p>
                                    <p className="font-mono text-[10px] text-muted-foreground">{activeConversation.client.client_code}</p>
                                </div>
                                <ExternalLink className="h-3.5 w-3.5 text-primary" />
                            </Link>
                        )}
                        {activeConversation.lead && (
                            <Link href={`/crm/leads/${activeConversation.lead.id}`} className="flex items-center justify-between rounded-lg border border-border p-2.5 text-xs hover:border-primary/60">
                                <div>
                                    <p className="font-semibold">{activeConversation.lead.company_or_name}</p>
                                    <p className="font-mono text-[10px] text-muted-foreground">{activeConversation.lead.lead_code}</p>
                                </div>
                                <ExternalLink className="h-3.5 w-3.5 text-primary" />
                            </Link>
                        )}
                        {activeConversation.loan_application && (
                            <Link href={`/opportunities/${activeConversation.loan_application.id}`} className="flex items-center justify-between rounded-lg border border-border p-2.5 text-xs hover:border-primary/60">
                                <div>
                                    <p className="font-semibold">Opportunity</p>
                                    <p className="font-mono text-[10px] text-muted-foreground">{activeConversation.loan_application.application_no}</p>
                                </div>
                                <ExternalLink className="h-3.5 w-3.5 text-primary" />
                            </Link>
                        )}
                        {canCommunicate && (
                            <div className="space-y-1.5 border-t border-border pt-3">
                                <label className="text-[11px] font-medium text-muted-foreground">Assigned Owner</label>
                                <select
                                    value={activeConversation.assigned_user_id ? String(activeConversation.assigned_user_id) : ''}
                                    onChange={(e) =>
                                        router.post(`/conversations/${activeConversation.id}/status`, { assigned_user_id: e.target.value ? Number(e.target.value) : null }, { preserveScroll: true })
                                    }
                                    className="h-8 w-full rounded-md border border-input bg-background px-2 text-xs"
                                >
                                    <option value="">Unassigned</option>
                                    {agents.map((a) => (
                                        <option key={a.id} value={String(a.id)}>{a.name}</option>
                                    ))}
                                </select>
                            </div>
                        )}
                    </aside>
                )}
            </div>
        </PageContainer>
    );
}
