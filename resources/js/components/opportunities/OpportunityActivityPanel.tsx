import { useForm } from '@inertiajs/react';
import { CheckSquare, GitBranch, MessageSquare, Send, User } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTimeManila, formatStatusLabel } from '@/lib/format';

const STAGE_NEXT_ACTION: Record<string, { action: string; owner: string }> = {
    review: { action: 'Confirm handover and Endorsement Pack', owner: 'CAD' },
    verification: { action: 'Complete verification and compliance screening', owner: 'CAD / Compliance' },
    for_schedule: { action: 'Schedule investigation appointment', owner: 'CAD / Credit Investigator' },
    scheduled: { action: 'Complete investigation & upload report', owner: 'Credit Investigator' },
    analysis_compliance: { action: 'Verify docs, Financial Assessment & Credit Memo', owner: 'CAD' },
    for_approval: { action: 'Review Credit Memo & LTR decision', owner: 'CEO / COO' },
    final_requirements: { action: 'Collect final requirements and confirm quote', owner: 'CAD / Administration' },
    processing_contract: { action: 'Prepare & sign loan contract', owner: 'CAD' },
    processing_insurance: { action: 'Confirm insurance policy issuance', owner: 'HR / CAD' },
    disbursement: { action: 'Complete disbursement readiness', owner: 'CAD / Accounting' },
    closeout: { action: 'Complete closeout evidence', owner: 'CAD / Documentation' },
    closed: { action: 'Closed', owner: 'Audit Archived' },
    lost: { action: 'Closed (Terminal Lost)', owner: 'Audit Archived' },
};

const ACTION_LABELS: Record<string, string> = {
    'opportunity.stage_updated': 'Moved stage',
    'loan_application.checklist_carried_over': 'Checklist carried over',
    'investigation.scheduled': 'Investigation scheduled',
    'investigation.rescheduled': 'Investigation rescheduled',
    'document.uploaded': 'Document uploaded',
    'document.verified': 'Document verified',
    'document.rejected': 'Document rejected',
};

function humanizeAction(action: string | null | undefined): string {
    if (!action) return 'Activity recorded';
    if (ACTION_LABELS[action]) return ACTION_LABELS[action];
    const parts = action.split('.');
    const tail = parts[parts.length - 1] ?? action;
    return formatStatusLabel(tail);
}

