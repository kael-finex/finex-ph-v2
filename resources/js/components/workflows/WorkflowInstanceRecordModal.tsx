import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { EmployeeProfilePopover } from '@/components/employee-profile-popover';
import { Input } from '@/components/ui/input';

type RecordPayload = {
    instance: any;
    tasks: any[];
    comments: any[];
};

export function WorkflowInstanceRecordModal({
    instanceId,
    open,
    onClose,
    users,
}: {
    instanceId: number | null;
    open: boolean;
    onClose: () => void;
    users: Array<{ id: number; name: string }>;
}) {
    const [payload, setPayload] = useState<RecordPayload | null>(null);
    const [loading, setLoading] = useState(false);
    const [comment, setComment] = useState('');
    const [delegateTo, setDelegateTo] = useState<Record<number, string>>({});

    const load = async () => {
        if (!instanceId) return;
        setLoading(true);
        try {
            const response = await fetch(`/workflows/instances/${instanceId}/details`, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error('Unable to load this record.');
            setPayload(await response.json());
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        if (open) void load();
        else {
            setPayload(null);
            setComment('');
        }
    }, [open, instanceId]);

    const postComment = (event: React.FormEvent) => {
        event.preventDefault();
        if (!instanceId || !comment.trim()) return;
        router.post(`/workflows/instances/${instanceId}/comments`, { body: comment }, {
            preserveScroll: true,
            onSuccess: () => {
                setComment('');
                void load();
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogContent className="max-h-[90vh] max-w-3xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{payload?.instance?.title ?? 'Workflow record'}</DialogTitle>
                    <DialogDescription>
                        {payload?.instance?.reference_no ?? (loading ? 'Loading…' : 'Record details')}
                    </DialogDescription>
                </DialogHeader>

                {loading && <div className="py-10 text-center text-sm text-muted-foreground">Loading record…</div>}
                {!loading && payload && (
                    <div className="space-y-5">
                        <div className="grid gap-3 rounded-lg border bg-muted/20 p-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                            <div><div className="text-xs text-muted-foreground">Status</div><Badge variant="outline">{payload.instance.status}</Badge></div>
                            <div><div className="text-xs text-muted-foreground">Stage</div><div>{payload.instance.stage ?? '—'}</div></div>
                            <div><div className="text-xs text-muted-foreground">Phase</div><div>{payload.instance.phase ?? '—'}</div></div>
                            <div><div className="text-xs text-muted-foreground">Department</div><div>{payload.instance.assigned_department ?? '—'}</div></div>
                        </div>

                        {payload.instance.assigned_employee && (
                            <div className="rounded-lg border p-3">
                                <div className="mb-1 text-xs text-muted-foreground">Responsible employee</div>
                                <EmployeeProfilePopover employee={payload.instance.assigned_employee} />
                            </div>
                        )}

                        <section>
                            <h3 className="mb-2 text-sm font-semibold">Tasks ({payload.tasks.length})</h3>
                            <div className="space-y-2">
                                {payload.tasks.length === 0 && <div className="text-sm text-muted-foreground">No tasks recorded.</div>}
                                {payload.tasks.map((task) => (
                                    <div key={task.id} className="flex flex-wrap items-center justify-between gap-2 rounded border p-2.5 text-sm">
                                        <div className="min-w-0">
                                            <div className="font-medium">{task.reference_no}: {task.title}</div>
                                            <div className="text-xs text-muted-foreground">
                                                {task.required_role ? `Required: ${task.required_role}` : 'Role pending'}
                                                {task.due_date ? ` • Due ${task.due_date}` : ''}
                                            </div>
                                            {task.assigned_employee && <EmployeeProfilePopover employee={task.assigned_employee} className="mt-1 text-xs" />}
                                            {task.delegation && <div className="text-xs text-primary">Delegated from {task.delegation.from_user}</div>}
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant="outline">{task.status}</Badge>
                                            {task.status !== 'completed' && task.status !== 'cancelled' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/tasks/${task.id}/complete`, {}, { preserveScroll: true, onSuccess: () => void load() })}>
                                                    Complete
                                                </Button>
                                            )}
                                            <select
                                                aria-label={`Delegate ${task.title}`}
                                                className="h-8 max-w-36 rounded-md border bg-background px-1 text-xs"
                                                value={delegateTo[task.id] ?? ''}
                                                onChange={(event) => {
                                                    const value = event.target.value;
                                                    setDelegateTo((current) => ({ ...current, [task.id]: value }));
                                                    if (value) {
                                                        router.post(`/workflows/tasks/${task.id}/delegate`, { assigned_user_id: Number(value) }, { preserveScroll: true, onSuccess: () => void load() });
                                                    }
                                                }}
                                            >
                                                <option value="">Delegate…</option>
                                                {users.map((user) => <option key={user.id} value={user.id}>{user.name}</option>)}
                                            </select>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </section>

                        <section>
                            <h3 className="mb-2 text-sm font-semibold">Updates ({payload.comments.length})</h3>
                            <form onSubmit={postComment} className="mb-3 flex gap-2">
                                <Input value={comment} onChange={(event) => setComment(event.target.value)} placeholder="Add an internal update…" maxLength={2000} />
                                <Button type="submit" disabled={!comment.trim()}>Post</Button>
                            </form>
                            <div className="space-y-2">
                                {payload.comments.length === 0 && <div className="text-sm text-muted-foreground">No updates yet.</div>}
                                {payload.comments.map((item) => (
                                    <div key={item.id} className="rounded border p-2.5 text-sm">
                                        <div className="flex items-center gap-2 text-xs">
                                            {item.author ? <EmployeeProfilePopover employee={item.author} /> : <span>System</span>}
                                            <span className="text-muted-foreground">{item.created_at ? new Date(item.created_at).toLocaleString() : ''}</span>
                                        </div>
                                        <div className="mt-1 whitespace-pre-wrap text-muted-foreground">{item.body}</div>
                                    </div>
                                ))}
                            </div>
                        </section>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
