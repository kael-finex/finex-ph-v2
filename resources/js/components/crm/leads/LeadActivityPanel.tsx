import { router } from '@inertiajs/react';
import { ArrowRight, GitBranch, MessageSquare, Send } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTimeManila, formatStatusLabel } from '@/lib/format';

const NEXT_ACTION_MAP: Record<string, { title: string; owner: string; section: string }> = {
    new: { title: 'Initiate borrower contact & verify profile', owner: 'Assigned CRO', section: 'Contact Information' },
    contacted: { title: 'Complete initial interview & schedule follow-up', owner: 'Assigned CRO', section: 'Qualification & Interview' },
    qualified: { title: 'Collect Endorsement Pack documents', owner: 'Assigned CRO', section: 'Requirements & Documents' },
    requirements_collected: { title: 'Verify collected requirements', owner: 'CRO / CAD', section: 'Requirements & Documents' },
    complete: { title: 'Convert Lead to Lending Opportunity', owner: 'CRO / Sales Manager', section: 'Conversion Readiness' },
    converted: { title: 'Proceed in Opportunity workspace', owner: 'CAD / Credit Investigator', section: 'Conversion Readiness' },
    lost: { title: 'Lead closed as Lost', owner: 'Sales', section: 'Activity History' },
};

function formatHistoryAction(action: string): string {
    const clean = (action || '').replace(/^crm_lead\./i, '');
    return formatStatusLabel(clean);
}

export function LeadActivityPanel({
    lead,
    history,
    onSelectSection,
}: {
    lead: any;
    history: Array<any>;
    onSelectSection: (section: string) => void;
}) {
    const [filter, setFilter] = useState<'all' | 'workflow' | 'notes'>('all');
    const [note, setNote] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [noteError, setNoteError] = useState<string | null>(null);

    const nextAction = lead.converted_opportunity?.status === 'returned_to_cro'
        ? { title: 'Correct returned requirements and resubmit to Opportunity', owner: 'Assigned CRO / CAD', section: 'Requirements & Documents' }
        : (NEXT_ACTION_MAP[lead.stage] ?? NEXT_ACTION_MAP.new);

    const parsedNotes = useMemo(() => {
        const raw = String(lead.first_call_notes ?? '').trim();
        if (!raw) return [];
        return raw
            .split('\n')
            .map((line) => line.trim())
            .filter(Boolean)
            .reverse()
            .map((line, i) => ({
                id: `lead-note-${i}`,
                action: line,
                isNote: true,
                actor: { name: lead.assigned_cro?.name ?? 'User' },
                created_at: lead.updated_at,
            }));
    }, [lead.first_call_notes, lead.assigned_cro?.name, lead.updated_at]);

    const filteredHistory = useMemo(() => {
        if (filter === 'notes') {
            return parsedNotes;
        }
        if (filter === 'workflow') {
            return history;
        }
        return [...parsedNotes, ...history];
    }, [history, parsedNotes, filter]);

    const handleAddNote = (e: React.FormEvent) => {
        e.preventDefault();
        if (!note.trim()) return;
        setSubmitting(true);
        setNoteError(null);

        const existing = String(lead.first_call_notes ?? '').trim();
        const nextLine = `[Note] ${note.trim()}`;
        const updatedNotes = existing ? `${existing}\n${nextLine}` : nextLine;

        router.put(
            `/crm/leads/${lead.id}`,
            {
                company_or_name: lead.company_or_name,
                first_call_notes: updatedNotes,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setNote('');
                },
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    setNoteError(typeof first === 'string' ? first : 'Unable to save note. Please check required fields.');
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <aside className="flex flex-col rounded-xl border border-border bg-card p-4 xl:w-80 xl:shrink-0">
            <div className="mb-3 flex items-center justify-between">
                <h3 className="text-sm font-semibold">Activity & Next Action</h3>
                <Badge variant="outline" className="text-[10px]">
                    Live
                </Badge>
            </div>

            {/* Next Action Card */}
            <div className="mb-4 rounded-xl border border-primary/25 bg-primary-subtle/50 p-3">
                <p className="text-[10px] font-semibold tracking-wider text-primary uppercase">Next Action</p>
                <p className="mt-1 text-xs font-semibold text-foreground">{nextAction.title}</p>
                <div className="mt-2 flex items-center justify-between text-[11px] text-muted-foreground">
                    <span>{nextAction.owner}</span>
                    <button
                        type="button"
                        onClick={() => onSelectSection(nextAction.section)}
                        className="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                    >
                        Open
                        <ArrowRight className="h-3 w-3" />
                    </button>
                </div>
            </div>

            {/* Filter Pills */}
            <div className="mb-3 flex items-center gap-1.5">
                {(['all', 'workflow', 'notes'] as const).map((pill) => (
                    <button
                        key={pill}
                        type="button"
                        onClick={() => setFilter(pill)}
                        className={`rounded-full px-2.5 py-1 text-[11px] font-medium transition ${
                            filter === pill
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-muted text-muted-foreground hover:text-foreground'
                        }`}
                    >
                        {pill === 'all' ? 'All' : pill === 'workflow' ? 'Workflow' : 'Notes'}
                    </button>
                ))}
            </div>

            {/* Timeline */}
            <div className="max-h-80 flex-1 space-y-3 overflow-y-auto pr-1">
                {filteredHistory.length === 0 ? (
                    <p className="py-4 text-center text-xs text-muted-foreground">No activity recorded yet.</p>
                ) : (
                    filteredHistory.map((entry, idx) => (
                        <div key={entry.id ?? idx} className="relative flex gap-2.5 pl-1">
                            <div className="flex flex-col items-center">
                                <div className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-muted text-primary">
                                    {entry.isNote || String(entry.action).includes('note') ? (
                                        <MessageSquare className="h-3 w-3" />
                                    ) : (
                                        <GitBranch className="h-3 w-3" />
                                    )}
                                </div>
                                {idx < filteredHistory.length - 1 && <div className="mt-1 h-full w-px bg-border" />}
                            </div>
                            <div className="min-w-0 flex-1 pb-2">
                                <p className="break-words text-xs font-medium text-foreground">
                                    {entry.isNote ? entry.action : formatHistoryAction(entry.action)}
                                </p>
                                <p className="text-[11px] text-muted-foreground">
                                    {entry.actor?.name ?? 'System'}
                                    {entry.created_at ? ` • ${formatDateTimeManila(entry.created_at)}` : ''}
                                </p>
                            </div>
                        </div>
                    ))
                )}
            </div>

            {/* Quick Internal Note */}
            <form onSubmit={handleAddNote} className="mt-3 space-y-1.5 border-t border-border pt-3">
                <div className="flex items-center gap-1.5">
                    <Input
                        value={note}
                        onChange={(e) => setNote(e.target.value)}
                        placeholder="Add an internal note..."
                        className="h-8 text-xs"
                        disabled={submitting}
                    />
                    <Button type="submit" size="sm" className="h-8 px-2.5" disabled={submitting || !note.trim()} aria-label="Send note">
                        <Send className="h-3.5 w-3.5" />
                    </Button>
                </div>
                {noteError && <p className="text-[11px] text-destructive">{noteError}</p>}
            </form>
        </aside>
    );
}