export function OpportunityActivityPanel({
    opportunity,
    history,
    tasks,
    communications,
}: {
    opportunity: any;
    history: Array<any>;
    tasks: Array<any>;
    communications: Array<any>;
}) {
    const [filter, setFilter] = useState<'all' | 'workflow' | 'tasks' | 'comms'>('all');
    const noteForm = useForm({
        loan_application_id: opportunity.id,
        client_id: opportunity.primary_client_id,
        channel: 'phone',
        direction: 'outbound',
        summary: '',
    });

    const currentStage = opportunity.canonical_opportunity_stage ?? opportunity.opportunity_stage;
    const next = STAGE_NEXT_ACTION[currentStage] ?? { action: 'Review application', owner: 'Assigned Owner' };

    const timeline = useMemo(() => {
        const items: Array<{ id: string; kind: 'workflow' | 'tasks' | 'comms'; title: string; actor: string; timestamp: string }> = [];

        for (const h of history ?? []) {
            items.push({
                id: `hist-${h.id}`,
                kind: 'workflow',
                title: humanizeAction(h.action),
                actor: h.actor?.name ?? 'System',
                timestamp: h.created_at ?? '',
            });
        }
        for (const t of tasks ?? []) {
            items.push({
                id: `task-${t.id}`,
                kind: 'tasks',
                title: `${t.title} (${formatStatusLabel(t.status)})`,
                actor: t.assignee?.name ?? 'Unassigned',
                timestamp: t.updated_at ?? t.created_at ?? '',
            });
        }
        for (const c of communications ?? []) {
            items.push({
                id: `comm-${c.id}`,
                kind: 'comms',
                title: c.summary,
                actor: c.logger?.name ?? c.author?.name ?? formatStatusLabel(c.channel),
                timestamp: c.logged_at ?? c.created_at ?? '',
            });
        }

        return items
            .filter((i) => filter === 'all' || i.kind === filter)
            .sort((a, b) => (b.timestamp || '').localeCompare(a.timestamp || ''))
            .slice(0, 12);
    }, [history, tasks, communications, filter]);

    return (
        <aside className="w-full shrink-0 space-y-4 rounded-xl border border-border bg-card p-4 xl:w-80">
            <div className="flex items-center justify-between">
                <h2 className="text-sm font-semibold">Activity</h2>
                <Badge variant="outline" className="text-[10px]">Live</Badge>
            </div>

            {/* Next Action Box */}
            <div className="rounded-lg border border-primary/25 bg-primary-subtle/50 p-3">
                <p className="text-[10px] font-semibold tracking-wider text-primary uppercase">Next Action</p>
                <p className="mt-0.5 text-xs font-semibold text-foreground">{next.action}</p>
                <p className="mt-1 flex items-center gap-1 text-[11px] text-muted-foreground">
                    <User className="h-3 w-3 shrink-0" />
                    <span className="truncate">{next.owner}</span>
                </p>
            </div>

            {/* Filter Pills */}
            <div className="flex flex-wrap gap-1">
                {[
                    { key: 'all', label: 'All' },
                    { key: 'workflow', label: 'Workflow' },
                    { key: 'tasks', label: 'Tasks' },
                    { key: 'comms', label: 'Notes' },
                ].map((f) => (
                    <button
                        key={f.key}
                        type="button"
                        onClick={() => setFilter(f.key as any)}
                        className={`rounded-md px-2.5 py-1 text-[11px] font-medium transition ${
                            filter === f.key ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        {f.label}
                    </button>
                ))}
            </div>

            {/* Clean Vertical Timeline */}
            <div className="space-y-0.5">
                <p className="mb-2 text-[10px] font-semibold tracking-wider text-muted-foreground uppercase">Recent Activity</p>
                {timeline.length === 0 ? (
                    <p className="text-xs text-muted-foreground">No recent activity recorded.</p>
                ) : (
                    <div className="max-h-80 space-y-3 overflow-y-auto pr-1">
                        {timeline.map((item, idx) => (
                            <div key={item.id} className="relative flex items-start gap-2.5 text-xs">
                                {idx < timeline.length - 1 && (
                                    <span className="absolute top-6 bottom-[-12px] left-3 w-px bg-border" aria-hidden="true" />
                                )}
                                <div className="relative z-10 mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-border bg-background">
                                    {item.kind === 'workflow' && <GitBranch className="h-3 w-3 text-primary" />}
                                    {item.kind === 'tasks' && <CheckSquare className="h-3 w-3 text-amber-600" />}
                                    {item.kind === 'comms' && <MessageSquare className="h-3 w-3 text-blue-600" />}
                                </div>
                                <div className="min-w-0 flex-1 pb-1">
                                    <p className="font-medium text-foreground">{item.title}</p>
                                    <p className="truncate text-[11px] text-muted-foreground">{item.actor}</p>
                                    {item.timestamp && (
                                        <p className="text-[11px] text-muted-foreground/80">{formatDateTimeManila(item.timestamp)}</p>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {/* Quick Internal Note */}
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    noteForm.post('/operations/communications', {
                        preserveScroll: true,
                        onSuccess: () => noteForm.reset('summary'),
                    });
                }}
                className="space-y-1.5 border-t border-border pt-3"
            >
                <div className="flex gap-1.5">
                    <Input
                        value={noteForm.data.summary}
                        onChange={(e) => noteForm.setData('summary', e.target.value)}
                        placeholder="Add an internal note..."
                        className="h-8 text-xs"
                        required
                    />
                    <Button type="submit" size="sm" className="h-8 px-2.5" disabled={noteForm.processing} aria-label="Post note">
                        <Send className="h-3.5 w-3.5" />
                    </Button>
                </div>
                {(noteForm.errors.summary || noteForm.errors.channel || noteForm.errors.direction) && (
                    <p className="text-[11px] text-destructive">
                        {noteForm.errors.summary || noteForm.errors.channel || noteForm.errors.direction}
                    </p>
                )}
            </form>
        </aside>
    );
}
