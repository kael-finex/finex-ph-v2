import { router } from '@inertiajs/react';
import { ExternalLink, Maximize2, Minimize2 } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { EmployeeProfilePopover } from '@/components/employee-profile-popover';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

type RecordPayload = { instance: any; tasks: any[]; comments: any[]; documents?: any[]; activities?: any[]; mention_candidates?: any[] };
type RecordType = 'workflow' | 'lead' | 'opportunity';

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
    const [tab, setTab] = useState<'overview' | 'updates' | 'tasks' | 'documents' | 'activity'>('overview');
    const [expanded, setExpanded] = useState(false);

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
            setPayload(await response.json());
        } catch (reason) {
            setError(reason instanceof Error ? reason.message : 'Unable to load this record.');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        if (open) void load();
        else {
            setPayload(null);
            setComment('');
            setMentions([]);
            setReplyTo(null);
            setTab('overview');
            setExpanded(false);
        }
    }, [open, endpoint]);

    const candidates = payload?.mention_candidates ?? [];
    const mentionQuery = useMemo(() => {
        const match = comment.match(/(?:^|\s)@([^\s@]*)$/);
        return match ? match[1].toLowerCase() : null;
    }, [comment]);
    const mentionSuggestions = mentionQuery === null ? [] : candidates.filter((candidate) => candidate.name.toLowerCase().includes(mentionQuery)).slice(0, 6);

    const postComment = (event: React.FormEvent) => {
        event.preventDefault();
        if (!commentEndpoint || !comment.trim()) return;
        router.post(commentEndpoint, { body: comment, mentions, parent_comment_id: replyTo }, {
            preserveScroll: true,
            onSuccess: () => { setComment(''); setMentions([]); setReplyTo(null); void load(); },
        });
    };

    const chooseMention = (candidate: any) => {
        setComment((current) => current.replace(/(?:^|\s)@[^\s@]*$/, (match) => `${match.startsWith(' ') ? ' ' : ''}@${candidate.name} `));
        setMentions((current) => current.includes(candidate.id) ? current : [...current, candidate.id]);
    };

    const delegate = (taskId: number, value: string) => {
        setDelegateTo((current) => ({ ...current, [taskId]: value }));
        if (value) router.post(`/workflows/tasks/${taskId}/delegate`, { assigned_user_id: Number(value) }, { preserveScroll: true, onSuccess: () => void load() });
    };

    const close = () => {
        if (comment.trim() && !window.confirm('Discard the unsaved internal update?')) return;
        onClose();
    };

    const record = payload?.instance;
    const fullRecordHref = record?.full_record_href ?? (recordType === 'lead' ? `/crm/leads/${activeId}` : recordType === 'opportunity' ? `/opportunities/${activeId}` : `/workflows/instances/${activeId}`);
    const taskCount = payload?.tasks?.length ?? 0;
    const documentCount = payload?.documents?.length ?? 0;

    return (
        <Dialog open={open} onOpenChange={(next) => !next && close()}>
            <DialogContent className={expanded ? 'h-[calc(100vh-1rem)] w-[calc(100vw-1rem)] max-w-none overflow-y-auto' : 'max-h-[90vh] max-w-4xl overflow-y-auto'}>
                <DialogHeader>
                    <div className="flex items-start justify-between gap-3 pr-7">
                        <div>
                            <DialogTitle>{record?.title ?? 'Record collaboration'}</DialogTitle>
                            <DialogDescription>{record?.reference_no ?? (loading ? 'Loading…' : 'Record details')}</DialogDescription>
                        </div>
                        <div className="flex gap-1">
                            <Button type="button" size="icon" variant="ghost" aria-label={expanded ? 'Exit full screen' : 'Expand collaboration modal'} onClick={() => setExpanded((value) => !value)}>{expanded ? <Minimize2 className="h-4 w-4" /> : <Maximize2 className="h-4 w-4" />}</Button>
                            <Button asChild size="sm" variant="outline"><a href={fullRecordHref}>Open Full Record <ExternalLink className="ml-1 h-3.5 w-3.5" /></a></Button>
                        </div>
                    </div>
                </DialogHeader>

                {loading && <div className="py-10 text-center text-sm text-muted-foreground">Loading record…</div>}
                {error && <div role="alert" className="rounded border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive">{error}</div>}
                {!loading && !error && payload && (
                    <div className="space-y-4">
                        <div className="grid gap-3 rounded-lg border bg-muted/20 p-3 text-sm sm:grid-cols-2 lg:grid-cols-5">
                            <div><div className="text-xs text-muted-foreground">Status</div><Badge variant="outline">{record.status ?? '—'}</Badge></div>
                            <div><div className="text-xs text-muted-foreground">Stage</div><div>{record.stage ?? '—'}</div></div>
                            <div><div className="text-xs text-muted-foreground">FLSC phase</div><div>{record.phase ?? '—'}</div></div>
                            <div><div className="text-xs text-muted-foreground">Department</div><div>{record.department ?? record.assigned_department ?? '—'}</div></div>
                            <div><div className="text-xs text-muted-foreground">Turnaround</div><div>{record.turnaround ? new Date(record.turnaround).toLocaleString() : 'Not configured'}</div></div>
                        </div>
                        {record.assigned_employee && <div className="rounded-lg border p-3"><div className="mb-1 text-xs text-muted-foreground">Responsible employee</div><EmployeeProfilePopover employee={record.assigned_employee} /></div>}

                        <div className="flex flex-wrap gap-1 border-b pb-2" role="tablist" aria-label="Record collaboration sections">
                            {(['overview', 'updates', 'tasks', 'documents', 'activity'] as const).map((item) => <Button key={item} type="button" role="tab" aria-selected={tab === item} variant={tab === item ? 'secondary' : 'ghost'} size="sm" onClick={() => setTab(item)}>{item[0].toUpperCase() + item.slice(1)}{item === 'tasks' ? ` (${taskCount})` : item === 'documents' ? ` (${documentCount})` : ''}</Button>)}
                        </div>

                        {tab === 'overview' && <div className="grid gap-3 sm:grid-cols-2"><div className="rounded border p-3 text-sm"><div className="font-semibold">Record overview</div><div className="mt-2 text-muted-foreground">Current step: {record.step ?? '—'}</div><div className="text-muted-foreground">Priority: {record.priority ?? '—'}</div><div className="text-muted-foreground">Internal updates: {payload.comments.length}</div><div className="text-muted-foreground">Audit events: {record.audit_count ?? '—'}</div></div><div className="rounded border p-3 text-sm"><div className="font-semibold">Progress</div><div className="mt-2 text-muted-foreground">Tasks: {taskCount}</div><div className="text-muted-foreground">Documents: {documentCount}</div><div className="text-muted-foreground">No approval or stage gate is bypassed by collaboration actions.</div></div></div>}

                        {tab === 'updates' && <section><h3 className="mb-2 text-sm font-semibold">Internal updates ({payload.comments.length})</h3><form onSubmit={postComment} className="relative mb-3 flex gap-2"><Input value={comment} onChange={(event) => setComment(event.target.value)} placeholder={replyTo ? 'Reply to update…' : 'Add an internal update… Use @ to mention an authorized employee'} maxLength={2000} /><Button type="submit" disabled={!comment.trim()}>Post</Button>{mentionSuggestions.length > 0 && <div className="absolute top-10 z-10 w-72 rounded border bg-popover p-1 shadow-lg">{mentionSuggestions.map((candidate: any) => <button type="button" key={candidate.id} className="flex w-full items-center gap-2 rounded px-2 py-1.5 text-left text-xs hover:bg-muted" onClick={() => chooseMention(candidate)}><EmployeeProfilePopover employee={candidate} /> <span>{candidate.role ?? candidate.department ?? ''}</span></button>)}</div>}</form>{replyTo && <Button type="button" size="sm" variant="ghost" onClick={() => setReplyTo(null)}>Cancel reply</Button>}<div className="mt-2 space-y-2">{payload.comments.length === 0 && <div className="text-sm text-muted-foreground">No updates yet.</div>}{payload.comments.map((item) => <div key={item.id} className="rounded border p-2.5 text-sm"><div className="flex items-center gap-2 text-xs">{item.author ? <EmployeeProfilePopover employee={item.author} /> : <span>System</span>}<span className="text-muted-foreground">{item.created_at ? new Date(item.created_at).toLocaleString() : ''}</span></div>{item.parent && <div className="mt-1 border-l-2 pl-2 text-xs text-muted-foreground">Replying to: {item.parent.body}</div>}<div className="mt-1 whitespace-pre-wrap text-muted-foreground">{item.body}</div>{!item.is_system_generated && <Button type="button" variant="ghost" size="sm" className="mt-1 h-6 px-1.5 text-[11px]" onClick={() => setReplyTo(item.id)}>Reply</Button>}</div>)}</div></section>}

                        {tab === 'tasks' && <section><h3 className="mb-2 text-sm font-semibold">Tasks ({taskCount})</h3><div className="space-y-2">{payload.tasks.length === 0 && <div className="text-sm text-muted-foreground">No tasks recorded.</div>}{payload.tasks.map((task) => <div key={task.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-2.5 text-sm"><div className="min-w-0"><div className="font-medium">{task.reference_no}: {task.title}</div><div className="text-xs text-muted-foreground">{task.required_role ? `Required: ${task.required_role}` : 'Role pending'}{task.due_date ? ` • Due ${task.due_date}` : ''}</div>{task.assigned_employee && <EmployeeProfilePopover employee={task.assigned_employee} className="mt-1 text-xs" />}{task.delegation && <div className="text-xs text-primary">Delegated from {task.delegation.from_user}</div>}</div><div className="flex items-center gap-2"><Badge variant="outline">{task.status}</Badge>{task.status !== 'completed' && task.status !== 'cancelled' && <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/tasks/${task.id}/complete`, {}, { preserveScroll: true, onSuccess: () => void load() })}>Complete</Button>}<select aria-label={`Delegate ${task.title}`} className="h-8 max-w-36 rounded-md border bg-background px-1 text-xs" value={delegateTo[task.id] ?? ''} onChange={(event) => delegate(task.id, event.target.value)}><option value="">Delegate…</option>{users.map((user) => <option key={user.id} value={user.id}>{user.name}</option>)}</select></div></div>)}</div></section>}

                        {tab === 'documents' && <section><h3 className="mb-2 text-sm font-semibold">Documents ({documentCount})</h3><div className="space-y-2">{documentCount === 0 && <div className="text-sm text-muted-foreground">No documents recorded on this record.</div>}{(payload.documents ?? []).map((document) => <div key={document.id} className="flex items-center justify-between rounded border p-2.5 text-sm"><span>{document.title}<span className="ml-2 text-xs text-muted-foreground">v{document.version} • {document.status}</span></span></div>)}</div></section>}

                        {tab === 'activity' && <section><h3 className="mb-2 text-sm font-semibold">Activity ({payload.activities?.length ?? 0})</h3><div className="space-y-2">{(payload.activities ?? []).length === 0 && <div className="text-sm text-muted-foreground">No activities recorded.</div>}{(payload.activities ?? []).map((activity) => <div key={activity.id} className="rounded border p-2.5 text-sm"><div className="font-medium">{activity.summary}</div><div className="text-xs text-muted-foreground">{activity.type} • {activity.status} • {activity.scheduled_date}</div></div>)}</div></section>}
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
