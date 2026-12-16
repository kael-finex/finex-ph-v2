import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { KanbanBoard, type KanbanCardItem, type KanbanColumnDef } from '@/components/kanban/KanbanBoard';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { ViewSwitcher, type ViewType } from '@/components/view-switcher';
import { formatPhp } from '@/lib/format';

interface StageDef {
    id: number;
    stage_key: string;
    label: string;
    color: string;
    sort_order: number;
}

interface OpportunityRow {
    id: number;
    uuid: string;
    application_no: string;
    requested_amount: string;
    opportunity_stage: string;
    disbursed_outcome?: string | null;
    current_phase_code: string;
    current_step_code: string;
    priority: string;
    version_lock: number;
    documents_count?: number;
    tasks_count?: number;
    checklist_total_count?: number;
    checklist_collected_count?: number;
    investigations?: Array<{ id: number; scheduled_date?: string | null; start_time?: string | null }>;
    primary_client?: { id: number; client_code: string; display_name: string } | null;
    assigned_cro?: { id: number; name: string } | null;
    assigned_cad?: { id: number; name: string } | null;
    assigned_department?: { id: number; name: string } | null;
    industry?: { id: number; name: string } | null;
}

export default function OpportunitiesIndex({
    opportunities,
    stages,
    filters,
    preferredView,
}: {
    opportunities: { data: OpportunityRow[]; total: number };
    stages: StageDef[];
    filters: { search: string; outcome: string };
    preferredView: string;
}) {
    const [view, setView] = useState<ViewType>((preferredView === 'list' ? 'list' : 'kanban') as ViewType);
    const [search, setSearch] = useState(filters.search ?? '');
    const [lostModal, setLostModal] = useState<{ opp: OpportunityRow; reason: string } | null>(null);

    const switchView = (next: ViewType) => {
        setView(next);
        router.post('/workflows/preferences', { module_key: 'opportunities', default_view: next }, { preserveState: true, preserveScroll: true });
    };

    const columns: KanbanColumnDef[] = stages.map((s) => ({
        id: s.stage_key,
        title: s.label,
        color: s.color,
    }));

    const cards: KanbanCardItem[] = opportunities.data.map((o) => {
        const nextAppt = o.investigations?.[0];
        const apptLabel = nextAppt?.scheduled_date ? `CI: ${String(nextAppt.scheduled_date).slice(0, 10)} ${nextAppt.start_time ?? ''}`.trim() : null;
        const docsLabel = o.checklist_total_count ? `${o.checklist_collected_count ?? 0}/${o.checklist_total_count} docs` : null;
        const summaryParts = [formatPhp(o.requested_amount), apptLabel, docsLabel].filter(Boolean).join(' • ');

        return {
            id: o.id,
            uuid: o.uuid,
            reference_no: o.application_no,
            title: o.primary_client?.display_name ?? o.application_no,
            column_id: o.opportunity_stage || 'new',
            priority: o.priority || 'normal',
            status: o.opportunity_stage || 'new',
            version_lock: o.version_lock || 1,
            assigned_user: o.assigned_cad?.name ?? o.assigned_cro?.name ?? null,
            department: o.industry?.name ?? o.assigned_department?.name ?? null,
            due_at: nextAppt?.scheduled_date ?? null,
            sla_status: summaryParts,
            documents_count: o.documents_count ?? 0,
            tasks_count: o.tasks_count ?? 0,
            href: `/opportunities/${o.id}`,
        };
    });

    const handleMoveCard = (card: KanbanCardItem, targetColumnId: string) => {
        const opp = opportunities.data.find((o) => o.id === card.id);
        if (!opp) return;
        if (targetColumnId === 'lost') {
            setLostModal({ opp, reason: '' });
            return;
        }
        router.post(
            `/opportunities/${opp.id}/transition`,
            { stage: targetColumnId, version_lock: opp.version_lock },
            { preserveScroll: true },
        );
    };

    return (
        <PageContainer width="full" className={`flex flex-col space-y-4 px-6 pt-5 ${view === 'kanban' ? 'pb-2' : 'pb-6'}`}>
            <Head title="Opportunities" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Opportunities</h1>
                    <p className="text-xs text-muted-foreground">
                        Track loan applications across the 8 commercial stages from initial intake through disbursement.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <div className="inline-flex rounded-md border bg-background p-0.5">
                        {(['active', 'disbursed', 'all'] as const).map((outcome) => (
                            <Button
                                key={outcome}
                                type="button"
                                size="sm"
                                variant={filters.outcome === outcome ? 'secondary' : 'ghost'}
                                className="h-7 px-2.5 text-xs capitalize"
                                onClick={() => router.get('/opportunities', { outcome, search: search || undefined }, { preserveState: true })}
                            >
                                {outcome}
                            </Button>
                        ))}
                    </div>

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get('/opportunities', { outcome: filters.outcome, search: search || undefined }, { preserveState: true });
                        }}
                        className="relative w-56"
                    >
                        <Search className="absolute left-2.5 top-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search opportunities..." className="h-8 pl-8 text-xs" />
                    </form>

                    <ViewSwitcher availableViews={['kanban', 'list']} activeView={view} onChange={switchView} />
                </div>
            </div>

            {view === 'kanban' ? (
                <KanbanBoard columns={columns} cards={cards} onCardMove={handleMoveCard} />
            ) : (
                <Card>
                    <CardContent className="overflow-x-auto p-0">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b bg-muted/40 text-xs text-muted-foreground">
                                    <th className="px-3 py-2.5">Opportunity #</th>
                                    <th className="px-3 py-2.5">Client</th>
                                    <th className="px-3 py-2.5">Stage</th>
                                    <th className="px-3 py-2.5">Workflow Step</th>
                                    <th className="px-3 py-2.5">Requested Amount</th>
                                    <th className="px-3 py-2.5">Department</th>
                                </tr>
                            </thead>
                            <tbody>
                                {opportunities.data.map((opp) => (
                                    <tr key={opp.id} className="border-b last:border-0 hover:bg-muted/30">
                                        <td className="px-3 py-2.5 font-mono text-xs">
                                            <Link href={`/opportunities/${opp.id}`} className="font-semibold text-primary hover:underline">
                                                {opp.application_no}
                                            </Link>
                                        </td>
                                        <td className="px-3 py-2.5">{opp.primary_client?.display_name ?? '—'}</td>
                                        <td className="px-3 py-2.5"><Badge variant="outline">{opp.opportunity_stage}</Badge></td>
                                        <td className="px-3 py-2.5 font-mono text-xs">{opp.current_phase_code} / {opp.current_step_code}</td>
                                        <td className="px-3 py-2.5 font-mono tabular-nums">{formatPhp(opp.requested_amount)}</td>
                                        <td className="px-3 py-2.5 text-xs">{opp.assigned_department?.name ?? '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            )}

            <Dialog open={!!lostModal} onOpenChange={(o) => !o && setLostModal(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Mark Opportunity as Lost</DialogTitle>
                        <DialogDescription>Provide a reason for marking {lostModal?.opp.application_no} as Lost.</DialogDescription>
                    </DialogHeader>
                    <div className="space-y-3">
                        <Input
                            value={lostModal?.reason ?? ''}
                            onChange={(e) => lostModal && setLostModal({ ...lostModal, reason: e.target.value })}
                            placeholder="Reason for lost opportunity..."
                        />
                        <Button
                            className="w-full"
                            onClick={() => {
                                if (!lostModal) return;
                                router.post(
                                    `/opportunities/${lostModal.opp.id}/transition`,
                                    { stage: 'lost', version_lock: lostModal.opp.version_lock, lost_reason: lostModal.reason },
                                    { onSuccess: () => setLostModal(null) },
                                );
                            }}
                        >
                            Confirm Lost
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>
        </PageContainer>
    );
}
